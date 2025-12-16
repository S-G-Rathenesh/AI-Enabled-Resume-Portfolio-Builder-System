<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../resume/utils.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { echo 'Invalid id'; exit; }

$stmt = $pdo->prepare('SELECT * FROM portfolio_profile WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$row = $stmt->fetch();
if (!$row) { echo 'Profile not found'; exit; }

$data = json_decode($row['data'], true) ?: [];
$theme_folder = preg_replace('/[^a-zA-Z0-9_\-]/', '', basename($row['theme']?:'theme1'));
$themeFolder = 'portfolio/themes/' . $theme_folder;

// find HTML template file inside theme folder
function findThemeTemplateLocal($themePath) {
    $candidate = $themePath;
    if (!preg_match('#^(?:[A-Za-z]:|\\/|/)#', $candidate)) {
        $candidate = realpath(__DIR__ . '/../' . $themePath) ?: (__DIR__ . '/../' . $themePath);
    }
    if (!is_dir($candidate)) return false;
    $index = rtrim($candidate, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'index.html';
    if (is_file($index)) return $index;
    $files = @scandir($candidate);
    if ($files === false) return false;
    foreach ($files as $f) {
        if ($f === '.' || $f === '..') continue;
        $full = $candidate . DIRECTORY_SEPARATOR . $f;
        if (is_file($full) && strtolower(pathinfo($full, PATHINFO_EXTENSION)) === 'html') return $full;
    }
    return false;
}

$templateFile = findThemeTemplateLocal($themeFolder);
if ($templateFile === false) { echo 'Template not found for theme: ' . htmlspecialchars($row['theme']); exit; }

$templateHtml = file_get_contents($templateFile);

// Fill placeholders {{key}} using data values. Arrays are converted to bullets if appropriate.
function fillTemplateForPortfolioData($template, $data) {
    foreach ($data as $key => $value) {
        $replacement = '';
        if (is_array($value)) {
            // join arrays into HTML list
            $items = array_map(function($it){ return htmlspecialchars(is_scalar($it)?(string)$it:json_encode($it)); }, $value);
            $replacement = '<ul><li>' . implode('</li><li>', $items) . '</li></ul>';
        } else {
            $replacement = nl2br(htmlspecialchars((string)$value));
        }
        $template = str_replace('{{' . $key . '}}', $replacement, $template);
    }
    return $template;
}

$finalHtml = fillTemplateForPortfolioData($templateHtml, $data);

// Save generated html into uploads for download
$user_folder = __DIR__ . '/../uploads'; if (!is_dir($user_folder)) @mkdir($user_folder, 0755, true);
$file_name = 'generated_portfolio_profile_' . $id . '.html';
$file_path = $user_folder . '/' . $file_name;
file_put_contents($file_path, $finalHtml);

?><!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Rendered Portfolio</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
</head>
<body>
  <div class="container">
    <h2><?php echo htmlspecialchars($row['name']); ?></h2>
    <div class="actions">
      <a class="btn" href="<?php echo base_url('uploads/' . $file_name); ?>" target="_blank">View</a>
      <a class="btn" href="<?php echo base_url('uploads/' . $file_name); ?>" download>Download</a>
      <a class="btn" href="<?php echo base_url('portfolio/list.php'); ?>">Back</a>
    </div>
    <hr>
    <h3>Preview</h3>
    <iframe style="width:100%;height:600px;border:1px solid #ccc" src="<?php echo base_url('uploads/' . $file_name); ?>"></iframe>
  </div>
</body>
</html>
