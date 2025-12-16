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

// Use PhpWord if available
if (!class_exists('\PhpOffice\PhpWord\PhpWord')) {
    echo 'PHPWord not installed. Run: composer require phpoffice/phpword'; exit;
}

try {
    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    $section = $phpWord->addSection();
    // Basic approach: write HTML into Word using HTML parser
    \PhpOffice\PhpWord\Shared\Html::addHtml($section, $html, false, false);

    $tmp = sys_get_temp_dir() . '/resume_' . $id . '_' . time() . '.docx';
    $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save($tmp);

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="resume_' . $id . '.docx"');
    readfile($tmp);
    @unlink($tmp);
    exit;
} catch (Throwable $e) {
    http_response_code(500); echo 'DOCX export failed: ' . $e->getMessage(); exit;
}

?>
