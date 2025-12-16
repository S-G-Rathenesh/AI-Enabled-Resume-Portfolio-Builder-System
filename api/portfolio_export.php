<?php
/**
 * API: Export portfolio as HTML or ZIP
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
$format = $data['format'] ?? 'html';

if (empty($template) || empty($portfolio)) {
    http_response_code(400);
    die(json_encode(['success' => false, 'error' => 'Missing template or portfolio data']));
}

try {
    // Generate HTML
    require_once __DIR__ . '/../portfolio/render.php';
    
    $renderer = new PortfolioTemplateRenderer($template, $portfolio);
    $html = $renderer->render();
    
    if ($format === 'html') {
        // Return HTML file
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="portfolio.html"');
        echo $html;
        exit;
    } elseif ($format === 'zip') {
        // Create ZIP file with HTML + CSS + assets
        $zip_name = 'portfolio_' . time() . '.zip';
        $zip_path = sys_get_temp_dir() . '/' . $zip_name;
        
        $zip = new ZipArchive();
        if ($zip->open($zip_path, ZipArchive::CREATE) !== true) {
            throw new Exception('Failed to create ZIP');
        }
        
        // Add main HTML
        $zip->addFromString('index.html', $html);
        
        // Add basic CSS
        $css = file_get_contents(__DIR__ . '/../assets/css/portfolio.css');
        if ($css) {
            $zip->addFromString('assets/css/portfolio.css', $css);
        }
        
        $zip->close();
        
        // Send ZIP file
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zip_name . '"');
        header('Content-Length: ' . filesize($zip_path));
        readfile($zip_path);
        unlink($zip_path);
        exit;
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid format']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
