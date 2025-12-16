<?php
require_once __DIR__ . '/../../config/db.php';
require_login();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['id'])) { echo json_encode(['success'=>false,'error'=>'Invalid input']); exit; }
$id = $input['id'];
$html = $input['html'] ?? '';

try {
    // Save edited HTML into data JSON for resume
    $stmt = $pdo->prepare('SELECT data FROM resumes WHERE resume_id = ? AND user_id = ?');
    $stmt->execute([$id, $_SESSION['user_id']]);
    $r = $stmt->fetch();
    $data = [];
    if ($r && !empty($r['data'])) $data = json_decode($r['data'], true) ?: [];
    $data['resume_html'] = $html;
    $stmt2 = $pdo->prepare('UPDATE resumes SET data = ? WHERE resume_id = ? AND user_id = ?');
    $stmt2->execute([json_encode($data), $id, $_SESSION['user_id']]);
    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}

?>
