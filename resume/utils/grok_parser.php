<?php
// resume/utils/grok_parser.php
// Functions to call Grok/OpenAI and return a clean structured JSON resume.

function grok_parse_text(string $text)
{
    $config = include __DIR__ . '/../../config/openai.php';
    $cfg = include __DIR__ . '/../../config/groq.php';
    $apiKey = getenv('GROQ_API_KEY') ?: ($cfg['api_key'] ?? '');
    if (empty($apiKey)) return false;
    $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';
    $model = 'llama-3.1-70b-versatile';

    $system = "You are a resume extraction assistant. Return ONLY a JSON object, no explanatory text.\nKeys: name, email, phone, headline, summary, education (array), experience (array), skills (array), projects (array).\nEducation entries should be plain strings or objects. Experience entries may be objects with role, company, period, bullets. Use empty arrays for missing lists and empty strings for missing scalars.";
    $user = "Extract structured resume data from the following text. Return compact JSON only.\n\n" . $text;

    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user]
        ],
        'temperature' => 0.0,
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
        error_log('grok_parse_text curl error: ' . curl_error($ch));
        curl_close($ch);
        return false;
    }
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http === 401) {
        error_log('grok_parse_text unauthorized (401)');
        return ['error' => 'invalid_api_key'];
    }
    if ($http === 403) {
        error_log('grok_parse_text forbidden (403) - possible insufficient credits');
        return ['error' => 'insufficient_credits', 'http_code' => 403, 'raw' => $resp];
    }
    if ($http < 200 || $http >= 300) {
        error_log('grok_parse_text HTTP ' . $http . ' body: ' . $resp);
        return false;
    }

    $decoded = json_decode($resp, true);
    $content = $decoded['choices'][0]['message']['content'] ?? null;
    if (!is_string($content) || trim($content) === '') return false;

    $maybe = trim($content);
    // Try direct JSON
    $json = json_decode($maybe, true);
    if ($json !== null) return sanitize_grok_output($json);
    // Strip code fences
    $stripped = preg_replace('/```[a-zA-Z0-9\-]*\s*(.*?)\s*```/s', '$1', $maybe);
    $json = json_decode($stripped, true);
    if ($json !== null) return sanitize_grok_output($json);
    if (preg_match('/\{.*\}/s', $maybe, $m)) {
        $json = json_decode($m[0], true);
        if ($json !== null) return sanitize_grok_output($json);
    }

    error_log('grok_parse_text parse failed: ' . substr($maybe, 0, 500));
    return false;
}

function sanitize_grok_output(array $json)
{
    // Ensure keys exist and have expected types
    $out = [
        'name' => (string)($json['name'] ?? ''),
        'email' => (string)($json['email'] ?? ''),
        'phone' => (string)($json['phone'] ?? ''),
        'headline' => (string)($json['headline'] ?? ''),
        'summary' => (string)($json['summary'] ?? ''),
        'education' => [],
        'experience' => [],
        'skills' => [],
        'projects' => [],
    ];

    if (!empty($json['education']) && is_array($json['education'])) $out['education'] = array_values($json['education']);
    if (!empty($json['experience']) && is_array($json['experience'])) $out['experience'] = array_values($json['experience']);
    if (!empty($json['skills'])) {
        if (is_string($json['skills'])) {
            $out['skills'] = array_values(array_filter(array_map('trim', preg_split('/[\,\n\r]+/', $json['skills']))));
        } elseif (is_array($json['skills'])) {
            $out['skills'] = array_values($json['skills']);
        }
    }
    if (!empty($json['projects']) && is_array($json['projects'])) $out['projects'] = array_values($json['projects']);

    return $out;
}

function grok_parse_file(string $filePath, string $filename = 'file')
{
    // Try to extract text first using existing helpers
    if (function_exists('extract_docx_text')) {
        $txt = extract_docx_text($filePath);
        if ($txt) return grok_parse_text($txt);
    }
    if (function_exists('extract_pdf_text')) {
        $txt = extract_pdf_text($filePath);
        if ($txt) return grok_parse_text($txt);
    }
    if (function_exists('grok_file_extract_text')) {
        $txt = grok_file_extract_text($filePath);
        if ($txt) return grok_parse_text($txt);
    }
    // Last resort: send raw bytes as text (may not work)
    $raw = @file_get_contents($filePath);
    if ($raw) return grok_parse_text($raw);
    return false;
}

?>