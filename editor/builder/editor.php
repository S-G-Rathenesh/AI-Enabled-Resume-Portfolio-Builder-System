<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_login();

$template = $_GET['template'] ?? 'template01';
$resumeId = isset($_GET['id']) ? (int)$_GET['id'] : null;
// look for template HTML in multiple locations, but never error if not found
$candidates = [
    __DIR__ . '/../../resume/resume_templates/' . $template,
    __DIR__ . '/../../assets/templates/' . $template,
    __DIR__ . '/../../templates/' . $template,
];
$templateHtml = '';
foreach ($candidates as $c) {
    $idx = rtrim($c, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'index.html';
    if (is_file($idx)) { $templateHtml = file_get_contents($idx); break; }
}

// default sample fields
$sample = [
    'name' => 'AVERY DAVIS',
    'title' => 'Full Stack Developer',
    'summary' => 'Dedicated developer with 3+ years building web applications, APIs and developer tools. Passionate about scalable systems and delightful UX.',
    'skills' => 'React | PHP | Node.js | SQL | AWS',
    'experience' => "Google — Senior Engineer (2023–Present)\nMeta — Software Engineer (2020–2023)\nFreelance — Various projects (2018–2020)",
    'education' => 'Stanford University — B.Tech, Computer Science'
];

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Builder — <?php echo htmlspecialchars($template); ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  
  <!-- Client-Side Libraries for Export & Parsing -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <!-- Multiple docx library sources for redundancy -->
  <script src="https://cdn.jsdelivr.net/npm/docx@8.5.0/build/index.js"></script>
  <script src="https://unpkg.com/docx@8.5.0/build/index.js"></script>
  
  <style>
    :root{--g1:#4e7fff;--g2:#2a5bff}
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body{font-family:Inter,system-ui,Segoe UI,Arial;background:#1a1a1a;color:#e0e0e0}
    .title-font{font-family:Poppins,system-ui,Arial}
    .gradient-btn{background:linear-gradient(90deg,var(--g1),var(--g2));color:#fff;border:none;cursor:pointer;font-weight:600}
    .card{background:#2a2a2a;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,0.3);border:1px solid #3a3a3a}
    .ai-small{background:linear-gradient(90deg,rgba(78,127,255,0.25),rgba(42,91,255,0.25));border:1px solid rgba(78,127,255,0.5);color:#64b5f6;cursor:pointer;font-size:13px;padding:8px 12px !important;border-radius:6px;white-space:normal;line-height:1.2;text-align:center;transition:all 0.2s}
    .ai-small:hover{background:linear-gradient(90deg,rgba(78,127,255,0.35),rgba(42,91,255,0.35));border-color:rgba(78,127,255,0.8)}
    .ai-small:disabled{opacity:0.6;cursor:not-allowed}
    .form-input{background:#333;border:1px solid #444;padding:10px;border-radius:8px;color:#e0e0e0}
    .form-input::placeholder{color:#888}
    .a4-preview{width:100%;height:auto;min-height:calc(100vh - 160px);max-width:210mm;background:#ffffff;border-radius:4px;padding:20mm;box-shadow:0 2px 10px rgba(0,0,0,0.2);overflow:visible;border:1px solid #e0e0e0;margin:0 auto;font-size:14px;line-height:1.5;color:#1a1a1a}
    .btn-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
    label{color:#b0b0b0}
    h3, h4{color:#e0e0e0}
    textarea{resize:vertical}
    input[type="text"], textarea { color:#e0e0e0; }
    
    /* Light mode for template preview (A4 document style) */
    #preview { background: #ffffff; color: #1a1a1a; }
    #preview * { color: inherit; }
    #preview h1, #preview h2, #preview h3, #preview h4, #preview h5, #preview h6 { color: #1a3a6b; margin: 12px 0 6px 0; }
    #preview p, #preview div, #preview span, #preview td { color: #1a1a1a; }
    #preview a { color: #0066cc; }
    #preview table { border-color: #ccc; }
    #preview table tr { border-color: #ccc; }
    #preview table th, #preview table td { border-color: #ccc; background: #f5f5f5; color: #1a1a1a; }
    #preview .resume { background: #ffffff; color: #1a1a1a; }
    #preview .section { border-color: #e0e0e0; }
    #preview .section h3 { color: #1a3a6b; margin: 16px 0 8px 0; }
    #preview .section div { color: #1a1a1a; }
    #preview .name { color: #1a3a6b; font-weight: 700; }
    #preview .title { color: #444; font-weight: 500; }
    #preview .header { margin-bottom: 12px; }
    #preview .skill { background: #f0f4ff !important; color: #1a3a6b !important; border: 1px solid #d0dcff; }
    
    .profile-pic-container{width:100%;display:flex;flex-direction:column;align-items:center;margin-bottom:16px}
    .profile-pic-preview{width:100px;height:100px;border-radius:50%;background:#f0f0f0;border:2px solid #0b5fff;display:flex;align-items:center;justify-content:center;margin-bottom:8px;overflow:hidden;background-size:cover;background-position:center}
    .profile-pic-preview.empty{color:#aaa;font-size:40px}
    .profile-pic-input{display:none}
    .profile-pic-upload{background:linear-gradient(90deg,rgba(78,127,255,0.25),rgba(42,91,255,0.25));border:1px solid rgba(78,127,255,0.5);color:#64b5f6;cursor:pointer;font-size:12px;padding:6px 12px;border-radius:6px;width:100%;text-align:center;transition:all 0.2s}
    .profile-pic-upload:hover{background:linear-gradient(90deg,rgba(78,127,255,0.35),rgba(42,91,255,0.35));border-color:rgba(78,127,255,0.8)}
    @media (min-width:1024px){ .editor-grid{display:grid;grid-template-columns:320px 1fr;gap:20px} }
    .max-w-7xl{max-width:100%;padding:0 12px}
  </style>
</head>
<body class="p-6">
  <div class="max-w-7xl mx-auto">
    <header class="flex items-center justify-between mb-6" style="flex-wrap:wrap;gap:12px">
      <div>
        <h1 class="text-2xl title-font" style="margin:0;font-size:24px">Builder — <span><?php echo htmlspecialchars($template); ?></span></h1>
        <p class="text-sm" style="margin:4px 0 0 0;color:#888">Canva-style editor — live preview and AI suggestions</p>
      </div>
      <div class="flex items-center gap-3" style="flex-wrap:wrap">
        <button id="exportPdf" class="px-4 py-2 rounded-lg gradient-btn" style="font-size:13px">Export PDF</button>
        <button id="exportDocx" class="px-4 py-2 rounded-lg gradient-btn" style="font-size:13px">Export Word</button>
        <button id="saveBtn" class="px-4 py-2 rounded-lg gradient-btn" style="font-size:13px">Save</button>
      </div>
    </header>

    <div class="editor-grid">
      <aside class="card p-4" style="overflow-y:auto;max-height:calc(100vh - 180px)">
        <h3 class="font-semibold mb-3 title-font" style="margin:0 0 12px 0">Edit Fields</h3>

        <!-- Profile Picture Upload -->
        <div class="profile-pic-container">
          <div class="profile-pic-preview empty" id="profilePicPreview">📷</div>
          <input type="file" id="profilePicInput" class="profile-pic-input" accept="image/*">
          <button class="profile-pic-upload" onclick="document.getElementById('profilePicInput').click()">📸 Upload Photo</button>
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <label class="block text-sm font-medium" style="margin-bottom:6px">Name</label>
          <input id="f_name" class="form-input" style="width:100%;margin-bottom:8px" value="<?php echo htmlspecialchars($sample['name']); ?>">
          <button class="ai-small" style="width:100%;" data-mode="professional" data-target="f_name">✍ Make Professional</button>
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <label class="block text-sm font-medium" style="margin-bottom:6px">Headline / Title</label>
          <input id="f_title" class="form-input" style="width:100%" value="<?php echo htmlspecialchars($sample['title']); ?>">
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <label class="block text-sm font-medium" style="margin-bottom:6px">Summary</label>
          <textarea id="f_summary" class="form-input" style="width:100%;resize:vertical" rows="4"><?php echo htmlspecialchars($sample['summary']); ?></textarea>
          <div class="btn-row" style="margin-top:8px">
            <button class="ai-small" data-mode="improve" data-target="f_summary">✍ Improve</button>
            <button class="ai-small" data-mode="professional" data-target="f_summary">Pro</button>
            <button class="ai-small" data-mode="ats" data-target="f_summary">ATS</button>
            <button class="ai-small" data-mode="title_summary" data-target="f_summary">⚡ From Title</button>
          </div>
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <label class="block text-sm font-medium" style="margin-bottom:6px">Skills</label>
          <input id="f_skills" class="form-input" style="width:100%" value="<?php echo htmlspecialchars($sample['skills']); ?>">
          <div class="btn-row" style="margin-top:8px">
            <button class="ai-small" data-mode="improve" data-target="f_skills">✍ Improve</button>
            <button class="ai-small" data-mode="ats" data-target="f_skills">ATS</button>
          </div>
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <label class="block text-sm font-medium" style="margin-bottom:6px">Experience</label>
          <textarea id="f_experience" class="form-input" style="width:100%;resize:vertical" rows="4"><?php echo htmlspecialchars($sample['experience']); ?></textarea>
          <div class="btn-row" style="margin-top:8px">
            <button class="ai-small" data-mode="improve" data-target="f_experience">✍ Improve</button>
            <button class="ai-small" data-mode="professional" data-target="f_experience">Pro</button>
            <button class="ai-small" data-mode="ats" data-target="f_experience">ATS</button>
            <button class="ai-small" data-mode="expand" data-target="f_experience">📈 Expand</button>
            <button class="ai-small" data-mode="shorten" data-target="f_experience">📉 Shorten</button>
          </div>
        </div>

        <!-- Dynamic Education Section -->
        <div class="mb-4" style="margin-bottom:16px;padding-top:12px;border-top:1px solid #444">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <label class="block text-sm font-medium">📚 Education Entries</label>
            <button id="addEducationBtn" style="background:#1e40af;color:#fff;border:none;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:11px">➕ Add</button>
          </div>
          <div id="educationsContainer"></div>
        </div>

        <!-- Dynamic Sections -->
        <div class="mb-4" style="margin-bottom:16px">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <label class="block text-sm font-medium">Projects</label>
            <button id="addProjectBtn" style="background:#1e40af;color:#fff;border:none;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:11px">➕ Add</button>
          </div>
          <div id="projectsContainer"></div>
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <label class="block text-sm font-medium">Certifications</label>
            <button id="addCertificationBtn" style="background:#1e40af;color:#fff;border:none;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:11px">➕ Add</button>
          </div>
          <div id="certificationsContainer"></div>
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <label class="block text-sm font-medium">Achievements</label>
            <button id="addAchievementBtn" style="background:#1e40af;color:#fff;border:none;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:11px">➕ Add</button>
          </div>
          <div id="achievementsContainer"></div>
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <label class="block text-sm font-medium">Languages</label>
            <button id="addLanguageBtn" style="background:#1e40af;color:#fff;border:none;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:11px">➕ Add</button>
          </div>
          <div id="languagesContainer"></div>
        </div>

        <div class="mb-4" style="margin-bottom:16px">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <label class="block text-sm font-medium">Interests</label>
            <button id="addInterestBtn" style="background:#1e40af;color:#fff;border:none;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:11px">➕ Add</button>
          </div>
          <div id="interestsContainer"></div>
        </div>
        <!-- End Dynamic Sections -->

      </aside>

      <main style="overflow-y:auto;max-height:calc(100vh - 180px);padding-bottom:40px">
        <div class="a4-preview" id="preview" style="height:auto;margin:0 auto;width:100%">
          <?php if ($templateHtml): echo $templateHtml; else: ?>

          <div style="max-width:760px;margin:0 auto;background:#333;color:#e0e0e0;padding:24px;border-radius:8px">
            <header style="margin-bottom:12px;border-bottom:2px solid #64b5f6;padding-bottom:12px">
              <h2 id="pv_name" class="title-font" style="font-size:24px;margin:0;font-weight:700;color:#64b5f6"><?php echo htmlspecialchars($sample['name']); ?></h2>
              <div id="pv_title" style="color:#90caf9;margin-top:6px;font-size:16px"><?php echo htmlspecialchars($sample['title']); ?></div>
            </header>
            <section style="margin-top:12px">
              <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Summary</h4>
              <p id="pv_summary" style="color:#d0d0d0;line-height:1.6;margin:0"><?php echo htmlspecialchars($sample['summary']); ?></p>
            </section>
            <section style="margin-top:14px">
              <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Skills</h4>
              <div id="pv_skills" style="display:flex;flex-wrap:wrap;gap:8px">
                <?php foreach (preg_split('/[|,•]/', $sample['skills']) as $s): $s=trim($s); if(!$s) continue; ?>
                  <span style="background:#42a5f5;color:#000;padding:6px 12px;border-radius:20px;font-size:12px;font-weight:600"><?php echo htmlspecialchars($s); ?></span>
                <?php endforeach; ?>
              </div>
            </section>
            <section style="margin-top:14px">
              <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Experience</h4>
              <div id="pv_experience" style="background:#404040;border:1px solid #555;padding:12px;border-radius:6px;color:#d0d0d0;line-height:1.6"><?php echo nl2br(htmlspecialchars($sample['experience'])); ?></div>
            </section>
            <section style="margin-top:14px">
              <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Education</h4>
              <div id="pv_education" style="background:#404040;border:1px solid #555;padding:12px;border-radius:6px;color:#d0d0d0"><?php echo htmlspecialchars($sample['education']); ?></div>
            </section>
          </div>

          <?php endif; ?>
        </div>
      </main>
    </div>

  </div>

<script>
const el = id => document.getElementById(id);
function syncAll(){
  // If preview template is the built-in fallback
  if (el('pv_name')) {
    el('pv_name').innerText = el('f_name').value;
    el('pv_title').innerText = el('f_title').value;
    el('pv_summary').innerText = el('f_summary').value;
    const skills = el('f_skills').value.split(/[|,•]/).map(s=>s.trim()).filter(Boolean);
    const pvSkills = el('pv_skills'); pvSkills.innerHTML='';
    skills.forEach(s=>{ const sp=document.createElement('span'); sp.style.cssText='background:#eef2ff;color:#0f172a;padding:6px 8px;border-radius:999px;font-size:13px;margin:2px;'; sp.innerText=s; pvSkills.appendChild(sp); });
    el('pv_experience').innerHTML = el('f_experience').value.replace(/\n/g,'<br>');
    
    // Render dynamic sections in built-in preview
    renderDynamicSectionsInBuiltinPreview();
    return;
  }

  // If a custom HTML template is loaded, map fields by common selectors
  const tmpl = document.querySelector('#preview .resume');
  if (!tmpl) return;

  const nameEl = tmpl.querySelector('.name');
  if (nameEl) nameEl.innerText = el('f_name').value;

  // Update or create title element
  let titleEl = tmpl.querySelector('.title');
  if (titleEl) {
    titleEl.innerText = el('f_title').value;
  } else {
    // Fallback: insert after name
    const nameNode = tmpl.querySelector('.name');
    if (nameNode) {
      titleEl = document.createElement('div');
      titleEl.className = 'title';
      titleEl.style.color = '#666';
      titleEl.style.marginTop = '4px';
      nameNode.insertAdjacentElement('afterend', titleEl);
      titleEl.innerText = el('f_title').value;
    }
  }

  const sections = tmpl.querySelectorAll('.section');
  const summaryVal = el('f_summary').value;
  if (sections[0]) {
    const profileContent = sections[0].querySelector('div');
    if (profileContent) profileContent.innerText = summaryVal;
  }

  const experienceVal = el('f_experience').value.replace(/\n/g,'<br>');
  if (sections[1]) {
    const expContent = sections[1].querySelector('div');
    if (expContent) expContent.innerHTML = experienceVal;
  }

  // Add/replace skills section if template lacks one
  const skillsVal = el('f_skills').value.split(/[|,•]/).map(s=>s.trim()).filter(Boolean);
  if (skillsVal.length) {
    let refreshedSections = tmpl.querySelectorAll('.section');
    let skillsSection = Array.from(refreshedSections).find(sec => (sec.querySelector('h3')||{}).innerText?.toLowerCase().includes('skill'));
    if (!skillsSection) {
      skillsSection = document.createElement('div');
      skillsSection.className = 'section';
      const h = document.createElement('h3'); h.innerText = 'Skills';
      const body = document.createElement('div');
      skillsSection.appendChild(h); skillsSection.appendChild(body);
      tmpl.appendChild(skillsSection);
    }
    const body = skillsSection.querySelector('div');
    if (body) {
      body.innerHTML = '';
      skillsVal.forEach(s=>{
        const sp=document.createElement('span');
        sp.style.cssText='display:inline-block;background:#eef2ff;color:#0f172a;padding:6px 8px;border-radius:999px;font-size:13px;margin:3px 4px;';
        sp.innerText=s;
        body.appendChild(sp);
      });
    }
  }

  // Render dynamic sections
  const dynamicData = collectDynamicSections();
  const resume = document.querySelector('#preview .resume') || document.querySelector('#preview > div') || tmpl;
  
  // Refresh sections array since we may have added new ones
  let allSections = resume.querySelectorAll('.section');
  
  // Projects Section
  if (dynamicData.projects.length > 0) {
    let projectsSection = Array.from(allSections).find(sec => (sec.querySelector('h3')||{}).innerText?.toLowerCase().includes('project'));
    if (!projectsSection) {
      projectsSection = document.createElement('div');
      projectsSection.className = 'section';
      const h = document.createElement('h3'); h.innerText = 'Projects';
      const body = document.createElement('div');
      projectsSection.appendChild(h); projectsSection.appendChild(body);
      resume.appendChild(projectsSection);
    } else {
      const body = projectsSection.querySelector('div');
      if (body) body.innerHTML = '';
    }
    const body = projectsSection.querySelector('div');
    if (body) {
      dynamicData.projects.forEach(proj => {
        const div = document.createElement('div');
        div.style.marginBottom = '12px';
        div.innerHTML = `
          <strong>${proj.name}</strong>
          ${proj.technologies ? `<div style="color:#64b5f6;font-size:13px;margin-top:2px">${proj.technologies}</div>` : ''}
          ${proj.description ? `<div style="margin-top:4px;color:#666">${proj.description}</div>` : ''}
        `;
        body.appendChild(div);
      });
    }
  }

  // Certifications Section
  if (dynamicData.certifications.length > 0) {
    allSections = resume.querySelectorAll('.section');
    let certSection = Array.from(allSections).find(sec => (sec.querySelector('h3')||{}).innerText?.toLowerCase().includes('certif'));
    if (!certSection) {
      certSection = document.createElement('div');
      certSection.className = 'section';
      const h = document.createElement('h3'); h.innerText = 'Certifications';
      const body = document.createElement('div');
      certSection.appendChild(h); certSection.appendChild(body);
      resume.appendChild(certSection);
    } else {
      const body = certSection.querySelector('div');
      if (body) body.innerHTML = '';
    }
    const body = certSection.querySelector('div');
    if (body) {
      dynamicData.certifications.forEach(cert => {
        const div = document.createElement('div');
        div.style.marginBottom = '8px';
        div.innerHTML = `
          <strong>${cert.name}</strong>
          ${cert.organization ? ` - ${cert.organization}` : ''}
          ${cert.date ? `<div style="color:#888;font-size:13px">${cert.date}</div>` : ''}
        `;
        body.appendChild(div);
      });
    }
  }

  // Achievements Section
  if (dynamicData.achievements.length > 0) {
    allSections = resume.querySelectorAll('.section');
    let achieveSection = Array.from(allSections).find(sec => (sec.querySelector('h3')||{}).innerText?.toLowerCase().includes('achieve'));
    if (!achieveSection) {
      achieveSection = document.createElement('div');
      achieveSection.className = 'section';
      const h = document.createElement('h3'); h.innerText = 'Achievements';
      const body = document.createElement('div');
      achieveSection.appendChild(h); achieveSection.appendChild(body);
      resume.appendChild(achieveSection);
    } else {
      const body = achieveSection.querySelector('div');
      if (body) body.innerHTML = '';
    }
    const body = achieveSection.querySelector('div');
    if (body) {
      dynamicData.achievements.forEach(ach => {
        const div = document.createElement('div');
        div.style.marginBottom = '8px';
        div.innerHTML = `
          <strong>${ach.title}</strong>
          ${ach.description ? `<div style="margin-top:4px;color:#666">${ach.description}</div>` : ''}
        `;
        body.appendChild(div);
      });
    }
  }

  // Languages Section
  if (dynamicData.languages.length > 0) {
    allSections = resume.querySelectorAll('.section');
    let langSection = Array.from(allSections).find(sec => (sec.querySelector('h3')||{}).innerText?.toLowerCase().includes('lang'));
    if (!langSection) {
      langSection = document.createElement('div');
      langSection.className = 'section';
      const h = document.createElement('h3'); h.innerText = 'Languages';
      const body = document.createElement('div');
      langSection.appendChild(h); langSection.appendChild(body);
      resume.appendChild(langSection);
    } else {
      const body = langSection.querySelector('div');
      if (body) body.innerHTML = '';
    }
    const body = langSection.querySelector('div');
    if (body) {
      body.style.display = 'flex';
      body.style.flexWrap = 'wrap';
      body.style.gap = '8px';
      dynamicData.languages.forEach(lang => {
        const span = document.createElement('span');
        span.style.cssText = 'display:inline-block;background:#eef2ff;color:#0f172a;padding:6px 12px;border-radius:6px;font-size:13px;border:1px solid #cbd5e1;';
        span.innerHTML = `<strong>${lang.language}</strong>${lang.proficiency ? ` - ${lang.proficiency}` : ''}`;
        body.appendChild(span);
      });
    }
  }

  // Interests Section
  if (dynamicData.interests.length > 0) {
    allSections = resume.querySelectorAll('.section');
    let interestSection = Array.from(allSections).find(sec => (sec.querySelector('h3')||{}).innerText?.toLowerCase().includes('interest'));
    if (!interestSection) {
      interestSection = document.createElement('div');
      interestSection.className = 'section';
      const h = document.createElement('h3'); h.innerText = 'Interests';
      const body = document.createElement('div');
      interestSection.appendChild(h); interestSection.appendChild(body);
      resume.appendChild(interestSection);
    } else {
      const body = interestSection.querySelector('div');
      if (body) body.innerHTML = '';
    }
    const body = interestSection.querySelector('div');
    if (body) {
      body.style.display = 'flex';
      body.style.flexWrap = 'wrap';
      body.style.gap = '8px';
      dynamicData.interests.forEach(int => {
        const span = document.createElement('span');
        span.style.cssText = 'display:inline-block;background:#eef2ff;color:#0f172a;padding:6px 8px;border-radius:999px;font-size:13px;margin:2px;';
        span.innerText = int.name;
        body.appendChild(span);
      });
    }
  }

  // Education Section
  if (dynamicData.educations.length > 0) {
    allSections = resume.querySelectorAll('.section');
    let eduSection = Array.from(allSections).find(sec => (sec.querySelector('h3')||{}).innerText?.toLowerCase().includes('educ'));
    if (!eduSection) {
      eduSection = document.createElement('div');
      eduSection.className = 'section';
      const h = document.createElement('h3'); h.innerText = 'Education';
      const body = document.createElement('div');
      eduSection.appendChild(h); eduSection.appendChild(body);
      resume.appendChild(eduSection);
    } else {
      const body = eduSection.querySelector('div');
      if (body) body.innerHTML = '';
    }
    const body = eduSection.querySelector('div');
    if (body) {
      dynamicData.educations.forEach(edu => {
        const div = document.createElement('div');
        div.style.marginBottom = '12px';
        div.innerHTML = `
          <strong>${edu.school}</strong>
          ${edu.degree ? `<div style="color:#64b5f6;font-size:13px;margin-top:2px">${edu.degree}${edu.field ? ' in ' + edu.field : ''}</div>` : ''}
          ${edu.date ? `<div style="color:#999;font-size:12px;margin-top:2px">${edu.date}</div>` : ''}
        `;
        body.appendChild(div);
      });
    }
  }
}
['f_name','f_title','f_summary','f_skills','f_experience'].forEach(id=>{ const i=el(id); i.addEventListener('input', syncAll); });

// Dynamic Section Counters
let projectCounter = 0;
let certificationCounter = 0;
let achievementCounter = 0;
let languageCounter = 0;
let interestCounter = 0;
let educationCounter = 0;

// Add Project
el('addProjectBtn').addEventListener('click', () => {
  const id = 'project_' + (++projectCounter);
  const block = document.createElement('div');
  block.className = 'dynamic-block';
  block.id = id;
  block.style.cssText = 'background:#1e293b;border:1px solid #475569;padding:12px;border-radius:6px;margin-bottom:8px;position:relative';
  block.innerHTML = `
    <button onclick="document.getElementById('${id}').remove();syncAll()" style="position:absolute;top:8px;right:8px;background:#dc2626;color:#fff;border:none;border-radius:4px;padding:4px 8px;cursor:pointer;font-size:11px">✕</button>
    <input type="text" placeholder="Project Name" class="form-input project-name" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <input type="text" placeholder="Technologies Used" class="form-input project-tech" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <textarea placeholder="Description" class="form-input project-desc" rows="3" style="width:100%;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px;resize:vertical"></textarea>
  `;
  el('projectsContainer').appendChild(block);
  block.querySelectorAll('input, textarea').forEach(inp => inp.addEventListener('input', syncAll));
});

// Add Certification
el('addCertificationBtn').addEventListener('click', () => {
  const id = 'cert_' + (++certificationCounter);
  const block = document.createElement('div');
  block.className = 'dynamic-block';
  block.id = id;
  block.style.cssText = 'background:#1e293b;border:1px solid #475569;padding:12px;border-radius:6px;margin-bottom:8px;position:relative';
  block.innerHTML = `
    <button onclick="document.getElementById('${id}').remove();syncAll()" style="position:absolute;top:8px;right:8px;background:#dc2626;color:#fff;border:none;border-radius:4px;padding:4px 8px;cursor:pointer;font-size:11px">✕</button>
    <input type="text" placeholder="Certification Name" class="form-input cert-name" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <input type="text" placeholder="Issuing Organization" class="form-input cert-org" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <input type="text" placeholder="Date Issued (e.g., Jan 2024)" class="form-input cert-date" style="width:100%;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
  `;
  el('certificationsContainer').appendChild(block);
  block.querySelectorAll('input').forEach(inp => inp.addEventListener('input', syncAll));
});

// Add Achievement
el('addAchievementBtn').addEventListener('click', () => {
  const id = 'achieve_' + (++achievementCounter);
  const block = document.createElement('div');
  block.className = 'dynamic-block';
  block.id = id;
  block.style.cssText = 'background:#1e293b;border:1px solid #475569;padding:12px;border-radius:6px;margin-bottom:8px;position:relative';
  block.innerHTML = `
    <button onclick="document.getElementById('${id}').remove();syncAll()" style="position:absolute;top:8px;right:8px;background:#dc2626;color:#fff;border:none;border-radius:4px;padding:4px 8px;cursor:pointer;font-size:11px">✕</button>
    <input type="text" placeholder="Achievement Title" class="form-input achieve-title" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <textarea placeholder="Description" class="form-input achieve-desc" rows="2" style="width:100%;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px;resize:vertical"></textarea>
  `;
  el('achievementsContainer').appendChild(block);
  block.querySelectorAll('input, textarea').forEach(inp => inp.addEventListener('input', syncAll));
});

// Add Language
el('addLanguageBtn').addEventListener('click', () => {
  const id = 'lang_' + (++languageCounter);
  const block = document.createElement('div');
  block.className = 'dynamic-block';
  block.id = id;
  block.style.cssText = 'background:#1e293b;border:1px solid #475569;padding:12px;border-radius:6px;margin-bottom:8px;position:relative';
  block.innerHTML = `
    <button onclick="document.getElementById('${id}').remove();syncAll()" style="position:absolute;top:8px;right:8px;background:#dc2626;color:#fff;border:none;border-radius:4px;padding:4px 8px;cursor:pointer;font-size:11px">✕</button>
    <input type="text" placeholder="Language" class="form-input lang-name" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <input type="text" placeholder="Proficiency (e.g., Native, Fluent, Intermediate)" class="form-input lang-prof" style="width:100%;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
  `;
  el('languagesContainer').appendChild(block);
  block.querySelectorAll('input').forEach(inp => inp.addEventListener('input', syncAll));
});

// Add Interest
el('addInterestBtn').addEventListener('click', () => {
  const id = 'interest_' + (++interestCounter);
  const block = document.createElement('div');
  block.className = 'dynamic-block';
  block.id = id;
  block.style.cssText = 'background:#1e293b;border:1px solid #475569;padding:12px;border-radius:6px;margin-bottom:8px;position:relative';
  block.innerHTML = `
    <button onclick="document.getElementById('${id}').remove();syncAll()" style="position:absolute;top:8px;right:8px;background:#dc2626;color:#fff;border:none;border-radius:4px;padding:4px 8px;cursor:pointer;font-size:11px">✕</button>
    <input type="text" placeholder="Interest/Hobby" class="form-input interest-name" style="width:100%;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
  `;
  el('interestsContainer').appendChild(block);
  block.querySelector('input').addEventListener('input', syncAll);
});

// Add Education
el('addEducationBtn').addEventListener('click', () => {
  const id = 'edu_' + (++educationCounter);
  const block = document.createElement('div');
  block.className = 'dynamic-block';
  block.id = id;
  block.style.cssText = 'background:#1e293b;border:1px solid #475569;padding:12px;border-radius:6px;margin-bottom:8px;position:relative';
  block.innerHTML = `
    <button onclick="document.getElementById('${id}').remove();syncAll()" style="position:absolute;top:8px;right:8px;background:#dc2626;color:#fff;border:none;border-radius:4px;padding:4px 8px;cursor:pointer;font-size:11px">✕</button>
    <input type="text" placeholder="School/University" class="form-input edu-school" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <input type="text" placeholder="Degree (e.g., B.Tech, MBA)" class="form-input edu-degree" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <input type="text" placeholder="Field of Study" class="form-input edu-field" style="width:100%;margin-bottom:6px;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
    <input type="text" placeholder="Graduation Date (e.g., May 2020)" class="form-input edu-date" style="width:100%;background:#2a2a2a;border:1px solid #475569;color:#cbd5e1;padding:6px 8px;border-radius:4px;font-size:13px">
  `;
  el('educationsContainer').appendChild(block);
  block.querySelectorAll('input').forEach(inp => inp.addEventListener('input', syncAll));
});

// Helper to collect dynamic section data
function collectDynamicSections() {
  const projects = [];
  document.querySelectorAll('#projectsContainer .dynamic-block').forEach(block => {
    const name = block.querySelector('.project-name').value;
    const tech = block.querySelector('.project-tech').value;
    const desc = block.querySelector('.project-desc').value;
    if (name || tech || desc) {
      projects.push({ name, technologies: tech, description: desc });
    }
  });

  const certifications = [];
  document.querySelectorAll('#certificationsContainer .dynamic-block').forEach(block => {
    const name = block.querySelector('.cert-name').value;
    const org = block.querySelector('.cert-org').value;
    const date = block.querySelector('.cert-date').value;
    if (name || org || date) {
      certifications.push({ name, organization: org, date });
    }
  });

  const achievements = [];
  document.querySelectorAll('#achievementsContainer .dynamic-block').forEach(block => {
    const title = block.querySelector('.achieve-title').value;
    const desc = block.querySelector('.achieve-desc').value;
    if (title || desc) {
      achievements.push({ title, description: desc });
    }
  });

  const languages = [];
  document.querySelectorAll('#languagesContainer .dynamic-block').forEach(block => {
    const name = block.querySelector('.lang-name').value;
    const prof = block.querySelector('.lang-prof').value;
    if (name || prof) {
      languages.push({ language: name, proficiency: prof });
    }
  });

  const interests = [];
  document.querySelectorAll('#interestsContainer .dynamic-block').forEach(block => {
    const name = block.querySelector('.interest-name').value;
    if (name) {
      interests.push({ name });
    }
  });

  const educations = [];
  document.querySelectorAll('#educationsContainer .dynamic-block').forEach(block => {
    const school = block.querySelector('.edu-school').value;
    const degree = block.querySelector('.edu-degree').value;
    const field = block.querySelector('.edu-field').value;
    const date = block.querySelector('.edu-date').value;
    if (school || degree || field || date) {
      educations.push({ school, degree, field, date });
    }
  });

  return { projects, certifications, achievements, languages, interests, educations };
}

// Render dynamic sections in the built-in preview
function renderDynamicSectionsInBuiltinPreview() {
  const preview = el('preview');
  const dynamicData = collectDynamicSections();
  
  // Remove existing dynamic sections
  ['pv_projects', 'pv_certifications', 'pv_achievements', 'pv_languages', 'pv_interests'].forEach(id => {
    const existing = preview.querySelector('#' + id);
    if (existing && existing.parentElement) {
      existing.parentElement.remove();
    }
  });
  
  // Find the container - try dark theme first, then light theme
  let container = preview.querySelector('div[style*="background:#333"]');
  if (!container) container = preview.querySelector('div[style*="max-width:760px"]');
  if (!container) container = preview.querySelector('.resume');
  if (!container) return;
  
  // Projects Section
  if (dynamicData.projects.length > 0) {
    const section = document.createElement('section');
    section.style.marginTop = '14px';
    section.innerHTML = `
      <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Projects</h4>
      <div id="pv_projects" style="background:#404040;border:1px solid #555;padding:12px;border-radius:6px"></div>
    `;
    container.appendChild(section);
    const body = section.querySelector('#pv_projects');
    dynamicData.projects.forEach(proj => {
      const div = document.createElement('div');
      div.style.cssText = 'margin-bottom:12px;color:#d0d0d0;line-height:1.6';
      div.innerHTML = `
        <strong style="color:#64b5f6;font-size:15px">${proj.name}</strong>
        ${proj.technologies ? `<div style="color:#90caf9;font-size:13px;margin-top:3px">${proj.technologies}</div>` : ''}
        ${proj.description ? `<div style="margin-top:6px;color:#d0d0d0">${proj.description}</div>` : ''}
      `;
      body.appendChild(div);
    });
  }
  
  // Certifications Section
  if (dynamicData.certifications.length > 0) {
    const section = document.createElement('section');
    section.style.marginTop = '14px';
    section.innerHTML = `
      <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Certifications</h4>
      <div id="pv_certifications" style="background:#404040;border:1px solid #555;padding:12px;border-radius:6px"></div>
    `;
    container.appendChild(section);
    const body = section.querySelector('#pv_certifications');
    dynamicData.certifications.forEach(cert => {
      const div = document.createElement('div');
      div.style.cssText = 'margin-bottom:10px;color:#d0d0d0;line-height:1.6';
      div.innerHTML = `
        <strong style="color:#64b5f6">${cert.name}</strong>
        ${cert.organization ? ` - <span style="color:#d0d0d0">${cert.organization}</span>` : ''}
        ${cert.date ? `<div style="color:#b0b0b0;font-size:13px;margin-top:2px">${cert.date}</div>` : ''}
      `;
      body.appendChild(div);
    });
  }
  
  // Achievements Section
  if (dynamicData.achievements.length > 0) {
    const section = document.createElement('section');
    section.style.marginTop = '14px';
    section.innerHTML = `
      <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Achievements</h4>
      <div id="pv_achievements" style="background:#404040;border:1px solid #555;padding:12px;border-radius:6px"></div>
    `;
    container.appendChild(section);
    const body = section.querySelector('#pv_achievements');
    dynamicData.achievements.forEach(ach => {
      const div = document.createElement('div');
      div.style.cssText = 'margin-bottom:10px;color:#d0d0d0;line-height:1.6';
      div.innerHTML = `
        <strong style="color:#64b5f6">${ach.title}</strong>
        ${ach.description ? `<div style="margin-top:4px;color:#d0d0d0">${ach.description}</div>` : ''}
      `;
      body.appendChild(div);
    });
  }
  
  // Languages Section
  if (dynamicData.languages.length > 0) {
    const section = document.createElement('section');
    section.style.marginTop = '14px';
    section.innerHTML = `
      <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Languages</h4>
      <div id="pv_languages" style="display:flex;flex-wrap:wrap;gap:8px"></div>
    `;
    container.appendChild(section);
    const body = section.querySelector('#pv_languages');
    dynamicData.languages.forEach(lang => {
      const span = document.createElement('span');
      span.style.cssText = 'background:#42a5f5;color:#000;padding:6px 12px;border-radius:20px;font-size:12px;font-weight:600;';
      span.innerHTML = `${lang.language}${lang.proficiency ? ` - ${lang.proficiency}` : ''}`;
      body.appendChild(span);
    });
  }
  
  // Interests Section
  if (dynamicData.interests.length > 0) {
    const section = document.createElement('section');
    section.style.marginTop = '14px';
    section.innerHTML = `
      <h4 style="margin:0 0 8px 0;color:#b0b0b0;font-size:14px;text-transform:uppercase">Interests</h4>
      <div id="pv_interests" style="display:flex;flex-wrap:wrap;gap:8px"></div>
    `;
    container.appendChild(section);
    const body = section.querySelector('#pv_interests');
    dynamicData.interests.forEach(int => {
      const span = document.createElement('span');
      span.style.cssText = 'background:#42a5f5;color:#000;padding:6px 12px;border-radius:20px;font-size:12px;font-weight:600;';
      span.innerText = int.name;
      body.appendChild(span);
    });
  }
}


// Profile Picture Upload Handler - Use IndexedDB to avoid localStorage quota limits
el('profilePicInput').addEventListener('change', (e) => {
  const file = e.target.files[0];
  if (!file) return;
  
  const reader = new FileReader();
  reader.onload = (event) => {
    const dataUrl = event.target.result;
    el('profilePicPreview').style.backgroundImage = `url('${dataUrl}')`;
    el('profilePicPreview').classList.remove('empty');
    el('profilePicPreview').innerText = '';
    
    // Store in sessionStorage and IndexedDB for persistence
    try {
      // Try sessionStorage first (no quota issues)
      sessionStorage.setItem('resumeProfilePicTemp', dataUrl);
      
      // Also store in IndexedDB for longer persistence
      const dbReq = indexedDB.open('resumeBuilder', 1);
      dbReq.onerror = () => console.warn('IndexedDB failed, using session storage');
      dbReq.onsuccess = (event) => {
        const db = event.target.result;
        const tx = db.transaction('profilePics', 'readwrite');
        tx.objectStore('profilePics').put({ id: 'current', data: dataUrl });
      };
      dbReq.onupgradeneeded = (event) => {
        event.target.result.createObjectStore('profilePics');
      };
    } catch (e) {
      console.warn('Storage error:', e);
    }
    
    // Update preview with profile picture
    updateProfilePicInPreview(dataUrl);
  };
  reader.readAsDataURL(file);
});

// Load profile picture from storage on page load
window.addEventListener('load', () => {
  // Try sessionStorage first
  let savedPic = sessionStorage.getItem('resumeProfilePicTemp');
  
  if (!savedPic) {
    // Try IndexedDB
    const dbReq = indexedDB.open('resumeBuilder', 1);
    dbReq.onsuccess = (event) => {
      const db = event.target.result;
      const tx = db.transaction('profilePics', 'readonly');
      const req = tx.objectStore('profilePics').get('current');
      req.onsuccess = () => {
        if (req.result && req.result.data) {
          const picData = req.result.data;
          el('profilePicPreview').style.backgroundImage = `url('${picData}')`;
          el('profilePicPreview').classList.remove('empty');
          el('profilePicPreview').innerText = '';
          updateProfilePicInPreview(picData);
        }
      };
    };
  } else {
    el('profilePicPreview').style.backgroundImage = `url('${savedPic}')`;
    el('profilePicPreview').classList.remove('empty');
    el('profilePicPreview').innerText = '';
    updateProfilePicInPreview(savedPic);
  }
});

function updateProfilePicInPreview(dataUrl) {
  const preview = el('preview');
  
  // Check for built-in template with #pv_profileImg
  let profileImg = preview.querySelector('#pv_profileImg');
  if (profileImg) {
    profileImg.src = dataUrl;
    profileImg.style.display = 'block';
    return;
  }
  
  // Check for custom template with #profileImg
  profileImg = preview.querySelector('#profileImg');
  if (profileImg) {
    profileImg.src = dataUrl;
    profileImg.style.display = 'block';
    return;
  }
  
  // If not found in either, create one for custom templates
  profileImg = document.createElement('img');
  profileImg.id = 'profileImg';
  profileImg.style.cssText = 'width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid #b88b00;flex-shrink:0;';
  profileImg.src = dataUrl;
  
  // Try to insert at the header (for custom templates with .header class)
  const header = preview.querySelector('.header');
  if (header) {
    header.insertBefore(profileImg, header.firstChild);
    return;
  }
  
  // Try to insert before name element (fallback for custom templates)
  const nameEl = preview.querySelector('.name');
  if (nameEl && nameEl.parentNode) {
    nameEl.parentNode.insertBefore(profileImg, nameEl);
    return;
  }
  
  // Fallback: insert at the beginning
  preview.insertBefore(profileImg, preview.firstChild);
}


// AI Processing using Groq API
async function processAI(actionType, text) {
  try {
    const response = await fetch('../../api/ai_handler.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ mode: actionType, text: text })
    });
    
    const data = await response.json();
    
    if (!response.ok || data.error || data.status === 'error') {
      throw new Error(data.error || data.message || 'API request failed');
    }
    
    const improved = data.suggestion || data.response || text;
    if (improved === text) {
      throw new Error('No improvement generated');
    }
    return improved;
  } catch (error) {
    console.error('AI processing error:', error);
    alert('⚠️ AI API temporarily unavailable. Using local text enhancement.\n\n' + error.message);
    // Fallback to local processing if API fails
    if (window.clientAI) {
      console.log('Falling back to local AI processing');
      return await window.clientAI.processText(text, actionType);
    }
    return text;
  }
}

// Bind AI buttons to use client-side processing with event delegation
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.ai-small');
  if (!btn) return;
  
  // Skip if button doesn't have data-target (not an AI button)
  const target = btn.getAttribute('data-target');
  if (!target) return;
  
  // Check if AI module is loaded
  if (!window.clientAI) {
    alert('⚠️ AI module not loaded. Please refresh the page.');
    console.error('window.clientAI not available');
    return;
  }
  
  const mode = (btn.getAttribute('data-mode') || 'improve').toLowerCase();
  const fld = document.getElementById(target);
  if (!fld) {
    alert('Target not found: ' + target);
    console.error('Could not find element with id:', target);
    return;
  }
  
  let text = fld.value || fld.innerText || '';
  
  // For title-based summary, send headline + skills + current summary as context
  if (mode === 'title_summary') {
    const headline = el('f_title')?.value || '';
    const skills = el('f_skills')?.value || '';
    text = `Title: ${headline}\nSkills: ${skills}\nCurrent Summary: ${text}`;
  }
  
  if (!text.trim()) {
    alert('Field is empty');
    return;
  }
  
  btn.disabled = true;
  const original = btn.innerText;
  btn.innerText = '⏳ Processing...';
  
  try {
    const result = await processAI(mode, text);
    console.log('AI result:', result, 'for mode:', mode);
    if (result && result.length > 0) {
      fld.value = result;
      syncAll();
    } else {
      alert('AI processing returned empty result');
    }
  } catch (err) {
    console.error('AI button error:', err);
    alert('Error: ' + err.message);
  }
  
  btn.disabled = false;
  btn.innerText = original;
});

// Save resume to server or local fallback
const resumeId = <?php echo json_encode($resumeId); ?>;
const saveEndpoint = <?php echo json_encode(base_url('api/save_resume.php')); ?>;

async function saveResume() {
  const btn = el('saveBtn');
  const original = btn.innerText;
  btn.disabled = true;
  btn.innerText = 'Saving…';

  // ensure preview reflects current inputs
  syncAll();

  const dynamicData = collectDynamicSections();

  const payload = {
    id: resumeId,
    resume_id: resumeId,
    html: document.getElementById('preview').innerHTML,
    fields: {
      name: el('f_name').value,
      title: el('f_title').value,
      summary: el('f_summary').value,
      skills: el('f_skills').value,
      experience: el('f_experience').value,
      projects: JSON.stringify(dynamicData.projects),
      certifications: JSON.stringify(dynamicData.certifications),
      achievements: JSON.stringify(dynamicData.achievements),
      languages: JSON.stringify(dynamicData.languages),
      interests: JSON.stringify(dynamicData.interests),
      educations: JSON.stringify(dynamicData.educations)
    }
  };

  try {
    if (resumeId) {
      const res = await fetch(saveEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const json = await res.json();
      if (!json.success) throw new Error(json.error || 'Save failed');
      alert('✅ Saved to your account');
    } else {
      // Use small sessionStorage only, avoid large localStorage
      try {
        const smallPayload = {
          ...payload,
          html: '' // Don't store HTML locally to save space
        };
        sessionStorage.setItem('resumeBuilderDraft', JSON.stringify(smallPayload));
        alert('✅ Saved locally (session). Open the builder with an id to sync to your account.');
      } catch (storageErr) {
        console.warn('Session storage full, continuing without local backup', storageErr);
        alert('⚠️ Resume saved but local backup failed due to storage quota');
      }
    }
  } catch (err) {
    console.error('Save error', err);
    // Better error messaging
    if (err.message.includes('quota')) {
      alert('❌ Storage quota exceeded. Try clearing browser cache or use Incognito mode.');
    } else {
      alert('❌ Save failed: ' + err.message);
    }
  } finally {
    btn.disabled = false;
    btn.innerText = original;
  }
}

el('saveBtn').addEventListener('click', saveResume);

// Export functions using client-side libraries
el('exportPdf').addEventListener('click', ()=>{
  const element = el('preview');
  const filename = (el('f_name').value || 'resume') + '.pdf';
  const opt = {
    margin: [8, 6, 8, 6],
    filename: filename,
    image: { type: 'jpeg', quality: 0.99 },
    html2canvas: { scale: 2, useCORS: true, allowTaint: true, logging: false },
    jsPDF: { orientation: 'portrait', unit: 'mm', format: 'a4', compress: true },
    pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
  };
  html2pdf().set(opt).from(element).save();
});

el('exportDocx').addEventListener('click', async ()=>{
  try {
    console.log('Export Word button clicked');
    
    // Try to use docx library first
    if (window.docx && window.docx.Document && window.docx.Packer) {
      console.log('Using docx library');
      exportWithDocxLibrary();
    } else {
      console.log('docx library not available, using RTF fallback');
      // Fallback to RTF export
      exportAsRTF();
    }
  } catch (error) {
    console.error('Word export error:', error);
    alert('❌ Word export error: ' + error.message);
  }
});

function exportWithDocxLibrary() {
  try {
    const name = el('f_name').value || 'resume';
    const title = el('f_title').value || '';
    const summary = el('f_summary').value || '';
    const skills = el('f_skills').value || '';
    const experience = el('f_experience').value || '';
    
    const dynamicData = collectDynamicSections();
    
    const { Document, Packer, Paragraph, Heading } = window.docx;
    
    const sections = [
      new Paragraph({ text: name, bold: true, size: 32, spacing: { line: 240 } }),
      new Paragraph({ text: title, size: 24, color: '1a3a6b', spacing: { line: 240, after: 200 } })
    ];

    if (summary) {
      sections.push(new Paragraph({ text: summary, size: 22, spacing: { line: 240, after: 200 } }));
    }

    if (skills) {
      sections.push(new Heading({ level: 1, text: 'SKILLS' }));
      sections.push(new Paragraph({ text: skills, size: 22, spacing: { line: 240, after: 200 } }));
    }

    if (experience) {
      sections.push(new Heading({ level: 1, text: 'EXPERIENCE' }));
      sections.push(new Paragraph({ text: experience, size: 22, spacing: { line: 240, after: 200 } }));
    }

    // Add Projects
    if (dynamicData.projects && dynamicData.projects.length > 0) {
      sections.push(new Heading({ level: 1, text: 'PROJECTS' }));
      dynamicData.projects.forEach(proj => {
        sections.push(new Paragraph({ text: proj.name, bold: true, size: 22 }));
        if (proj.technologies) sections.push(new Paragraph({ text: 'Technologies: ' + proj.technologies, italics: true, size: 20 }));
        if (proj.description) sections.push(new Paragraph({ text: proj.description, size: 20, spacing: { after: 120 } }));
      });
    }

    // Add Certifications
    if (dynamicData.certifications && dynamicData.certifications.length > 0) {
      sections.push(new Heading({ level: 1, text: 'CERTIFICATIONS' }));
      dynamicData.certifications.forEach(cert => {
        const text = `${cert.name}${cert.organization ? ' - ' + cert.organization : ''}${cert.date ? ' (' + cert.date + ')' : ''}`;
        sections.push(new Paragraph({ text, size: 20, spacing: { after: 120 } }));
      });
    }

    // Add Achievements
    if (dynamicData.achievements && dynamicData.achievements.length > 0) {
      sections.push(new Heading({ level: 1, text: 'ACHIEVEMENTS' }));
      dynamicData.achievements.forEach(ach => {
        sections.push(new Paragraph({ text: ach.title, bold: true, size: 20 }));
        if (ach.description) sections.push(new Paragraph({ text: ach.description, size: 20, spacing: { after: 120 } }));
      });
    }

    // Add Languages
    if (dynamicData.languages && dynamicData.languages.length > 0) {
      sections.push(new Heading({ level: 1, text: 'LANGUAGES' }));
      dynamicData.languages.forEach(lang => {
        const text = `${lang.language}${lang.proficiency ? ' - ' + lang.proficiency : ''}`;
        sections.push(new Paragraph({ text, size: 20, spacing: { after: 120 } }));
      });
    }

    // Add Interests
    if (dynamicData.interests && dynamicData.interests.length > 0) {
      sections.push(new Heading({ level: 1, text: 'INTERESTS' }));
      const interestText = dynamicData.interests.map(i => i.name).join(', ');
      sections.push(new Paragraph({ text: interestText, size: 20 }));
    }

    // Add Dynamic Educations
    if (dynamicData.educations && dynamicData.educations.length > 0) {
      sections.push(new Heading({ level: 1, text: 'EDUCATION' }));
      dynamicData.educations.forEach(edu => {
        const schoolText = `${edu.school}${edu.degree ? ' - ' + edu.degree : ''}`;
        sections.push(new Paragraph({ text: schoolText, bold: true, size: 20 }));
        if (edu.field) sections.push(new Paragraph({ text: 'Field: ' + edu.field, italics: true, size: 18 }));
        if (edu.date) sections.push(new Paragraph({ text: edu.date, size: 18, spacing: { after: 120 } }));
      });
    }
    
    const doc = new Document({
      sections: [{
        properties: {
          page: {
            margins: { top: 1440, bottom: 1440, left: 1440, right: 1440 }
          }
        },
        children: sections
      }]
    });
    
    window.docx.Packer.toBlob(doc).then(blob => {
      const filename = name.replace(/\s+/g, '-').toLowerCase() + '.docx';
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
      alert('✅ Resume exported as: ' + filename);
    }).catch(err => {
      console.error('Packer error:', err);
      console.log('Falling back to RTF export');
      exportAsRTF();
    });
  } catch (error) {
    console.error('Docx export error:', error);
    console.log('Falling back to RTF export');
    exportAsRTF();
  }
}

function exportAsRTF() {
  try {
    const name = el('f_name').value || 'resume';
    const title = el('f_title').value || '';
    const summary = el('f_summary').value || '';
    const skills = el('f_skills').value || '';
    const experience = el('f_experience').value || '';
    
    const dynamicData = collectDynamicSections();
    
    // Create RTF content
    let rtf = '{\\rtf1\\ansi\\ansicpg1252\\deff0\\deflang1033{\\fonttbl{\\f0\\fnil\\fcharset0 Calibri;}}\n';
    rtf += '{\\*\\colortbl;\\red0\\green0\\blue0;\\red26\\green58\\blue107;}\n';
    rtf += '\\viewkind4\\uc1\\pard\\f0\\fs24 ';
    
    // Name
    rtf += '\\b\\fs48 ' + escapeRTF(name) + '\\b0\\fs24\\par\\par ';
    
    // Title
    rtf += '\\cf1\\b ' + escapeRTF(title) + '\\cf0\\b0\\par\\par ';
    
    // Summary
    if (summary) {
      rtf += '\\b PROFESSIONAL SUMMARY\\b0\\par ' + escapeRTF(summary) + '\\par\\par ';
    }
    
    // Skills
    if (skills) {
      rtf += '\\b SKILLS\\b0\\par ' + escapeRTF(skills) + '\\par\\par ';
    }
    
    // Experience
    if (experience) {
      rtf += '\\b EXPERIENCE\\b0\\par ' + escapeRTF(experience) + '\\par\\par ';
    }
    
    // Projects
    if (dynamicData.projects && dynamicData.projects.length > 0) {
      rtf += '\\b PROJECTS\\b0\\par ';
      dynamicData.projects.forEach(proj => {
        rtf += '\\b ' + escapeRTF(proj.name) + '\\b0\\par ';
        if (proj.technologies) rtf += 'Technologies: ' + escapeRTF(proj.technologies) + '\\par ';
        if (proj.description) rtf += escapeRTF(proj.description) + '\\par ';
      });
      rtf += '\\par ';
    }
    
    // Certifications
    if (dynamicData.certifications && dynamicData.certifications.length > 0) {
      rtf += '\\b CERTIFICATIONS\\b0\\par ';
      dynamicData.certifications.forEach(cert => {
        rtf += escapeRTF(cert.name) + (cert.organization ? ' - ' + escapeRTF(cert.organization) : '') + (cert.date ? ' (' + escapeRTF(cert.date) + ')' : '') + '\\par ';
      });
      rtf += '\\par ';
    }
    
    // Educations
    if (dynamicData.educations && dynamicData.educations.length > 0) {
      rtf += '\\b EDUCATION\\b0\\par ';
      dynamicData.educations.forEach(edu => {
        rtf += '\\b ' + escapeRTF(edu.school) + (edu.degree ? ' - ' + escapeRTF(edu.degree) : '') + '\\b0\\par ';
        if (edu.field) rtf += 'Field: ' + escapeRTF(edu.field) + '\\par ';
        if (edu.date) rtf += escapeRTF(edu.date) + '\\par ';
      });
      rtf += '\\par ';
    }
    
    rtf += '}';
    
    // Download RTF
    const blob = new Blob([rtf], { type: 'application/rtf' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = name.replace(/\s+/g, '-').toLowerCase() + '.rtf';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    alert('✅ Resume exported as RTF file (can be opened in Word)');
    console.log('RTF export successful');
  } catch (error) {
    console.error('RTF export error:', error);
    alert('❌ Export failed: ' + error.message);
  }
}

function escapeRTF(str) {
  if (!str) return '';
  return str
    .replace(/\\/g, '\\\\')
    .replace(/\{/g, '\\{')
    .replace(/\}/g, '\\}')
    .replace(/\n/g, '\\par ');
}

// initial sync
syncAll();
</script>

<!-- Client-Side AI Module (Gemini Nano + Local Fallback) -->
<script src="../../assets/js/ai-gemini-nano.js"></script>
<script>
if (!window.clientAI) {
  console.error('AI module not loaded, trying alternate path');
  const s = document.createElement('script');
  s.src = '/resume_builder/assets/js/ai-gemini-nano.js';
  document.head.appendChild(s);
}
</script>
</body>
</html>