<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

$id = $_GET['id'] ?? null;
if (!$id) { http_response_code(400); echo 'Missing id'; exit; }

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT data FROM resumes WHERE resume_id = ? AND user_id = ?');
$stmt->execute([$id, $user_id]);
$r = $stmt->fetch();
if (!$r) { http_response_code(404); echo 'Not found'; exit; }

$data = json_decode($r['data'] ?? '{}', true) ?: [];
$html = $data['resume_html'] ?? '';
if (!$html) { http_response_code(400); echo 'No HTML to convert'; exit; }

// Use Dompdf if available
if (!class_exists('\Dompdf\Dompdf')) {
    echo 'Dompdf not installed. Run: composer require dompdf/dompdf'; exit;
}

// create temp pdf
$tmp = sys_get_temp_dir() . '/resume_' . $id . '_' . time() . '.pdf';
try {
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    file_put_contents($tmp, $dompdf->output());
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="resume_' . $id . '.pdf"');
    readfile($tmp);
    @unlink($tmp);
    exit;
} catch (Throwable $e) {
    http_response_code(500); echo 'PDF export failed: ' . $e->getMessage(); exit;
}

?>
