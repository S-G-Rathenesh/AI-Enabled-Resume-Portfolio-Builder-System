<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('auth/login.php'));
    exit;
}

$user_id = $_SESSION['user_id'];
$pdo = get_db_connection();

// Fetch user's resumes
$stmt = $pdo->prepare("SELECT id, title, data FROM resumes WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$user_id]);
$resumes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch generated portfolios
$stmt = $pdo->prepare("SELECT * FROM generated_portfolios WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user_id]);
$portfolios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Portfolio - Resume Builder</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }

        .container-main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .header {
            background: white;
            border-radius: 16px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn-custom {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary-custom {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
        }

        .btn-secondary-custom:hover {
            background: #e5e7eb;
        }

        .section {
            background: white;
            border-radius: 16px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            color: #667eea;
            font-size: 28px;
        }

        .upload-zone {
            border: 3px dashed #d1d5db;
            border-radius: 12px;
            padding: 60px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .upload-zone:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }

        .upload-zone i {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 16px;
            display: block;
        }

        .upload-zone h3 {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
        }

        .upload-zone p {
            color: #6b7280;
            font-size: 14px;
        }

        .resume-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 24px;
        }

        .resume-card {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            transition: all 0.3s;
            cursor: pointer;
        }

        .resume-card:hover {
            border-color: #667eea;
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(102, 126, 234, 0.2);
        }

        .resume-card-title {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 12px;
        }

        .resume-card-date {
            font-size: 13px;
            color: #9ca3af;
            margin-bottom: 20px;
        }

        .resume-card-actions {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            flex: 1;
            padding: 10px;
            border-radius: 8px;
            border: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-create-portfolio {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }

        .btn-create-portfolio:hover {
            opacity: 0.9;
        }

        .btn-preview {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
        }

        .btn-preview:hover {
            background: #e5e7eb;
        }

        .portfolio-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 24px;
        }

        .portfolio-card {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
        }

        .portfolio-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .portfolio-preview {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
            text-align: center;
            padding: 20px;
        }

        .portfolio-info {
            padding: 20px;
        }

        .portfolio-name {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
        }

        .portfolio-date {
            font-size: 12px;
            color: #9ca3af;
            margin-bottom: 16px;
        }

        .portfolio-actions {
            display: flex;
            gap: 10px;
        }

        .btn-portfolio-action {
            flex: 1;
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-view {
            background: #667eea;
            color: white;
        }

        .btn-view:hover {
            background: #5568d3;
        }

        .btn-download {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
        }

        .btn-download:hover {
            background: #e5e7eb;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }

        .empty-state i {
            font-size: 48px;
            color: #d1d5db;
            margin-bottom: 16px;
            display: block;
        }

        .empty-state p {
            font-size: 16px;
            margin-bottom: 24px;
        }

        .modal-custom {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-custom.active {
            display: flex;
        }

        .modal-content-custom {
            background: white;
            border-radius: 16px;
            padding: 40px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-header-custom {
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #9ca3af;
            transition: color 0.2s;
        }

        .modal-close:hover {
            color: #1f2937;
        }

        .form-group-custom {
            margin-bottom: 20px;
        }

        .form-group-custom label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-group-custom input,
        .form-group-custom textarea {
            width: 100%;
            padding: 12px;
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s;
        }

        .form-group-custom input:focus,
        .form-group-custom textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .template-option {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .template-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }

        .template-option.selected {
            border-color: #667eea;
            background: #667eea;
            color: white;
        }

        .template-preview {
            width: 100%;
            height: 100px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 8px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 11px;
            font-weight: 600;
        }

        .template-option.selected .template-preview {
            opacity: 0.8;
        }

        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            border-radius: 8px;
            padding: 16px 24px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            max-width: 400px;
            z-index: 2000;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .toast-notification.success {
            border-left: 4px solid #10b981;
        }

        .toast-notification.error {
            border-left: 4px solid #ef4444;
        }

        .toast-notification.warning {
            border-left: 4px solid #f59e0b;
        }

        .toast-notification i {
            font-size: 20px;
        }

        .toast-notification.success i {
            color: #10b981;
        }

        .toast-notification.error i {
            color: #ef4444;
        }

        .toast-notification.warning i {
            color: #f59e0b;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
            }

            .header-actions {
                width: 100%;
                justify-content: center;
            }

            .resume-grid,
            .portfolio-grid,
            .template-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container-main">
        <div class="header">
            <div>
                <h1><i class="fas fa-id-card" style="color: #667eea; margin-right: 12px;"></i>My Portfolio</h1>
            </div>
            <div class="header-actions">
                <button class="btn-custom btn-secondary-custom" onclick="window.location.href='<?php echo base_url('dashboard/dashboard.php'); ?>'">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </button>
                <button class="btn-custom btn-primary-custom" onclick="openUploadModal()">
                    <i class="fas fa-plus"></i> Create from Resume
                </button>
            </div>
        </div>

        <!-- My Portfolios Section -->
        <?php if (!empty($portfolios)): ?>
        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-star"></i> My Portfolios
            </h2>
            <div class="portfolio-grid">
                <?php foreach ($portfolios as $portfolio): ?>
                <div class="portfolio-card">
                    <div class="portfolio-preview">
                        <?php echo htmlspecialchars($portfolio['template_name'] ?? 'Portfolio'); ?>
                    </div>
                    <div class="portfolio-info">
                        <div class="portfolio-name"><?php echo htmlspecialchars($portfolio['name'] ?? 'Untitled'); ?></div>
                        <div class="portfolio-date"><?php echo date('M d, Y', strtotime($portfolio['created_at'])); ?></div>
                        <div class="portfolio-actions">
                            <button class="btn-portfolio-action btn-view" onclick="viewPortfolio(<?php echo $portfolio['id']; ?>)">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button class="btn-portfolio-action btn-download" onclick="downloadPortfolio(<?php echo $portfolio['id']; ?>)">
                                <i class="fas fa-download"></i> Download
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- My Resumes Section -->
        <div class="section">
            <h2 class="section-title">
                <i class="fas fa-file-alt"></i> My Resumes
            </h2>
            <?php if (!empty($resumes)): ?>
            <div class="resume-grid">
                <?php foreach ($resumes as $resume): ?>
                <div class="resume-card">
                    <div class="resume-card-title"><?php echo htmlspecialchars($resume['title'] ?? 'Untitled Resume'); ?></div>
                    <div class="resume-card-date">Updated: <?php echo date('M d, Y', strtotime($resume['updated_at'] ?? 'now')); ?></div>
                    <div class="resume-card-actions">
                        <button class="btn-small btn-create-portfolio" onclick="createFromResume(<?php echo $resume['id']; ?>)">
                            <i class="fas fa-arrow-right"></i> Create Portfolio
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-file-alt"></i>
                <p>No resumes found</p>
                <a href="<?php echo base_url('resume/create_resume.php'); ?>" class="btn-custom btn-primary-custom">
                    <i class="fas fa-plus"></i> Create Resume
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upload Modal -->
    <div class="modal-custom" id="uploadModal">
        <div class="modal-content-custom">
            <div class="modal-header-custom">
                <span>Upload Resume</span>
                <button class="modal-close" onclick="closeUploadModal()"><i class="fas fa-times"></i></button>
            </div>

            <div class="upload-zone" id="uploadZone" onclick="document.getElementById('fileInput').click()">
                <i class="fas fa-cloud-upload"></i>
                <h3>Upload Resume</h3>
                <p>PDF, DOCX, or JSON • Drag & drop or click to upload</p>
                <input type="file" id="fileInput" accept=".pdf,.docx,.json" style="display: none;" onchange="handleFileUpload(event)">
            </div>
        </div>
    </div>

    <!-- Template Selection Modal -->
    <div class="modal-custom" id="templateModal">
        <div class="modal-content-custom">
            <div class="modal-header-custom">
                <span>Choose Template</span>
                <button class="modal-close" onclick="closeTemplateModal()"><i class="fas fa-times"></i></button>
            </div>

            <div class="form-group-custom">
                <label>Portfolio Templates</label>
                <div class="template-grid" id="templateGrid"></div>
            </div>

            <div class="form-group-custom">
                <label for="portfolioName">Portfolio Name</label>
                <input type="text" id="portfolioName" placeholder="My Awesome Portfolio">
            </div>

            <div style="display: flex; gap: 12px;">
                <button class="btn-custom btn-secondary-custom" style="flex: 1;" onclick="closeTemplateModal()">Cancel</button>
                <button class="btn-custom btn-primary-custom" style="flex: 1;" onclick="generatePortfolio()">Generate Portfolio</button>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js"></script>
    <script>
        const templates = [
            { id: 1, name: 'Minimal', color: '#f3f4f6' },
            { id: 2, name: 'Modern Dark', color: '#1f2937' },
            { id: 3, name: 'Gradient', color: '#667eea' },
            { id: 4, name: 'Classic CV', color: '#78716c' },
            { id: 5, name: 'Creative', color: '#ec4899' },
            { id: 6, name: 'Corporate', color: '#0891b2' },
            { id: 7, name: 'Neon', color: '#8b5cf6' },
            { id: 8, name: 'Photo', color: '#f59e0b' },
            { id: 9, name: 'Sidebar', color: '#10b981' },
            { id: 10, name: 'Timeline', color: '#ef4444' }
        ];

        let resumeData = null;
        let selectedTemplate = null;

        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast-notification ${type}`;
            const icons = {
                success: 'fas fa-check-circle',
                error: 'fas fa-exclamation-circle',
                warning: 'fas fa-exclamation-triangle'
            };
            toast.innerHTML = `<i class="${icons[type]}"></i><span>${message}</span>`;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-in';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        function openUploadModal() {
            document.getElementById('uploadModal').classList.add('active');
        }

        function closeUploadModal() {
            document.getElementById('uploadModal').classList.remove('active');
        }

        function openTemplateModal() {
            document.getElementById('templateModal').classList.add('active');
            initTemplateGrid();
        }

        function closeTemplateModal() {
            document.getElementById('templateModal').classList.remove('active');
        }

        function initTemplateGrid() {
            const grid = document.getElementById('templateGrid');
            grid.innerHTML = '';
            templates.forEach(template => {
                const option = document.createElement('div');
                option.className = 'template-option';
                option.onclick = () => selectTemplate(template.id);
                option.innerHTML = `
                    <div class="template-preview" style="background: linear-gradient(135deg, ${template.color}, ${template.color}aa);"></div>
                    <div style="font-size: 12px; font-weight: 600;">${template.name}</div>
                `;
                option.id = `template-${template.id}`;
                grid.appendChild(option);
            });
        }

        function selectTemplate(id) {
            selectedTemplate = id;
            document.querySelectorAll('.template-option').forEach(el => el.classList.remove('selected'));
            document.getElementById(`template-${id}`).classList.add('selected');
        }

        async function handleFileUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            closeUploadModal();
            showToast('Processing resume...', 'warning');

            try {
                const ext = file.name.split('.').pop().toLowerCase();
                if (ext === 'json') {
                    const text = await file.text();
                    resumeData = JSON.parse(text);
                } else if (ext === 'pdf') {
                    await parsePDF(file);
                } else if (ext === 'docx') {
                    await parseDOCX(file);
                }

                openTemplateModal();
                showToast('Resume loaded successfully!', 'success');
            } catch (error) {
                console.error('Parse error:', error);
                showToast('Failed to parse resume', 'error');
            }
        }

        async function parsePDF(file) {
            const arrayBuffer = await file.arrayBuffer();
            const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;
            let fullText = '';
            for (let i = 1; i <= pdf.numPages; i++) {
                const page = await pdf.getPage(i);
                const textContent = await page.getTextContent();
                fullText += textContent.items.map(item => item.str).join(' ') + '\n';
            }
            extractDataFromText(fullText);
        }

        async function parseDOCX(file) {
            const arrayBuffer = await file.arrayBuffer();
            const result = await mammoth.extractRawText({ arrayBuffer });
            extractDataFromText(result.value);
        }

        function extractDataFromText(text) {
            resumeData = {
                name: '',
                title: '',
                summary: '',
                skills: '',
                experience: '',
                education: '',
                email: '',
                phone: '',
                github: '',
                linkedin: '',
                portfolio: ''
            };

            const lines = text.split('\n').filter(l => l.trim());
            if (lines.length > 0) resumeData.name = lines[0].trim().substring(0, 50);
            if (lines.length > 1) resumeData.title = lines[1].trim().substring(0, 100);

            const emailMatch = text.match(/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/);
            if (emailMatch) resumeData.email = emailMatch[0];

            const phoneMatch = text.match(/(\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/);
            if (phoneMatch) resumeData.phone = phoneMatch[0];

            const githubMatch = text.match(/github\.com\/[\w-]+/i);
            if (githubMatch) resumeData.github = 'https://' + githubMatch[0];

            const linkedinMatch = text.match(/linkedin\.com\/in\/[\w-]+/i);
            if (linkedinMatch) resumeData.linkedin = 'https://' + linkedinMatch[0];

            const summaryMatch = text.match(/(?:summary|about|profile)[:\s]+(.{50,300})/i);
            if (summaryMatch) resumeData.summary = summaryMatch[1].trim();

            const skillsMatch = text.match(/(?:skills?|technologies?)[:\s]+(.{20,200})/i);
            if (skillsMatch) resumeData.skills = skillsMatch[1].trim();

            const expMatch = text.match(/(?:experience|employment)[:\s]+([\s\S]{50,500})/i);
            if (expMatch) resumeData.experience = expMatch[1].trim();

            const eduMatch = text.match(/(?:education|academic)[:\s]+([\s\S]{20,300})/i);
            if (eduMatch) resumeData.education = eduMatch[1].trim();
        }

        function createFromResume(resumeId) {
            // Fetch resume data from server
            fetch('<?php echo base_url('api/fetch_resume.php'); ?>?id=' + resumeId)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        resumeData = data.resume_data;
                        openTemplateModal();
                        showToast('Resume loaded!', 'success');
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    showToast('Failed to load resume', 'error');
                });
        }

        function generatePortfolio() {
            if (!selectedTemplate || !resumeData) {
                showToast('Please select a template and load resume data', 'warning');
                return;
            }

            const portfolioName = document.getElementById('portfolioName').value || 'My Portfolio';

            fetch('<?php echo base_url('api/generate_portfolio.php'); ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name: portfolioName,
                    template_id: selectedTemplate,
                    data: resumeData
                })
            })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    closeTemplateModal();
                    showToast('Portfolio generated! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = '<?php echo base_url('portfolio.php'); ?>';
                    }, 1500);
                } else {
                    showToast(result.message || 'Failed to generate portfolio', 'error');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                showToast('Error generating portfolio', 'error');
            });
        }

        function viewPortfolio(id) {
            window.open('<?php echo base_url('api/view_portfolio.php'); ?>?id=' + id, '_blank');
        }

        function downloadPortfolio(id) {
            fetch('<?php echo base_url('api/download_portfolio.php'); ?>?id=' + id)
                .then(r => r.blob())
                .then(blob => {
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'portfolio_' + Date.now() + '.html';
                    a.click();
                    showToast('Portfolio downloaded!', 'success');
                })
                .catch(err => {
                    console.error('Error:', err);
                    showToast('Failed to download portfolio', 'error');
                });
        }

        // Drag & drop
        const uploadZone = document.getElementById('uploadZone');
        uploadZone.addEventListener('dragover', e => {
            e.preventDefault();
            uploadZone.style.borderColor = '#667eea';
            uploadZone.style.background = '#f8f9ff';
        });

        uploadZone.addEventListener('dragleave', e => {
            e.preventDefault();
            uploadZone.style.borderColor = '#d1d5db';
            uploadZone.style.background = 'transparent';
        });

        uploadZone.addEventListener('drop', e => {
            e.preventDefault();
            const file = e.dataTransfer.files[0];
            document.getElementById('fileInput').files = e.dataTransfer.files;
            handleFileUpload({ target: { files: [file] } });
        });
    </script>
</body>
</html>
