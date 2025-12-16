<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['id'])) { echo json_encode(['success'=>false,'error'=>'Invalid input']); exit; }
$id = $input['id'];
$html = $input['html'] ?? '';

// Save HTML into user folder and DB
$user_id = $_SESSION['user_id'];
$userDir = __DIR__ . '/../users/' . $user_id . '/resumes/' . $id;
if (!is_dir($userDir)) @mkdir($userDir, 0755, true);
file_put_contents($userDir . '/resume.html', $html);

try {
    // update data JSON in DB
    $stmt = $pdo->prepare('SELECT data FROM resumes WHERE resume_id = ? AND user_id = ?');
    $stmt->execute([$id, $user_id]);
    $r = $stmt->fetch();
    $data = [];
    if ($r && !empty($r['data'])) $data = json_decode($r['data'], true) ?: [];
    $data['resume_html'] = $html;
    $stmt2 = $pdo->prepare('UPDATE resumes SET data = ? WHERE resume_id = ? AND user_id = ?');
    $stmt2->execute([json_encode($data), $id, $user_id]);

    // create a simple JSON meta
    $meta = ['resume_id'=>$id,'user_id'=>$user_id,'updated'=>time(),'template'=>$data['template'] ?? null];
    file_put_contents($userDir . '/resume.json', json_encode($meta));

    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}

?>
