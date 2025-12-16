<?php
// ai_improve.php - Groq-based text improvements
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../ai/gemini_api.php';

// Actions expected from frontend (see editor.php improveText):
//  - bio           → improve summary
//  - professional  → make text professional
//  - ats           → optimize for ATS
//  - (fallback) default improve

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$text = trim($data['text'] ?? '');
$action = strtolower(trim($data['action'] ?? 'improve'));

if ($text === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'No text provided']);
    exit;
}

$prompt = buildPrompt($action, $text);
$result = callGemini($prompt, 'llama-3.1-8b-instant', 0.3, 600);

if ($result['status'] !== 'success') {
    http_response_code(502);
    echo json_encode(['status' => 'error', 'message' => $result['message']]);
    exit;
}

$output = trim($result['output']);
echo json_encode([
    'status' => 'success',
    'success' => true,
    'improved_text' => $output,
    'response' => $output
]);
exit;

function buildPrompt(string $action, string $text): string {
    switch ($action) {
        case 'bio':
        case 'summary':
            return "Improve this professional summary for a portfolio/resume. Be concise, impactful, and clear. Return improved text only.\n\n" . $text;
        case 'professional':
            return "Rewrite this text to be more professional, polished, and business-appropriate. Return improved text only.\n\n" . $text;
        case 'ats':
            return "Optimize this text for ATS scanning. Use clear, keyword-rich phrasing, short bullets or sentences, avoid fancy symbols. Return improved text only.\n\n" . $text;
        default:
            return "Improve the writing quality while keeping meaning. Return improved text only.\n\n" . $text;
    }
}
?>
