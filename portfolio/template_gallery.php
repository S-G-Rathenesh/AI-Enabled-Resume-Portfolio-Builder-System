<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$templates = [
    [
        'id' => 'template01_modern',
        'name' => 'Modern Minimal',
        'description' => 'Clean and minimalist with gradient header',
        'features' => ['Gradient Header', 'Simple Layout', 'Professional Look']
    ],
    [
        'id' => 'template02_dark',
        'name' => 'Dark Mode',
        'description' => 'Dark theme with cyan accents',
        'features' => ['Dark Background', 'Cyan Accents', 'Modern Feel']
    ],
    [
        'id' => 'template03_gradient',
        'name' => 'Gradient Modern',
        'description' => 'Vibrant gradient design with animated elements',
        'features' => ['Colorful Gradients', 'Animated Cards', 'Eye-Catching']
    ],
    [
        'id' => 'template04_minimal',
        'name' => 'Clean Minimal',
        'description' => 'Elegant serif typography with minimal design',
        'features' => ['Serif Typography', 'Classic Look', 'Print Friendly']
    ],
    [
        'id' => 'template05_sidebar',
        'name' => 'Sidebar Portfolio',
        'description' => 'Two-column layout with purple sidebar',
        'features' => ['Sidebar Layout', 'Profile Section', 'Professional']
    ],
    [
        'id' => 'template06_cards',
        'name' => 'Card Tiles',
        'description' => 'Card-based grid layout for all sections',
        'features' => ['Card Design', 'Grid Layout', 'Modern UI']
    ],
    [
        'id' => 'template07_timeline',
        'name' => 'Timeline',
        'description' => 'Timeline layout for experience and education',
        'features' => ['Timeline View', 'Vertical Layout', 'Visual Journey']
    ],
    [
        'id' => 'template08_neon',
        'name' => 'Neon Gamer',
        'description' => 'Cyberpunk neon style with green accents',
        'features' => ['Neon Glow', 'Gaming Aesthetic', 'Bold Design']
    ],
    [
        'id' => 'template09_business',
        'name' => 'Business Formal',
        'description' => 'Corporate formal design with gold accents',
        'features' => ['Gold Accents', 'Formal Look', 'Professional']
    ],
    [
        'id' => 'template10_creative',
        'name' => 'Creative Artistic',
        'description' => 'Vibrant creative design with animations',
        'features' => ['Animated Elements', 'Creative Design', 'Modern Feel']
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio Templates — Resume Builder</title>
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
        .nav-btn { background: #3b82f6; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 500; }
        .nav-btn:hover { background: #2563eb; }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 40px 20px; }
        
        .header {
            text-align: center;
            margin-bottom: 50px;
        }
        .header h2 { font-size: 36px; margin-bottom: 10px; }
        .header p { color: #cbd5e1; font-size: 16px; }
        
        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .template-card {
            background: linear-gradient(135deg, #1e293b, #334155);
            border: 1px solid #475569;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .template-card:hover {
            border-color: #60a5fa;
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(96, 165, 250, 0.2);
        }
        
        .template-preview {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .template-preview:before {
            content: '';
            position: absolute;
            inset: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255,255,255,0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255,255,255,0.1) 0%, transparent 50%);
        }
        
        .template-info {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .template-name { font-size: 18px; font-weight: 700; color: #e2e8f0; margin-bottom: 8px; }
        .template-desc { color: #cbd5e1; font-size: 13px; margin-bottom: 15px; }
        
        .template-features {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 15px;
        }
        
        .feature-tag {
            background: rgba(96, 165, 250, 0.2);
            color: #60a5fa;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .template-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: auto;
        }
        
        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
            transition: all 0.2s;
            text-align: center;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        .btn-primary:hover { background: #2563eb; }
        
        .btn-secondary {
            background: transparent;
            border: 1px solid #475569;
            color: #cbd5e1;
        }
        .btn-secondary:hover { border-color: #60a5fa; color: #60a5fa; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active { display: flex; }
        
        .modal-content {
            background: #1e293b;
            border-radius: 12px;
            padding: 30px;
            width: 90%;
            height: 85vh;
            border: 1px solid #475569;
            display: flex;
            flex-direction: column;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #475569;
        }
        
        .modal-header h2 { font-size: 24px; }
        .modal-close { background: none; border: none; color: #cbd5e1; font-size: 24px; cursor: pointer; }
        .modal-close:hover { color: #e2e8f0; }
        
        .modal-preview {
            flex: 1;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .modal-preview iframe { width: 100%; height: 100%; border: none; }
        
        .modal-actions {
            display: flex;
            gap: 10px;
        }
        
        .modal-actions button {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        }
        
        .modal-actions .btn-primary { background: #3b82f6; color: white; }
        .modal-actions .btn-primary:hover { background: #2563eb; }
        
        .modal-actions .btn-secondary { background: transparent; border: 1px solid #475569; color: #cbd5e1; }
        .modal-actions .btn-secondary:hover { border-color: #cbd5e1; color: #cbd5e1; }
    </style>
</head>
<body>
    <div class="navbar">
        <h1><i class="fas fa-images"></i> Portfolio Templates Gallery</h1>
        <button class="nav-btn" onclick="goBack()"><i class="fas fa-arrow-left"></i> Go Back</button>
    </div>
    
    <div class="container">
        <div class="header">
            <h2>Choose Your Portfolio Template</h2>
            <p>Select a template design and start building your portfolio</p>
        </div>
        
        <div class="template-grid">
            <?php foreach ($templates as $template): ?>
                <div class="template-card" onclick="previewTemplate('<?= $template['id'] ?>')">
                    <div class="template-preview">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div class="template-info">
                        <div class="template-name"><?= $template['name'] ?></div>
                        <div class="template-desc"><?= $template['description'] ?></div>
                        <div class="template-features">
                            <?php foreach ($template['features'] as $feature): ?>
                                <span class="feature-tag"><?= $feature ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="template-actions">
                            <button class="btn btn-secondary" onclick="event.stopPropagation(); previewTemplate('<?= $template['id'] ?>')">
                                <i class="fas fa-eye"></i> Preview
                            </button>
                            <button class="btn btn-primary" onclick="event.stopPropagation(); selectTemplate('<?= $template['id'] ?>')">
                                <i class="fas fa-check"></i> Use
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Preview Modal -->
    <div class="modal" id="previewModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Template Preview</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-preview">
                <iframe id="previewFrame"></iframe>
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
                <button class="btn btn-primary" onclick="selectCurrentTemplate()"><i class="fas fa-check"></i> Use This Template</button>
            </div>
        </div>
    </div>
    
    <script>
        let currentPreviewTemplate = null;
        
        async function previewTemplate(templateId) {
            currentPreviewTemplate = templateId;
            const modal = document.getElementById('previewModal');
            const modalTitle = document.getElementById('modalTitle');
            const iframe = document.getElementById('previewFrame');
            
            try {
                const response = await fetch(`/portfolio/templates/${templateId}.html`);
                if (!response.ok) throw new Error('Template not found');
                
                let html = await response.text();
                
                // Add sample data
                html = html.replace(/{FULL_NAME}/g, 'John Doe');
                html = html.replace(/{JOB_TITLE}/g, 'Full Stack Developer');
                html = html.replace(/{SUMMARY}/g, 'Experienced developer with 5+ years in web development. Specialized in creating modern, responsive web applications with cutting-edge technologies.');
                
                // Sample skills
                const skills = ['JavaScript', 'React', 'PHP', 'MySQL', 'CSS3', 'Node.js', 'AWS', 'Docker'];
                const skillTags = skills.map(s => `<div class="skill-tag">${s}</div>`).join('');
                html = html.replace(/{SKILLS_TAGS}/g, skillTags);
                
                // Sample experience
                const expHtml = `
                    <div class="job">
                        <div class="job-title">Senior Developer</div>
                        <div class="job-company">Tech Company Inc.</div>
                        <div class="job-duration">2021-Present</div>
                        <div class="job-description">Led development of multiple web applications using React and Node.js. Managed team of 5 developers.</div>
                    </div>
                    <div class="job">
                        <div class="job-title">Full Stack Developer</div>
                        <div class="job-company">Digital Agency</div>
                        <div class="job-duration">2019-2021</div>
                        <div class="job-description">Developed custom web solutions for clients. Implemented responsive designs and optimized performance.</div>
                    </div>
                `;
                html = html.replace(/{EXPERIENCE}/g, expHtml);
                
                // Sample education
                const eduHtml = `
                    <div class="edu-item">
                        <div class="edu-degree">Bachelor of Science in Computer Science</div>
                        <div class="edu-school">University of Technology</div>
                        <div class="edu-year">2019</div>
                    </div>
                `;
                html = html.replace(/{EDUCATION}/g, eduHtml);
                
                // Sample projects
                const projHtml = `
                    <div class="project">
                        <div class="project-title">E-Commerce Platform</div>
                        <div class="project-description">Built a full-featured e-commerce platform with payment integration and admin dashboard.</div>
                        <a href="#" class="project-link">View Project</a>
                    </div>
                    <div class="project">
                        <div class="project-title">Task Management App</div>
                        <div class="project-description">Created a collaborative task management application with real-time updates.</div>
                        <a href="#" class="project-link">View Project</a>
                    </div>
                `;
                html = html.replace(/{PROJECTS}/g, projHtml);
                
                // Contact links
                const contactHtml = `<a href="mailto:john@example.com">john@example.com</a> | <a href="tel:+1234567890">+1 (234) 567-890</a> | <a href="https://github.com">GitHub</a> | <a href="https://linkedin.com">LinkedIn</a>`;
                html = html.replace(/{CONTACT_LINKS}/g, contactHtml);
                
                // Special handling for skill circles (creative template)
                const skillCircles = skills.map(s => `<div class="skill-bubble">${s}</div>`).join('');
                html = html.replace(/{SKILLS_CIRCLES}/g, skillCircles);
                
                // Experience cards
                html = html.replace(/{EXPERIENCE_CARDS}/g, expHtml);
                
                // Education cards
                html = html.replace(/{EDUCATION_CARDS}/g, eduHtml);
                
                // Projects cards
                html = html.replace(/{PROJECTS_CARDS}/g, projHtml);
                
                // Render
                iframe.contentDocument.open();
                iframe.contentDocument.write(html);
                iframe.contentDocument.close();
                
                modalTitle.textContent = `${document.querySelector(`[onclick*="${templateId}"]`)?.closest('.template-card')?.querySelector('.template-name')?.textContent || 'Template'} Preview`;
                modal.classList.add('active');
            } catch (error) {
                alert('Error loading template: ' + error.message);
            }
        }
        
        function closeModal() {
            document.getElementById('previewModal').classList.remove('active');
        }
        
        function selectCurrentTemplate() {
            if (currentPreviewTemplate) {
                selectTemplate(currentPreviewTemplate);
            }
        }
        
        function selectTemplate(templateId) {
            window.location.href = `/portfolio/ai_portfolio_builder.php?template=${templateId}`;
        }
        
        function goBack() {
            window.location.href = '/portfolio/ai_portfolio_builder.php';
        }
    </script>
</body>
</html>
