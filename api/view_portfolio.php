<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('auth/login.php'));
    exit;
}

$portfolio_id = $_GET['id'] ?? null;
if (!$portfolio_id) {
    die('Portfolio not found');
}

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT html FROM generated_portfolios WHERE id = ? AND user_id = ?");
    $stmt->execute([$portfolio_id, $_SESSION['user_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo $result['html'];
    } else {
        die('Portfolio not found');
    }
} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}
?>
