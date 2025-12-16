<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: $_POST;
$template = $data['template'] ?? null;
$title = $data['title'] ?? ($data['fields']['name'] ?? 'Untitled');
$html = $data['html'] ?? ($data['fields_html'] ?? '');

try {
    $stmt = $pdo->prepare('INSERT INTO resumes (user_id, template, resume_html, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$_SESSION['user_id'], $template, $html]);
    $newId = $pdo->lastInsertId();
    echo json_encode(['success'=>true,'id'=>$newId]);
    exit;
} catch (Throwable $e) {
    error_log('create_resume error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Server error']);
    exit;
}
