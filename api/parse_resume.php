<?php
/**
 * API: Parse resume (PDF/DOCX) and extract text
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'error' => 'Method not allowed']));
}

if (!isset($_FILES['resume'])) {
    http_response_code(400);
    die(json_encode(['success' => false, 'error' => 'No file uploaded']));
}

$file = $_FILES['resume'];
$mime = $file['type'];
$tmp = $file['tmp_name'];

// Extract text based on file type
$text = '';

if ($mime === 'application/pdf') {
    // For PDF parsing, we'll use simple text extraction (requires pdftotext or similar)
    // For now, we'll use a basic approach with Python or external tool
    // Fallback: return error message asking for DOCX
    $text = extractTextFromPDF($tmp);
} elseif ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' || $mime === 'application/msword') {
    $text = extractTextFromDOCX($tmp);
} else {
    http_response_code(400);
    die(json_encode(['success' => false, 'error' => 'Unsupported file type. Please upload PDF or DOCX.']));
}

if (empty($text)) {
    http_response_code(400);
    die(json_encode(['success' => false, 'error' => 'Could not extract text from file']));
}

// Parse extracted text to get structured data
$parsed = parseResumeText($text);

echo json_encode([
    'success' => true,
    'data' => $parsed
]);

function extractTextFromDOCX($file) {
    try {
        $zip = new ZipArchive();
        if ($zip->open($file) !== true) {
            return '';
        }
        
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        
        if (!$xml) return '';
        
        // Remove XML tags
        $text = preg_replace('/<[^>]+>/', ' ', $xml);
        $text = html_entity_decode($text);
        $text = preg_replace('/\s+/', ' ', $text);
        
        return trim($text);
    } catch (Exception $e) {
        return '';
    }
}

function extractTextFromPDF($file) {
    // Try using pdftotext if available
    if (function_exists('shell_exec')) {
        $output = @shell_exec('pdftotext ' . escapeshellarg($file) . ' -');
        if (!empty($output)) {
            return $output;
        }
    }
    
    // Fallback: read raw PDF (very basic)
    $content = file_get_contents($file);
    $text = preg_replace('/[^\x20-\x7E\n\r]/', '', $content);
    return $text;
}

function parseResumeText($text) {
    $data = [
        'name' => '',
        'title' => '',
        'summary' => '',
        'skills' => '',
        'email' => '',
        'phone' => ''
    ];
    
    $lines = array_map('trim', explode("\n", $text));
    $lines = array_filter($lines, fn($l) => !empty($l));
    $lines = array_values($lines);
    
    // First line is likely the name
    if (count($lines) > 0 && strlen($lines[0]) < 50) {
        $data['name'] = $lines[0];
    }
    
    // Second line might be title
    if (count($lines) > 1 && strlen($lines[1]) < 80 && 
        (strpos(strtolower($lines[1]), 'developer') !== false ||
         strpos(strtolower($lines[1]), 'engineer') !== false ||
         strpos(strtolower($lines[1]), 'manager') !== false ||
         strpos(strtolower($lines[1]), 'designer') !== false)) {
        $data['title'] = $lines[1];
    }
    
    // Extract email
    $email_match = [];
    if (preg_match('/([a-zA-Z0-9._%-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/', $text, $email_match)) {
        $data['email'] = $email_match[1];
    }
    
    // Extract phone
    $phone_match = [];
    if (preg_match('/(\+?1?\s*[-.\s]?\(?[0-9]{3}\)?[-.\s]?[0-9]{3}[-.\s]?[0-9]{4})/', $text, $phone_match)) {
        $data['phone'] = $phone_match[1];
    }
    
    // Extract skills (look for common keywords)
    $common_skills = ['JavaScript', 'Python', 'React', 'PHP', 'Node.js', 'SQL', 'AWS', 'Docker', 'Linux', 'Git', 'Vue', 'Angular', 'Java', 'C++', 'TypeScript', 'MongoDB', 'PostgreSQL', 'MySQL', 'CSS', 'HTML', 'Kubernetes'];
    $found_skills = [];
    foreach ($common_skills as $skill) {
        if (stripos($text, $skill) !== false) {
            $found_skills[] = $skill;
        }
    }
    if (!empty($found_skills)) {
        $data['skills'] = implode(', ', $found_skills);
    }
    
    // Try to extract summary (first substantial paragraph)
    foreach ($lines as $line) {
        if (strlen($line) > 50 && strlen($line) < 300 && 
            strpos(strtolower($line), 'objective') === false &&
            strpos(strtolower($line), 'experience') === false &&
            strpos(strtolower($line), 'education') === false) {
            $data['summary'] = $line;
            break;
        }
    }
    
    return $data;
}
