<?php
// api/grok_ai.php
// Simple Grok proxy: accepts JSON { mode: "improve|professional|ats|expand|shorten|friendly|formal|confident", text: "..." }
// CORS - allow local frontend to call this proxy. Adjust for production as needed.
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Handle OPTIONS preflight quickly
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    // respond OK for preflight
    http_response_code(200);
    echo json_encode(['success' => true, 'msg' => 'CORS preflight']);
    exit;
}
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success'=>false,'error'=>'Unauthorized']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Method not allowed']);
    exit;
}
$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];
$mode = strtolower(trim($data['mode'] ?? 'improve'));
$text = trim($data['text'] ?? '');
if ($text === '') {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'No text provided']);
    exit;
}
function sendToGrok($userContent) {
    $cfg = include __DIR__ . '/../config/openai.php';
    $apiKey = trim($cfg['api_key'] ?? '');
    $endpoint = $cfg['api_url'] ?? 'https://api.groq.com/openai/v1/chat/completions';
    $model = $cfg['model'] ?? 'llama-3.1-70b-versatile';
    // Build payload using configured model
    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => 'You are a resume optimization AI. Return the rewritten text only, do not add labels or commentary.'],
            ['role' => 'user', 'content' => $userContent]
        ],
        'temperature' => 0.2,
        'max_tokens' => 600
    ];

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 25);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($resp === false || $err) {
        return ['ok'=>false,'error'=>$err ?: 'cURL error'];
    }
    $j = json_decode($resp, true);
    if (!is_array($j)) return ['ok'=>false,'error'=>'Invalid response','raw'=>$resp];

    // Check for API-level errors in response body
    if (isset($j['error']) || isset($j['errors'])) {
        return ['ok'=>false,'error'=>'api_error','raw'=>$j];
    }

    $suggestion = null;
    if (!empty($j['choices'][0]['message']['content'])) $suggestion = $j['choices'][0]['message']['content'];
    elseif (!empty($j['choices'][0]['text'])) $suggestion = $j['choices'][0]['text'];
    if ($suggestion === null) return ['ok'=>false,'error'=>'No suggestion in response','raw'=>$j];
    // clean up any leading/trailing whitespace and remove "AI:" style prefixes
    $clean = trim($suggestion);
    $clean = preg_replace('/^\s*(AI[:\-\s]*)/i', '', $clean);
    return ['ok'=>true,'text'=>$clean];
}

// Build user prompt based on mode
switch ($mode) {
    case 'ats':
        $prompt = "Rewrite this for ATS optimization: $text";
        break;
    case 'professional':
        $prompt = "Rewrite this for professional tone: $text";
        break;
    case 'expand':
        $prompt = "Expand details and add measurable impact where appropriate: $text";
        break;
    case 'shorten':
        $prompt = "Shorten and make concise without losing meaning: $text";
        break;
    case 'friendly':
        $prompt = "Rewrite with a friendly tone: $text";
        break;
    case 'formal':
        $prompt = "Rewrite with a formal tone: $text";
        break;
    case 'confident':
        $prompt = "Rewrite with a confident tone: $text";
        break;
    case 'improve':
    default:
        $prompt = "Improve this text: $text";
        break;
}

// Call Grok and map HTTP-level errors
$res = sendToGrok($prompt);
if (!$res['ok']) {
    // Distinguish common cases: inspect raw body for http codes/messages
    $raw = $res['raw'] ?? null;
    // If API indicated permission/credits problem, return 403 with friendly code
    if (is_array($raw) && isset($raw['code']) && stripos($raw['code'], 'permission') !== false) {
        http_response_code(403);
        echo json_encode(['success'=>false,'error'=>'insufficient_credits','raw'=>$raw]);
        exit;
    }
    // Fallback: return 502 with raw diagnostics
    http_response_code(502);
    echo json_encode(['success'=>false,'error'=>$res['error'] ?? 'AI error','raw'=>$raw]);
    exit;
}

echo json_encode(['success'=>true,'suggestion'=>$res['text']]);
exit;
