<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_template = $_GET['template'] ?? 'template01_modern';

// Valid templates
$templates = [
    'template01_modern' => 'Modern Minimal',
    'template02_dark' => 'Dark Mode',
    'template03_gradient' => 'Gradient Modern',
    'template04_minimal' => 'Clean Minimal',
    'template05_sidebar' => 'Sidebar Portfolio',
    'template06_cards' => 'Card Tiles',
    'template07_timeline' => 'Timeline',
    'template08_neon' => 'Neon Gamer',
    'template09_business' => 'Business Formal',
    'template10_creative' => 'Creative Artistic'
];

if (!isset($templates[$current_template])) {
    $current_template = 'template01_modern';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio Builder — Resume Builder</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; background: #0f172a; color: #e2e8f0; line-height: 1.6; }
        
        .navbar {
            background: linear-gradient(90deg, #1e293b, #334155);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #475569;
        }
        .navbar h1 { font-size: 24px; color: #60a5fa; }
        .nav-buttons button { background: #3b82f6; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; margin-left: 10px; font-weight: 500; }
        .nav-buttons button:hover { background: #2563eb; }
        
        .container { display: grid; grid-template-columns: 1fr 1fr; height: calc(100vh - 60px); }
        
        /* Left Panel - Editor */
        .editor-panel { background: #1e293b; border-right: 1px solid #334155; overflow-y: auto; padding: 30px; }
        .editor-panel h2 { color: #60a5fa; margin: 25px 0 15px 0; font-size: 18px; }
        
        /* Template Selector */
        .template-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 25px;
        }
        .template-option {
            padding: 12px;
            background: #334155;
            border: 2px solid #475569;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            font-size: 12px;
            transition: all 0.2s;
        }
        .template-option:hover { border-color: #60a5fa; }
        .template-option.active { background: #3b82f6; border-color: #60a5fa; }
        
        /* Upload Section */
        .upload-zone {
            border: 2px dashed #475569;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            background: rgba(59, 130, 246, 0.05);
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 20px;
        }
        .upload-zone:hover { border-color: #60a5fa; background: rgba(59, 130, 246, 0.1); }
        .upload-zone.drag-over { border-color: #10b981; background: rgba(16, 185, 129, 0.1); }
        .upload-icon { font-size: 40px; margin-bottom: 10px; }
        .upload-hint { color: #94a3b8; font-size: 13px; }
        .upload-message { color: #10b981; font-weight: 600; font-size: 14px; }
        .upload-status { margin-top: 8px; font-size: 13px; color: #94a3b8; }
        .upload-status.success { color: #10b981; }
        .upload-status.error { color: #f87171; }
        .upload-status.pending { color: #eab308; }
        
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #475569;
            border-top-color: #60a5fa;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        
        /* Form Fields */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #cbd5e1; font-size: 13px; margin-bottom: 6px; font-weight: 500; }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            background: #334155;
            border: 1px solid #475569;
            color: #e2e8f0;
            padding: 10px 12px;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus { outline: none; border-color: #60a5fa; box-shadow: 0 0 0 2px rgba(96, 165, 250, 0.1); }
        
        /* AI Buttons */
        .field-container { position: relative; }
        .ai-buttons {
            display: flex;
            gap: 5px;
            margin-top: 6px;
            flex-wrap: wrap;
        }
        .ai-btn {
            font-size: 11px;
            padding: 4px 8px;
            background: rgba(96, 165, 250, 0.2);
            color: #60a5fa;
            border: 1px solid #60a5fa;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .ai-btn:hover { background: #60a5fa; color: white; }
        .ai-btn.loading { opacity: 0.5; cursor: not-allowed; }
        
        /* Array Fields */
        .array-field { background: #0f172a; padding: 12px; border-radius: 6px; margin-bottom: 12px; }
        .array-item { margin-bottom: 10px; }
        .array-item input { margin-bottom: 6px; }
        .remove-btn { background: #dc2626; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
        .remove-btn:hover { background: #b91c1c; }
        .add-btn { background: #10b981; color: white; padding: 8px 12px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; margin-top: 10px; }
        .add-btn:hover { background: #059669; }
        
        /* Save Button */
        .save-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #475569;
        }
        .save-btn {
            width: 100%;
            background: linear-gradient(90deg, #3b82f6, #60a5fa);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s;
        }
        .save-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3); }
        .save-btn.loading { opacity: 0.5; cursor: not-allowed; }
        
        /* Download Button */
        .download-btn {
            width: 100%;
            background: linear-gradient(90deg, #10b981, #34d399);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 15px;
            margin-top: 10px;
            transition: all 0.3s;
        }
        .download-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3); }
        
        /* Right Panel - Preview */
        .preview-panel {
            background: #334155;
            display: flex;
            flex-direction: column;
        }
        
        .preview-toolbar {
            background: #1e293b;
            padding: 15px 20px;
            border-bottom: 1px solid #475569;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .preview-label { color: #94a3b8; font-size: 13px; }
        .preview-refresh {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }
        .preview-refresh:hover { background: #2563eb; }
        
        .preview-frame {
            flex: 1;
            background: white;
            margin: 10px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        iframe { width: 100%; height: 100%; border: none; }
        
        /* Toast Notifications */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            animation: slideIn 0.3s ease;
        }
        .toast.error { background: #dc2626; }
        @keyframes slideIn { from { transform: translateY(100px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        
        /* Highlight Updated Fields */
        .field-updated {
            animation: highlight 1s ease;
        }
        @keyframes highlight {
            0% { background-color: rgba(34, 197, 94, 0.3); }
            100% { background-color: transparent; }
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .container { grid-template-columns: 1fr; }
            .preview-panel { display: none; }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1><i class="fas fa-portfolio"></i> Portfolio Builder</h1>
        <div class="nav-buttons">
            <button onclick="viewGallery()"><i class="fas fa-images"></i> Gallery</button>
            <button onclick="logout()"><i class="fas fa-sign-out-alt"></i> Logout</button>
        </div>
    </div>
    
    <div class="container">
        <!-- Editor Panel -->
        <div class="editor-panel">
            <h2>📋 Select Template</h2>
            <div class="template-grid" id="templateGrid">
                <?php foreach ($templates as $key => $name): ?>
                    <div class="template-option <?= $key === $current_template ? 'active' : '' ?>" onclick="selectTemplate('<?= $key ?>')">
                        <?= $name ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <h2>📤 Upload Resume</h2>
            <div class="upload-zone" id="uploadZone" ondrop="handleDrop(event)" ondragover="handleDragOver(event)" ondragleave="handleDragLeave(event)">
                <div class="upload-icon">📄</div>
                <div class="upload-hint">Drag & drop PDF or DOCX resume here</div>
                <input type="file" id="resumeFile" accept=".pdf,.docx" onchange="handleResumeUpload(event)" style="display:none;">
            </div>
            <div id="uploadStatus" class="upload-status">No file uploaded yet.</div>
            
            <h2>✏️ Portfolio Information</h2>
            
            <form id="portfolioForm">
                <!-- Basic Info -->
                <div class="form-group">
                    <label>Full Name</label>
                    <div class="field-container">
                        <input type="text" id="full_name" name="full_name" placeholder="Your full name">
                        <div class="ai-buttons">
                            <button type="button" class="ai-btn" onclick="improveField('full_name', 'name')"><i class="fas fa-sparkles"></i> Polish</button>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Job Title / Role</label>
                    <div class="field-container">
                        <input type="text" id="job_title" name="job_title" placeholder="e.g. Full Stack Developer">
                        <div class="ai-buttons">
                            <button type="button" class="ai-btn" onclick="improveField('job_title', 'job title')"><i class="fas fa-wand-magic-sparkles"></i> Enhance</button>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Professional Summary</label>
                    <div class="field-container">
                        <textarea id="summary" name="summary" placeholder="Brief professional summary..." rows="4"></textarea>
                        <div class="ai-buttons">
                            <button type="button" class="ai-btn" onclick="improveField('summary', 'summary')"><i class="fas fa-wand-magic-sparkles"></i> Improve</button>
                            <button type="button" class="ai-btn" onclick="rewriteField('summary', 'summary')"><i class="fas fa-pen-nib"></i> Rewrite</button>
                            <button type="button" class="ai-btn" onclick="shortenField('summary', 'summary')"><i class="fas fa-compress"></i> Shorten</button>
                        </div>
                    </div>
                </div>
                
                <!-- Skills -->
                <div class="form-group">
                    <label>Skills (comma-separated)</label>
                    <div class="field-container">
                        <textarea id="skills" name="skills" placeholder="JavaScript, React, PHP, MySQL, CSS..." rows="3"></textarea>
                        <div class="ai-buttons">
                            <button type="button" class="ai-btn" onclick="improveField('skills', 'skills list')"><i class="fas fa-sparkles"></i> Enhance</button>
                        </div>
                    </div>
                </div>
                
                <!-- Experience -->
                <h3 style="color: #cbd5e1; margin: 20px 0 15px 0; font-size: 14px;">Experience</h3>
                <div id="experienceList" class="array-field">
                    <div class="array-item">
                        <input type="text" placeholder="Company Name" class="exp-company">
                        <input type="text" placeholder="Job Title" class="exp-title">
                        <input type="text" placeholder="Duration (e.g., 2020-2023)" class="exp-duration">
                        <textarea placeholder="Achievements..." rows="2" class="exp-description"></textarea>
                        <button type="button" class="remove-btn" onclick="removeExperience(this)"><i class="fas fa-trash"></i> Remove</button>
                    </div>
                </div>
                <button type="button" class="add-btn" onclick="addExperience()"><i class="fas fa-plus"></i> Add Experience</button>
                
                <!-- Education -->
                <h3 style="color: #cbd5e1; margin: 20px 0 15px 0; font-size: 14px;">Education</h3>
                <div id="educationList" class="array-field">
                    <div class="array-item">
                        <input type="text" placeholder="Degree" class="edu-degree">
                        <input type="text" placeholder="School/University" class="edu-school">
                        <input type="text" placeholder="Graduation Year" class="edu-year">
                        <button type="button" class="remove-btn" onclick="removeEducation(this)"><i class="fas fa-trash"></i> Remove</button>
                    </div>
                </div>
                <button type="button" class="add-btn" onclick="addEducation()"><i class="fas fa-plus"></i> Add Education</button>
                
                <!-- Projects -->
                <h3 style="color: #cbd5e1; margin: 20px 0 15px 0; font-size: 14px;">Projects</h3>
                <div id="projectsList" class="array-field">
                    <div class="array-item">
                        <input type="text" placeholder="Project Title" class="proj-title">
                        <textarea placeholder="Project Description" rows="2" class="proj-description"></textarea>
                        <input type="url" placeholder="Project Link (optional)" class="proj-link">
                        <button type="button" class="remove-btn" onclick="removeProject(this)"><i class="fas fa-trash"></i> Remove</button>
                    </div>
                </div>
                <button type="button" class="add-btn" onclick="addProject()"><i class="fas fa-plus"></i> Add Project</button>
                
                <!-- Contact Links -->
                <h3 style="color: #cbd5e1; margin: 20px 0 15px 0; font-size: 14px;">Contact Information</h3>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="email" name="email" placeholder="your@email.com">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" id="phone" name="phone" placeholder="+1 (555) 123-4567">
                </div>
                <div class="form-group">
                    <label>GitHub</label>
                    <input type="url" id="github" name="github" placeholder="https://github.com/username">
                </div>
                <div class="form-group">
                    <label>LinkedIn</label>
                    <input type="url" id="linkedin" name="linkedin" placeholder="https://linkedin.com/in/username">
                </div>
                <div class="form-group">
                    <label>Personal Website</label>
                    <input type="url" id="website" name="website" placeholder="https://yoursite.com">
                </div>
            </form>
            
            <div class="save-section">
                <button class="save-btn" onclick="savePortfolio()"><i class="fas fa-save"></i> Save Portfolio</button>
                <button class="download-btn" onclick="downloadPortfolio()"><i class="fas fa-download"></i> Download HTML</button>
            </div>
        </div>
        
        <!-- Preview Panel -->
        <div class="preview-panel">
            <div class="preview-toolbar">
                <span class="preview-label">📱 Live Preview</span>
                <button class="preview-refresh" onclick="updatePreview()"><i class="fas fa-sync"></i> Refresh</button>
            </div>
            <div class="preview-frame">
                <iframe id="previewFrame"></iframe>
            </div>
        </div>
    </div>
    
    <input type="hidden" id="currentTemplate" value="<?= $current_template ?>">
    
    <script>
        const API_BASE = 'grok_resume_parser.php';
        const TEMPLATES_PATH = 'templates/';
        
        let portfolioData = {};
        let currentTemplate = '<?= $current_template ?>';
        
        // ==================== FILE UPLOAD ====================
        function setUploadStatus(message, status = 'info') {
            const el = document.getElementById('uploadStatus');
            if (!el) return;
            el.textContent = message;
            el.className = `upload-status ${status}`;
        }

        function handleDragOver(e) {
            e.preventDefault();
            e.stopPropagation();
            document.getElementById('uploadZone').classList.add('drag-over');
        }
        
        function handleDragLeave(e) {
            e.preventDefault();
            e.stopPropagation();
            document.getElementById('uploadZone').classList.remove('drag-over');
        }
        
        function handleDrop(e) {
            e.preventDefault();
            e.stopPropagation();
            document.getElementById('uploadZone').classList.remove('drag-over');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                document.getElementById('resumeFile').files = files;
                handleResumeUpload({ target: document.getElementById('resumeFile') });
            }
        }
        
        document.getElementById('uploadZone').addEventListener('click', () => {
            document.getElementById('resumeFile').click();
        });
        
        async function handleResumeUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            const uploadZone = document.getElementById('uploadZone');
            setUploadStatus(`Uploading ${file.name}...`, 'pending');
            uploadZone.innerHTML = '<span class="loading-spinner"></span><div class="upload-hint">Processing resume...</div>';
            
            const formData = new FormData();
            formData.append('resume', file);
            formData.append('action', 'parse');
            
            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                
                const result = await response.json();
                if (result.success && result.data) {
                    autoFillForm(result.data);
                    uploadZone.innerHTML = `<div class="upload-icon">✅</div><div class="upload-message">${file.name} parsed successfully!</div>`;
                    setUploadStatus(`${file.name} parsed successfully. Fields auto-filled.`, 'success');
                    showToast('Resume parsed successfully!', 'success');
                } else {
                    throw new Error(result.error || 'Failed to parse resume');
                }
            } catch (error) {
                uploadZone.innerHTML = `<div class="upload-icon">❌</div><div class="upload-hint">${error.message}</div>`;
                setUploadStatus(`Upload failed: ${error.message}`, 'error');
                showToast('Error: ' + error.message, 'error');
            }
        }
        
        // ==================== AUTO-FILL FORM ====================
        function autoFillForm(data) {
            document.getElementById('full_name').value = data.full_name || '';
            document.getElementById('job_title').value = data.job_title || '';
            document.getElementById('summary').value = data.summary || '';
            document.getElementById('email').value = data.links?.email || '';
            document.getElementById('phone').value = data.links?.phone || '';
            document.getElementById('github').value = data.links?.github || '';
            document.getElementById('linkedin').value = data.links?.linkedin || '';
            document.getElementById('website').value = data.links?.website || '';
            
            // Skills
            if (data.skills && Array.isArray(data.skills)) {
                document.getElementById('skills').value = data.skills.join(', ');
            }
            
            // Experience
            if (data.experience && Array.isArray(data.experience)) {
                const expList = document.getElementById('experienceList');
                expList.innerHTML = '';
                data.experience.forEach(exp => {
                    addExperienceRow(exp.company, exp.role, exp.duration, exp.achievements);
                });
            }
            
            // Education
            if (data.education && Array.isArray(data.education)) {
                const eduList = document.getElementById('educationList');
                eduList.innerHTML = '';
                data.education.forEach(edu => {
                    addEducationRow(edu.degree, edu.school, edu.year);
                });
            }
            
            // Projects
            if (data.projects && Array.isArray(data.projects)) {
                const projList = document.getElementById('projectsList');
                projList.innerHTML = '';
                data.projects.forEach(proj => {
                    addProjectRow(proj.title, proj.description, proj.link);
                });
            }
            
            updatePreview();
        }
        
        // ==================== ARRAY MANAGEMENT ====================
        function addExperience() {
            addExperienceRow('', '', '', '');
        }
        
        function addExperienceRow(company, title, duration, description) {
            const item = document.createElement('div');
            item.className = 'array-item';
            item.innerHTML = `
                <input type="text" placeholder="Company Name" class="exp-company" value="${company}">
                <input type="text" placeholder="Job Title" class="exp-title" value="${title}">
                <input type="text" placeholder="Duration (e.g., 2020-2023)" class="exp-duration" value="${duration}">
                <textarea placeholder="Achievements..." rows="2" class="exp-description">${description}</textarea>
                <button type="button" class="remove-btn" onclick="removeExperience(this)"><i class="fas fa-trash"></i> Remove</button>
            `;
            document.getElementById('experienceList').appendChild(item);
        }
        
        function removeExperience(btn) {
            btn.parentElement.remove();
        }
        
        function addEducation() {
            addEducationRow('', '', '');
        }
        
        function addEducationRow(degree, school, year) {
            const item = document.createElement('div');
            item.className = 'array-item';
            item.innerHTML = `
                <input type="text" placeholder="Degree" class="edu-degree" value="${degree}">
                <input type="text" placeholder="School/University" class="edu-school" value="${school}">
                <input type="text" placeholder="Graduation Year" class="edu-year" value="${year}">
                <button type="button" class="remove-btn" onclick="removeEducation(this)"><i class="fas fa-trash"></i> Remove</button>
            `;
            document.getElementById('educationList').appendChild(item);
        }
        
        function removeEducation(btn) {
            btn.parentElement.remove();
        }
        
        function addProject() {
            addProjectRow('', '', '');
        }
        
        function addProjectRow(title, description, link) {
            const item = document.createElement('div');
            item.className = 'array-item';
            item.innerHTML = `
                <input type="text" placeholder="Project Title" class="proj-title" value="${title}">
                <textarea placeholder="Project Description" rows="2" class="proj-description">${description}</textarea>
                <input type="url" placeholder="Project Link (optional)" class="proj-link" value="${link}">
                <button type="button" class="remove-btn" onclick="removeProject(this)"><i class="fas fa-trash"></i> Remove</button>
            `;
            document.getElementById('projectsList').appendChild(item);
        }
        
        function removeProject(btn) {
            btn.parentElement.remove();
        }
        
        // ==================== TEMPLATE SELECTION ====================
        function selectTemplate(template) {
            currentTemplate = template;
            document.querySelectorAll('.template-option').forEach(el => {
                el.classList.remove('active');
            });
            event.target.closest('.template-option').classList.add('active');
            updatePreview();
        }
        
        // ==================== AI IMPROVEMENTS ====================
        async function improveField(fieldId, fieldName) {
            const content = document.getElementById(fieldId).value;
            if (!content) {
                showToast('Please fill in the field first', 'error');
                return;
            }
            
            const btn = event.target.closest('.ai-btn');
            btn.classList.add('loading');
            btn.disabled = true;
            
            const formData = new FormData();
            formData.append('action', 'improve');
            formData.append('content', content);
            formData.append('field', fieldName);
            
            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                
                const result = await response.json();
                if (result.success) {
                    document.getElementById(fieldId).value = result.content;
                    document.getElementById(fieldId).classList.add('field-updated');
                    showToast('Field improved successfully!', 'success');
                    updatePreview();
                } else {
                    throw new Error(result.error);
                }
            } catch (error) {
                showToast('Error: ' + error.message, 'error');
            } finally {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        }
        
        async function rewriteField(fieldId, fieldName) {
            const content = document.getElementById(fieldId).value;
            if (!content) {
                showToast('Please fill in the field first', 'error');
                return;
            }
            
            const btn = event.target.closest('.ai-btn');
            btn.classList.add('loading');
            btn.disabled = true;
            
            const formData = new FormData();
            formData.append('action', 'rewrite');
            formData.append('content', content);
            formData.append('field', fieldName);
            
            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                
                const result = await response.json();
                if (result.success) {
                    document.getElementById(fieldId).value = result.content;
                    document.getElementById(fieldId).classList.add('field-updated');
                    showToast('Field rewritten!', 'success');
                    updatePreview();
                } else {
                    throw new Error(result.error);
                }
            } catch (error) {
                showToast('Error: ' + error.message, 'error');
            } finally {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        }
        
        async function shortenField(fieldId, fieldName) {
            const content = document.getElementById(fieldId).value;
            if (!content) {
                showToast('Please fill in the field first', 'error');
                return;
            }
            
            const btn = event.target.closest('.ai-btn');
            btn.classList.add('loading');
            btn.disabled = true;
            
            const formData = new FormData();
            formData.append('action', 'shorten');
            formData.append('content', content);
            formData.append('field', fieldName);
            
            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                
                const result = await response.json();
                if (result.success) {
                    document.getElementById(fieldId).value = result.content;
                    document.getElementById(fieldId).classList.add('field-updated');
                    showToast('Field shortened!', 'success');
                    updatePreview();
                } else {
                    throw new Error(result.error);
                }
            } catch (error) {
                showToast('Error: ' + error.message, 'error');
            } finally {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        }
        
        // ==================== PREVIEW ====================
        async function updatePreview() {
            const templateFile = TEMPLATES_PATH + currentTemplate + '.html';
            
            try {
                const response = await fetch(templateFile);
                if (!response.ok) throw new Error('Template not found');
                
                let html = await response.text();
                
                // Get form data
                const data = {
                    full_name: document.getElementById('full_name').value || 'Your Name',
                    job_title: document.getElementById('job_title').value || 'Your Title',
                    summary: document.getElementById('summary').value || 'Your professional summary',
                    skills: document.getElementById('skills').value || 'Skill1, Skill2',
                    email: document.getElementById('email').value || '',
                    phone: document.getElementById('phone').value || '',
                    github: document.getElementById('github').value || '',
                    linkedin: document.getElementById('linkedin').value || '',
                    website: document.getElementById('website').value || ''
                };
                
                // Collect experience
                const experiences = [];
                document.querySelectorAll('#experienceList .array-item').forEach(item => {
                    experiences.push({
                        company: item.querySelector('.exp-company').value,
                        role: item.querySelector('.exp-title').value,
                        duration: item.querySelector('.exp-duration').value,
                        achievements: item.querySelector('.exp-description').value
                    });
                });
                
                // Collect education
                const educations = [];
                document.querySelectorAll('#educationList .array-item').forEach(item => {
                    educations.push({
                        degree: item.querySelector('.edu-degree').value,
                        school: item.querySelector('.edu-school').value,
                        year: item.querySelector('.edu-year').value
                    });
                });
                
                // Collect projects
                const projects = [];
                document.querySelectorAll('#projectsList .array-item').forEach(item => {
                    projects.push({
                        title: item.querySelector('.proj-title').value,
                        description: item.querySelector('.proj-description').value,
                        link: item.querySelector('.proj-link').value
                    });
                });
                
                // Replace placeholders
                html = html.replace(/{FULL_NAME}/g, escapeHtml(data.full_name));
                html = html.replace(/{JOB_TITLE}/g, escapeHtml(data.job_title));
                html = html.replace(/{SUMMARY}/g, escapeHtml(data.summary));
                
                // Skills as tags
                const skillTags = data.skills.split(',').map(s => {
                    return `<div class="skill-tag">${escapeHtml(s.trim())}</div>`;
                }).join('');
                html = html.replace(/{SKILLS_TAGS}/g, skillTags);
                
                // Experience
                const expHtml = experiences.map(exp => {
                    return `<div class="job">
                        <div class="job-title">${escapeHtml(exp.role)}</div>
                        <div class="job-company">${escapeHtml(exp.company)}</div>
                        <div class="job-duration">${escapeHtml(exp.duration)}</div>
                        <div class="job-description">${escapeHtml(exp.achievements).replace(/\n/g, '<br>')}</div>
                    </div>`;
                }).join('');
                html = html.replace(/{EXPERIENCE}/g, expHtml);
                
                // Education
                const eduHtml = educations.map(edu => {
                    return `<div class="edu-item">
                        <div class="edu-degree">${escapeHtml(edu.degree)}</div>
                        <div class="edu-school">${escapeHtml(edu.school)}</div>
                        <div class="edu-year">${escapeHtml(edu.year)}</div>
                    </div>`;
                }).join('');
                html = html.replace(/{EDUCATION}/g, eduHtml);
                
                // Projects
                const projHtml = projects.map(proj => {
                    return `<div class="project">
                        <div class="project-title">${escapeHtml(proj.title)}</div>
                        <div class="project-description">${escapeHtml(proj.description)}</div>
                        ${proj.link ? `<a href="${proj.link}" class="project-link" target="_blank">View Project</a>` : ''}
                    </div>`;
                }).join('');
                html = html.replace(/{PROJECTS}/g, projHtml);
                
                // Contact links
                const contactLinks = [
                    data.email ? `<a href="mailto:${data.email}">${escapeHtml(data.email)}</a>` : '',
                    data.phone ? `<a href="tel:${data.phone}">${escapeHtml(data.phone)}</a>` : '',
                    data.github ? `<a href="${data.github}" target="_blank">GitHub</a>` : '',
                    data.linkedin ? `<a href="${data.linkedin}" target="_blank">LinkedIn</a>` : '',
                    data.website ? `<a href="${data.website}" target="_blank">Website</a>` : ''
                ].filter(Boolean).join(' | ');
                html = html.replace(/{CONTACT_LINKS}/g, contactLinks);
                
                // Render in iframe
                const iframe = document.getElementById('previewFrame');
                iframe.contentDocument.open();
                iframe.contentDocument.write(html);
                iframe.contentDocument.close();
                
            } catch (error) {
                console.error('Preview error:', error);
                showToast('Error loading preview: ' + error.message, 'error');
            }
        }
        
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
        
        // ==================== SAVE & EXPORT ====================
        async function savePortfolio() {
            const btn = event.target;
            btn.classList.add('loading');
            btn.disabled = true;
            
            const formData = new FormData();
            formData.append('action', 'save');
            formData.append('template_id', 1);
            formData.append('data', JSON.stringify({
                template: currentTemplate,
                full_name: document.getElementById('full_name').value,
                job_title: document.getElementById('job_title').value,
                summary: document.getElementById('summary').value,
                skills: document.getElementById('skills').value,
                email: document.getElementById('email').value,
                phone: document.getElementById('phone').value,
                github: document.getElementById('github').value,
                linkedin: document.getElementById('linkedin').value,
                website: document.getElementById('website').value
            }));
            
            try {
                const response = await fetch(API_BASE, {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                if (result.success) {
                    showToast('Portfolio saved successfully!', 'success');
                } else {
                    throw new Error(result.error);
                }
            } catch (error) {
                showToast('Error: ' + error.message, 'error');
            } finally {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        }
        
        function downloadPortfolio() {
            const iframe = document.getElementById('previewFrame');
            const html = iframe.contentDocument.documentElement.outerHTML;
            
            const blob = new Blob([html], { type: 'text/html' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${document.getElementById('full_name').value || 'portfolio'}.html`;
            a.click();
            URL.revokeObjectURL(url);
            
            showToast('Portfolio downloaded!', 'success');
        }
        
        // ==================== UTILITIES ====================
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast ${type === 'error' ? 'error' : ''}`;
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => toast.remove(), 3000);
        }
        
        function viewGallery() {
            window.location.href = '/portfolio/gallery.php';
        }
        
        function logout() {
            window.location.href = '/auth/logout.php';
        }
        
        // Initialize
        updatePreview();
    </script>
</body>
</html>
