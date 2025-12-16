<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$resume_id = isset($data['resume_id']) ? (int)$data['resume_id'] : 0;
if (!$resume_id) { echo json_encode(['success'=>false,'error'=>'Missing resume_id']); exit; }

try{
  $stmt = $pdo->prepare('SELECT resume_id, user_id FROM resumes WHERE resume_id = ? LIMIT 1');
  $stmt->execute([$resume_id]);
  $row = $stmt->fetch();
  if (!$row || $row['user_id'] != $_SESSION['user_id']) { echo json_encode(['success'=>false,'error'=>'Not found or unauthorized']); exit; }

  $del = $pdo->prepare('DELETE FROM resumes WHERE resume_id = ? AND user_id = ?');
  $del->execute([$resume_id, $_SESSION['user_id']]);
  echo json_encode(['success'=>true]);
} catch (Throwable $e) { error_log('delete resume error: '.$e->getMessage()); echo json_encode(['success'=>false,'error'=>'Server error']); }
