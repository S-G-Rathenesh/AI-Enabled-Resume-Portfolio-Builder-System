<?php
/**
 * Word Export API - Simple HTML to DOCX conversion
 * Receives POST: html (form data)
 * Returns: DOCX file download
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="resume_' . time() . '.docx"');

$html = $_POST['html'] ?? '<h1>Resume</h1><p>No content</p>';

// Try PhpWord if available
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    
    try {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();
        
        // Simple HTML to Word conversion
        // Strip HTML tags and format as plain text
        $text = strip_tags($html);
        $text = html_entity_decode($text);
        
        $section->addText($text, [
            'name' => 'Calibri',
            'size' => 11,
            'color' => '000000'
        ]);
        
        $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        $objWriter->save('php://output');
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        die('DOCX generation failed: ' . $e->getMessage());
    }
}

// Fallback: Create simple DOCX-like XML
// This is a minimal approach - for better results, install phpoffice/phpword via composer
try {
    $text = strip_tags($html);
    $text = html_entity_decode($text);
    
    // Basic HTML that Word can interpret
    $docContent = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $docContent .= '<html xmlns:o="urn:schemas-microsoft-com:office:office">' . "\n";
    $docContent .= '<body>' . "\n";
    $docContent .= '<pre style="font-family: Calibri; font-size: 11pt;">' . htmlspecialchars($text) . '</pre>' . "\n";
    $docContent .= '</body>' . "\n";
    $docContent .= '</html>';
    
    echo $docContent;
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    die('Export failed');
}
