<?php
/**
 * API: Save portfolio
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'error' => 'Method not allowed']));
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

$template = $data['template'] ?? 'portfolio01';
$portfolio = $data['portfolio'] ?? [];

if (empty($template) || empty($portfolio)) {
    http_response_code(400);
    die(json_encode(['success' => false, 'error' => 'Missing template or portfolio data']));
}

try {
    // Generate HTML for preview/storage
    require_once __DIR__ . '/../portfolio/render.php';
    
    $renderer = new PortfolioTemplateRenderer($template, $portfolio);
    $html = $renderer->render();
    
    // Save to database
    $stmt = $pdo->prepare('
        INSERT INTO portfolios (user_id, portfolio_html, created_at)
        VALUES (?, ?, NOW())
    ');
    
    $result = $stmt->execute([$user_id, $html]);
    
    if ($result) {
        $portfolio_id = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'portfolio_id' => $portfolio_id,
            'message' => 'Portfolio saved successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save portfolio']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
