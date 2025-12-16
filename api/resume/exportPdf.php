<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../resume/utils/pdf_export.php';
require_login();

$id = $_GET['id'] ?? null;
if (!$id) { http_response_code(400); echo 'Missing id'; exit; }

$stmt = $pdo->prepare('SELECT data, resume_html FROM resumes WHERE resume_id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$r = $stmt->fetch();
if (!$r) { http_response_code(404); echo 'Not found'; exit; }

$data = json_decode($r['data'] ?? '{}', true);
$html = $data['resume_html'] ?? ($r['resume_html'] ?? '');
if (!$html) { http_response_code(400); echo 'No HTML to convert'; exit; }

$tmp = sys_get_temp_dir() . '/resume_' . $id . '_' . time() . '.pdf';
if (!html_to_pdf($html, $tmp)) { http_response_code(500); echo 'PDF conversion failed'; exit; }

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="resume_' . $id . '.pdf"');
readfile($tmp);
@unlink($tmp);
exit;

?>
