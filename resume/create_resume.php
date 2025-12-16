<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/utils.php';
// Ensure session is available for flash messages
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_login();

$templates_dir = realpath(__DIR__ . '/resume_templates') ?: (__DIR__ . '/resume_templates');
$available_templates = [];
$selected_template = null;
$template_error = null;
// Use helper to build a map: basename -> ['html'=>path, 'docx'=>path, 'pdf'=>path]
if (is_dir($templates_dir)) {
  $templates_map = get_templates_map($templates_dir);
  foreach ($templates_map as $base => $entry) {
    $available_templates[$base] = $entry; // keep the file types for UI badges
  }
}

// If a template was passed via GET, prefer it (resolve to a base name)
if (!empty($_GET['template'])) {
  $tpl_in = basename($_GET['template']);
  $tpl_base = pathinfo($tpl_in, PATHINFO_FILENAME);
  if ($tpl_base === '') $tpl_base = $tpl_in;
  if (isset($available_templates[$tpl_base])) {
    $selected_template = $tpl_base;
  } else {
    $template_error = 'Template not found: ' . htmlspecialchars($tpl_in);
  }
}

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Resume</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  <link rel="stylesheet" href="<?php echo base_url('assets/css/dashboard.css'); ?>">
</head>
<body>
  <div class="container" style="padding:28px">
    <h2>Create Resume</h2>
    <?php if (!empty($_SESSION['flash'])): ?>
      <?php $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div style="padding:10px;margin-bottom:12px;border-radius:4px;background:<?php echo ($f['type']==='error')? '#fdecea' : '#e6f4ea'; ?>;color:<?php echo ($f['type']==='error')? '#a00' : '#085c26'; ?>;border:1px solid <?php echo ($f['type']==='error')? '#f5c6cb' : '#b7e3c4'; ?>">
        <?php echo htmlspecialchars($f['message']); ?>
      </div>
    <?php endif; ?>
    <p>Select a template to start editing it directly in the document builder.</p>
    <div>
      <label>Template
          <?php if (!empty($selected_template)): ?>
            <div style="margin:6px 0;padding:8px;background:#f7f7f7;border:1px solid #e1e1e1;border-radius:4px;">
              <strong><?php echo htmlspecialchars($selected_template); ?></strong>
            </div>
            <input type="hidden" name="template" value="<?php echo htmlspecialchars($selected_template); ?>">
          <?php else: ?>
            <select name="template" required>
              <option value="">-- Select template --</option>
              <?php foreach ($available_templates as $base => $entry): ?>
                <?php
                  $label = $base;
                ?>
                <option value="<?php echo htmlspecialchars($base); ?>"><?php echo htmlspecialchars($label); ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
          <?php if (!empty($template_error)): ?>
            <div style="color:#a00;margin-top:8px;font-size:0.95em"><?php echo htmlspecialchars($template_error); ?></div>
          <?php endif; ?>
        </label>
      </div>

      <div style="margin-top:14px;text-align:right">
        <a id="open-editor" class="btn-primary">Open in Manual Editor</a>
        <a href="<?php echo base_url('dashboard/dashboard.php'); ?>" class="btn-ghost" style="margin-left:8px">Cancel</a>
      </div>
    </div>
  </div>
  <script>
    // Open the manual editor with the selected template (if any)
    (function(){
      const openBtn = document.getElementById('open-editor');
      if (!openBtn) return;
      openBtn.addEventListener('click', function(e){
        e.preventDefault();
        // try to find selected template value
        const sel = document.querySelector('select[name="template"]');
        let tpl = null;
        if (sel && sel.value) tpl = sel.value;
        // if hidden input exists for preselected template
        const hidden = document.querySelector('input[name="template"][type="hidden"]');
        if (!tpl && hidden) tpl = hidden.value;
        if (!tpl) {
          alert('Please select a template first.');
          return;
        }
        // open builder start route which will create resume and redirect to editor
        // use path relative to this page to avoid base_url duplication
        const url = '../builder/start.php' + '?template=' + encodeURIComponent(tpl);
        window.location.href = url;
      });
    })();
  </script>
</body>
</html>
