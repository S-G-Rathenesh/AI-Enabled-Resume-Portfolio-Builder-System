<?php
require_once __DIR__ . '/../config/db.php';
require_login();

$id = $_GET['id'] ?? null;
if (!$id) { echo json_encode(['success'=>false,'error'=>'Missing id']); exit; }

$stmt = $pdo->prepare('SELECT * FROM resumes WHERE resume_id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$r = $stmt->fetch();
if (!$r) { echo json_encode(['success'=>false,'error'=>'Not found']); exit; }

echo json_encode(['success'=>true,'resume'=>['id'=>$r['resume_id'],'title'=>$r['title'],'data'=>json_decode($r['data'], true)]]);
