<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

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
    
    // Prepare filename
    $filename = sanitizeFilename($portfolio['portfolio_name']) . '.html';
    
    // Send headers for download
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($portfolio['html_content']));
    header('Pragma: public');
    header('Cache-Control: public, must-revalidate');
    
    echo $portfolio['html_content'];
    
} catch (Throwable $e) {
    error_log("Portfolio Download Error: " . $e->getMessage());
    http_response_code(500);
    die('Error downloading portfolio');
}

function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9-_]/', '_', $filename);
    return substr($filename, 0, 50);
}
?>
