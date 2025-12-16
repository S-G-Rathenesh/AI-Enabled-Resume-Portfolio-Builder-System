<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_login();

$user_id = $_SESSION['user_id'];
$resume_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$template = $_GET['template'] ?? null;

if (!$resume_id) {
    header('Location: ' . base_url('dashboard/dashboard.php'));
    exit;
}

// Load resume
$stmt = $pdo->prepare('SELECT resume_id, user_id, template_id, template, resume_html FROM resumes WHERE resume_id = ? LIMIT 1');
$stmt->execute([$resume_id]);
$resume = $stmt->fetch();
if (!$resume || $resume['user_id'] != $user_id) {
    http_response_code(403);
    echo 'Resume not found or access denied';
    exit;
}

// Use template param if passed to pre-fill template name
if ($template) $resume['template'] = $template;

// Basic extraction of content from resume_html is out of scope; we load fields with defaults if not present
$default_fields = [
    'name' => 'Your Name',
    'headline' => 'Job title • email@example.com • +1 555 555 5555',
    'summary' => 'A short professional summary that describes your background and strengths.',
    'skills' => 'Skill A • Skill B • Skill C',
    'experience' => "Company — Role (2021–Present)\n- Achievement 1\n- Achievement 2",
    'education' => 'B.S. in Computer Science — Your University (2018)'
];

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Editor — Resume</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
  
  <!-- Client-Side Libraries -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/docx@8.5.0/build/index.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@4.0.0/build/pdf.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/mammoth@1.6.0/mammoth.browser.min.js"></script>
  
  <style>body{font-family:Inter,system-ui,Segoe UI,Roboto,Arial;background:#f8fbff} .glass{background:rgba(255,255,255,0.8);backdrop-filter:blur(6px)}</style>
</head>
<body class="p-6">
  <div class="max-w-7xl mx-auto">
    <header class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-semibold">Resume Editor</h1>
        <div class="text-sm text-slate-500">Editing resume #<?php echo htmlspecialchars($resume_id); ?> — Template: <?php echo htmlspecialchars($resume['template'] ?? '-'); ?></div>
      </div>
      <div class="flex items-center gap-3">
        <button id="duplicateBtn" class="px-3 py-2 rounded bg-slate-100 hover:bg-slate-200">Duplicate</button>
        <button id="deleteBtn" class="px-3 py-2 rounded bg-red-600 text-white hover:bg-red-700">Delete</button>
        <button id="downloadPdfBtn" class="px-4 py-2 text-white rounded font-semibold bg-gradient-to-r from-red-500 to-orange-500 hover:from-red-600 hover:to-orange-600 flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19v-6m0 0V7m0 6l-4-4m4 4l4-4M3 12a9 9 0 1118 0 9 9 0 01-18 0z"></path></svg>
          PDF
        </button>
        <button id="downloadWordBtn" class="px-4 py-2 text-white rounded font-semibold bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600 flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19v-6m0 0V7m0 6l-4-4m4 4l4-4M3 12a9 9 0 1118 0 9 9 0 01-18 0z"></path></svg>
          WORD
        </button>
        <button id="saveBtn" class="px-4 py-2 bg-green-600 text-white rounded font-semibold hover:bg-green-700">Save</button>
      </div>
    </header>

    <div class="grid grid-cols-12 gap-6">
      <aside class="col-span-3 glass p-4 rounded-xl">
        <h3 class="font-semibold mb-3">Fields</h3>
        <div class="mb-3">
          <label class="text-sm text-slate-600">Name</label>
          <input id="f_name" class="w-full mt-1 p-2 rounded border" value="<?php echo htmlspecialchars($default_fields['name']); ?>">
        </div>
        <div class="mb-3">
          <label class="text-sm text-slate-600">Headline / Contact</label>
          <textarea id="f_headline" class="w-full mt-1 p-2 rounded border"><?php echo htmlspecialchars($default_fields['headline']); ?></textarea>
        </div>
        <div class="mb-3">
          <label class="text-sm text-slate-600">Summary</label>
          <textarea id="f_summary" class="w-full mt-1 p-2 rounded border" rows="4"><?php echo htmlspecialchars($default_fields['summary']); ?></textarea>
          <div class="mt-2 flex gap-2">
            <button class="ai-action px-3 py-1 bg-gradient-to-r from-teal-400 to-blue-500 text-white rounded" data-action="improve" data-target="f_summary">Improve Summary</button>
            <button class="ai-action px-3 py-1 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded" data-action="professional" data-target="f_summary">Make Professional</button>
            <button class="ai-action px-3 py-1 bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded" data-action="ats" data-target="f_summary">Rewrite for ATS</button>
          </div>
        </div>
        <div class="mb-3">
          <label class="text-sm text-slate-600">Skills</label>
          <input id="f_skills" class="w-full mt-1 p-2 rounded border" value="<?php echo htmlspecialchars($default_fields['skills']); ?>">
        </div>
        <div class="mb-3">
          <label class="text-sm text-slate-600">Experience</label>
          <textarea id="f_experience" class="w-full mt-1 p-2 rounded border" rows="4"><?php echo htmlspecialchars($default_fields['experience']); ?></textarea>
        </div>
        <div class="mb-3">
          <label class="text-sm text-slate-600">Education</label>
          <input id="f_education" class="w-full mt-1 p-2 rounded border" value="<?php echo htmlspecialchars($default_fields['education']); ?>">
        </div>
      </aside>

      <main class="col-span-6">
        <div class="editor-preview bg-white p-6 rounded-xl shadow" id="preview">
          <div id="pv_name" class="text-2xl font-bold">Your Name</div>
          <div id="pv_headline" class="text-sm text-slate-600 mt-1">Headline</div>
          <hr class="my-4">
          <h4 class="font-semibold">Summary</h4>
          <p id="pv_summary" class="text-slate-700"></p>
          <h4 class="font-semibold mt-4">Skills</h4>
          <div id="pv_skills" class="flex flex-wrap gap-2 mt-2"></div>
          <h4 class="font-semibold mt-4">Experience</h4>
          <div id="pv_experience" class="mt-2 text-slate-700"></div>
          <h4 class="font-semibold mt-4">Education</h4>
          <div id="pv_education" class="mt-2 text-slate-700"></div>
        </div>
      </main>

      <aside class="col-span-3 glass p-4 rounded-xl">
        <h3 class="font-semibold mb-3">Tools</h3>
        <div class="space-y-3">
          <button id="ai_improve" class="w-full px-3 py-2 bg-blue-600 text-white rounded">Improve Summary</button>
          <button id="ai_professional" class="w-full px-3 py-2 bg-indigo-600 text-white rounded">Make Professional</button>
          <button id="ai_ats" class="w-full px-3 py-2 bg-amber-600 text-white rounded">Rewrite for ATS</button>
        </div>
        <div class="mt-6">
          <label class="flex items-center gap-2"><input type="checkbox" id="darkToggle"> Dark mode</label>
        </div>
      </aside>
    </div>
  </div>

  <!-- Toast Notification System -->
  <script src="<?php echo base_url('assets/js/toast-system.js'); ?>"></script>

  <!-- Client-Side AI (Gemini Nano + Local Processing) -->
  <script src="<?php echo base_url('assets/js/ai-gemini-nano.js'); ?>"></script>

  <!-- File Parser (PDF, DOCX, TXT) -->
  <script src="<?php echo base_url('assets/js/resume-parser.js'); ?>"></script>

  <!-- Advanced Export System -->
  <script src="<?php echo base_url('assets/js/export-advanced.js'); ?>"></script>

  <script>
    const resumeId = <?php echo json_encode((int)$resume_id); ?>;
    const templateName = <?php echo json_encode($resume['template'] ?? ''); ?>;

    const el = id => document.getElementById(id);

    /**
     * Sync form inputs to preview
     */
    function syncAll() {
      el('pv_name').innerText = el('f_name').value;
      el('pv_headline').innerText = el('f_headline').value;
      el('pv_summary').innerText = el('f_summary').value;
      
      // Skills as badges
      const skills = el('f_skills').value.split(/[•,]/).map(s => s.trim()).filter(Boolean);
      const pvSkills = el('pv_skills');
      pvSkills.innerHTML = '';
      skills.forEach(s => {
        const sp = document.createElement('span');
        sp.className = 'px-2 py-1 bg-slate-100 rounded-full text-sm';
        sp.innerText = s;
        pvSkills.appendChild(sp);
      });
      
      el('pv_experience').innerHTML = el('f_experience').value.replace(/\n/g, '<br>');
      el('pv_education').innerText = el('f_education').value;
    }

    // Attach input listeners
    ['f_name', 'f_headline', 'f_summary', 'f_skills', 'f_experience', 'f_education'].forEach(id => {
      const input = el(id);
      input.addEventListener('input', syncAll);
    });

    syncAll();

    /**
     * AI Text Processing - Using Gemini Nano or Local Processing
     */
    async function processTextWithAI(text, action) {
      if (!text || text.trim().length === 0) {
        window.toast.warning('⚠️ Please enter text first');
        return null;
      }

      // Show loading
      const toastId = window.toast.loading('🤖 Processing text...');

      try {
        const result = await window.clientAI.processText(text, action);
        window.toast.hideLoading(toastId);
        
        const status = window.clientAI.geminiAvailable 
          ? '🚀 Gemini Nano processed' 
          : '📱 Local processing';
        window.toast.success(`✅ ${status}`);
        
        return result;
      } catch (error) {
        window.toast.hideLoading(toastId);
        window.toast.error(`❌ Processing failed: ${error.message}`);
        return null;
      }
    }

    /**
     * AI Action Buttons - Form level
     */
    document.querySelectorAll('.ai-action').forEach(btn => {
      btn.addEventListener('click', async () => {
        const action = btn.dataset.action || 'improve';
        const targetId = btn.dataset.target;
        const field = el(targetId);

        if (!field) {
          window.toast.error('❌ Field not found');
          return;
        }

        const original = field.value.trim();
        if (!original) {
          window.toast.warning('⚠️ Please enter text first');
          return;
        }

        btn.disabled = true;
        const originalText = btn.innerText;
        btn.innerText = '⏳ Processing...';

        const result = await processTextWithAI(original, action);
        if (result && result.trim()) {
          field.value = result;
          syncAll();
          window.toast.success('✅ Text updated!');
        }

        btn.disabled = false;
        btn.innerText = originalText;
      });
    });

    /**
     * Right Panel AI Buttons
     */
    el('ai_improve').addEventListener('click', async () => {
      const text = el('f_summary').value;
      const result = await processTextWithAI(text, 'improve');
      if (result) {
        el('f_summary').value = result;
        syncAll();
      }
    });

    el('ai_professional').addEventListener('click', async () => {
      const text = el('f_summary').value;
      const result = await processTextWithAI(text, 'professional');
      if (result) {
        el('f_summary').value = result;
        syncAll();
      }
    });

    el('ai_ats').addEventListener('click', async () => {
      const text = el('f_summary').value;
      const result = await processTextWithAI(text, 'ats');
      if (result) {
        el('f_summary').value = result;
        syncAll();
      }
    });

    /**
     * Save Resume to Database
     */
    async function doSave() {
      const payload = {
        resume_id: resumeId,
        html: document.getElementById('preview').innerHTML,
        fields: {
          name: el('f_name').value,
          headline: el('f_headline').value,
          summary: el('f_summary').value,
          skills: el('f_skills').value,
          experience: el('f_experience').value,
          education: el('f_education').value
        }
      };

      try {
        const response = await fetch('<?php echo base_url('api/save_resume.php'); ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });

        const data = await response.json();
        if (data.success) {
          window.toast.success('✅ Resume saved successfully');
          return true;
        } else {
          window.toast.error('❌ Save failed: ' + (data.error || 'Unknown error'));
          return false;
        }
      } catch (error) {
        window.toast.error('❌ Save error: ' + error.message);
        return false;
      }
    }

    el('saveBtn').addEventListener('click', doSave);

    // Auto-save every 30 seconds
    setInterval(() => {
      doSave();
    }, 30000);

    /**
     * Dark Mode Toggle
     */
    el('darkToggle').addEventListener('change', function () {
      document.documentElement.classList.toggle('dark', this.checked);
      window.toast.info(this.checked ? '🌙 Dark mode enabled' : '☀️ Light mode enabled');
    });

    /**
     * Duplicate Resume
     */
    el('duplicateBtn').addEventListener('click', async () => {
      if (!confirm('📋 Duplicate this resume?')) return;

      try {
        const response = await fetch('<?php echo base_url('api/duplicate_resume.php'); ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ resume_id: resumeId })
        });

        const data = await response.json();
        if (data.success) {
          window.toast.success('✅ Resume duplicated');
          setTimeout(() => {
            window.location.href = '<?php echo base_url('editor.php'); ?>?id=' + data.new_id;
          }, 500);
        } else {
          window.toast.error('❌ Duplicate failed: ' + (data.error || 'Unknown error'));
        }
      } catch (error) {
        window.toast.error('❌ Error: ' + error.message);
      }
    });

    /**
     * Delete Resume
     */
    el('deleteBtn').addEventListener('click', async () => {
      if (!confirm('🗑️ Delete this resume? This cannot be undone.')) return;

      try {
        const response = await fetch('<?php echo base_url('api/delete_resume.php'); ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ resume_id: resumeId })
        });

        const data = await response.json();
        if (data.success) {
          window.toast.success('✅ Resume deleted');
          setTimeout(() => {
            window.location.href = '<?php echo base_url('dashboard/dashboard.php'); ?>';
          }, 500);
        } else {
          window.toast.error('❌ Delete failed: ' + (data.error || 'Unknown error'));
        }
      } catch (error) {
        window.toast.error('❌ Error: ' + error.message);
      }
    });

    /**
     * Autofill from Resume File
     */
    async function setupAutofillFromFile() {
      // Create upload input
      const input = document.createElement('input');
      input.type = 'file';
      input.accept = '.pdf,.docx,.doc,.txt';
      input.style.display = 'none';
      document.body.appendChild(input);

      // Create autofill button
      const autofillBtn = document.createElement('button');
      autofillBtn.id = 'autofillBtn';
      autofillBtn.className = 'px-4 py-2 text-white rounded font-semibold bg-gradient-to-r from-purple-500 to-pink-500 hover:from-purple-600 hover:to-pink-600 flex items-center gap-2';
      autofillBtn.innerHTML = '📄 Parse Resume';
      
      // Add to header near other buttons
      const headerButtons = document.querySelector('.flex.items-center.gap-3');
      if (headerButtons) {
        headerButtons.insertBefore(autofillBtn, headerButtons.firstChild);
      }

      autofillBtn.addEventListener('click', (e) => {
        e.preventDefault();
        input.click();
      });

      input.addEventListener('change', async (e) => {
        const file = e.target.files[0];
        if (!file) return;

        const toastId = window.toast.loading('📂 Parsing resume file...');

        try {
          const result = await window.resumeParser.parseFile(file);

          // Update form fields from parsed data
          if (result.fields.name) el('f_name').value = result.fields.name;
          if (result.fields.email) {
            const headline = el('f_headline');
            headline.value = result.fields.headline || result.fields.email;
          }
          if (result.fields.summary) el('f_summary').value = result.fields.summary;
          if (result.fields.skills) el('f_skills').value = result.fields.skills;
          if (result.fields.experience) el('f_experience').value = result.fields.experience;
          if (result.fields.education) el('f_education').value = result.fields.education;

          syncAll();

          window.toast.hideLoading(toastId);
          window.toast.success('✅ Resume parsed successfully!');

        } catch (error) {
          window.toast.hideLoading(toastId);
          window.toast.error('❌ Parsing failed: ' + error.message);
        }

        input.value = '';
      });
    }

    setupAutofillFromFile();

    // Initialize AI status
    document.addEventListener('DOMContentLoaded', () => {
      setTimeout(() => {
        const status = window.clientAI.getStatusMessage();
        window.toast.info(status, 2000);
      }, 1000);
    });
  </script>
</body>
</html>
