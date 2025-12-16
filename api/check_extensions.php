<?php
/**
 * Check required PHP extensions for export functionality
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

// Check for required extensions
$required = ['zip', 'gd', 'fileinfo'];
$missing = [];
$enabled = [];

foreach ($required as $ext) {
    if (extension_loaded($ext)) {
        $enabled[] = $ext;
    } else {
        $missing[] = $ext;
    }
}

// Check for composer autoload
$has_composer = file_exists(__DIR__ . '/../vendor/autoload.php');

if (empty($missing) && $has_composer) {
    echo json_encode([
        'success' => true,
        'message' => 'All extensions enabled',
        'enabled' => $enabled,
        'has_composer' => true
    ]);
} else {
    $error = '';
    if (!empty($missing)) {
        $error = 'Missing PHP extensions: ' . implode(', ', $missing) . '. Enable in php.ini';
    }
    if (!$has_composer) {
        $error .= ($error ? ' | ' : '') . 'Dependencies not installed. Run: composer install';
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $error,
        'enabled' => $enabled,
        'missing' => $missing,
        'has_composer' => $has_composer
    ]);
}
?>
