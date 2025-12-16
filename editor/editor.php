<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$template = $_GET['template'] ?? null;
$previewOnly = isset($_GET['preview']);

$templates_dir_candidates = [
    __DIR__ . '/../resume/resume_templates',
    __DIR__ . '/../resume_templates',
];
$baseDir = null; foreach ($templates_dir_candidates as $c) if (is_dir($c)) { $baseDir = realpath($c); break; }

$meta = ['name' => '', 'description' => '', 'preview' => null, 'slug' => $template];
if ($template && $baseDir) {
    $tplDir = $baseDir . DIRECTORY_SEPARATOR . basename($template);
    if (is_dir($tplDir)) {
        $cfg = $tplDir . DIRECTORY_SEPARATOR . 'config.json';
        if (is_file($cfg)) {
            $j = @json_decode(@file_get_contents($cfg), true);
            if (is_array($j)) { $meta['name'] = $j['name'] ?? $meta['name']; $meta['description'] = $j['description'] ?? $meta['description']; }
        }
        foreach (['preview.png','preview.jpg','preview.jpeg','preview.webp'] as $p) {
            if (is_file($tplDir . DIRECTORY_SEPARATOR . $p)) { $meta['preview'] = 'resume/resume_templates/' . rawurlencode(basename($template)) . '/' . $p; break; }
        }
    }
}

// sample default content
$sample = [
  'name' => 'Your Name',
  'summary' => 'Innovative developer with expertise in modern web stacks, automation, and scalable applications.',
  'experience' => 'Software Engineer – Developed secure APIs, automated workflows, and improved platform reliability.',
  'skills' => 'JavaScript • PHP • Node.js • React • SQL • AWS',
  'education' => 'B.Tech Computer Science — XYZ University',
];

