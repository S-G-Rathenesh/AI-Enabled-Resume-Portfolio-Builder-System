<?php
// config/db.php
// PDO connection for XAMPP (MySQL)
session_start();

date_default_timezone_set('UTC');

// ensure base helper available for redirects
if (file_exists(__DIR__ . '/app.php')) require_once __DIR__ . '/app.php';

// Update these values according to your XAMPP setup
$DB_HOST = '127.0.0.1';
$DB_NAME = 'resume_builder';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    // In a production app, hide details
    die('Database connection failed: ' . $e->getMessage());
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        // Redirect unauthenticated users to the dashboard-scoped login path
        $loginPath = function_exists('base_url') ? base_url('dashboard/auth/login.php') : 'dashboard/auth/login.php';
        header('Location: ' . $loginPath);
        exit;
    }
}

?>
