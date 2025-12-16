<?php
// resume/utils.php
// Helper functions for template detection, DOCX/PDF extraction, and Grok fallbacks.

function get_templates_map($templates_dir) {
    $map = [];
    if (!is_dir($templates_dir)) return $map;
    $dh = opendir($templates_dir);
    while (($f = readdir($dh)) !== false) {
        if (in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), ['html','htm','docx'])) {
            $base = pathinfo($f, PATHINFO_FILENAME);
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (!isset($map[$base])) $map[$base] = [];
            $map[$base][$ext] = $templates_dir . DIRECTORY_SEPARATOR . $f;
        }
    }
    closedir($dh);
    return $map;
}

// Normalize multi-line text: trim, split on newlines, remove empty lines
function normalize_multiline($raw) {
    $raw = str_replace(["\r\n", "\r"], "\n", (string)$raw);
    $lines = array_map('trim', explode("\n", $raw));
    $lines = array_filter($lines, function($l){ return $l !== ''; });
    return array_values($lines);
}

// Normalize a single-line string: trim and collapse whitespace
function normalize_single($s) {
    $s = trim((string)$s);
    $s = preg_replace('/[\t ]+/', ' ', $s);
    return $s;
}

// Normalize skills provided as comma-separated or newline list into a comma-joined string
function normalize_skills($raw) {
    $raw = trim((string)$raw);
    if ($raw === '') return '';
    $parts = preg_split('/[,\n\r]+/', $raw);
    $parts = array_map('trim', $parts);
    $parts = array_filter($parts, function($p){ return $p !== ''; });
    return implode(', ', $parts);
}

function is_zip_available() {
    return class_exists('ZipArchive');
}

function extract_docx_text($path) {
    try {
        if (!is_file($path)) return false;
        if (!is_zip_available()) return false;
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) return false;
        $idx = $zip->locateName('word/document.xml');
        if ($idx === false) { $zip->close(); return false; }
        $xml = $zip->getFromIndex($idx);
        $zip->close();
        // remove namespace tags and extract text
        $xml = preg_replace('/<w:[^>]+>/', '', $xml);
        $xml = preg_replace('/<\\/?[^>]+>/', "\n", $xml);
        $text = html_entity_decode(strip_tags($xml));
        $text = preg_replace('/\s{2,}/', "\n\n", trim($text));
        return $text;
    } catch (Exception $e) {
        error_log('extract_docx_text error: ' . $e->getMessage());
        return false;
    }
}

function is_pdftotext_available() {
    $w = null; $rc = null;
    if (stripos(PHP_OS, 'WIN') !== false) {
        @exec('where.exe pdftotext 2>&1', $w, $rc);
    } else {
        @exec('which pdftotext 2>&1', $w, $rc);
    }
    return ($rc === 0 && !empty($w[0]) && is_file($w[0]));
}

function extract_pdf_text($path) {
    try {
        if (!is_file($path)) return false;
        $w = null; $rc = null;
        if (stripos(PHP_OS, 'WIN') !== false) {
            @exec('where.exe pdftotext 2>&1', $w, $rc);
        } else {
            @exec('which pdftotext 2>&1', $w, $rc);
        }
        if ($rc !== 0 || empty($w[0]) || !is_file($w[0])) return false;
        $pdftotext = $w[0];
        $tmp = tempnam(sys_get_temp_dir(), 'pdftxt_');
        $cmd = escapeshellarg($pdftotext) . ' ' . escapeshellarg($path) . ' ' . escapeshellarg($tmp);
        @exec($cmd . ' 2>&1', $out, $rcc);
        if ($rcc !== 0 || !is_file($tmp)) { @unlink($tmp); return false; }
        $txt = file_get_contents($tmp);
        @unlink($tmp);
        $txt = trim($txt);
        return $txt === '' ? false : $txt;
    } catch (Exception $e) {
        error_log('extract_pdf_text error: ' . $e->getMessage());
        return false;
    }
}

