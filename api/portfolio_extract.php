<?php
/**
 * Portfolio Resume Extraction Endpoint
 * Unified parsing + Gemini AI integration
 */

header("Content-Type: application/json");

require_once __DIR__ . '/../groq_fill.php';

// Validate file upload
if (!isset($_FILES['resume_file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['resume_file'];

// Validate file exists and has size
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Upload error: ' . $file['error']]);
    exit;
}

if ($file['size'] > 10 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['error' => 'File too large (max 10MB)']);
    exit;
}

// Validate file type
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['pdf', 'docx', 'doc'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Unsupported file type. Please upload PDF, DOCX, or DOC']);
    exit;
}

// Create temporary upload directory
$uploadDir = __DIR__ . '/../uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Save uploaded file
$tmpFileName = 'resume_' . time() . '_' . basename($file['name']);
$filePath = $uploadDir . '/' . $tmpFileName;

if (!move_uploaded_file($file['tmp_name'], $filePath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save file']);
    exit;
}

try {
    // Process extraction with fallback
    $result = processResumeExtraction($filePath);
    
    // Clean up
    @unlink($filePath);
    
    if ($result['error']) {
        http_response_code(400);
        echo json_encode(['error' => $result['error']]);
        exit;
    }
    
    // Return in Gemini format
    echo json_encode([
        'status' => 'success',
        'response' => $result['data'],
        'source' => $result['source']
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Processing error: ' . $e->getMessage()]);
} finally {
    // Ensure file cleanup
    @unlink($filePath);
}
?>
