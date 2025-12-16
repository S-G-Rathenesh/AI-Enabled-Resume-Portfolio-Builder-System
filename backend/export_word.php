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
    echo json_encode(['success' => false, 'error' => 'Word library not installed. Run: composer require phpoffice/phpword']);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

try {
    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    
    $section = $phpWord->addSection([
        'marginLeft' => 720,
        'marginRight' => 720,
        'marginTop' => 720,
        'marginBottom' => 720
    ]);
    
    $fontStyleName = ['name' => 'Calibri', 'size' => 11, 'color' => '333333'];
    $fontStyleHeading1 = ['name' => 'Calibri', 'size' => 18, 'bold' => true, 'color' => '1a1a1a'];
    $fontStyleHeading2 = ['name' => 'Calibri', 'size' => 14, 'bold' => true, 'color' => '2c2c2c'];
    $fontStyleHeading3 = ['name' => 'Calibri', 'size' => 12, 'bold' => true];
    $fontStyleBold = ['name' => 'Calibri', 'size' => 11, 'bold' => true];
    
    $html = str_replace(['<br>', '<br/>', '<br />'], "\n", $html);
    $html = preg_replace('/<\/p>\s*<p>/', "\n\n", $html);
    $html = preg_replace('/<\/div>\s*<div>/', "\n\n", $html);
    $html = preg_replace('/<\/li>/', "\n", $html);
    
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    
    function processNode($node, $section, $styles) {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = trim($node->nodeValue);
            if (!empty($text)) {
                $section->addText($text, $styles['fontStyleName']);
            }
            return;
        }
        
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }
        
        $tagName = strtolower($node->nodeName);
        
        if ($tagName === 'h1') {
            $section->addText($node->textContent, $styles['fontStyleHeading1']);
            $section->addTextBreak(1);
        } elseif ($tagName === 'h2') {
            $section->addText($node->textContent, $styles['fontStyleHeading2']);
            $section->addTextBreak(1);
        } elseif ($tagName === 'h3') {
            $section->addText($node->textContent, $styles['fontStyleHeading3']);
            $section->addTextBreak(1);
        } elseif ($tagName === 'p') {
            $text = trim($node->textContent);
            if (!empty($text)) {
                $section->addText($text, $styles['fontStyleName']);
                $section->addTextBreak(1);
            }
        } elseif ($tagName === 'strong' || $tagName === 'b') {
            $section->addText($node->textContent, $styles['fontStyleBold']);
        } elseif ($tagName === 'ul' || $tagName === 'ol') {
            foreach ($node->childNodes as $child) {
                if (strtolower($child->nodeName) === 'li') {
                    $text = trim($child->textContent);
                    if (!empty($text)) {
                        $section->addListItem($text, 0, $styles['fontStyleName']);
                    }
                }
            }
            $section->addTextBreak(1);
        } elseif ($tagName === 'div' || $tagName === 'section') {
            foreach ($node->childNodes as $child) {
                processNode($child, $section, $styles);
            }
            $section->addTextBreak(1);
        } else {
            foreach ($node->childNodes as $child) {
                processNode($child, $section, $styles);
            }
        }
    }
    
    $styles = [
        'fontStyleName' => $fontStyleName,
        'fontStyleHeading1' => $fontStyleHeading1,
        'fontStyleHeading2' => $fontStyleHeading2,
        'fontStyleHeading3' => $fontStyleHeading3,
        'fontStyleBold' => $fontStyleBold
    ];
    
    foreach ($dom->documentElement->childNodes as $node) {
        processNode($node, $section, $styles);
    }
    
    $filename = 'resume_' . $id . '_' . date('Ymd') . '.docx';
    $temp_file = sys_get_temp_dir() . '/' . $filename;
    
    $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $objWriter->save($temp_file);
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, must-revalidate');
    header('Pragma: public');
    header('Expires: 0');
    header('Content-Length: ' . filesize($temp_file));
    
    readfile($temp_file);
    unlink($temp_file);
    exit;
    
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Word generation failed: ' . $e->getMessage()]);
    exit;
}
