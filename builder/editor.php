
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

// New modern editor (Bootstrap + SortableJS)
$user_id = $_SESSION['user_id'];
$template = $_GET['template'] ?? null;
$id = $_GET['id'] ?? null;

// Templates now live under /templates/resumes/template_x
$templates_dir = realpath(__DIR__ . '/../templates/resumes');

function create_user_resume_from_template($pdo, $user_id, $template) {
    $templates_dir = realpath(__DIR__ . '/../templates/resumes');
    $tplDir = $templates_dir . '/' . basename($template);
    if (!is_dir($tplDir)) return [false, 'Template not found'];

    $title = ucfirst(str_replace(['_','-'], ' ', basename($template)));
    try {
        $stmt = $pdo->prepare('INSERT INTO user_resumes (user_id, template_id, resume_title, resume_html, resume_json, last_updated) VALUES (?, ?, ?, ?, ?, NOW())');
        $emptyJson = json_encode(['template'=>$template]);
        $stmt->execute([$user_id, $template, $title, '', $emptyJson]);
        $resume_id = $pdo->lastInsertId();
    } catch (Throwable $e) {
        // fallback: try resumes table
        $stmt = $pdo->prepare('INSERT INTO resumes (user_id, title, resume_html, created_at, data) VALUES (?, ?, ?, NOW(), ?)');
        $stmt->execute([$user_id, $title, '', json_encode(['template'=>$template])]);
        $resume_id = $pdo->lastInsertId();
    }

    // create user folder
    $userDir = __DIR__ . '/../users/' . $user_id . '/resumes/' . $resume_id;
    if (!is_dir($userDir)) @mkdir($userDir, 0755, true);
    // copy template HTML/CSS
    foreach (glob($tplDir . '/*') as $f) {
        if (is_file($f)) copy($f, $userDir . '/' . basename($f));
    }
    file_put_contents($userDir . '/meta.json', json_encode(['template'=>$template,'created'=>time()]));
    return [$resume_id, null];
}

if ($template && !$id) {
    list($rid, $err) = create_user_resume_from_template($pdo, $user_id, $template);
    if ($rid === false) {
        $_SESSION['flash'] = ['type'=>'error','message'=>'Template not found: '.htmlspecialchars($template)];
        header('Location: ' . base_url('dashboard/dashboard.php'));
        exit;
    }
    header('Location: ' . base_url('builder/editor.php') . '?id=' . urlencode($rid));
    exit;
}

if (!$id) { header('Location: ' . base_url('dashboard/dashboard.php')); exit; }