// If template.json exists in the template folder, use its sections as sample fields
if ($template && $baseDir) {
    $tplJson = $baseDir . DIRECTORY_SEPARATOR . basename($template) . DIRECTORY_SEPARATOR . 'template.json';
    if (is_file($tplJson)) {
        $tj = @json_decode(@file_get_contents($tplJson), true);
        if (is_array($tj) && !empty($tj['sections'])) {
            $s = $tj['sections'];
            $sample['name'] = $s['name'] ?? $sample['name'];
            $sample['title'] = $s['title'] ?? ($s['headline'] ?? ($sample['title'] ?? ''));
            $sample['summary'] = $s['summary'] ?? $sample['summary'];
            $sample['experience'] = $s['experience'] ?? $sample['experience'];
            $sample['skills'] = $s['skills'] ?? $sample['skills'];
            $sample['education'] = $s['education'] ?? $sample['education'];
        }
    }
}

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Editor — <?php echo htmlspecialchars($meta['name'] ?: ($template ?: 'Template')); ?></title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/editor.css'); ?>">
  
  <!-- Client-Side Libraries -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/docx@8.5.0/build/index.js"></script>
  
  <script>window.BASE_URL = '<?php echo rtrim(base_url(''),"/"); ?>';</script>
  <script defer src="<?php echo base_url('assets/js/editor.js'); ?>"></script>
  <style>.topbar{display:flex;justify-content:space-between;align-items:center;padding:12px 20px;background:#fff;border-bottom:1px solid #eef2ff}</style>
</head>
<body>
  <div class="topbar">
    <div><strong>Editor</strong> — <?php echo htmlspecialchars($meta['name'] ?: $template); ?></div>
    <div><a href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back</a></div>
  </div>
  <div class="editor-root">
    <aside class="editor-form">
      <div class="field-row"><label>Name</label><input id="field-name" value="<?php echo htmlspecialchars($sample['name']); ?>"></div>
      <div class="field-row"><label>Summary</label><textarea id="field-summary"><?php echo htmlspecialchars($sample['summary']); ?></textarea></div>
      <div class="field-row"><label>Experience</label><textarea id="field-experience"><?php echo htmlspecialchars($sample['experience']); ?></textarea></div>
      <div class="field-row"><label>Skills</label><input id="field-skills" value="<?php echo htmlspecialchars($sample['skills']); ?>"></div>
      <div class="field-row"><label>Education</label><input id="field-education" value="<?php echo htmlspecialchars($sample['education']); ?>"></div>
      <div class="actions">
        <button id="save-btn" class="btn btn-primary" onclick="document.getElementById('saveBtn') && document.getElementById('saveBtn').click();">Save</button>
        <button id="export-pdf" class="btn">PDF</button>
        <button id="export-docx" class="btn">Word</button>
      </div>
    </aside>

    <section class="editor-preview">
      <?php if ($meta['preview']): ?>
        <div style="margin-bottom:10px"><img src="<?php echo base_url($meta['preview']); ?>" style="max-width:220px;border-radius:8px;box-shadow:0 6px 12px rgba(2,6,23,0.06)"></div>
      <?php endif; ?>
      <div id="live-preview"></div>
    </section>
  </div>

  <form id="saveForm" style="display:none"></form>

<script src="<?php echo base_url('assets/js/ai-actions.js'); ?>"></script>
</body>
</html>
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$user_id = $_SESSION['user_id'];
$template = $_GET['template'] ?? null;
if (!$template) {
        header('Location: ' . base_url('dashboard/dashboard.php'));
        exit;
}

// Template files may be stored as .docx in /templates/ or as html under assets/templates
$templateDocx = __DIR__ . '/../templates/' . basename($template) . '.docx';
$templateHtml = __DIR__ . '/../assets/templates/' . basename($template) . '/index.html';

if (!is_file($templateDocx) && !is_file($templateHtml)) {
        http_response_code(404);
        echo 'Template not found: ' . htmlspecialchars($template);
        exit;
}

// Sample extracted content (placeholder). Replace with real parsing of DOCX when you integrate parser.
$sample = [
        'name' => 'Daniel Gallego',
        'headline' => 'Software Developer | daniel.gallego@email.com | +91 98765 43210',
        'location' => 'Chennai, India',
        'summary' => 'Innovative software developer with 3+ years of experience building web applications, backend APIs, and UI tools. Skilled in JavaScript, React, PHP, Python, and cloud deployment.',
        'skills' => 'React • JavaScript • PHP • Python • SQL • AWS • Node.js',
        'experience' => "Software Engineer — Infosys (2022–Present)\nBuilt full-stack systems reducing process time by 40% and designed REST APIs for enterprise projects.",
        'education' => 'B.Tech – Computer Science — Anna University (2018–2022)'
];

// If HTML template exists, load its contents for preview; otherwise show generated placeholder
$templateHtmlContents = '';
if (is_file($templateHtml)) {
        $templateHtmlContents = file_get_contents($templateHtml);
}

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editor — <?php echo htmlspecialchars($template); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial;background:#f8fbff}
        .glass{background:rgba(255,255,255,0.75);backdrop-filter:blur(6px)}
        .editor-preview{width:100%;height:calc(100vh - 140px);overflow:auto;border-radius:12px;padding:24px;background:white;box-shadow:0 8px 30px rgba(2,6,23,0.06)}
        .field-label{font-size:12px;color:#475569}
        .ai-btn{background:linear-gradient(90deg,#06b6d4,#3b82f6);color:white;padding:6px 10px;border-radius:8px}
        .ai-applied{box-shadow:0 0 0 4px rgba(59,130,246,0.12) !important;border-color:#60a5fa !important}
        /* Simple toast */
        .toast-wrap{position:fixed;right:18px;bottom:22px;z-index:9999}
        .toast{background:#0ea5a4;color:#fff;padding:10px 14px;border-radius:10px;box-shadow:0 10px 30px rgba(2,6,23,0.18);margin-top:8px;font-weight:600}
    </style>
</head>
<body class="p-6">
    <div class="max-w-7xl mx-auto">
        <header class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-poppins font-bold">Editor — <?php echo htmlspecialchars($template); ?></h1>
                <div class="text-sm text-slate-500">Edit the template content inline. Use AI tools to rewrite sections.</div>
            </div>
            <div class="flex items-center gap-3">
                <button id="saveBtn" class="px-4 py-2 bg-green-600 text-white rounded-lg">Save</button>
                <button id="downloadPdf" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Download PDF</button>
                <button id="downloadDocx" class="px-4 py-2 bg-gray-800 text-white rounded-lg">Download DOCX</button>
            </div>
        </header>

        <div class="grid grid-cols-12 gap-6">
            <aside class="col-span-3 glass p-4 rounded-xl">
                <h3 class="font-semibold mb-3">Fields</h3>
                <div class="mb-3">
                    <label class="field-label">Name</label>
                    <input id="f_name" class="w-full mt-1 p-2 rounded border" value="<?php echo htmlspecialchars($sample['name']); ?>">
                </div>
                <div class="mb-3">
                    <label class="field-label">Headline / Contact</label>
                    <textarea id="f_headline" class="w-full mt-1 p-2 rounded border"><?php echo htmlspecialchars($sample['headline'] . ' • ' . $sample['location']); ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="field-label">Summary</label>
                    <textarea id="f_summary" class="w-full mt-1 p-2 rounded border" rows="4"><?php echo htmlspecialchars($sample['summary']); ?></textarea>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button class="ai-btn" data-mode="improve" data-target="f_summary">🧠 Improve</button>
                        <button class="ai-btn" data-mode="professional" data-target="f_summary">🧠 Make Professional</button>
                        <button class="ai-btn" data-mode="ats" data-target="f_summary">🧠 Rewrite for ATS</button>
                        <button class="ai-btn" data-mode="expand" data-target="f_summary">🧠 Expand Details</button>
                        <button class="ai-btn" data-mode="shorten" data-target="f_summary">🧠 Shorten</button>
                        <button class="ai-btn" data-mode="friendly" data-target="f_summary">🧠 Tone: Friendly</button>
                        <button class="ai-btn" data-mode="formal" data-target="f_summary">🧠 Tone: Formal</button>
                        <button class="ai-btn" data-mode="confident" data-target="f_summary">🧠 Tone: Confident</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="field-label">Skills (comma or • separated)</label>
                    <input id="f_skills" class="w-full mt-1 p-2 rounded border" value="<?php echo htmlspecialchars($sample['skills']); ?>">
                </div>
                <div class="mb-3">
                    <label class="field-label">Experience</label>
                    <textarea id="f_experience" class="w-full mt-1 p-2 rounded border" rows="3"><?php echo htmlspecialchars($sample['experience']); ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="field-label">Education</label>
                    <input id="f_education" class="w-full mt-1 p-2 rounded border" value="<?php echo htmlspecialchars($sample['education']); ?>">
                </div>
            </aside>

            <main class="col-span-6">
                <div class="editor-preview" id="preview" contenteditable="false">
                    <?php if ($templateHtmlContents): echo $templateHtmlContents; else: ?>
                        <div style="max-width:760px;margin:0 auto">
                            <header style="margin-bottom:12px">
                                <h2 id="pv_name" style="font-size:22px;margin:0;font-weight:700"><?php echo htmlspecialchars($sample['name']); ?></h2>
                                <div id="pv_headline" style="color:#6b7280;margin-top:6px"><?php echo htmlspecialchars($sample['headline'] . ' • ' . $sample['location']); ?></div>
                            </header>
                            <section style="margin-top:8px">
                                <h4 style="margin:0 0 6px 0">Summary</h4>
                                <p id="pv_summary" style="color:#374151"><?php echo htmlspecialchars($sample['summary']); ?></p>
                            </section>
                            <section style="margin-top:10px">
                                <h4 style="margin:0 0 6px 0">Skills</h4>
                                <div id="pv_skills" style="display:flex;flex-wrap:wrap;gap:6px">
                                    <?php foreach (preg_split('/[•,]/', $sample['skills']) as $s): $s=trim($s); if (!$s) continue; ?>
                                        <span style="background:#eef2ff;color:#0f172a;padding:6px 8px;border-radius:999px;font-size:13px"><?php echo htmlspecialchars($s); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                            <section style="margin-top:12px">
                                <h4 style="margin:0 0 6px 0">Experience</h4>
                                <div id="pv_experience" style="background:#fff;border:1px solid #eef2ff;padding:10px;border-radius:8px"><?php echo nl2br(htmlspecialchars($sample['experience'])); ?></div>
                            </section>
                            <section style="margin-top:12px">
                                <h4 style="margin:0 0 6px 0">Education</h4>
                                <div id="pv_education" style="background:#fff;border:1px solid #f1f5f9;padding:8px;border-radius:8px"><?php echo htmlspecialchars($sample['education']); ?></div>
                            </section>
                        </div>
                    <?php endif; ?>
                </div>
            </main>

            <aside class="col-span-3 glass p-4 rounded-xl">
                <h3 class="font-semibold mb-3">AI Suggestions</h3>
                <div class="text-sm text-slate-500 mb-4">Select a field and use an AI action to rewrite it.</div>
                <div class="space-y-3">
                    <button class="ai-btn w-full" data-mode="improve" id="ai_improve_summary">🧠 Improve Summary</button>
                    <button class="ai-btn w-full" data-mode="professional" id="ai_make_professional">🧠 Make Professional</button>
                    <button class="ai-btn w-full" data-mode="ats" id="ai_rewrite_ats">🧠 Rewrite for ATS</button>
                    <button class="ai-btn w-full" data-mode="expand" id="ai_expand">🧠 Expand Details</button>
                    <button class="ai-btn w-full" data-mode="shorten" id="ai_shorten">🧠 Shorten Concise</button>
                    <div class="grid grid-cols-3 gap-2">
                        <button class="ai-btn" data-mode="friendly" id="ai_tone_friendly">Friendly</button>
                        <button class="ai-btn" data-mode="formal" id="ai_tone_formal">Formal</button>
                        <button class="ai-btn" data-mode="confident" id="ai_tone_confident">Confident</button>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <script>
        // Bind inputs to preview
        const el = id => document.getElementById(id);
        function syncAll(){
            el('pv_name').innerText = el('f_name').value;
            el('pv_headline').innerText = el('f_headline').value;
            el('pv_summary').innerText = el('f_summary').value;
            // skills
            const skills = el('f_skills').value.split(/[•,]/).map(s=>s.trim()).filter(Boolean);
            const pvSkills = el('pv_skills'); pvSkills.innerHTML='';
            skills.forEach(s=>{ const sp=document.createElement('span'); sp.style.cssText='background:#eef2ff;color:#0f172a;padding:6px 8px;border-radius:999px;font-size:13px;margin:2px;'; sp.innerText=s; pvSkills.appendChild(sp); });
            el('pv_experience').innerHTML = el('f_experience').value.replace(/\n/g,'<br>');
            el('pv_education').innerText = el('f_education').value;
        }
        ['f_name','f_headline','f_summary','f_skills','f_experience','f_education'].forEach(id=>{ const i=el(id); i.addEventListener('input', syncAll); });

        // Client-Side AI Processing (No Server Call Required)
        async function processAI(mode, text) {
            if (!window.clientAI) {
                console.warn('AI module not loaded');
                return text;
            }
            try {
                return await window.clientAI.processText(text, mode) || text;
            } catch (error) {
                console.error('AI processing error:', error);
                return text;
            }
        }

        function getFocusedFieldId(){
            const a = document.activeElement;
            if (!a) return null;
            if ((a.tagName === 'INPUT' || a.tagName === 'TEXTAREA') && a.id && a.id.startsWith('f_')) return a.id;
            return null;
        }

        // generic handler: any .ai-btn triggers AI on its target or focused field or summary
        document.querySelectorAll('.ai-btn').forEach(btn=>{
            btn.addEventListener('click', async ()=>{
                const mode = btn.getAttribute('data-mode') || btn.getAttribute('data-instruction') || btn.innerText.toLowerCase();
                const explicit = btn.getAttribute('data-target');
                const targetId = explicit || getFocusedFieldId() || 'f_summary';
                const fld = el(targetId);
                if (!fld) { alert('No editable field found'); return; }
                if (!fld.value || !fld.value.trim()) { if (!confirm('Field is empty — run AI anyway?')) return; }
                const original = fld.value;
                btn.disabled = true;
                const origLabel = btn.innerText;
                btn.innerText = '⏳ Processing...';
                const suggestion = await processAI(mode, original);
                if (suggestion && suggestion !== original) {
                    fld.value = suggestion;
                    syncAll();
                    fld.classList.add('ai-applied');
                    showToast('✅ AI Applied');
                    setTimeout(()=>fld.classList.remove('ai-applied'),3500);
                }
                btn.disabled = false;
                btn.innerText = origLabel;
            });
        });

        // simple toast util
        function showToast(msg){
            let wrap = document.querySelector('.toast-wrap');
            if (!wrap){ wrap = document.createElement('div'); wrap.className='toast-wrap'; document.body.appendChild(wrap); }
            const t = document.createElement('div'); t.className='toast'; t.innerText = msg; wrap.appendChild(t);
            setTimeout(()=>{ t.style.opacity=0; setTimeout(()=>t.remove(),300); }, 3000);
        }

        // Right panel AI buttons operate on summary by default and apply highlight + toast
        el('ai_improve_summary').addEventListener('click', async ()=>{
            const fld = el('f_summary');
            const s = fld.value;
            const out = await processAI('improve', s);
            if (out && out !== s) {
                fld.value = out;
                syncAll();
                fld.classList.add('ai-applied');
                showToast('✅ Summary Improved');
                setTimeout(()=>fld.classList.remove('ai-applied'),3500);
            }
        });
        el('ai_make_professional').addEventListener('click', async ()=>{
            const fld = el('f_summary');
            const s = fld.value;
            const out = await processAI('professional', s);
            if (out && out !== s) {
                fld.value = out;
                syncAll();
                fld.classList.add('ai-applied');
                showToast('✅ Made Professional');
                setTimeout(()=>fld.classList.remove('ai-applied'),3500);
            }
        });
        el('ai_rewrite_ats').addEventListener('click', async ()=>{
            const fld = el('f_summary');
            const s = fld.value;
            const out = await processAI('ats', s);
            if (out && out !== s) {
                fld.value = out;
                syncAll();
                fld.classList.add('ai-applied');
                showToast('✅ Rewritten for ATS');
                setTimeout(()=>fld.classList.remove('ai-applied'),3500);
            }
        });

        const CURRENT_RESUME_ID = <?php echo json_encode($_GET['id'] ?? null); ?>;
        // Save handler: creates a resume when none exists, updates otherwise
        el('saveBtn').addEventListener('click', async ()=>{
            const fields = {
                name: el('f_name').value,
                headline: el('f_headline').value,
                summary: el('f_summary').value,
                skills: el('f_skills').value,
                experience: el('f_experience').value,
                education: el('f_education').value
            };
            const html = el('preview').innerHTML;
            try{
                if (CURRENT_RESUME_ID) {
                    const payload = { resume_id: CURRENT_RESUME_ID, html: html, fields: fields };
                    const r = await fetch('<?php echo base_url('api/save_resume.php'); ?>', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
                    const j = await r.json();
                    if (j.success) { alert('Saved'); } else { alert('Save failed: '+(j.error||'unknown')); }
                } else {
                    const payload = { template: <?php echo json_encode($template); ?>, title: fields.name, fields: fields, html: html };
                    const res = await fetch('<?php echo base_url('api/create_resume.php'); ?>', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
                    const j = await res.json();
                    if (j.success && j.id) {
                        window.location.href = '<?php echo base_url('editor/editor.php'); ?>' + '?template=' + encodeURIComponent(<?php echo json_encode($template); ?>) + '&id=' + encodeURIComponent(j.id);
                    } else {
                        alert('Save failed: ' + (j.error || 'unknown'));
                    }
                }
            } catch(e){ alert('Save error: ' + e.message); }
        });

        // Export using client-side libraries
        el('downloadPdf').addEventListener('click', ()=>{
            const preview = document.querySelector('.editor-preview');
            if (!preview) return alert('Preview not found');
            const filename = (el('field-name').value || 'resume') + '.pdf';
            const opt = { margin: 10, filename: filename, image: { type: 'jpeg', quality: 0.98 }, html2canvas: { scale: 2 }, jsPDF: { orientation: 'portrait', unit: 'mm', format: 'a4' } };
            html2pdf().set(opt).from(preview).save();
        });
        
        el('downloadDocx').addEventListener('click', ()=>{
            const name = el('field-name').value || 'resume';
            const summary = el('field-summary').value || '';
            const skills = el('field-skills').value || '';
            const experience = el('field-experience').value || '';
            const education = el('field-education').value || '';
            
            const doc = new window.docx.Document({
                sections: [{
                    children: [
                        new window.docx.Paragraph({ text: name, bold: true, size: 28 }),
                        new window.docx.Paragraph({ text: summary, size: 20 }),
                        new window.docx.Heading({ level: 1, text: 'Skills' }),
                        new window.docx.Paragraph({ text: skills, size: 20 }),
                        new window.docx.Heading({ level: 1, text: 'Experience' }),
                        new window.docx.Paragraph({ text: experience, size: 20 }),
                        new window.docx.Heading({ level: 1, text: 'Education' }),
                        new window.docx.Paragraph({ text: education, size: 20 })
                    ]
                }]
            });
            
            window.docx.Packer.toBlob(doc).then(blob => {
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = name + '.docx';
                a.click();
            });
        });

        // initial sync
        syncAll();
    </script>
    
    <!-- Client-Side AI Module -->
    <script src="<?php echo base_url('assets/js/ai-gemini-nano.js'); ?>"></script>
</body>
</html>
