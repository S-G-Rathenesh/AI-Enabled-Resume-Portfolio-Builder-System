<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/openai.php';
require_once __DIR__ . '/../resume/utils.php';
require_login();

// Load centralized config
$config = include __DIR__ . '/../config/openai.php';
$apiKey = trim($config['api_key'] ?? '');

header('Content-Type: application/json');

if (empty($_FILES['resume_file'])) {
    echo json_encode(['success'=>false,'error'=>'No file uploaded']);
    exit;
}

$file = $_FILES['resume_file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success'=>false,'error'=>'Upload error code: '.$file['error']]);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$text = '';
$jsonCandidate = null; // if we can obtain structured JSON directly (e.g., via file->Grok), populate this and skip text-based parsing

// Helper: attempt to extract text from DOCX by reading word/document.xml
function extract_text_from_docx($path) {
    if (!class_exists('ZipArchive')) return '';
    $zip = new ZipArchive();
    $res = $zip->open($path);
    if ($res !== true) return '';
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if (!$xml) return '';
    // Remove XML tags but preserve some spacing
    $text = preg_replace('/<w:tab\/>/i', "\t", $xml);
    $text = preg_replace('/<[^>]+>/', ' ', $text);
    $text = html_entity_decode($text);
    // normalize whitespace
    $text = preg_replace('/\s+/', ' ', $text);
    return trim($text);
}

if (in_array($ext, ['txt','md','html'])) {
    $text = file_get_contents($file['tmp_name']);
} elseif ($ext === 'docx') {
    $text = extract_text_from_docx($file['tmp_name']);
    if ($text === '') {
        // try remote extraction via Grok if API key is present
        if (!empty($apiKey)) {
            $remote = grok_file_extract_text($file['tmp_name']);
            if ($remote !== false) $text = $remote;
        }
        // If still empty, continue with fallback parsing below instead of exiting
    }
} elseif ($ext === 'pdf') {
    // Try local PDF extraction first
    $text = '';
    $text = extract_pdf_text($file['tmp_name']);
    if ($text === false) {
        // Try remote extraction via Grok if API key available
        if (!empty($apiKey)) {
            $remote = grok_file_extract_text($file['tmp_name']);
            if ($remote !== false) $text = $remote;
        }
    }
    // If still empty, we'll continue and attempt to parse later with fallback rules
} else {
    echo json_encode(['success'=>false,'error'=>'Unsupported file type. Use .txt, .docx or .pdf']);
    exit;
}

// Trim and basic sanitization
$text = trim($text);
// Allow empty text and continue with fallback parsing if available

// Build prompt for Grok to extract structured JSON if we don't already have a JSON candidate
if ($jsonCandidate === null) {
    $schema = '{'
        . '"full_name":"string",'
        . '"email":"string",'
        . '"phone":"string",'
        . '"summary":"string",'
        . '"education":[{"school":"string","degree":"string","year":"string"}],'
        . '"experience":[{"company":"string","role":"string","years":"string","details":"string"}],'
        . '"skills":["string"],'
        . '"projects":[{"title":"string","description":"string","link":"string"}],'
        . '"certifications":["string"],'
        . '"languages":["string"],'
        . '"profile_image":"string"'
        . '}';

    $instruction = "Parse the following resume text and return ONLY valid JSON matching this schema:\n" . $schema . "\n";

    // If we have text and an API key, try to parse structured JSON via Grok
    if (!empty($apiKey) && $text !== '') {
        $system = 'You are a resume parsing assistant. Extract the resume into a JSON object matching the requested schema.';
        $payload = [
            'model' => 'grok-beta',
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $instruction . "\n\nResume:\n" . $text]
            ]
        ];

        $ch = curl_init('https://api.x.ai/v1/chat/completions');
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
            error_log('upload_and_parse_resume Grok request failed: ' . curl_error($ch));
            curl_close($ch);
            $resp = null;
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode >= 200 && $httpCode < 300) {
                $decoded = json_decode($resp, true);
                $outputText = $decoded['choices'][0]['message']['content'] ?? '';
                // try extract JSON
                $start = strpos($outputText, '{');
                $end = strrpos($outputText, '}');
                if ($start !== false && $end !== false && $end > $start) {
                    $maybe = substr($outputText, $start, $end - $start + 1);
                    $j = json_decode($maybe, true);
                    if (json_last_error() === JSON_ERROR_NONE) $jsonCandidate = $j;
                }
            } else {
                error_log('upload_and_parse_resume Grok HTTP ' . $httpCode . ' body: ' . $resp);
            }
        }
    }
}

if ($jsonCandidate === null) {
    // Fallback: let Grok return key: value lines; attempt simple parse
    $lines = preg_split('/\r?\n/', $outputText);
    $parsed = ['full_name'=>'','email'=>'','phone'=>'','summary'=>'','education'=>[],'experience'=>[],'skills'=>[], 'profile_image'=>''];
    foreach ($lines as $line) {
        $line = trim($line);
        if (stripos($line,'email') !== false && strpos($line,':') !== false) {
            $parts = explode(':',$line,2); $parsed['email'] = trim($parts[1]);
        } elseif (stripos($line,'phone') !== false && strpos($line,':') !== false) {
            $parts = explode(':',$line,2); $parsed['phone'] = trim($parts[1]);
        } elseif (stripos($line,'summary') !== false) {
            $parsed['summary'] .= ' '.trim(substr($line, strpos($line,':')+1));
        } elseif ($line !== '') {
            // try to capture name as first non-empty line
            if ($parsed['full_name']==='') $parsed['full_name'] = $line;
            // other lines ignored in fallback
        }
    }
    $jsonCandidate = $parsed;
}

// Ensure arrays exist
$jsonCandidate['education'] = $jsonCandidate['education'] ?? [];
$jsonCandidate['experience'] = $jsonCandidate['experience'] ?? [];
$jsonCandidate['skills'] = $jsonCandidate['skills'] ?? [];

// Save resume to DB
try {
    $title = 'Parsed Resume - ' . ($jsonCandidate['full_name'] ?? 'Imported');
    $stmt = $pdo->prepare('INSERT INTO resumes (user_id, title, data, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$_SESSION['user_id'], $title, json_encode($jsonCandidate)]);
    $resume_id = $pdo->lastInsertId();
    // Immediately generate portfolio HTML for chosen theme if provided
    $theme = $_POST['theme'] ?? 'theme1';
    $url = site_url('portfolio/generate_portfolio.php') . '?resume_id=' . urlencode($resume_id) . '&theme=' . urlencode($theme);
    $response = ['success'=>true,'resume_id'=>$resume_id,'generate_url'=>$url,'parsed'=>$jsonCandidate];
    // If this was an AJAX request, return JSON. Otherwise redirect the browser to the generated portfolio page.
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if ($isAjax) {
        echo json_encode($response);
        exit;
    } else {
        // Redirect user to generator which will create and show the portfolio
        header('Location: ' . $url);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>'DB save failed: '.$e->getMessage()]);
    exit;
}