// load resume from user_resumes or fallback to resumes
$stmt = $pdo->prepare('SELECT * FROM user_resumes WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $user_id]);
$r = $stmt->fetch();
if (!$r) {
    $stmt2 = $pdo->prepare('SELECT * FROM resumes WHERE resume_id = ? AND user_id = ?');
    $stmt2->execute([$id, $user_id]);
    $r = $stmt2->fetch();
}
if (!$r) { echo 'Resume not found'; exit; }

$resume_html = $r['resume_html'] ?? '';
$resume_json = $r['resume_json'] ?? $r['data'] ?? '';
$templateUsed = $r['template_id'] ?? json_decode($resume_json, true)['template'] ?? null;

$userResumeDir = __DIR__ . '/../users/' . $user_id . '/resumes/' . $id;
$templateHtmlPath = null;
if (is_file($userResumeDir . '/index.html')) $templateHtmlPath = base_url('users/' . $user_id . '/resumes/' . $id . '/index.html');
elseif ($templateUsed && is_file(__DIR__ . '/../templates/resumes/' . $templateUsed . '/index.html')) $templateHtmlPath = base_url('templates/resumes/' . $templateUsed . '/index.html');

// Serve editor UI
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Resume Editor</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body{background:#f3f4f6}
    .canvas-wrap{background:#e5e7eb;min-height:80vh;display:flex;align-items:center;justify-content:center;padding:24px}
    .page{width:794px;height:1123px;background:white;box-shadow:0 6px 18px rgba(0,0,0,0.08);overflow:auto;padding:28px}
    .floating-toolbar{position:fixed;right:16px;top:120px;width:64px;background:rgba(255,255,255,0.95);border:1px solid #e5e7eb;border-radius:8px;padding:8px;box-shadow:0 4px 12px rgba(0,0,0,0.06)}
    .side-panel{width:260px}
    .section-block{border:1px dashed #d1d5db;padding:8px;margin-bottom:8px;cursor:grab}
    .zoom-controls{display:flex;gap:8px}
  </style>
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
</head>
<body>
  <div class="container-fluid">
    <div class="row py-3">
      <div class="col-2">
        <div class="card p-3 side-panel">
          <h5>Tools</h5>
          <!-- Summary field with AI helper toolbar -->
          <div class="mb-3">
            <label class="form-label">Summary</label>
            <textarea name="summary" id="summaryField" rows="4" class="form-control form-control-sm" placeholder="Write a short professional summary..."></textarea>
            <div id="summaryAiMsg" class="small text-danger mt-1" style="display:none"></div>
            <div class="d-flex gap-2 mt-2 ai-toolbar" id="summaryAiToolbar" style="flex-wrap:wrap">
              <button class="btn btn-sm btn-outline-secondary ai-btn" data-mode="improve">✍ Improve Summary</button>
              <button class="btn btn-sm btn-outline-secondary ai-btn" data-mode="professional">Make this professional</button>
              <button class="btn btn-sm btn-outline-secondary ai-btn" data-mode="ats">Rewrite for ATS</button>
            </div>
          </div>
          <div class="mb-2"><button id="addText" class="btn btn-sm btn-outline-primary w-100">Add Text</button></div>
          <div class="mb-2"><button id="addSection" class="btn btn-sm btn-outline-secondary w-100">Add Section</button></div>
          <div class="mb-2"><label class="form-label">Font</label><select id="fontFamily" class="form-select form-select-sm"><option value="Arial">Arial</option><option value="Georgia">Georgia</option><option value="Helvetica">Helvetica</option></select></div>
          <div class="mb-2"><label class="form-label">Size</label><select id="fontSize" class="form-select form-select-sm"><option>12px</option><option selected>14px</option><option>16px</option><option>18px</option></select></div>
          <div class="mb-2"><label class="form-label">Color</label><input type="color" id="fontColor" class="form-control form-control-color p-0" value="#111111"></div>
          <div class="mb-2"><label class="form-label">Upload Photo</label><input id="uploadPhoto" type="file" accept="image/*" class="form-control form-control-sm"></div>
          <hr class="my-3">
          <h6>Dynamic Sections</h6>
          <div class="mb-2"><button id="addExperience" class="btn btn-sm btn-outline-info w-100">➕ Add Experience</button></div>
          <div class="mb-2"><button id="addProject" class="btn btn-sm btn-outline-info w-100">➕ Add Project</button></div>
          <div class="mb-2"><button id="addCertification" class="btn btn-sm btn-outline-info w-100">➕ Add Certification</button></div>
          <div class="mb-2"><button id="addAchievement" class="btn btn-sm btn-outline-info w-100">➕ Add Achievement</button></div>
          <div class="mb-2"><button id="addLanguage" class="btn btn-sm btn-outline-info w-100">➕ Add Language</button></div>
          <div class="mb-2"><button id="addInterest" class="btn btn-sm btn-outline-info w-100">➕ Add Interest</button></div>
          <div class="mt-3"><button id="saveBtn" class="btn btn-primary w-100">Save</button></div>
          <div class="mt-2"><button id="exportPdf" class="btn btn-outline-dark w-100">Export PDF</button></div>
          <div class="mt-2"><button id="exportDocx" class="btn btn-outline-success w-100">Export DOCX</button></div>
        </div>
      </div>
      <div class="col-8">
        <div class="canvas-wrap">
          <div class="page" id="page">
            <!-- editable content -->
            <?php if ($resume_html): echo $resume_html; elseif ($templateHtmlPath): ?>
              <iframe id="tplFrame" src="<?php echo $templateHtmlPath; ?>" style="width:100%;height:100%;border:0"></iframe>
            <?php else: ?>
              <div id="blocks" class="mb-3">
                <div class="section-block" data-type="personal"><h4>Personal Info</h4><div contenteditable="true">Name, Title, Contact</div></div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-2">
        <div class="card p-3">
          <h6>Preview & Controls</h6>
          <div class="zoom-controls mt-2">
            <button class="btn btn-sm btn-light" data-zoom="75">75%</button>
            <button class="btn btn-sm btn-light" data-zoom="100">100%</button>
            <button class="btn btn-sm btn-light" data-zoom="125">125%</button>
          </div>
          <hr>
          <h6>Sections</h6>
          <div id="sectionsList" class="mt-2">
            <!-- dynamically filled -->
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="floating-toolbar">
    <button id="boldBtn" class="btn btn-sm"><i class="fa fa-bold"></i></button>
    <button id="italicBtn" class="btn btn-sm"><i class="fa fa-italic"></i></button>
    <button id="colorBtn" class="btn btn-sm" title="Color"><i class="fa fa-palette"></i></button>
  </div>

  <script>
    // basic client-side editor interactions
    document.addEventListener('DOMContentLoaded', function(){
      const page = document.getElementById('page');
      const blocks = document.getElementById('blocks') || null;
      // Make blocks sortable
      if (blocks) {
        new Sortable(blocks, { animation:150, handle:'.section-block' });
      }

      document.getElementById('addText').addEventListener('click', ()=>{
        const el = document.createElement('div'); el.className='section-block'; el.innerHTML='<div contenteditable="true">New text</div>';
        (blocks || page).appendChild(el);
      });

      document.getElementById('addSection').addEventListener('click', ()=>{
        const choice = prompt('Enter section name (e.g. Experience, Education)');
        if (!choice) return;
        const el = document.createElement('div'); el.className='section-block'; el.innerHTML='<h4>'+choice+'</h4><div contenteditable="true">Add content...</div>';
        (blocks || page).appendChild(el);
      });

      // Dynamic section builders
      document.getElementById('addExperience').addEventListener('click', ()=>{
        const el = document.createElement('div'); el.className='section-block'; el.innerHTML=`
          <h4>Experience</h4>
          <div><label>Company:</label> <input type="text" class="form-control form-control-sm" placeholder="Company Name"></div>
          <div><label>Position:</label> <input type="text" class="form-control form-control-sm" placeholder="Job Title"></div>
          <div><label>Duration:</label> <input type="text" class="form-control form-control-sm" placeholder="2020-Present"></div>
          <div><label>Description:</label> <textarea class="form-control form-control-sm" rows="2" placeholder="Role details"></textarea></div>
        `; (blocks || page).appendChild(el);
      });

      document.getElementById('addProject').addEventListener('click', ()=>{
        const el = document.createElement('div'); el.className='section-block'; el.innerHTML=`
          <h4>Project</h4>
          <div><label>Title:</label> <input type="text" class="form-control form-control-sm" placeholder="Project Name"></div>
          <div><label>Description:</label> <textarea class="form-control form-control-sm" rows="2" placeholder="Project description"></textarea></div>
          <div><label>Link:</label> <input type="url" class="form-control form-control-sm" placeholder="https://example.com"></div>
        `; (blocks || page).appendChild(el);
      });

      document.getElementById('addCertification').addEventListener('click', ()=>{
        const el = document.createElement('div'); el.className='section-block'; el.innerHTML=`
          <h4>Certification</h4>
          <div><label>Name:</label> <input type="text" class="form-control form-control-sm" placeholder="Certification Name"></div>
          <div><label>Issuer:</label> <input type="text" class="form-control form-control-sm" placeholder="Issuing Organization"></div>
          <div><label>Date:</label> <input type="text" class="form-control form-control-sm" placeholder="2024"></div>
        `; (blocks || page).appendChild(el);
      });

      document.getElementById('addAchievement').addEventListener('click', ()=>{
        const el = document.createElement('div'); el.className='section-block'; el.innerHTML=`
          <h4>Achievement</h4>
          <div><label>Title:</label> <input type="text" class="form-control form-control-sm" placeholder="Achievement Title"></div>
          <div><label>Description:</label> <textarea class="form-control form-control-sm" rows="2" placeholder="Context or impact"></textarea></div>
        `; (blocks || page).appendChild(el);
      });

      document.getElementById('addLanguage').addEventListener('click', ()=>{
        const el = document.createElement('div'); el.className='section-block'; el.innerHTML=`
          <h4>Language</h4>
          <div><label>Language:</label> <input type="text" class="form-control form-control-sm" placeholder="English"></div>
          <div><label>Proficiency:</label> <input type="text" class="form-control form-control-sm" placeholder="Native, Professional, etc."></div>
        `; (blocks || page).appendChild(el);
      });

      document.getElementById('addInterest').addEventListener('click', ()=>{
        const el = document.createElement('div'); el.className='section-block'; el.innerHTML=`
          <h4>Interest</h4>
          <div><label>Interest/Hobby:</label> <input type="text" class="form-control form-control-sm" placeholder="e.g., Cycling, Open-source"></div>
        `; (blocks || page).appendChild(el);
      });

      document.getElementById('saveBtn').addEventListener('click', ()=>{
        const html = page.innerHTML;
        if (!html || !html.trim()) {
          alert('Your resume is empty. Please add some content before saving.');
          return;
        }
        fetch('<?php echo base_url('api/save_resume.php'); ?>', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id: <?php echo json_encode($id); ?>, html: html, template: <?php echo json_encode($templateUsed); ?> }) }).then(r=>r.json()).then(j=>{ if (j.success) alert('✓ Resume saved successfully'); else alert('Save failed: '+(j.error||'unknown')) }).catch(e=>alert('Save error:'+e.message));
      });

      document.getElementById('exportPdf').addEventListener('click', ()=>{
        const html = page.innerHTML;
        if (!html || !html.trim()) {
          alert('Your resume is empty. Please add content and save before exporting.');
          return;
        }
        window.location = '<?php echo base_url('backend/export_pdf.php'); ?>?id=' + encodeURIComponent(<?php echo json_encode($id); ?>);
      });
      document.getElementById('exportDocx').addEventListener('click', ()=>{
        const html = page.innerHTML;
        if (!html || !html.trim()) {
          alert('Your resume is empty. Please add content and save before exporting.');
          return;
        }
        window.location = '<?php echo base_url('backend/export_word.php'); ?>?id=' + encodeURIComponent(<?php echo json_encode($id); ?>);
      });
      // upload photo
      document.getElementById('uploadPhoto').addEventListener('change', function(){
        const f = this.files[0]; if (!f) return; const reader = new FileReader(); reader.onload = ()=>{
          const img = document.createElement('img'); img.src = reader.result; img.style.maxWidth='120px'; img.style.borderRadius='6px';
          (blocks || page).insertBefore(img, (blocks||page).firstChild);
        }; reader.readAsDataURL(f);
      });
      // zoom
      document.querySelectorAll('[data-zoom]').forEach(btn=>btn.addEventListener('click', ()=>{ document.querySelector('.page').style.transform = 'scale('+(btn.getAttribute('data-zoom')/100)+')'; }));
    });
  </script>
  <!-- AI helper script: reusable attachAiToolbar(textareaElement, sectionName) -->
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const endpoint = <?php echo json_encode(base_url('api/ai_suggest.php')); ?>;

      const createMessageEl = (refEl) => {
        const el = document.createElement('div');
        el.className = 'small text-danger mt-1';
        el.style.display = 'none';
        refEl.parentNode.insertBefore(el, refEl.nextSibling);
        return el;
      };

      const attachAiToolbar = (textareaEl, sectionName) => {
        if (!textareaEl) return;
        const toolbar = document.getElementById(textareaEl.id + 'AiToolbar') || document.getElementById('summaryAiToolbar');
        const msgEl = document.getElementById(textareaEl.id + 'AiMsg') || document.getElementById('summaryAiMsg') || createMessageEl(textareaEl);

        const buttons = toolbar.querySelectorAll('.ai-btn');
        buttons.forEach(btn => {
          const originalText = btn.innerText;
          btn.addEventListener('click', async (e) => {
            e.preventDefault();
            msgEl.style.display = 'none';
            const mode = btn.getAttribute('data-mode');
            const text = textareaEl.value.trim();
            if (!text) {
              msgEl.innerText = 'Nothing to improve. Please type something first.';
              msgEl.style.display = 'block';
              return;
            }

            // loading state
            btn.disabled = true;
            btn.innerText = 'Working...';

            try {
              const res = await fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ section: sectionName, text: text, mode: mode })
              });
              if (!res.ok) {
                const err = await res.json().catch(()=>({ error: 'Unknown error' }));
                throw new Error(err.error || ('HTTP ' + res.status));
              }
              const data = await res.json();
              if (data && data.suggestion) {
                textareaEl.value = data.suggestion;
                msgEl.style.display = 'none';
              } else {
                throw new Error('No suggestion returned');
              }
            } catch (err) {
              msgEl.innerText = 'AI suggestion failed. Please try again.';
              msgEl.style.display = 'block';
              console.error('AI suggestion error:', err);
            } finally {
              btn.disabled = false;
              btn.innerText = originalText;
            }
          });
        });
      };

      // Attach to the Summary field only for now
      const summaryField = document.getElementById('summaryField');
      if (summaryField) attachAiToolbar(summaryField, 'summary');
      // Expose for future use (no globals except this single object)
      window.ResumeAiHelper = { attachAiToolbar };
    });
  </script>
