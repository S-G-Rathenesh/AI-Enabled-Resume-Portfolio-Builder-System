<?php
/**
 * Basic Autofill (Level 1)
 * Local-only PDF/DOCX text extraction. No AI calls.
 * Fills: name, title, summary, skills, experience.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../vendor/autoload.php';
use Smalot\PdfParser\Parser;

// Validate file
if (!isset($_FILES['resume'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'No file uploaded']);
    exit;
}

$file = $_FILES['resume'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Upload error: ' . $file['error']]);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['pdf', 'docx', 'doc'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Only PDF, DOCX, or DOC allowed']);
    exit;
}

$text = '';
try {
    if ($ext === 'pdf') {
        $parser = new Parser();
        $pdf = $parser->parseFile($file['tmp_name']);
        $text = $pdf->getText();
    } elseif ($ext === 'docx') {
        $zip = new ZipArchive();
        if ($zip->open($file['tmp_name'])) {
            $xml = $zip->getFromName('word/document.xml');
            $text = strip_tags($xml);
            $zip->close();
        }
    } else { // doc
        $reader = \PhpOffice\PhpWord\IOFactory::createReader('MsDoc');
        $phpWord = $reader->load($file['tmp_name']);
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');
        ob_start();
        $writer->save('php://output');
        $html = ob_get_clean();
        $text = strip_tags($html);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Extraction error: ' . $e->getMessage()]);
    exit;
}

$text = trim($text);
if ($text === '') {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Unable to extract text']);
    exit;
}

$data = extract_basic_fields($text);

echo json_encode([
    'status' => 'success',
    'data' => $data,
    'source' => 'local_only'
]);
exit;

// --- helpers ---
function extract_basic_fields(string $text): array
{
    // Normalize whitespace
    $clean = preg_replace('/\r\n|\r/', "\n", $text);
    $lines = array_values(array_filter(array_map('trim', explode("\n", $clean)), fn($l) => $l !== ''));

    $name = $lines[0] ?? '';
    $title = $lines[1] ?? '';

    // Summary: first 3 sentences or first 500 chars
    $sentences = preg_split('/(?<=[.!?])\s+/', $clean);
    $summary = implode(' ', array_slice($sentences, 0, 3));
    if (strlen($summary) > 500) {
        $summary = substr($summary, 0, 500);
    }

    // Skills: grab lines containing commas or the word "skills"
    $skillsLine = '';
    foreach ($lines as $line) {
        if (stripos($line, 'skill') !== false || substr_count($line, ',') >= 2) {
            $skillsLine = $line;
            break;
        }
    }
    $skills = $skillsLine ?: '';

    // Experience: pick paragraph after summary
    $experience = '';
    if (count($lines) > 3) {
        $experience = implode(' ', array_slice($lines, 2, 6));
    }

    return [
        'name' => $name,
        'title' => $title,
        'summary' => trim($summary),
        'skills' => $skills,
        'experience' => trim($experience)
    ];
}
?>
