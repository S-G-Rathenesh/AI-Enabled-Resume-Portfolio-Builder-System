<?php
// download.php
// Secure file download wrapper. Usage: download.php?file=generated_resumes/resume_userid.docx
// Only serves files from allowed folders to avoid path traversal.

session_start();

// Allowed base directories relative to project root
$allowedDirs = [
    'generated_resumes',
    'uploads'
];

$fileParam = isset($_GET['file']) ? (string)$_GET['file'] : '';
if ($fileParam === '') {
    http_response_code(400);
    echo 'Missing file parameter.';
    exit;
}

// Disallow traversal
if (strpos($fileParam, '..') !== false) {
    http_response_code(400);
    echo 'Invalid file path.';
    exit;
}

$projectRoot = realpath(__DIR__);
$candidate = realpath($projectRoot . DIRECTORY_SEPARATOR . $fileParam);

if ($candidate === false) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

// Ensure candidate is inside project root
if (strpos($candidate, $projectRoot) !== 0) {
    http_response_code(403);
    echo 'Forbidden.';
    exit;
}

// Ensure file is within allowed directories
$ok = false;
foreach ($allowedDirs as $d) {
    $allowedPath = $projectRoot . DIRECTORY_SEPARATOR . $d;
    if (strpos($candidate, realpath($allowedPath)) === 0) {
        $ok = true;
        break;
    }
}
if (!$ok) {
    http_response_code(403);
    echo 'Forbidden.';
    exit;
}

if (!is_file($candidate) || !is_readable($candidate)) {
    http_response_code(404);
    echo 'File not available.';
    exit;
}

$basename = basename($candidate);

// Determine Content-Type
$mime = 'application/octet-stream';
if (function_exists('mime_content_type')) {
    $m = @mime_content_type($candidate);
    if ($m) $mime = $m;
}

// Force download headers
header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . rawurlencode($basename) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($candidate));

// Clear output buffer and read file
while (ob_get_level()) ob_end_clean();
readfile($candidate);
exit;

?>
