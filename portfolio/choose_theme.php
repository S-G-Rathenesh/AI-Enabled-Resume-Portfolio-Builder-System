<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$theme = $_GET['theme'] ?? null;
if (!$theme) {
    // If no theme provided, redirect back to dashboard
    header('Location: ' . base_url('dashboard/dashboard.php'));
    exit;
}

$theme_safe = basename($theme);
$preview_web = base_url('assets/img/placeholder-template.png');
$preview_dir = __DIR__ . '/themes_preview';
// try exact filename first (png/jpg/jpeg), then attempt normalized lookup to handle files with spaces
if (is_dir($preview_dir)) {
  $candidates = [ $preview_dir . '/' . $theme_safe . '.png', $preview_dir . '/' . $theme_safe . '.jpg', $preview_dir . '/' . $theme_safe . '.jpeg' ];
  foreach ($candidates as $p) { if (is_file($p)) { $preview_web = base_url('portfolio/themes_preview/' . rawurlencode(basename($p))); break; } }
  if ($preview_web === base_url('assets/img/placeholder-template.png')) {
    // normalized lookup
    $normTarget = strtolower(str_replace(' ', '', $theme_safe));
    foreach (scandir($preview_dir) as $pv) {
      if ($pv === '.' || $pv === '..') continue;
      $pvBase = pathinfo($pv, PATHINFO_FILENAME);
      if (strtolower(str_replace(' ', '', $pvBase)) === $normTarget) {
        $preview_web = base_url('portfolio/themes_preview/' . rawurlencode($pv));
        break;
      }
    }
  }
}

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Select Theme — <?php echo htmlspecialchars($theme_safe); ?></title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  <link rel="stylesheet" href="<?php echo base_url('assets/css/dashboard.css'); ?>">
  <style>
    :root {
      --bg-primary: #F8FAFF;
      --bg-secondary: #FFFFFF;
      --text-primary: #111827;
      --text-secondary: #6B7280;
      --border: #E5E7EB;
    }
    html[data-theme="dark"] {
      --bg-primary: #1A1F35;
      --bg-secondary: #262E45;
      --text-primary: #E8EDF7;
      --text-secondary: #B8C5D6;
      --border: #3D4556;
    }
    /* Centered upload card */
    body,html{height:100%;margin:0;background:var(--bg-primary);color:var(--text-primary);transition:background-color 0.3s ease, color 0.3s ease}
    .upload-page{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:28px;background:var(--bg-primary)}
    .upload-card{width:920px;max-width:96%;display:flex;flex-direction:column;gap:18px;padding:28px;border-radius:14px;background:var(--bg-secondary);box-shadow:0 30px 80px rgba(11,22,40,0.06);border:1px solid var(--border)}
    .theme-preview{display:flex;gap:18px;align-items:center}
    .theme-preview img{width:160px;height:100px;object-fit:cover;border-radius:10px;box-shadow:0 12px 30px rgba(8,20,40,0.06)}
    .theme-meta h2{margin:0;font-size:20px;color:var(--text-primary)}
    .theme-meta div{color:var(--text-secondary)}
    .drop-area{border:2px dashed var(--border);border-radius:12px;padding:36px;text-align:center;background:var(--bg-primary);transition:box-shadow .18s,transform .18s;border-radius:12px}
    .drop-area.dragover{box-shadow:0 20px 50px rgba(6,182,212,0.08);transform:translateY(-6px)}
    .drop-area .icon{width:56px;height:56px;margin:0 auto 14px;background:linear-gradient(90deg,#7c3aed,#06b6d4);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700}
    .drop-area p{margin:0;color:var(--text-primary)}
    .drop-area .subtext{color:var(--text-secondary) !important}
    .controls{display:flex;gap:12px;align-items:center;justify-content:center}
    .file-input{display:none}
    .btn-file{background:var(--bg-secondary);border:1px solid var(--border);padding:10px 14px;border-radius:10px;color:var(--text-primary)}
    .generate-btn{min-width:220px}
    .filename{font-size:13px;color:var(--text-secondary);margin-top:8px;text-align:center}
    @media (max-width:720px){ .upload-card{padding:18px} .theme-preview{flex-direction:column;align-items:flex-start} .theme-preview img{width:100%;height:140px} }
  </style>
</head>
<body>
  <div class="upload-page">
    <div class="upload-card">
      <div class="theme-preview">
        <img src="<?php echo htmlspecialchars($preview_web); ?>" alt="<?php echo htmlspecialchars($theme_safe); ?> preview">
        <div class="theme-meta">
          <h2><?php echo htmlspecialchars(ucwords(str_replace(['-','_'], ' ', $theme_safe))); ?></h2>
          <div style="color:#64748b">Upload your resume to generate a portfolio for this theme.</div>
        </div>
      </div>

      <div id="dropArea" class="drop-area" role="button" tabindex="0">
        <div class="icon">⇪</div>
        <p><strong>Drag & Drop your resume here</strong></p>
        <p class="subtext" style="color:#64748b">Accepted: PDF, DOCX</p>
        <div class="filename" id="fileName">No file selected</div>
      </div>

      <div class="controls">
        <label class="btn-file btn" for="resumeFile">Browse files</label>
        <input id="resumeFile" class="file-input" type="file" accept=".pdf,.docx" />
        <button id="generateBtn" class="btn btn-primary generate-btn" disabled>Generate Portfolio</button>
      </div>

      <form id="uploadForm" action="<?php echo base_url('portfolio/upload_resume.php'); ?>" method="post" enctype="multipart/form-data" style="display:none">
        <input type="hidden" name="theme" value="<?php echo htmlspecialchars($theme_safe); ?>">
        <input type="file" name="resume_file" id="hiddenFileInput">
      </form>
    </div>
  </div>

  <script>
    (function(){
      const dropArea = document.getElementById('dropArea');
      const fileInput = document.getElementById('resumeFile');
      const hiddenFile = document.getElementById('hiddenFileInput');
      const fileNameLabel = document.getElementById('fileName');
      const generateBtn = document.getElementById('generateBtn');

      function preventDefaults(e){ e.preventDefault(); e.stopPropagation(); }
      ['dragenter','dragover','dragleave','drop'].forEach(evt=> dropArea.addEventListener(evt, preventDefaults, false));

      ['dragenter','dragover'].forEach(evt=> dropArea.addEventListener(evt, ()=> dropArea.classList.add('dragover')));
      ['dragleave','drop'].forEach(evt=> dropArea.addEventListener(evt, ()=> dropArea.classList.remove('dragover')));

      dropArea.addEventListener('drop', (e)=>{
        const dt = e.dataTransfer; const files = dt.files; handleFiles(files);
      });

      fileInput.addEventListener('change', (e)=>{ handleFiles(e.target.files); });

      function handleFiles(files){
        if(!files || !files.length) return;
        const f = files[0];
        const allowed = ['application/pdf','application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/msword'];
        if (!allowed.includes(f.type) && !f.name.match(/\.docx$|\.pdf$/i)){
          alert('Unsupported file type. Please upload a PDF or DOCX.'); return;
        }
        fileNameLabel.textContent = f.name;
        // set hidden input file for form submission
        try{
          const dataTransfer = new DataTransfer();
          dataTransfer.items.add(f);
          hiddenFile.files = dataTransfer.files;
        } catch(err){
          // fallback: store in variable and upload via fetch
          window._pendingFile = f;
        }
        generateBtn.disabled = false;
      }

      generateBtn.addEventListener('click', function(){
        // submit the hidden form (will POST to upload_resume.php which handles the upload)
        if (!(hiddenFile.files && hiddenFile.files.length) && !window._pendingFile) { alert('No file selected'); return; }
        // ensure hidden input has the file (already set in handleFiles)
        document.getElementById('uploadForm').submit();
        generateBtn.disabled = true; generateBtn.textContent = 'Uploading...';
      });

      // accessibility: allow click on dropArea to open file picker
      dropArea.addEventListener('click', ()=> fileInput.click());
      dropArea.addEventListener('keydown', (e)=>{ if(e.key==='Enter' || e.key===' ') fileInput.click(); });
    })();
  </script>
</body>
</html>
