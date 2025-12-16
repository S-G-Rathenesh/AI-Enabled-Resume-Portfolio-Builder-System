<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

// Handler to create a new resume row for the current user using a template name
// Redirects to /editor.php?id={resume_id}&template={templateName}

$user_id = $_SESSION['user_id'];
$template = $_GET['template'] ?? null;
if (!$template) {
    header('Location: ' . base_url('dashboard/dashboard.php'));
    exit;
}

// Ensure `template` column exists in resumes; if not, try to add it (safe if already exists)
try {
    $pdo->exec("ALTER TABLE `resumes` ADD COLUMN IF NOT EXISTS `template` VARCHAR(255) DEFAULT NULL AFTER `template_id`");
} catch (Throwable $e) {
    // Some MySQL versions do not support IF NOT EXISTS on ADD COLUMN; fallback to checking information_schema
    try {
        $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resumes' AND COLUMN_NAME = 'template'");
        $stmt->execute();
        $col = $stmt->fetchColumn();
        if (!$col) {
            $pdo->exec("ALTER TABLE `resumes` ADD COLUMN `template` VARCHAR(255) DEFAULT NULL AFTER `template_id`");
        }
    } catch (Throwable $e2) {
        // ignore - not fatal
    }
}

// Try to resolve template to template_id if present in resume_templates table
$template_id = null;
try {
    $stmt = $pdo->prepare('SELECT template_id FROM resume_templates WHERE template_name = ? OR file_name = ? LIMIT 1');
    $stmt->execute([$template, $template]);
    $row = $stmt->fetch();
    if ($row) $template_id = $row['template_id'];
} catch (Throwable $e) {
    // ignore, template table may not exist
}

// Create a default minimal HTML content for the resume (can be updated in editor)
$initial_html = '<!doctype html><html><head><meta charset="utf-8"><title>Untitled Resume</title></head><body><h1>New Resume</h1><p>Start editing...</p></body></html>';

try {
    $stmt = $pdo->prepare('INSERT INTO resumes (user_id, template_id, template, resume_html, created_at) VALUES (?, ?, ?, ?, NOW())');
    $stmt->execute([$user_id, $template_id, $template, $initial_html]);
    $newId = $pdo->lastInsertId();
    // Redirect to root editor.php route
    $loc = base_url('editor.php') . '?id=' . rawurlencode($newId) . '&template=' . rawurlencode($template);
    header('Location: ' . $loc);
    exit;
} catch (Throwable $e) {
    error_log('create_with_template error: ' . $e->getMessage());
    header('Location: ' . base_url('dashboard/dashboard.php'));
    exit;
}
