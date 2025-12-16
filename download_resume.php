<?php
// Secure downloader for generated resume files
require_once __DIR__ . '/config/app.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// Accept only files within generated_resumes directory
$file = $_GET['file'] ?? '';
if ($file === '') {
    http_response_code(400);
    echo 'Missing file parameter.';
    exit;
}

$baseDir = realpath(__DIR__ . '/generated_resumes');
if ($baseDir === false) {
    http_response_code(500);
    echo 'Generated directory not found.';
    exit;
}

// Normalize path
$requested = realpath($baseDir . DIRECTORY_SEPARATOR . ltrim($file, '/\\'));
if ($requested === false || strpos($requested, $baseDir) !== 0) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

if (!is_file($requested) || !is_readable($requested)) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

$mime = mime_content_type($requested) ?: 'application/octet-stream';
$basename = basename($requested);

// For HTML, prefer inline display; for others force download
if (stripos($mime, 'text/html') !== false || strtolower(pathinfo($basename, PATHINFO_EXTENSION)) === 'html') {
    header('Content-Type: text/html; charset=utf-8');
    readfile($requested);
    exit;
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $basename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($requested));
readfile($requested);
exit;

?>
