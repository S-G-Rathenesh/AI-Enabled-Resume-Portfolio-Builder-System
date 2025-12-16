<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

// Editor: load a template file (HTML) or existing resume (by resume_id) into a contenteditable iframe
$template = $_GET['template'] ?? null;
$resume_id = $_GET['resume_id'] ?? null;
$initial_html = '';
$title = '';

if ($resume_id) {
    $stmt = $pdo->prepare('SELECT * FROM resumes WHERE resume_id = ? AND user_id = ?');
    $stmt->execute([$resume_id, $_SESSION['user_id']]);
    $r = $stmt->fetch();
    if (!$r) { echo 'Resume not found'; exit; }
    // prefer structured data->resume_html, fallback to resume_html column
    $data = json_decode($r['data'], true);
    if (!empty($data['resume_html'])) {
        $initial_html = $data['resume_html'];
    } elseif (!empty($r['resume_html'])) {
        $initial_html = $r['resume_html'];
    }
    $title = $r['title'] ?? '';
} elseif ($template) {
    // locate template file (HTML preferred)
    $templates_dir = realpath(__DIR__ . '/resume_templates') ?: (__DIR__ . '/resume_templates');
    $tpl = basename($template);
    $possible = $templates_dir . '/' . $tpl;
    $htmlPath = '';
    if (is_file($possible)) {
        // if file is html, load; if docx/pdf, skip (advanced conversion not implemented here)
        $ext = strtolower(pathinfo($possible, PATHINFO_EXTENSION));
        if ($ext === 'html' || $ext === 'htm') $htmlPath = $possible;
    } else {
        // try by base name .html
        $base = pathinfo($tpl, PATHINFO_FILENAME);
        $candidate = $templates_dir . '/' . $base . '.html';
        if (is_file($candidate)) $htmlPath = $candidate;
    }
    if ($htmlPath && is_file($htmlPath)) {
        $initial_html = file_get_contents($htmlPath);
    } else {
        $initial_html = '<div style="padding:20px;font-family:Arial,Helvetica,sans-serif">Template not available for manual editing.</div>';
    }
}

// sanitize minimal: allow iframe to show HTML; we'll not trust user input here but this is local dev utility
$initial_html_js = json_encode($initial_html);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Resume Editor</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  <style>
    .editor-toolbar { display:flex; gap:8px; margin-bottom:8px; }
    .editor-iframe { width:100%; height:640px; border:1px solid #ccc; }
    .editor-meta { margin-bottom:8px; }
  </style>
</head>
<body>
  <div class="container" style="padding:20px">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <h2>Manual Resume Editor</h2>
      <div>
        <a class="btn-ghost" href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back</a>
      </div>
    </div>

    <div class="editor-meta">
      <label>Title <input id="resume-title" value="<?php echo htmlspecialchars($title); ?>" class="field-input" style="width:320px"></label>
    </div>

    <div class="editor-toolbar">
      <button id="boldBtn" class="btn">Bold</button>
      <button id="italicBtn" class="btn">Italic</button>
      <button id="linkBtn" class="btn">Insert Link</button>
      <button id="saveBtn" class="btn-primary">Save</button>
      <button id="saveCloseBtn" class="btn">Save & Close</button>
    </div>

    <iframe id="editorFrame" class="editor-iframe"></iframe>

    <p style="margin-top:8px;color:#666">Tip: Use the toolbar to apply simple formatting. This is a lightweight manual editor for HTML templates.</p>
  </div>

  <script>
    const initialHtml = <?php echo $initial_html_js; ?>;
    const frame = document.getElementById('editorFrame');

    function initFrame() {
      const doc = frame.contentDocument || frame.contentWindow.document;
      doc.open();
      doc.write(initialHtml);
      doc.close();
      // make editable
      doc.body.contentEditable = true;
      doc.designMode = 'on';
    }
    frame.addEventListener('load', ()=>{
      try { initFrame(); } catch(e){ console.error(e); }
    });
    // for some browsers, write immediately
    initFrame();

    function exec(cmd, arg) {
      const win = frame.contentWindow;
      win.focus();
      win.document.execCommand(cmd, false, arg || null);
      win.focus();
    }

    document.getElementById('boldBtn').addEventListener('click', ()=> exec('bold'));
    document.getElementById('italicBtn').addEventListener('click', ()=> exec('italic'));
    document.getElementById('linkBtn').addEventListener('click', ()=> {
      const url = prompt('Enter URL'); if (!url) return; exec('createLink', url);
    });

    async function save(keepOpen) {
      const titleEl = document.getElementById('resume-title');
      const title = titleEl.value || 'Untitled';
      const html = frame.contentDocument.documentElement.outerHTML;
      const payload = { title: title, data: { resume_html: html } };
      try {
        let url = '<?php echo base_url('api/save_resume.php'); ?>';
        let method = 'POST';
        let body = JSON.stringify(payload);
        // if editing existing resume, call update API
        const resumeId = <?php echo json_encode($resume_id ?: null); ?>;
        if (resumeId) {
          url = '<?php echo base_url('api/update_resume.php'); ?>';
          body = JSON.stringify({ id: resumeId, title: title, data: { resume_html: html } });
        }
        const res = await fetch(url, { method: method, headers: {'Content-Type':'application/json'}, body: body });
        const j = await res.json();
        if (j.success) {
          alert('Saved');
          if (!resumeId && j.id) {
            // new resume created: update URL to include resume_id for further edits
            history.replaceState(null, '', location.pathname + '?resume_id=' + encodeURIComponent(j.id));
          }
          if (!keepOpen) location.href = '<?php echo base_url('dashboard/dashboard.php'); ?>';
        } else {
          alert('Save failed: ' + (j.error || 'unknown'));
        }
      } catch (e) {
        alert('Save error: ' + e.message);
      }
    }

    document.getElementById('saveBtn').addEventListener('click', ()=> save(true));
    document.getElementById('saveCloseBtn').addEventListener('click', ()=> save(false));
  </script>
</body>
</html>
