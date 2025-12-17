<?php
// resume/grok_client.php
// Helper to call Grok to extract structured resume JSON from plain text.
function grok_extract_structured_resume($text)
{
    if (trim($text) === '') return false;
    $config = @include __DIR__ . '/../config/openai.php';
    $apiKey = getenv('GROQ_API_KEY') ?: ($_ENV['GROQ_API_KEY'] ?? null);
    if (!$apiKey && isset($config['api_key'])) {
        $apiKey = $config['api_key'];
    }
    if (empty($apiKey)) return false;

    $config = @include __DIR__ . '/../config/openai.php';
    $apiUrl = $config['api_url'] ?? 'https://api.groq.com/openai/v1/chat/completions';
    $model = $config['model'] ?? 'llama-3.1-70b-versatile';
    $system = 'Extract resume fields and return ONLY JSON with: name, title, summary, skills (array), education (array), experience (array), projects (array), contact.';
    $user = $text;

    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user]
        ]
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $resp = curl_exec($ch);
    if ($resp === false) {
        $err = curl_error($ch);
        curl_close($ch);
        error_log('grok_extract_structured_resume curl error: ' . $err);
        // log debug
        $dbg = __DIR__ . '/../logs/grok_debug.log';
        @file_put_contents($dbg, date('[Y-m-d H:i:s] ') . "CURL ERROR: " . $err . PHP_EOL, FILE_APPEND | LOCK_EX);
        return false;
    }
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Save raw response for debugging
    $dbg = __DIR__ . '/../logs/grok_debug.log';
    @file_put_contents($dbg, date('[Y-m-d H:i:s] ') . "HTTP {$httpCode} RESPONSE:\n" . $resp . PHP_EOL . PHP_EOL, FILE_APPEND | LOCK_EX);

    if (in_array($httpCode, [401,403,429,500])) {
        error_log('grok_extract_structured_resume HTTP ' . $httpCode . ' body: ' . $resp);
        @file_put_contents($dbg, date('[Y-m-d H:i:s] ') . "HTTP ERROR {$httpCode}: " . $resp . PHP_EOL, FILE_APPEND | LOCK_EX);
        if ($httpCode === 401) {
            // indicate invalid API key explicitly
            return ['error' => 'invalid_api_key', 'http_code' => 401, 'raw' => $resp];
        }
        if ($httpCode === 403) {
            // account may be out of credits or forbidden
            return ['error' => 'insufficient_credits', 'http_code' => 403, 'raw' => $resp];
        }
        return false;
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('grok_extract_structured_resume HTTP ' . $httpCode . ' body: ' . $resp);
        return false;
    }

    $decoded = json_decode($resp, true);
    $content = $decoded['choices'][0]['message']['content'] ?? null;
    if (!is_string($content) || trim($content) === '') {
        @file_put_contents($dbg, date('[Y-m-d H:i:s] ') . "Empty content field in response." . PHP_EOL, FILE_APPEND | LOCK_EX);
        return false;
    }

    $maybe = trim($content);
    // Try decode directly
    $json = json_decode($maybe, true);
    if ($json !== null) return $json;

    // Retry: remove markdown fences (```json ... ``` or ``` ... ```)
    $stripped = preg_replace('/```[a-zA-Z0-9\-]*\s*(.*?)\s*```/s', '$1', $maybe);
    $stripped = trim($stripped);
    $json = json_decode($stripped, true);
    if ($json !== null) return $json;

    // Retry: try to extract first JSON object
    if (preg_match('/\{.*\}/s', $maybe, $m)) {
        $json = json_decode($m[0], true);
        if ($json !== null) return $json;
    }

    // Log parse issue
    @file_put_contents($dbg, date('[Y-m-d H:i:s] ') . "JSON parse failed for content:\n" . $content . PHP_EOL . PHP_EOL, FILE_APPEND | LOCK_EX);
    return false;
}

// Clean and rewrite resume fields using Grok: input is associative array of fields
// Returns cleaned associative array on success, false on failure, or ['error'=>...] on API error
function grok_clean_resume_fields(array $fields)
{
    $config = @include __DIR__ . '/../config/openai.php';
    $apiKey = getenv('GROQ_API_KEY') ?: ($_ENV['GROQ_API_KEY'] ?? null);
    if (!$apiKey && isset($config['api_key'])) {
        $apiKey = $config['api_key'];
    }
    if (empty($apiKey)) return false;
    $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';
    $model = 'llama-3.1-70b-versatile';

    $system = 'You are a professional resume editor. Receive a JSON object with resume fields and rewrite each field professionally and concisely suitable for a modern CV. Return only a JSON object with the same keys and cleaned string or arrays as values. Do not add extra commentary.';
    $user = "Rewrite the following resume fields professionally as JSON:\n" . json_encode($fields, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user]
        ]
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $resp = curl_exec($ch);
    if ($resp === false) {
        $err = curl_error($ch);
        curl_close($ch);
        error_log('grok_clean_resume_fields curl error: ' . $err);
        return false;
    }
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $dbg = __DIR__ . '/../logs/grok_debug.log';
    @file_put_contents($dbg, date('[Y-m-d H:i:s] ') . "CLEAN HTTP {$httpCode} RESPONSE:\n" . $resp . PHP_EOL . PHP_EOL, FILE_APPEND | LOCK_EX);

    if ($httpCode === 401) {
        return ['error' => 'invalid_api_key', 'http_code' => 401, 'raw' => $resp];
    }
    if ($httpCode === 403) {
        return ['error' => 'insufficient_credits', 'http_code' => 403, 'raw' => $resp];
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('grok_clean_resume_fields HTTP ' . $httpCode . ' body: ' . $resp);
        return false;
    }

    $decoded = json_decode($resp, true);
    $content = $decoded['choices'][0]['message']['content'] ?? null;
    if (!is_string($content) || trim($content) === '') {
        return false;
    }

    $maybe = trim($content);
    // Try direct JSON decode
    $json = json_decode($maybe, true);
    if ($json !== null) return $json;

    // Strip fences and retry
    $stripped = preg_replace('/```[a-zA-Z0-9\-]*\s*(.*?)\s*```/s', '$1', $maybe);
    $json = json_decode($stripped, true);
    if ($json !== null) return $json;

    // Try to extract first JSON object
    if (preg_match('/\{.*\}/s', $maybe, $m)) {
        $json = json_decode($m[0], true);
        if ($json !== null) return $json;
    }

    @file_put_contents($dbg, date('[Y-m-d H:i:s] ') . "CLEAN JSON parse failed for content:\n" . $content . PHP_EOL . PHP_EOL, FILE_APPEND | LOCK_EX);
    return false;
}
