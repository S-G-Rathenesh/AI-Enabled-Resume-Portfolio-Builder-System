<?php
require_once __DIR__ . '/../config/db.php';
require_login();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { echo json_encode(['success'=>false,'error'=>'Invalid input']); exit; }

$id = $input['id'] ?? null;
if (!$id) { echo json_encode(['success'=>false,'error'=>'Missing id']); exit; }

$title = trim($input['title'] ?? 'Untitled');
$data = $input['data'] ?? [];

try {
    $stmt = $pdo->prepare('UPDATE resumes SET title = ?, data = ? WHERE resume_id = ? AND user_id = ?');
    $stmt->execute([$title, json_encode($data), $id, $_SESSION['user_id']]);
    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
