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
$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Invalid payload']);
    exit;
}

// Accept both 'id' and 'resume_id' parameter names for compatibility
$resume_id = (int)($data['resume_id'] ?? $data['id'] ?? 0);
if (!$resume_id) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Missing resume_id or id']);
    exit;
}

// Load resume and verify owner
try {
    $stmt = $pdo->prepare('SELECT resume_id, user_id FROM resumes WHERE resume_id = ? LIMIT 1');
    $stmt->execute([$resume_id]);
    $row = $stmt->fetch();
    if (!$row || $row['user_id'] != $_SESSION['user_id']) {
        http_response_code(403);
        echo json_encode(['success'=>false,'error'=>'Access denied']);
        exit;
    }

    $html = $data['html'] ?? '';
    $fields = $data['fields'] ?? null;

    // Update resume_html and, optionally, store fields as JSON in a `resume_meta` column if exists.
    $updateStmt = $pdo->prepare('UPDATE resumes SET resume_html = ? WHERE resume_id = ?');
    $updateStmt->execute([$html, $resume_id]);

    echo json_encode(['success'=>true]);
    exit;
} catch (Throwable $e) {
    error_log('save_resume error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'Server error']);
    exit;
}
