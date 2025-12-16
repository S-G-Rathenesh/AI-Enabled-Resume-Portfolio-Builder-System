<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { http_response_code(400); echo 'Missing id'; exit; }

$stmt = $pdo->prepare('SELECT resume_id, user_id, resume_html FROM resumes WHERE resume_id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row || $row['user_id'] != $_SESSION['user_id']) { http_response_code(403); echo 'Access denied'; exit; }

$html = $row['resume_html'];
if (!$html || trim($html) === '') {
    // If no HTML saved, try to provide a helpful error message
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'error'=>'Resume content is empty. Please edit and save your resume first.']);
    exit;
}

// Try to use Dompdf if available via composer autoload
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    try {
        // Wrap HTML with basic CSS for better PDF formatting
        $styled_html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: Arial, sans-serif; font-size: 11pt; line-height: 1.5; color: #333; }
                h1, h2, h3, h4, h5, h6 { margin: 12pt 0 6pt 0; font-weight: bold; }
                h1 { font-size: 16pt; }
                h2 { font-size: 14pt; }
                h3 { font-size: 12pt; }
                p { margin-bottom: 8pt; }
                div, section, article { margin-bottom: 8pt; }
                strong, b { font-weight: bold; }
                em, i { font-style: italic; }
                ul, ol { margin-left: 20pt; margin-bottom: 8pt; }
                li { margin-bottom: 4pt; }
                .section-block { page-break-inside: avoid; margin-bottom: 12pt; }
            </style>
        </head>
        <body>
            ' . $html . '
        </body>
        </html>';
        
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($styled_html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $pdf = $dompdf->output();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="resume_' . $id . '.pdf"');
        echo $pdf;
        exit;
    } catch (Throwable $e) {
        http_response_code(500); 
        header('Content-Type: application/json');
        echo json_encode(['success'=>false,'error'=>'PDF generation failed: ' . $e->getMessage()]);
        exit;
    }
} else {
    http_response_code(501); 
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'error'=>'PDF export not available (install dompdf via composer)']);
    exit;
}
