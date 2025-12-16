<?php
/**
 * AI Suggestion API - GROK Integration
 * Receives JSON: { text: string, mode?: string }
 * Returns JSON: { suggestion: string } or { error: string }
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data) || !isset($data['text'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing text field']);
    exit;
}

$text = trim($data['text']);
$mode = $data['mode'] ?? 'improve';

if (empty($text)) {
    http_response_code(400);
    echo json_encode(['error' => 'Text cannot be empty']);
    exit;
}

$cfg = include __DIR__ . '/../config/groq.php';
$apiKey = getenv('GROQ_API_KEY') ?: ($cfg['api_key'] ?? '');

// Define system prompts based on mode
$prompts = [
    'improve' => 'Rewrite this resume text to be more professional and impactful. Keep it concise. Return only the rewritten text:',
    'ats' => 'Optimize this text for ATS (Applicant Tracking System). Use common keywords. Return only the optimized text:',
    'expand' => 'Expand this resume content with more relevant details. Return only the expanded text:',
    'shorten' => 'Shorten this text to be more concise. Return only the shortened text:',
    'professional' => 'Make this text more professional and formal. Return only the improved text:'
];

$system_message = $prompts[$mode] ?? $prompts['improve'];

try {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'https://api.x.ai/v1/chat/completions',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'model' => 'grok-beta',
            'messages' => [
                ['role' => 'system', 'content' => $system_message],
                ['role' => 'user', 'content' => $text]
            ],
            'temperature' => 0.7
        ]),
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($http_code !== 200) {
        http_response_code(503);
        echo json_encode(['error' => 'AI service unavailable']);
        exit;
    }

    $result = json_decode($response, true);

    if (!isset($result['choices'][0]['message']['content'])) {
        http_response_code(500);
        echo json_encode(['error' => 'Invalid AI response']);
        exit;
    }

    $suggestion = trim($result['choices'][0]['message']['content']);

    echo json_encode([
        'success' => true,
        'suggestion' => $suggestion,
        'mode' => $mode
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
exit;
