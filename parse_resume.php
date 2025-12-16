<?php
require_once __DIR__ . '/vendor/autoload.php';

use Smalot\PdfParser\Parser as PDFParser;
use PhpOffice\PhpWord\IOFactory;

function extractTextFromResume($filePath)
{
    if (!file_exists($filePath)) {
        return "File not found: $filePath";
    }

    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

    // PDF
    if ($ext === 'pdf') {
        try {
            $parser = new PDFParser();
            $pdf = $parser->parseFile($filePath);
            $text = $pdf->getText();
            
            // Clean up excessive whitespace
            $text = preg_replace('/\s+/', ' ', $text);
            $text = trim($text);
            
            return $text;
        } catch (Exception $e) {
            return "Error parsing PDF: " . $e->getMessage();
        }
    }

    // DOCX
    if ($ext === 'docx' || $ext === 'doc') {
        try {
            $phpWord = IOFactory::load($filePath);
            $text = "";
            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) {
                        $text .= $element->getText() . "\n";
                    }
                }
            }
            $text = trim($text);
            return $text;
        } catch (Exception $e) {
            return "Error parsing DOCX/DOC: " . $e->getMessage();
        }
    }

    return "Unsupported file format";
}

/**
 * Extract specific resume fields from plain text
 * Fallback when AI is unavailable
 */
function parseResumeFields($plainText)
{
    $lines = explode("\n", $plainText);
    $lines = array_filter($lines, fn($line) => trim($line) !== '');
    $lines = array_values($lines); // Re-index array
    
    $result = [
        'name' => '',
        'title' => '',
        'email' => '',
        'phone' => '',
        'summary' => '',
        'skills' => '',
        'experience' => '',
        'education' => ''
    ];

    // Extract name (usually first non-empty line)
    if (!empty($lines[0])) {
        $firstLine = trim($lines[0]);
        if (strlen($firstLine) < 100 && strpos($firstLine, '@') === false) {
            $result['name'] = $firstLine;
        }
    }

    // Extract email
    foreach ($lines as $line) {
        if (preg_match('/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/', $line, $matches)) {
            $result['email'] = $matches[1];
            break;
        }
    }

    // Extract phone
    foreach ($lines as $line) {
        if (preg_match('/(\+?[\d\s\-\(\)]{10,})/', $line, $matches)) {
            $result['phone'] = trim($matches[1]);
            break;
        }
    }

    // Extract summary (first few lines after name)
    $summaryStart = empty($result['name']) ? 0 : 1;
    $summaryLines = array_slice($lines, $summaryStart, 3);
    $result['summary'] = implode(' ', $summaryLines);

    // Extract skills section
    foreach ($lines as $i => $line) {
        if (stripos($line, 'skill') !== false) {
            if (isset($lines[$i + 1])) {
                $result['skills'] = $lines[$i + 1];
                break;
            }
        }
    }

    return $result;
}
?>
