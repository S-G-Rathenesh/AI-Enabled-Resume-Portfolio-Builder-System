<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing resume ID']);
    exit;
}

$stmt = $pdo->prepare('SELECT resume_id, user_id, resume_html FROM resumes WHERE resume_id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row || $row['user_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

$html = $row['resume_html'];
if (!$html || trim($html) === '') {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Resume content is empty. Please save your resume first.']);
    exit;
}

if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'PDF library not installed. Run: composer require dompdf/dompdf']);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

try {
    $styled_html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.6; color: #333; padding: 20px; }
        h1 { font-size: 18pt; margin-bottom: 8pt; color: #1a1a1a; font-weight: bold; }
        h2 { font-size: 14pt; margin: 12pt 0 6pt 0; color: #2c2c2c; font-weight: bold; border-bottom: 1px solid #ccc; padding-bottom: 3pt; }
        h3 { font-size: 12pt; margin: 10pt 0 4pt 0; font-weight: bold; }
        h4 { font-size: 11pt; margin: 8pt 0 4pt 0; font-weight: bold; }
        p { margin-bottom: 6pt; }
        div, section { margin-bottom: 8pt; }
        strong, b { font-weight: bold; }
        em, i { font-style: italic; }
        ul, ol { margin-left: 18pt; margin-bottom: 6pt; }
        li { margin-bottom: 3pt; }
        .section-block { page-break-inside: avoid; margin-bottom: 14pt; }
        a { color: #0066cc; text-decoration: none; }
    </style>
</head>
<body>' . $html . '</body>
</html>';

    $options = new \Dompdf\Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', false);
    
    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->loadHtml($styled_html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    
    $filename = 'resume_' . $id . '_' . date('Ymd') . '.pdf';
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, must-revalidate');
    header('Pragma: public');
    header('Expires: 0');
    
    echo $dompdf->output();
    exit;
    
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'PDF generation failed: ' . $e->getMessage()]);
    exit;
}
