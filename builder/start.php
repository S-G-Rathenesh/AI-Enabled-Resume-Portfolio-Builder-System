<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

// Start a new resume from a template and redirect to the editor
$template = $_GET['template'] ?? null;
if (!$template) {
    header('Location: ' . base_url('dashboard/dashboard.php'));
    exit;
}

$templates_dir = realpath(__DIR__ . '/../resume/resume_templates') ?: (__DIR__ . '/../resume/resume_templates');
$tpl = basename($template);
$tplPath = $templates_dir . '/' . $tpl;

// Prefer DOCX if multiple types exist; otherwise use the provided file
if (!is_file($tplPath)) {
    // try base + .docx
    $base = pathinfo($tpl, PATHINFO_FILENAME);
    $candidate = $templates_dir . '/' . $base . '.docx';
    if (is_file($candidate)) $tplPath = $candidate;
}

if (!is_file($tplPath)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Template not found for builder: ' . htmlspecialchars($template)];
    header('Location: ' . base_url('dashboard/dashboard.php'));
    exit;
}

// Copy template into uploads for user editing
$uploadsDir = __DIR__ . '/../uploads';
if (!is_dir($uploadsDir)) @mkdir($uploadsDir, 0755, true);
$userFile = 'resume_' . $_SESSION['user_id'] . '_' . time() . '.' . pathinfo($tplPath, PATHINFO_EXTENSION);
$dest = $uploadsDir . '/' . $userFile;
copy($tplPath, $dest);

// Insert resume row (store template file path in resume data)
$title = pathinfo($tpl, PATHINFO_FILENAME);
$data = ['template_file' => 'uploads/' . $userFile];
$stmt = $pdo->prepare('INSERT INTO resumes (user_id, title, resume_html, created_at) VALUES (?, ?, ?, NOW())');
$stmt->execute([$_SESSION['user_id'], $title, '']);
$resume_id = $pdo->lastInsertId();

// save data JSON into `data` column if exists or store into resume_html fallback
// Some installs may not have `data` column; attempt to update via API endpoint pattern
try {
    $stmt2 = $pdo->prepare('UPDATE resumes SET template_id = NULL WHERE resume_id = ?');
    $stmt2->execute([$resume_id]);
} catch (Throwable $e) {
    // ignore
}

// Save a sidecar JSON file with template info (simpler than altering DB schema)
file_put_contents(__DIR__ . '/../uploads/resume_' . $resume_id . '_meta.json', json_encode($data));

// Redirect to builder editor using current script directory to avoid base_url duplication
$scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
if ($scriptDir === '.' || $scriptDir === '\\' || $scriptDir === '/') {
    $scriptDir = '';
}
$editorUrl = rtrim($scriptDir, '/\\') . '/editor.php?id=' . urlencode($resume_id);
header('Location: ' . $editorUrl);
exit;
exit;

?>