</body>
</html>
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: ' . base_url('dashboard/dashboard.php')); exit; }

$stmt = $pdo->prepare('SELECT * FROM resumes WHERE resume_id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$r = $stmt->fetch();
if (!$r) { echo 'Resume not found'; exit; }

// Attempt to locate template file from uploads metadata if present
$metaPath = __DIR__ . '/../uploads/resume_' . $id . '_meta.json';
$templateUrl = null;
if (is_file($metaPath)) {
    $meta = json_decode(file_get_contents($metaPath), true);
    if (!empty($meta['template_file'])) $templateUrl = base_url($meta['template_file']);
}

// Fallback: if resume_html stored in data JSON, use it
$data = json_decode($r['data'] ?? '{}', true);
$initial_html = $data['resume_html'] ?? '';

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Builder Editor</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  <style>.editor-actions{margin-bottom:12px}.docx-container{border:1px solid #ccc;padding:12px;min-height:480px}</style>
  <!-- docx-preview from unpkg CDN -->
  <script src="https://unpkg.com/docx-preview/dist/docx-preview.min.js"></script>
</head>
<body>
  <div class="container" style="padding:20px">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <h2>Document Builder</h2>
      <div>
        <a class="btn-ghost" href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back</a>
      </div>
    </div>

    <div class="editor-actions">
      <button id="saveBtn" class="btn-primary">Save</button>
      <a id="downloadDocx" class="btn">Download DOCX</a>
      <a id="downloadPdf" class="btn">Download PDF</a>
    </div>

    <div id="docxRoot" class="docx-container">Loading document...</div>
  </div>

  <script>
    const resumeId = <?php echo json_encode($id); ?>;
    const docxUrl = <?php echo json_encode($templateUrl); ?>;
    const initialHtml = <?php echo json_encode($initial_html); ?>;

    async function loadDocx(url) {
      try {
        const r = await fetch(url);
        const blob = await r.blob();
        const container = document.getElementById('docxRoot');
        container.innerHTML = '';
        window.docx.renderAsync(blob, container, null, { convertImage: docx.PolygonUtils.convertImage }).catch(console.error);
      } catch (e) { console.error(e); document.getElementById('docxRoot').innerText = 'Failed to load document.'; }
    }

    // If we have stored edited HTML, render it as editable
    if (initialHtml) {
      const c = document.getElementById('docxRoot');
      c.innerHTML = initialHtml;
      c.contentEditable = true;
    } else if (docxUrl) {
      loadDocx(docxUrl);
      // After load, make editable by enabling contentEditable on container
      setTimeout(()=>{ document.getElementById('docxRoot').contentEditable = true; }, 1200);
    } else {
      document.getElementById('docxRoot').innerText = 'No template available.';
    }

    document.getElementById('saveBtn').addEventListener('click', async ()=>{
      const html = document.getElementById('docxRoot').innerHTML;
      try {
        const res = await fetch('<?php echo base_url('api/resume/saveDocx.php'); ?>', { method: 'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id: resumeId, html: html }) });
        const j = await res.json();
        if (j.success) alert('Saved'); else alert('Save failed: ' + (j.error || 'unknown'));
      } catch(e){ alert('Save error: ' + e.message); }
    });

    document.getElementById('downloadPdf').addEventListener('click', ()=>{
      window.location = '<?php echo base_url('api/resume/exportPdf.php'); ?>?id=' + encodeURIComponent(resumeId);
    });
    document.getElementById('downloadDocx').addEventListener('click', ()=>{
      window.location = '<?php echo base_url('api/resume/exportDocx.php'); ?>?id=' + encodeURIComponent(resumeId);
    });
  </script>
</body>
</html>
