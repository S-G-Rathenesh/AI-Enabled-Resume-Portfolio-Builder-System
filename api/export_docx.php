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

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    try {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        
        // Set default styles for the document
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);
        
        $section = $phpWord->addSection();
        
        // Add HTML content with better formatting
        try {
            \PhpOffice\PhpWord\Shared\Html::addHtml($section, $html, false, false);
        } catch (\Throwable $htmlError) {
            // If HTML parsing fails, fall back to plain text extraction
            $text = strip_tags($html);
            $text = html_entity_decode($text);
            $section->addText($text, ['name' => 'Calibri', 'size' => 11]);
        }
        
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        header('Content-Description: File Transfer');
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="resume_' . $id . '.docx"');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        $writer->save('php://output');
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['success'=>false,'error'=>'DOCX generation failed: ' . $e->getMessage()]);
        exit;
    }
} else {
    http_response_code(501);
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'error'=>'DOCX export not available (install phpoffice/phpword via composer)']);
    exit;
}
