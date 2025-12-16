<?php
/**
 * AI Text Improvement - Gemini API
 * Replaces Groq API with Google Gemini
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../ai/gemini_api.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['text']) || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing text or action']);
    exit;
}

$text = trim($input['text']);
$action = $input['action'];

if (empty($text)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Text cannot be empty']);
    exit;
}

$prompts = [
    'improve' => "Improve this professional summary. Make it more impactful and concise while keeping the same meaning. Return ONLY the improved text:\n\n{$text}",
    'professional' => "Rewrite this text to sound more professional and polished. Use business-appropriate language. Return ONLY the rewritten text:\n\n{$text}",
    'ats' => "Optimize this text for ATS (Applicant Tracking Systems). Use industry keywords and clear formatting. Return ONLY the optimized text:\n\n{$text}",
    'shorten' => "Shorten this text while keeping the key information. Make it concise and impactful. Return ONLY the shortened text:\n\n{$text}"
];

if (!isset($prompts[$action])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
    exit;
}

try {
    $result = callGemini($prompts[$action], 'llama-3.1-8b-instant', 0.3, 500);

    if ($result['status'] !== 'success') {
        throw new Exception($result['message']);
    }

    $suggestion = trim($result['output']);
    
    echo json_encode([
        'success' => true,
        'suggestion' => $suggestion,
        'original' => $text
    ]);

} catch (Exception $e) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'error' => 'Gemini API not available, try again later: ' . $e->getMessage()
    ]);
}
