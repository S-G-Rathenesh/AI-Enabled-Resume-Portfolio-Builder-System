<?php
// Simple Groq pass-through handler
header('Content-Type: application/json');

$apiKey = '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';
$input = json_decode(file_get_contents('php://input'), true);
$userPrompt = $input['prompt'] ?? '';

if (trim($userPrompt) === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Prompt is required']);
    exit;
}

$url = 'https://api.groq.com/openai/v1/chat/completions';

$data = [
    'model' => 'llama-3.1-8b-instant',
    'messages' => [['role' => 'user', 'content' => $userPrompt]]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error || $httpCode !== 200) {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'message' => $error ?: 'Groq API error (HTTP ' . $httpCode . ')']);
    exit;
}

echo $response;
?>
