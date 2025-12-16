<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

// If a template is provided, allow previewing the raw template file (only .html)
if (!empty($_GET['template'])) {
    $tpl = basename($_GET['template']);
    $ext = strtolower(pathinfo($tpl, PATHINFO_EXTENSION));
    if ($ext === '') $tpl .= '.html';
    if ($ext !== '' && $ext !== 'html') {
        echo 'Invalid template preview request. Only .html templates may be previewed.'; exit;
    }
    $templates_dir = realpath(__DIR__ . '/resume_templates') ?: (__DIR__ . '/resume_templates');
    $expected = $templates_dir . DIRECTORY_SEPARATOR . $tpl;
    if (!is_file($expected)) {
        echo 'Template file missing: ' . htmlspecialchars($expected); exit;
    }
    // Render the template in an iframe for preview
    $webpath = base_url('resume/resume_templates/' . rawurlencode($tpl));
    ?>
    <!doctype html>
    <html>
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Template Preview - <?php echo htmlspecialchars($tpl); ?></title>
      <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
    </head>
    <body>
      <div class="container">
        <a href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back to dashboard</a>
        <h2>Template Preview: <?php echo htmlspecialchars($tpl); ?></h2>
        <iframe src="<?php echo $webpath; ?>" style="width:100%;height:800px;border:1px solid #ccc"></iframe>
      </div>
    </body>
    </html>
    <?php
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) { echo 'Missing id'; exit; }

$stmt = $pdo->prepare('SELECT * FROM resumes WHERE resume_id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$resume = $stmt->fetch();
if (!$resume) { echo 'Resume not found'; exit; }

$data = json_decode($resume['data'], true);

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Resume Preview - <?php echo htmlspecialchars($resume['title']); ?></title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
</head>
<body>
  <div class="container">
    <a href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back to dashboard</a>
    <div class="resume-card">
      <?php if (!empty($data['resume_html'])) {
        // If manual HTML exists, render it directly (trusted local content)
        echo $data['resume_html'];
      } else {
        if (!empty($data['profile_image'])): ?>
        <img src="<?php echo htmlspecialchars($data['profile_image']); ?>" style="max-width:140px;float:right;margin-left:12px;border-radius:6px">
      <?php endif; ?>
      <h1><?php echo htmlspecialchars($data['full_name'] ?? ''); ?></h1>
      <p class="meta"><?php echo htmlspecialchars($data['email'] ?? '') . ' | ' . htmlspecialchars($data['phone'] ?? ''); ?></p>
      <section>
        <h3>Summary</h3>
        <p><?php echo nl2br(htmlspecialchars($data['summary'] ?? '')); ?></p>
      </section>

      <section>
        <h3>Education</h3>
        <ul>
        <?php foreach ($data['education'] ?? [] as $e): ?>
          <li><?php echo htmlspecialchars(($e['degree'] ?? '') . ' — ' . ($e['school'] ?? '') . ' (' . ($e['year'] ?? '') . ')'); ?></li>
        <?php endforeach; ?>
        </ul>
      </section>

      <section>
        <h3>Experience</h3>
        <ul>
        <?php foreach ($data['experience'] ?? [] as $ex): ?>
          <li><?php echo htmlspecialchars(($ex['role'] ?? '') . ' @ ' . ($ex['company'] ?? '') . ' (' . ($ex['years'] ?? '') . ')'); ?></li>
        <?php endforeach; ?>
        </ul>
      </section>

      <section>
        <h3>Skills</h3>
        <p><?php echo htmlspecialchars(implode(', ', $data['skills'] ?? [])); ?></p>
      </section>
      <?php } ?>
    </div>
  </div>
</body>
</html>
