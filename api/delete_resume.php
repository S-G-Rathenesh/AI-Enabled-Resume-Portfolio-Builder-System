<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$id = isset($data['id']) ? (int)$data['id'] : 0;
if (!$id) { echo json_encode(['success'=>false,'error'=>'Missing id']); exit; }

$stmt = $pdo->prepare('SELECT * FROM resumes WHERE resume_id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { echo json_encode(['success'=>false,'error'=>'Not found']); exit; }
if ($row['user_id'] != $_SESSION['user_id']) { echo json_encode(['success'=>false,'error'=>'Access denied']); exit; }

// Attempt to delete related generated files (best-effort)
$deletedFiles = 0;
$candidates = [
    __DIR__ . '/../generated_resumes',
    __DIR__ . '/../uploads',
    __DIR__ . '/../uploads/tmp',
];
foreach ($candidates as $dir) {
    if (!is_dir($dir)) continue;
    foreach (scandir($dir) as $f) {
        if ($f === '.' || $f === '..') continue;
        if (strpos($f, (string)$id) !== false) {
            $p = $dir . '/' . $f;
            if (is_file($p)) { @unlink($p); $deletedFiles++; }
        }
    }
}

$del = $pdo->prepare('DELETE FROM resumes WHERE resume_id = ?');
$del->execute([$id]);

echo json_encode(['success'=>true,'deleted_files'=>$deletedFiles]);
