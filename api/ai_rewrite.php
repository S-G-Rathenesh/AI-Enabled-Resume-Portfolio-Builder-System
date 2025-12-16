<?php
// ===============================
// AI rewrite proxy using GROQ AI
// ===============================
// Accepts POST JSON: { "text": "...", "mode": "improve|professional|ats" } or { "instruction": "...", "text":"..." }
header('Content-Type: application/json; charset=utf-8');

// Basic allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true) ?: [];
$text = trim($data['text'] ?? $data['input'] ?? '');
$instruction = strtolower($data['mode'] ?? $data['instruction'] ?? '');

if ($text === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No text provided']);
    exit;
}

// Map instruction/mode to a concise system prompt
switch ($instruction) {
    case 'improve': case 'improve summary':
        $system = 'You are a professional resume and portfolio rewriting AI.';
        $prompt = "Rewrite this professionally for a resume:\n\n" . $text;
        break;
    case 'professional': case 'make professional':
        $system = 'You are a professional resume and portfolio rewriting AI.';
        $prompt = "Make this sound highly professional:\n\n" . $text;
        break;
    case 'ats': case 'rewrite for ats':
        $system = 'You are a professional resume and portfolio rewriting AI.';
        $prompt = "Rewrite this for ATS ranking optimization:\n\n" . $text;
        break;
    default:
        $system = 'You are a professional resume and portfolio rewriting AI.';
        $prompt = "Rewrite this professionally for a resume:\n\n" . $text;
        break;
}

// ===============================
// GROQ AI API CONFIGURATION
// ===============================
$cfg = include __DIR__ . '/../config/groq.php';
$apiKey = getenv('GROQ_API_KEY') ?: ($cfg['api_key'] ?? '');
$apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

$payload = [
    'model' => 'llama-3.1-70b-versatile',  // 🔹 GROQ fastest model
    'messages' => [
        ['role' => 'system', 'content' => $system],
        ['role' => 'user', 'content' => $prompt]
    ],
    'temperature' => 0.6
];

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey,
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_TIMEOUT, 20);

$resp = curl_exec($ch);
$err = curl_error($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($resp === false || $err) {
    http_response_code(502);
    echo json_encode(['success' => false, 'error' => 'AI request failed: ' . $err]);
    exit;
}

$decoded = json_decode($resp, true);
// Try to extract text from common response shapes
$suggestion = null;
if (is_array($decoded)) {
    if (!empty($decoded['choices'][0]['message']['content'])) {
        $suggestion = $decoded['choices'][0]['message']['content'];
    } elseif (!empty($decoded['choices'][0]['text'])) {
        $suggestion = $decoded['choices'][0]['text'];
    }
}

if ($suggestion === null) {
    // fallback: return raw body for debugging without exposing secret
    http_response_code(502);
    echo json_encode(['success' => false, 'error' => 'Unexpected AI response', 'raw' => $decoded]);
    exit;
}

// Trim and return
$suggestion = trim($suggestion);
echo json_encode(['success' => true, 'suggestion' => $suggestion]);
exit;

