<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['user_id']) || !isset($input['template_id']) || !isset($input['html'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$user_id = intval($input['user_id']);
$template_id = intval($input['template_id']);
$data = json_encode($input['data'] ?? []);
$html = $input['html'];

try {
    $pdo = get_db_connection();
    
    // Create portfolios table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS portfolios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        template_id INT NOT NULL,
        data TEXT,
        html LONGTEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX(user_id)
    )");
    
    // Check if portfolio exists for this user
    $stmt = $pdo->prepare("SELECT id FROM portfolios WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Update existing
        $stmt = $pdo->prepare("UPDATE portfolios SET template_id = ?, data = ?, html = ?, updated_at = NOW() WHERE user_id = ?");
        $stmt->execute([$template_id, $data, $html, $user_id]);
    } else {
        // Insert new
        $stmt = $pdo->prepare("INSERT INTO portfolios (user_id, template_id, data, html) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $template_id, $data, $html]);
    }
    
    // Also save HTML file
    $upload_dir = __DIR__ . '/../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $filename = "portfolio_{$user_id}_" . time() . ".html";
    file_put_contents($upload_dir . $filename, $html);
    
    echo json_encode([
        'success' => true,
        'message' => 'Portfolio saved successfully',
        'filename' => $filename
    ]);
    
} catch (Exception $e) {
    error_log("Portfolio save error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
