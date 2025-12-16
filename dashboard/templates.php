<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$templatesPathCandidates = [
    __DIR__ . '/../resume/resume_templates',
    __DIR__ . '/../resume_templates',
];
$templatesFolders = [];
foreach ($templatesPathCandidates as $cand) {
    if (is_dir($cand)) {
        $templatesFolders = array_merge($templatesFolders, array_values(array_filter(scandir($cand), function($v) use ($cand) {
            return $v !== '.' && $v !== '..' && is_dir($cand . '/' . $v);
        })));
        // prefer first existing candidate
        break;
    }
}

// build templates array with metadata
$templates = [];
$baseDir = null;
foreach ($templatesPathCandidates as $cand) {
    if (is_dir($cand)) { $baseDir = realpath($cand); break; }
}

if ($baseDir) {
    foreach (scandir($baseDir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $full = $baseDir . DIRECTORY_SEPARATOR . $entry;
        if (!is_dir($full)) continue;
        $cfgFile = $full . DIRECTORY_SEPARATOR . 'config.json';
        $preview = null;
        foreach (['preview.png','preview.jpg','preview.jpeg','preview.webp'] as $p) {
            if (is_file($full . DIRECTORY_SEPARATOR . $p)) { $preview = 'resume/resume_templates/' . rawurlencode($entry) . '/' . $p; break; }
        }
        $meta = ['slug' => $entry, 'name' => $entry, 'description' => 'Resume template', 'preview' => $preview, 'sections' => null];
        // try load template.json sections for richer preview
        $tplJson = $full . DIRECTORY_SEPARATOR . 'template.json';
        if (is_file($tplJson)) {
          $tj = @json_decode(@file_get_contents($tplJson), true);
          if (is_array($tj) && !empty($tj['sections'])) $meta['sections'] = $tj['sections'];
        }
        if (is_file($cfgFile)) {
            $json = @file_get_contents($cfgFile);
            $j = @json_decode($json, true);
            if (is_array($j)) {
                if (!empty($j['name'])) $meta['name'] = $j['name'];
                if (!empty($j['description'])) $meta['description'] = $j['description'];
            }
        }
        $templates[] = $meta;
    }
}

?>
<!doctype html>
<html class="h-full">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Templates — Resume Builder</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/dashboard.css'); ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>body{background:#F8FAFF}</style>
</head>
<body>
  <div class="app-root">
    <?php if (is_file(__DIR__ . '/partials/sidebar.php')) include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="content">
      <div class="container">
        <header class="page-head">
          <h1>Template Gallery</h1>
          <p class="muted">Select a template to start editing. Click Preview to inspect it first.</p>
        </header>

        <section class="templates-grid">
          <?php if (empty($templates)): ?>
            <div class="empty">No templates found in the templates folder.</div>
          <?php else: foreach ($templates as $idx => $t): ?>
            <article class="template-card">
              <div class="thumb-wrap">
                <?php
                    // theme class for color variation
                    $themeNum = ($idx % 10) + 1;
                    $themeClass = 'theme-' . $themeNum;
                    // if template.json sections present, render HTML preview block
                    $sections = $t['sections'] ?? null;
                    if ($sections && is_array($sections)):
                      $pv_name = htmlspecialchars($sections['name'] ?? $t['name']);
                      $pv_title = htmlspecialchars($sections['title'] ?? ($sections['headline'] ?? ''));
                      $pv_summary = htmlspecialchars($sections['summary'] ?? '');
                      $pv_skills = htmlspecialchars($sections['skills'] ?? '');
                      $pv_experience = htmlspecialchars($sections['experience'] ?? '');
                      $pv_education = htmlspecialchars($sections['education'] ?? '');
                ?>
                  <div class="template-preview <?php echo $themeClass; ?>">
                    <h3><?php echo $pv_name; ?></h3>
                    <p class="title"><?php echo $pv_title; ?></p>
                    <p class="summary"><?php echo $pv_summary; ?></p>
                    <ul>
                      <?php if (!empty($pv_experience)): ?><li><strong>Experience:</strong> <?php echo $pv_experience; ?></li><?php endif; ?>
                      <?php if (!empty($pv_skills)): ?><li><strong>Skills:</strong> <?php echo $pv_skills; ?></li><?php endif; ?>
                      <?php if (!empty($pv_education)): ?><li><strong>Education:</strong> <?php echo $pv_education; ?></li><?php endif; ?>
                    </ul>
                  </div>
                <?php else:
                    // fallback to previous SVG/image behavior
                    $previewWeb = null;
                    if (!empty($t['preview'])) {
                        $serverPath = realpath(__DIR__ . '/../' . ltrim($t['preview'], '/'));
                        if ($serverPath && is_file($serverPath)) $previewWeb = base_url($t['preview']);
                    }
                    if (!$previewWeb) {
                        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 720 480"><rect width="100%" height="100%" fill="#f8fafc"/><rect x="24" y="24" width="672" height="432" rx="10" fill="#fff" stroke="#eef2ff"/><text x="50%" y="45%" dominant-baseline="middle" text-anchor="middle" fill="#cbd5e1" font-size="20">Preview</text><text x="50%" y="60%" dominant-baseline="middle" text-anchor="middle" fill="#e2e8f0" font-size="14">'.htmlspecialchars($t['name']).'</text></svg>';
                        $previewWeb = 'data:image/svg+xml;utf8,' . rawurlencode($svg);
                    }
                  ?>
                  <img src="<?php echo $previewWeb; ?>" alt="<?php echo htmlspecialchars($t['name']); ?> preview">
                <?php endif; ?>
              </div>
              <div class="meta">
                <h3><?php echo htmlspecialchars($t['name']); ?></h3>
                <p class="desc"><?php echo htmlspecialchars($t['description']); ?></p>
                <div class="actions">
                  <a class="btn btn-primary" href="<?php echo base_url('editor/editor.php') . '?template=' . rawurlencode($t['slug']); ?>">Use Template</a>
                  <a class="btn btn-outline" href="<?php echo base_url('editor/editor.php') . '?template=' . rawurlencode($t['slug']) . '&preview=1'; ?>">Preview</a>
                </div>
              </div>
            </article>
          <?php endforeach; endif; ?>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
