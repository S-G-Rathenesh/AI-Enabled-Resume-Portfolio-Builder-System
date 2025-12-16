<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$user_id = $_SESSION['user_id'];
$template_id = isset($_GET['template_id']) ? intval($_GET['template_id']) : 1;

// Portfolio templates data
$templates_info = [
    1 => ['name' => 'Modern Developer Portfolio', 'color' => '#3b82f6'],
    2 => ['name' => 'Photographer Showcase', 'color' => '#ec4899'],
    3 => ['name' => 'UI/UX Designer Portfolio', 'color' => '#f59e0b'],
    4 => ['name' => 'Content Writer Profile', 'color' => '#8b5cf6'],
    5 => ['name' => 'Cybersecurity Specialist Portfolio', 'color' => '#ef4444'],
    6 => ['name' => 'Data Scientist Portfolio', 'color' => '#06b6d4'],
    7 => ['name' => 'Marketing Professional Profile', 'color' => '#06b6d4'],
    8 => ['name' => 'Student Portfolio', 'color' => '#10b981'],
    9 => ['name' => 'Startup Founder Profile', 'color' => '#f97316'],
    10 => ['name' => 'Trainer / Influencer Portfolio', 'color' => '#06b6d4'],
];

$selected_template = $templates_info[$template_id] ?? $templates_info[1];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Portfolio — Resume Builder</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf_viewer.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f8faff;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .header h1 {
            font-size: 1.8em;
            font-family: 'Poppins', sans-serif;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.95em;
        }
        
        .btn-primary {
            background: white;
            color: #667eea;
        }
        
        .btn-primary:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            padding: 40px;
            max-width: 1600px;
            margin: 0 auto;
        }
        
        .left-panel {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .right-panel {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 20px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section h3 {
            font-size: 1.2em;
            color: #1f2937;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 0.95em;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.95em;
            transition: all 0.3s ease;
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .upload-zone {
            border: 2px dashed #d1d5db;
            border-radius: 8px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f9fafb;
        }
        
        .upload-zone:hover,
        .upload-zone.dragover {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .upload-zone i {
            font-size: 2.5em;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .upload-zone p {
            color: #6b7280;
            margin: 10px 0;
        }
        
        .ai-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-ai {
            flex: 1;
            min-width: 120px;
            padding: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85em;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-ai:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .btn-ai.loading {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .preview-template {
            padding: 20px;
            border-radius: 8px;
            color: white;
            text-align: center;
        }
        
        .preview-item {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .preview-item:last-child {
            border-bottom: none;
        }
        
        .preview-label {
            font-size: 0.85em;
            opacity: 0.8;
        }
        
        .preview-value {
            font-weight: 600;
            font-size: 1.05em;
            margin-top: 5px;
        }
        
        .skills-preview {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
            justify-content: center;
        }
        
        .skill-tag {
            background: rgba(255, 255, 255, 0.25);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            border: 1px solid rgba(255, 255, 255, 0.4);
        }
        
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 9999;
            animation: slideIn 0.3s ease;
        }
        
        .toast-notification.error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #dc2626;
        }
        
        .toast-notification.success {
            background: #dcfce7;
            color: #166534;
            border-left: 4px solid #16a34a;
        }
        
        .toast-notification.warning {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(400px);
            }
            to {
                transform: translateX(0);
            }
        }
        
        .hidden {
            display: none !important;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        @media (max-width: 1200px) {
            .container {
                grid-template-columns: 1fr;
            }
            
            .right-panel {
                position: relative;
                top: 0;
                max-height: none;
            }
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .ai-buttons {
                flex-direction: column;
            }
            
            .btn-ai {
                min-width: auto;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1><i class="fas fa-file-pdf"></i> Create Portfolio</h1>
            <p style="font-size: 0.9em; opacity: 0.9; margin-top: 5px;">Template: <?php echo htmlspecialchars($selected_template['name']); ?></p>
        </div>
        <div class="header-actions">
            <button class="btn btn-secondary" onclick="history.back()"><i class="fas fa-arrow-left"></i> Back</button>
            <div style="display: flex; gap: 10px;">
                <button class="btn btn-primary" onclick="generatePortfolio('html')"><i class="fas fa-file-code"></i> HTML</button>
                <button class="btn btn-primary" onclick="generatePortfolio('pdf')"><i class="fas fa-file-pdf"></i> PDF</button>
            </div>
        </div>
    </div>
    
    <div class="container">
        <!-- Left Panel: Form Inputs -->
        <div class="left-panel">
            <!-- Upload Section -->
            <div class="form-section">
                <h3><i class="fas fa-cloud-upload-alt"></i> Upload Resume</h3>
                <div class="upload-zone" id="uploadZone">
                    <i class="fas fa-file-pdf"></i>
                    <p><strong>Click to upload or drag and drop</strong></p>
                    <p style="font-size: 0.85em; color: #9ca3af;">PDF, DOCX, or JSON (Max 10MB)</p>
                </div>
                <input type="file" id="fileInput" style="display: none;" accept=".pdf,.docx,.doc,.json">
            </div>
            
            <!-- Personal Information -->
            <div class="form-section">
                <h3><i class="fas fa-user"></i> Personal Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" id="fullName" placeholder="John Doe" onchange="updatePreview()">
                    </div>
                    <div class="form-group">
                        <label>Professional Title *</label>
                        <input type="text" id="jobTitle" placeholder="Full Stack Developer" onchange="updatePreview()">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Professional Summary</label>
                    <textarea id="summary" placeholder="Write a compelling summary about yourself..." onchange="updatePreview()"></textarea>
                    <div class="ai-buttons">
                        <button class="btn-ai" onclick="aiImprove('summary', 'improve_summary')"><i class="fas fa-wand-magic-sparkles"></i> Improve</button>
                        <button class="btn-ai" onclick="aiImprove('summary', 'make_professional')"><i class="fas fa-star"></i> Professional</button>
                    </div>
                </div>
            </div>
            
            <!-- Contact Information -->
            <div class="form-section">
                <h3><i class="fas fa-envelope"></i> Contact Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="email" placeholder="john@example.com" onchange="updatePreview()">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" id="phone" placeholder="+1 (555) 123-4567" onchange="updatePreview()">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>GitHub/Portfolio</label>
                        <input type="text" id="github" placeholder="github.com/username" onchange="updatePreview()">
                    </div>
                    <div class="form-group">
                        <label>LinkedIn</label>
                        <input type="text" id="linkedin" placeholder="linkedin.com/in/username" onchange="updatePreview()">
                    </div>
                </div>
            </div>
            
            <!-- Skills -->
            <div class="form-section">
                <h3><i class="fas fa-skills"></i> Skills</h3>
                <div class="form-group">
                    <label>Skills (comma-separated)</label>
                    <textarea id="skills" placeholder="JavaScript, React, Node.js, MongoDB, AWS" onchange="updatePreview()"></textarea>
                    <div class="ai-buttons">
                        <button class="btn-ai" onclick="aiImprove('skills', 'improve_skills')"><i class="fas fa-wand-magic-sparkles"></i> Improve</button>
                        <button class="btn-ai" onclick="aiImprove('skills', 'optimize_ats')"><i class="fas fa-search"></i> Optimize</button>
                    </div>
                </div>
            </div>
            
            <!-- Experience -->
            <div class="form-section">
                <h3><i class="fas fa-briefcase"></i> Experience</h3>
                <div class="form-group">
                    <label>Work Experience (one per line)</label>
                    <textarea id="experience" placeholder="Company Name — Role Title — 2020-2023 - Description of responsibilities and achievements" onchange="updatePreview()"></textarea>
                    <div class="ai-buttons">
                        <button class="btn-ai" onclick="aiImprove('experience', 'improve_experience')"><i class="fas fa-wand-magic-sparkles"></i> Improve</button>
                    </div>
                </div>
            </div>
            
            <!-- Education -->
            <div class="form-section">
                <h3><i class="fas fa-graduation-cap"></i> Education</h3>
                <div class="form-group">
                    <label>Education (one per line)</label>
                    <textarea id="education" placeholder="University Name — Degree in Field of Study — 2020" onchange="updatePreview()"></textarea>
                </div>
            </div>
        </div>
        
        <!-- Right Panel: Live Preview -->
        <div class="right-panel">
            <h3 style="margin-bottom: 20px; color: #1f2937;"><i class="fas fa-eye"></i> Preview</h3>
            <div class="preview-template" id="preview" style="background: linear-gradient(135deg, <?php echo htmlspecialchars($selected_template['color']); ?> 0%, #667eea 100%); padding: 40px 20px; border-radius: 12px; min-height: 600px; display: flex; flex-direction: column; justify-content: center;">
                
                <div class="preview-item">
                    <div class="preview-value" style="font-size: 1.8em;" id="previewName">Your Name</div>
                    <div class="preview-value" style="font-size: 1.2em; opacity: 0.9;" id="previewTitle">Your Title</div>
                </div>
                
                <div class="preview-item">
                    <div class="preview-label">About</div>
                    <div class="preview-value" style="font-size: 0.95em;" id="previewSummary">Your professional summary will appear here</div>
                </div>
                
                <div class="preview-item">
                    <div class="preview-label">Skills</div>
                    <div class="skills-preview" id="previewSkills">
                        <span class="skill-tag">Skill 1</span>
                        <span class="skill-tag">Skill 2</span>
                    </div>
                </div>
                
                <div class="preview-item">
                    <div class="preview-label">Contact</div>
                    <div class="preview-value" style="font-size: 0.9em;">
                        <div id="previewEmail">email@example.com</div>
                        <div id="previewGithub">github.com/username</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const fileInput = document.getElementById('fileInput');
        const uploadZone = document.getElementById('uploadZone');
        
        // File upload handling
        uploadZone.addEventListener('click', () => fileInput.click());
        
        uploadZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadZone.classList.add('dragover');
        });
        
        uploadZone.addEventListener('dragleave', () => {
            uploadZone.classList.remove('dragover');
        });
        
        uploadZone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadZone.classList.remove('dragover');
            handleFileUpload(e.dataTransfer.files[0]);
        });
        
        fileInput.addEventListener('change', (e) => {
            if (e.target.files[0]) {
                handleFileUpload(e.target.files[0]);
            }
        });
        
        async function handleFileUpload(file) {
            if (!file) return;
            
            showToast('Processing file...', 'warning');
            
            try {
                if (file.type === 'application/json') {
                    const text = await file.text();
                    const data = JSON.parse(text);
                    populateFormFromJSON(data);
                } else if (file.name.endsWith('.pdf')) {
                    await extractPDF(file);
                } else if (file.name.endsWith('.docx')) {
                    await extractDOCX(file);
                } else {
                    showToast('Unsupported file type', 'error');
                }
                showToast('Resume imported successfully!', 'success');
            } catch (error) {
                showToast('Error processing file: ' + error.message, 'error');
            }
        }
        
        function populateFormFromJSON(data) {
            document.getElementById('fullName').value = data.name || '';
            document.getElementById('jobTitle').value = data.title || '';
            document.getElementById('summary').value = data.summary || '';
            document.getElementById('email').value = data.email || '';
            document.getElementById('phone').value = data.phone || '';
            document.getElementById('github').value = data.github || '';
            document.getElementById('linkedin').value = data.linkedin || '';
            
            if (Array.isArray(data.skills)) {
                document.getElementById('skills').value = data.skills.join(', ');
            } else if (typeof data.skills === 'string') {
                document.getElementById('skills').value = data.skills;
            }
            
            if (Array.isArray(data.experience)) {
                document.getElementById('experience').value = data.experience.join('\n');
            } else if (typeof data.experience === 'string') {
                document.getElementById('experience').value = data.experience;
            }
            
            if (Array.isArray(data.education)) {
                document.getElementById('education').value = data.education.join('\n');
            } else if (typeof data.education === 'string') {
                document.getElementById('education').value = data.education;
            }
            
            updatePreview();
        }
        
        async function extractPDF(file) {
            // Note: PDF extraction would require PDF.js library
            showToast('PDF extraction requires additional setup', 'warning');
        }
        
        async function extractDOCX(file) {
            // Note: DOCX extraction would require Mammoth.js library
            showToast('DOCX extraction requires additional setup', 'warning');
        }
        
        function updatePreview() {
            const name = document.getElementById('fullName').value || 'Your Name';
            const title = document.getElementById('jobTitle').value || 'Your Title';
            const summary = document.getElementById('summary').value || 'Your professional summary';
            const email = document.getElementById('email').value || 'email@example.com';
            const github = document.getElementById('github').value || 'github.com/username';
            const skills = document.getElementById('skills').value.split(',').map(s => s.trim()).filter(s => s);
            
            document.getElementById('previewName').textContent = name;
            document.getElementById('previewTitle').textContent = title;
            document.getElementById('previewSummary').textContent = summary;
            document.getElementById('previewEmail').textContent = email;
            document.getElementById('previewGithub').textContent = github;
            
            const skillsHTML = skills.map(s => `<span class="skill-tag">${escapeHTML(s)}</span>`).join('');
            document.getElementById('previewSkills').innerHTML = skillsHTML || '<span class="skill-tag">Add skills</span>';
        }
        
        async function aiImprove(fieldId, action) {
            const field = document.getElementById(fieldId);
            const text = field.value.trim();
            
            if (!text) {
                showToast('Please enter some text first', 'warning');
                return;
            }
            
            const btn = event.target.closest('.btn-ai');
            btn.classList.add('loading');
            btn.disabled = true;
            
            try {
                const response = await fetch('<?php echo base_url('api/ai_improve.php'); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: action,
                        text: text
                    })
                });
                
                const data = await response.json();
                
                if (data.error) {
                    showToast(data.error, 'error');
                } else if (data.improved) {
                    field.value = data.improved;
                    showToast('Text improved!', 'success');
                    updatePreview();
                } else if (data.professional) {
                    field.value = data.professional;
                    showToast('Text updated!', 'success');
                    updatePreview();
                } else if (data.response) {
                    showToast('AI suggestion received', 'success');
                    console.log('AI Response:', data);
                } else {
                    showToast('Unexpected response format', 'warning');
                    console.log('Full response:', data);
                }
            } catch (error) {
                showToast('AI Server Not Reachable - Try Again', 'error');
                console.error('AI Error:', error);
            } finally {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        }
        
        async function generatePortfolio(format = 'html') {
            const data = {
                template_id: <?php echo intval($template_id); ?>,
                format: format,
                name: document.getElementById('fullName').value,
                title: document.getElementById('jobTitle').value,
                summary: document.getElementById('summary').value,
                email: document.getElementById('email').value,
                phone: document.getElementById('phone').value,
                github: document.getElementById('github').value,
                linkedin: document.getElementById('linkedin').value,
                skills: document.getElementById('skills').value,
                experience: document.getElementById('experience').value,
                education: document.getElementById('education').value
            };
            
            if (!data.name || !data.title) {
                showToast('Please fill in Name and Title', 'error');
                return;
            }
            
            try {
                const response = await fetch('<?php echo base_url('api/portfolio_generate.php'); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    if (format === 'pdf') {
                        // Redirect to PDF export endpoint
                        window.location.href = '<?php echo base_url('api/portfolio_export_pdf.php'); ?>?id=' + result.portfolio_id;
                        showToast('Generating PDF...', 'success');
                    } else {
                        // Download HTML
                        window.location.href = result.download_url;
                        showToast('Portfolio generated! Downloading...', 'success');
                    }
                } else {
                    showToast(result.error || 'Failed to generate portfolio', 'error');
                }
            } catch (error) {
                showToast('Error generating portfolio: ' + error.message, 'error');
            }
        }
        
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `toast-notification ${type}`;
            toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i> ${escapeHTML(message)}`;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }
        
        function escapeHTML(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
        
        // Initialize preview
        updatePreview();
    </script>
</body>
</html>
