<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

// Include dompdf
require_once __DIR__ . '/../dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$portfolio_id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

if (!$portfolio_id) {
    http_response_code(400);
    die('Invalid portfolio ID');
}

try {
    // Verify ownership
    $stmt = $pdo->prepare('SELECT * FROM generated_portfolios WHERE id = ? AND user_id = ?');
    $stmt->execute([$portfolio_id, $user_id]);
    $portfolio = $stmt->fetch();
    
    if (!$portfolio) {
        http_response_code(403);
        die('Portfolio not found or access denied');
    }
    
    // Configure dompdf
    $options = new Options();
    $options->set([
        'defaultFont' => 'Courier',
        'isPhpEnabled' => true,
        'isRemoteEnabled' => true,
        'isHtmlEnabled' => true,
        'dpi' => 150,
    ]);
    
    // Create dompdf instance
    $dompdf = new Dompdf($options);
    
    // Get HTML content
    $html = $portfolio['html_content'];
    
    // Load HTML into dompdf
    $dompdf->loadHtml($html);
    
    // Set paper size and orientation
    $dompdf->setPaper('A4', 'portrait');
    
    // Render PDF
    $dompdf->render();
    
    // Prepare filename
    $filename = sanitizeFilename($portfolio['portfolio_name']) . '.pdf';
    
    // Output PDF
    $dompdf->stream($filename, [
        'Attachment' => 1 // Force download
    ]);
    
} catch (Throwable $e) {
    error_log("Portfolio PDF Export Error: " . $e->getMessage());
    http_response_code(500);
    die('Error generating PDF: ' . $e->getMessage());
}

function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9-_]/', '_', $filename);
    return substr($filename, 0, 50);
}
?>
