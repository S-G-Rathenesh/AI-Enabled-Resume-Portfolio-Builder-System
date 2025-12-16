<?php
require_once __DIR__ . '/../../config/db.php';
require_login();

$id = $_GET['id'] ?? null;
if (!$id) { http_response_code(400); echo 'Missing id'; exit; }

$metaPath = __DIR__ . '/../../uploads/resume_' . $id . '_meta.json';
if (is_file($metaPath)) {
    $meta = json_decode(file_get_contents($metaPath), true);
    if (!empty($meta['template_file'])) {
        $file = __DIR__ . '/../../' . $meta['template_file'];
        if (is_file($file)) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="resume_' . $id . '.docx"');
            readfile($file);
            exit;
        }
    }
}

// Fallback: if a modified DOCX was stored in uploads/resume_<id>.docx
$fallback = __DIR__ . '/../../uploads/resume_' . $id . '.docx';
if (is_file($fallback)) {
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="resume_' . $id . '.docx"');
    readfile($fallback);
    exit;
}

http_response_code(404);
echo 'DOCX not available';
exit;

?>
