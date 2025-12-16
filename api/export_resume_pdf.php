<?php
/**
 * Enhanced PDF Export API
 * Receives POST: resume_id, html, name
 * Uses Dompdf to generate professional PDF
 * Returns: Downloadable PDF file
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

// Validate input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

$resume_id = (int)($input['id'] ?? 0);
$html = $input['html'] ?? null;
$resume_name = $input['name'] ?? 'resume';

if (!$resume_id || !$html) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing resume_id or html']);
    exit;
}

// Verify user owns this resume
$stmt = $pdo->prepare('SELECT user_id FROM resumes WHERE resume_id = ? LIMIT 1');
$stmt->execute([$resume_id]);
$resume = $stmt->fetch();

if (!$resume || $resume['user_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

// Ensure generated_resumes folder exists
$generated_dir = __DIR__ . '/../generated_resumes';
if (!is_dir($generated_dir)) {
    @mkdir($generated_dir, 0755, true);
}

try {
    // Check if Composer dependencies are available
    if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
        throw new Exception('Dompdf library not installed. Run: composer install');
    }

    require_once __DIR__ . '/../vendor/autoload.php';

    // Check if ZipArchive extension is enabled (required by Dompdf)
    if (!extension_loaded('zip')) {
        throw new Exception('PHP ZIP extension is not enabled. Please enable it in php.ini');
    }

    // Create Dompdf instance
    $dompdf = new \Dompdf\Dompdf();

    // Prepare HTML with professional styling
    $html_with_styles = $html;
    
    // Load HTML
    $dompdf->loadHtml($html_with_styles);

    // Set paper size and orientation
    $dompdf->setPaper('A4', 'portrait');

    // Render PDF
    $dompdf->render();

    // Generate filename
    $filename = sanitize_filename($resume_name) . '_' . date('Y-m-d_Hi') . '.pdf';
    $filepath = $generated_dir . '/' . $filename;

    // Save to file
    file_put_contents($filepath, $dompdf->output());

    // Send as download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
    header('Content-Length: ' . filesize($filepath));
    header('Cache-Control: private, must-revalidate');
    header('Expires: 0');

    readfile($filepath);
    exit;

} catch (\Dompdf\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'PDF generation failed: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}

/**
 * Sanitize filename for safe filesystem use
 */
function sanitize_filename($name) {
    $name = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
    $name = preg_replace('/_+/', '_', $name);
    return trim($name, '_');
}
?>
