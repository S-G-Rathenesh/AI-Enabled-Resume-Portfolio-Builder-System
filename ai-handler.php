<?php
// DEPRECATED - Use backend/ai_groq.php and backend/extract_resume.php instead
// This file redirects to new backend endpoints
header('Content-Type: application/json; charset=utf-8');
http_response_code(410);
echo json_encode(['error' => 'This endpoint is deprecated. Use /backend/ai_groq.php for text improvement or /backend/extract_resume.php for resume parsing']);
exit;

// Special handling for portfolio extraction task
if ($task === 'portfolio_extract') {
    $extractedText = '';
    $fileType = 'unknown';

    // Step 1: Try to decode base64 if it's a data URL
    $decoded = null;
    if (strlen($text) > 100 && strpos($text, 'data:') === 0) {
        // Extract MIME type and base64 data
        $pattern = '/^data:([^;]+);base64,(.+)$/';
        if (preg_match($pattern, $text, $matches)) {
            $mimeType = $matches[1];
            $base64Data = $matches[2];
            $decoded = base64_decode($base64Data, true);
            
            // Determine file type from MIME
            if (strpos($mimeType, 'pdf') !== false || strpos($mimeType, 'application/pdf') !== false) {
                $fileType = 'pdf';
            } elseif (strpos($mimeType, 'wordprocessing') !== false || strpos($mimeType, 'word') !== false || strpos($mimeType, 'application/vnd') !== false) {
                $fileType = 'docx';
            }
            
            error_log("Resume upload detected: MIME=$mimeType, FileType=$fileType, Size=" . strlen($decoded));
        }
    }

    // Step 2: Extract text from decoded file
    if ($decoded !== null && strlen($decoded) > 0) {
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'resume_' . uniqid() . '_' . ($fileType ?: 'file');
        file_put_contents($tmpFile, $decoded);

        // Try extraction based on detected type
        if ($fileType === 'docx') {
            $extractedText = extract_docx_text($tmpFile) ?: '';
            error_log("DOCX extraction result: " . strlen($extractedText) . " chars");
        } elseif ($fileType === 'pdf') {
            $extractedText = extract_pdf_text($tmpFile) ?: '';
            error_log("PDF extraction result: " . strlen($extractedText) . " chars");
        } else {
            // Try both
            $extractedText = extract_docx_text($tmpFile) ?: '';
            if (empty($extractedText)) {
                $extractedText = extract_pdf_text($tmpFile) ?: '';
            }
        }
        
        @unlink($tmpFile);
    }

    // Step 3: Use Grok API to parse extracted text if available
    $config = include __DIR__ . '/config/openai.php';
    $apiKey = trim($config['api_key'] ?? '');
    $parsedData = null;

    if (!empty($apiKey) && !empty($extractedText) && strlen($extractedText) > 10) {
        error_log("Attempting Grok extraction from text: " . substr($extractedText, 0, 100) . "...");
        
        $extractionPrompt = "Extract resume data and return ONLY valid JSON with these keys: name, title, email, phone, summary, skills (comma-separated string), experience, education. If a field is missing, use empty string. Resume:\n\n" . $extractedText;

        $url = 'https://api.x.ai/v1/chat/completions';
        $data = [
            'model' => 'grok-beta',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a resume parser. Return ONLY valid JSON. If you cannot parse, return: {"name":"","title":"","email":"","phone":"","summary":"","skills":"","experience":"","education":""}'],
                ['role' => 'user', 'content' => $extractionPrompt]
            ],
            'temperature' => 0.1
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        error_log("Grok API response: HTTP=$httpCode");

        if ($response && $httpCode >= 200 && $httpCode < 300) {
            $responseDecoded = json_decode($response, true);
            $content = $responseDecoded['choices'][0]['message']['content'] ?? '';

            if (!empty($content)) {
                error_log("Grok response content (first 200 chars): " . substr($content, 0, 200));
                
                // Try to extract JSON from response
                $jsonStart = strpos($content, '{');
                $jsonEnd = strrpos($content, '}');
                if ($jsonStart !== false && $jsonEnd !== false && $jsonEnd > $jsonStart) {
                    $jsonStr = substr($content, $jsonStart, $jsonEnd - $jsonStart + 1);
                    $parsedData = json_decode($jsonStr, true);
                    
                    if (json_last_error() === JSON_ERROR_NONE && is_array($parsedData) && !empty($parsedData)) {
                        error_log("Successfully parsed JSON from Grok response");
                        // Return success
                        echo json_encode([
                            'choices' => [
                                [
                                    'message' => [
                                        'content' => json_encode($parsedData)
                                    ]
                                ]
                            ]
                        ]);
                        exit;
                    }
                }
            }
        } else {
            error_log("Grok API error: HTTP=$httpCode, Error=$curlError, Response=" . substr($response, 0, 200));
        }
    }

    // Step 4: Fallback - extract basic info from text manually
    $fallback = [
        'name' => '',
        'title' => '',
        'email' => '',
        'phone' => '',
        'summary' => '',
        'skills' => '',
        'experience' => '',
        'education' => ''
    ];

    if (!empty($extractedText)) {
        $lines = array_filter(array_map('trim', explode("\n", $extractedText)), 'strlen');
        
        // Try to extract first line as name
        if (!empty($lines[0]) && strlen($lines[0]) < 100) {
            $firstLine = trim($lines[0]);
            // Check if it looks like a name (not an email)
            if (strpos($firstLine, '@') === false && strpos($firstLine, 'http') === false) {
                $fallback['name'] = $firstLine;
            }
        }

        // Try to find email
        foreach ($lines as $line) {
            if (preg_match('/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/', $line, $matches)) {
                $fallback['email'] = $matches[1];
                break;
            }
        }

        // Try to find phone
        foreach ($lines as $line) {
            if (preg_match('/(\+?[\d\s\-\(\)]{10,})/', $line, $matches)) {
                $fallback['phone'] = trim($matches[1]);
                break;
            }
        }

        // Join some text as summary (first non-empty lines after name)
        $summaryLines = array_slice($lines, 1, 3);
        if (!empty($summaryLines)) {
            $fallback['summary'] = implode(' ', $summaryLines);
        }
    }

    error_log("Returning fallback data: " . json_encode($fallback));

    // Return fallback with extracted data
    echo json_encode([
        'choices' => [
            [
                'message' => [
                    'content' => json_encode($fallback)
                ]
            ]
        ]
    ]);
    exit;
}

// General task handling with Grok
$config = include __DIR__ . '/config/openai.php';
$apiKey = trim($config['api_key'] ?? '');

if (empty($apiKey)) {
    http_response_code(503);
    echo json_encode(['error' => 'AI service not configured']);
    exit;
}

$prompt = '';
if ($task === 'improve') {
    $prompt = "Improve this professional resume text and rewrite it clearly and concisely:\n{$text}";
} else {
    $prompt = $text;
}

$url = 'https://api.x.ai/v1/chat/completions';
$data = [
    'model' => 'grok-beta',
    'messages' => [
        ['role' => 'system', 'content' => 'You are a professional resume optimization AI assistant.'],
        ['role' => 'user', 'content' => $prompt]
    ],
    'temperature' => 0.7
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $apiKey,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    http_response_code(502);
    echo json_encode(['error' => 'AI server unreachable', 'details' => curl_error($ch)]);
    curl_close($ch);
    exit;
}

curl_close($ch);

if (!$response) {
    http_response_code(502);
    echo json_encode(['error' => 'Empty AI response']);
    exit;
}

if ($httpCode < 200 || $httpCode >= 300) {
    http_response_code($httpCode);
    echo $response;
    exit;
}

echo $response;
exit;
?>