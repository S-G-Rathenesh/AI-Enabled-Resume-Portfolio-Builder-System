<?php
// api/grok.php - Groq proxy for resume rewriting
header('Content-Type: application/json; charset=utf-8');
// Basic CORS (optional for local testing)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$raw = file_get_contents('php://input');
$body = json_decode($raw, true) ?: [];
$text = trim($body['text'] ?? '');
if ($text === '') {
    http_response_code(400);
    echo json_encode(['error' => 'No text provided']);
    exit;
}

require_once __DIR__ . '/../ai/gemini_api.php';

$prompt = "Improve this resume content professionally, keep it ATS friendly and concise. Output improved text only.\n\n" . $text;

$result = callGemini($prompt, 'llama-3.1-8b-instant', 0.3, 300);

if ($result['status'] !== 'success') {
    http_response_code(502);
    echo json_encode(['error' => $result['message']]);
    exit;
}

echo json_encode(['output' => trim($result['output']), 'status' => 'success']);
exit;