function grok_file_extract_text($filePath) {
    // Try multipart upload to Grok chat endpoint to ask it to extract text
    try {
        if (!is_file($filePath)) return false;
        $config = include __DIR__ . '/../config/openai.php';
        $apiKey = trim($config['api_key'] ?? '');
        if (empty($apiKey)) return false; // caller should fallback

        $config = include __DIR__ . '/../config/openai.php';
        $apiUrl = $config['api_url'] ?? 'https://api.groq.com/openai/v1/chat/completions';
        $model = $config['model'] ?? 'grok-2-latest';

        $mime = function_exists('mime_content_type') ? mime_content_type($filePath) : 'application/octet-stream';
        $cfile = new CURLFile($filePath, $mime, basename($filePath));

        // Construct a simple prompt asking the model to extract text
        $userPrompt = "Extract the textual content from the attached file and return only plain text. Do not include metadata or JSON, only the document text.";

        // We'll send a small JSON payload and include the file as multipart under 'file'
        $boundary = '----GROKBOUNDARY' . md5(time());
        $eol = "\r\n";
        $data = '';
        $jsonPart = json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are a document extraction assistant.'],
                ['role' => 'user', 'content' => $userPrompt]
            ]
        ]);
        // Build multipart body manually
        $data .= '--' . $boundary . $eol;
        $data .= 'Content-Disposition: form-data; name="payload_json"' . $eol . $eol;
        $data .= $jsonPart . $eol;
        $data .= '--' . $boundary . $eol;
        $data .= 'Content-Disposition: form-data; name="file"; filename="' . basename($filePath) . '"' . $eol;
        $data .= 'Content-Type: ' . $mime . $eol . $eol;
        $data .= file_get_contents($filePath) . $eol;
        $data .= '--' . $boundary . '--' . $eol;

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: multipart/form-data; boundary=' . $boundary,
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

        $resp = curl_exec($ch);
        if ($resp === false) {
            error_log('grok_file_extract_text curl error: ' . curl_error($ch));
            curl_close($ch);
            return false;
        }
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode === 401) {
            error_log('grok_file_extract_text HTTP 401: unauthorized');
            return false;
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            error_log('grok_file_extract_text HTTP ' . $httpCode . ' body: ' . $resp);
            return false;
        }
        $decoded = json_decode($resp, true);
        $text = $decoded['choices'][0]['message']['content'] ?? null;
        if (is_string($text) && trim($text) !== '') return trim($text);
    } catch (Exception $e) {
        error_log('grok_file_extract_text exception: ' . $e->getMessage());
    }
    return false;
}

function grok_fill_template($templateHtml, $userData) {
    try {
        $config = include __DIR__ . '/../config/openai.php';
        $apiKey = trim($config['api_key'] ?? '');
        if (empty($apiKey)) return false;

        $apiUrl = 'https://api.x.ai/v1/chat/completions';
        $systemMsg = "You are a resume formatter AI.";
        $userContent = "Template HTML:\n" . $templateHtml . "\n\nUser Data: " . json_encode($userData);
        $payload = [
            'model' => 'grok-beta',
            'messages' => [
                ['role' => 'system', 'content' => $systemMsg],
                ['role' => 'user', 'content' => $userContent]
            ]
        ];

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $resp = curl_exec($ch);
        if ($resp === false) {
            error_log('grok_fill_template curl error: ' . curl_error($ch));
            curl_close($ch);
            return false;
        }
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode === 401) {
            error_log('grok_fill_template HTTP 401: unauthorized');
            return false;
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            error_log('grok_fill_template HTTP ' . $httpCode . ' body: ' . $resp);
            return false;
        }
        $decoded = json_decode($resp, true);
        $final = $decoded['choices'][0]['message']['content'] ?? null;
        if (is_string($final) && trim($final) !== '') return trim($final);
    } catch (Exception $e) {
        error_log('grok_fill_template exception: ' . $e->getMessage());
    }
    return false;
}

function safe_replace_placeholders($templateHtml, $userData) {
    // Simple fallback: replace {{name}} etc.
    $map = [
        '{{name}}' => $userData['name'] ?? '',
        '{{email}}' => $userData['email'] ?? '',
        '{{phone}}' => $userData['phone'] ?? '',
        '{{summary}}' => $userData['summary'] ?? '',
        '{{education}}' => $userData['education'] ?? '',
        '{{skills}}' => $userData['skills'] ?? '',
        '{{experience}}' => $userData['experience'] ?? '',
        '{{projects}}' => $userData['projects'] ?? '',
    ];
    return strtr($templateHtml, $map);
}

?>
