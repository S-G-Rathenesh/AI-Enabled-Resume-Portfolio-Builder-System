<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die('Unauthorized');
}

$portfolio_id = $_GET['id'] ?? null;
if (!$portfolio_id) {
    http_response_code(404);
    die('Portfolio not found');
}

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT html, name FROM generated_portfolios WHERE id = ? AND user_id = ?");
    $stmt->execute([$portfolio_id, $_SESSION['user_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . sanitizeFilename($result['name']) . '_' . $portfolio_id . '.html"');
        header('Content-Length: ' . strlen($result['html']));
        
        echo $result['html'];
    } else {
        http_response_code(404);
        die('Portfolio not found');
    }
} catch (Exception $e) {
    http_response_code(500);
    die('Error: ' . $e->getMessage());
}

function sanitizeFilename($name) {
    return preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
}
?>
