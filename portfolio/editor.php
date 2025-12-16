<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$user_id = $_SESSION['user_id'];
$template = $_GET['template'] ?? 'portfolio01';

// Validate template
$valid_templates = [
    'portfolio01', 'portfolio02', 'portfolio03', 'portfolio04', 'portfolio05',
    'portfolio06', 'portfolio07', 'portfolio08', 'portfolio09', 'portfolio10'
];
if (!in_array($template, $valid_templates)) {
    $template = 'portfolio01';
}

// Default portfolio data
$portfolio_data = [
    'name' => 'Your Name',
    'title' => 'Your Professional Title',
    'summary' => 'A brief summary about yourself and your professional background.',
    'experience' => json_encode([
        ['company' => 'Acme Corp', 'position' => 'Senior Developer', 'duration' => '2021-Present', 'description' => 'Led a team building a SaaS dashboard and improved performance by 30%.'],
        ['company' => 'Globex', 'position' => 'Software Engineer', 'duration' => '2018-2021', 'description' => 'Built REST APIs and CI/CD pipelines; reduced deployment time by 50%.']
    ]),
    'skills' => 'React, PHP, JavaScript, CSS, SQL, AWS',
    'profile_image' => '',
    'achievements' => json_encode([
        ['title' => 'Hackathon Winner', 'description' => 'First place for building a real-time analytics tool.'],
        ['title' => 'Speaker', 'description' => 'Spoke at JSConf about performance optimization.']
    ]),
    'languages' => json_encode([
        ['name' => 'English', 'level' => 'Native'],
        ['name' => 'Spanish', 'level' => 'Professional']
    ]),
    'interests' => json_encode([
        ['name' => 'Open-source'],
        ['name' => 'Cycling']
    ]),
    'projects' => json_encode([
        ['title' => 'Portfolio Builder', 'description' => 'Dynamic resume/portfolio generator with animated templates.', 'link' => 'https://example.com/portfolio-builder'],
        ['title' => 'E-commerce Revamp', 'description' => 'Modernized storefront with A/B tested checkout flow.', 'link' => 'https://example.com/storefront']
    ]),
    'certifications' => json_encode([
        ['name' => 'AWS Certified Developer', 'issuer' => 'Amazon', 'date' => '2024'],
        ['name' => 'Scrum Master', 'issuer' => 'Scrum Alliance', 'date' => '2023']
    ]),
    'contact_links' => json_encode(['email' => 'your@email.com', 'phone' => '+1 (555) 123-4567', 'github' => 'github.com/yourname', 'linkedin' => 'linkedin.com/in/yourname'])
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio Editor — Resume Builder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Client-Side Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', 'Helvetica Neue', sans-serif;
            height: 100vh;
            overflow: hidden;
        }
        
        .editor-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            height: 100vh;
        }
        
        .editor-panel {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            overflow-y: auto;
            border-right: 1px solid #e2e8f0;
            box-shadow: -4px 0 15px rgba(0,0,0,0.08);
        }
        
        .preview-panel {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            overflow-y: auto;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .editor-header {
            padding: 24px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(180deg, #ffffff 0%, #f9fafb 100%);
            position: sticky;
            top: 0;
            z-index: 10;
            backdrop-filter: blur(10px);
        }
        
        .editor-header h1 {
            font-size: 22px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
        }
        
        .editor-actions {
            display: flex;
            gap: 12px;
        }
        
        .btn {
            padding: 10px 18px;
            border-radius: 10px;
            border: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            filter: brightness(1.08);
        }
        
        .btn-secondary {
            background: white;
            color: #334155;
            border: 2px solid #e2e8f0;
        }
        
        .btn-secondary:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }
        
        .btn-icon {
            width: 40px;
            height: 40px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        
        .editor-content {
            padding: 32px;
            animation: slideInLeft 0.5s ease-out;
        }
        
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .form-section {
            margin-bottom: 32px;
            animation: fadeIn 0.6s ease-out forwards;
            opacity: 0;
        }
        
        .form-section:nth-child(1) { animation-delay: 0.1s; }
        .form-section:nth-child(2) { animation-delay: 0.2s; }
        .form-section:nth-child(3) { animation-delay: 0.3s; }
        .form-section:nth-child(4) { animation-delay: 0.4s; }
        .form-section:nth-child(5) { animation-delay: 0.5s; }
        .form-section:nth-child(6) { animation-delay: 0.6s; }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .section-title {
            font-size: 14px;
            font-weight: 800;
            text-transform: uppercase;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 16px;
            letter-spacing: 1px;
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .form-input, .form-textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1), 0 0 0 1px rgba(102, 126, 234, 0.5);
            background: #f8fafc;
        }
        
        .form-input:hover, .form-textarea:hover {
            border-color: #cbd5e1;
        }
        
        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .add-btn {
            padding: 12px 16px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            border: 2px dashed #cbd5e1;
            border-radius: 10px;
            color: #475569;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .add-btn:hover {
            background: linear-gradient(135deg, #e5e7eb 0%, #d1d5db 100%);
            border-color: #667eea;
            color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
        }
        
        .item-box {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 16px;
            border: 2px solid #e2e8f0;
            position: relative;
            transition: all 0.3s ease;
            animation: slideUp 0.3s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .item-box:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }
        
        .remove-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: none;
            color: white;
            cursor: pointer;
            font-size: 16px;
            padding: 6px 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .remove-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        .ai-suggestion-btn {
            padding: 12px 16px;
            background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            justify-content: center;
            margin-top: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2);
        }
        
        .ai-suggestion-btn:hover {
            filter: brightness(1.1);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(245, 158, 11, 0.3);
        }
        
        .ai-suggestion-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .preview-iframe {
            width: 100%;
            height: 100%;
            border: none;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            margin: 20px;
            max-width: calc(100% - 40px);
            max-height: calc(100% - 40px);
            animation: zoomIn 0.6s ease-out;
        }
        
        @keyframes zoomIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        @media (max-width: 1024px) {
            .editor-container { grid-template-columns: 1fr; }
            .preview-panel { display: none; }
            .editor-content { padding: 24px; }
        }
        
        /* Scrollbar styling */
        .editor-panel::-webkit-scrollbar {
            width: 8px;
        }
        
        .editor-panel::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        
        .editor-panel::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
        }
        
        .editor-panel::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #5568d3 0%, #6a3f95 100%);
        }
        
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            font-size: 14px;
            z-index: 1000;
            animation: slideInRight 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 600;
            border-left: 4px solid #667eea;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .toast.success { border-left-color: #10b981; }
        .toast.error { border-left-color: #ef4444; }
        .toast.info { border-left-color: #3b82f6; }
        
        .editor-content {
            padding: 30px;
        }
        
        .form-section {
            margin-bottom: 32px;
        }
        
        .section-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 6px;
        }
        
        .form-input, .form-textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            transition: all 0.2s;
        }
        
        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .add-btn {
            padding: 8px 12px;
            background: #f3f4f6;
            border: 1px dashed #d1d5db;
            border-radius: 8px;
            color: #6b7280;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        .add-btn:hover {
            background: #e5e7eb;
            border-color: #667eea;
            color: #667eea;
        }
        
        .item-box {
            background: #f9fafb;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 12px;
            border: 1px solid #e5e7eb;
            position: relative;
        }
        
        .remove-btn {
            position: absolute;
            top: 8px;
            right: 8px;
            background: transparent;
            border: none;
            color: #ef4444;
            cursor: pointer;
            font-size: 14px;
            padding: 4px 8px;
        }
        
        .ai-suggestion-btn {
            padding: 10px 14px;
            background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
            width: 100%;
            justify-content: center;
            margin-top: 10px;
        }
        
        .ai-suggestion-btn:hover {
            filter: brightness(1.1);
        }
        
        .ai-suggestion-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .preview-iframe {
            width: 100%;
            height: 100%;
            border: none;
            background: white;
        }
        
        .upload-section {
            background: #f0f9ff;
            border: 2px dashed #0ea5e9;
            border-radius: 12px;
            padding: 30px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
            position: relative;
            min-height: 100px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .upload-section:hover {
            background: #e0f2fe;
            border-color: #0284c7;
            transform: translateY(-2px);
        }
        
        .upload-section.drag-over {
            background: #cffafe;
            border-color: #0ea5e9;
            border-width: 2px;
            box-shadow: 0 0 0 4px rgba(6, 182, 212, 0.1);
            transform: scale(1.02);
        }
        
        .upload-section input {
            display: none;
        }
        
        .upload-icon {
            font-size: 32px;
            color: #0ea5e9;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }
        
        .upload-section.drag-over .upload-icon {
            font-size: 40px;
            color: #06b6d4;
            animation: bounce 0.3s ease;
        }
        
        @keyframes bounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        .upload-text {
            font-size: 14px;
            color: #0369a1;
            font-weight: 700;
        }
        
        .upload-hint {
            font-size: 12px;
            color: #06b6d4;
            margin-top: 4px;
        }
        
        .upload-message {
            font-size: 11px;
            color: #7dd3fc;
            margin-top: 6px;
            font-style: italic;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #0ea5e9;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-right: 6px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            font-size: 14px;
            z-index: 1000;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .toast.success { border-left: 4px solid #10b981; }
        .toast.error { border-left: 4px solid #ef4444; }
        .toast.info { border-left: 4px solid #0ea5e9; }
        
        @media (max-width: 1024px) {
            .editor-container { grid-template-columns: 1fr; }
            .preview-panel { display: none; }
        }
    </style>
</head>
<body>
    <div class="editor-container">
        <!-- Left Panel: Editor -->
        <div class="editor-panel">
            <div class="editor-header">
                <div>
                    <h1><i class="fas fa-wand-magic-sparkles"></i> Portfolio Editor</h1>
                </div>
                <div class="editor-actions">
                    <button class="btn btn-icon btn-secondary" onclick="previewPortfolio()" title="Refresh Preview">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-secondary" onclick="downloadPortfolioHTML()">
                        <i class="fas fa-download"></i> HTML
                    </button>
                    <button class="btn btn-primary" onclick="savePortfolio()">
                        <i class="fas fa-save"></i> Save
                    </button>
                </div>
            </div>
            
            <div class="editor-content">
                <!-- Resume Upload with Drag & Drop -->
                <div class="form-section">
                    <div class="section-title">📤 Quick Start</div>
                    <div id="dropArea" style="border:2px dashed #3E72FF; padding:25px; text-align:center; border-radius:12px; background:#f8fbff; cursor:pointer; transition: border-color 0.2s ease;">
                        <p style="margin:0; font-weight:600; color:#1f2937">Drag & Drop Resume (PDF/DOCX) or Click to Upload</p>
                        <p style="margin:8px 0 0; color:#6b7280; font-size:14px">We will auto-fill your details from the uploaded resume.</p>
                        <input type="file" id="resumeUpload" accept=".pdf,.docx" style="display:none;" />
                    </div>
                    <div id="uploadStatus" style="margin-top:10px; font-size:14px; color:#6b7280;"></div>
                    <div id="loading" style="display:none; margin-top:10px; color:#3498db; font-weight:bold; text-align:center; padding:10px; background:#e3f2fd; border-radius:6px;">
                        ⏳ Extracting & AI processing...
                    </div>
                </div>
                
                <!-- Basic Info -->
                <div class="form-section">
                    <div class="section-title">👤 Basic Information</div>
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-input" id="name" value="<?php echo htmlspecialchars($portfolio_data['name']); ?>" placeholder="Your full name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Professional Title</label>
                        <input type="text" class="form-input" id="title" value="<?php echo htmlspecialchars($portfolio_data['title']); ?>" placeholder="e.g., Software Engineer">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Profile Image</label>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <div style="width:130px; height:130px; border-radius:50%; overflow:hidden; border:3px dashed #d1d5db; display:flex; align-items:center; justify-content:center; background:#f9fafb;">
                                <img id="profileImagePreview" src="https://images.unsplash.com/photo-1502685104226-ee32379fefbe?auto=format&fit=crop&w=300&q=80" alt="Profile preview" style="width:130px; height:130px; border-radius:50%; object-fit:cover;" data-placeholder="https://images.unsplash.com/photo-1502685104226-ee32379fefbe?auto=format&fit=crop&w=300&q=80">
                            </div>
                            <div style="flex:1; min-width:220px;">
                                <input type="file" id="profileImage" accept="image/*" class="form-input" style="padding:10px;" />
                                <p style="font-size:12px; color:#6b7280; margin-top:6px;">Upload a square image for best results. Preview updates instantly.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Summary -->
                <div class="form-section">
                    <div class="section-title">📝 Summary</div>
                    <div class="form-group">
                        <label class="form-label">Professional Summary</label>
                        <textarea class="form-textarea" id="summary" placeholder="Brief description of your background and expertise"><?php echo htmlspecialchars($portfolio_data['summary']); ?></textarea>
                        <button class="ai-suggestion-btn" onclick="improveText('summary', 'bio')">
                            <i class="fas fa-wand-magic-sparkles"></i> Improve Bio
                        </button>
                    </div>
                </div>
                
                <!-- Skills -->
                <div class="form-section">
                    <div class="section-title">⚡ Skills</div>
                    <div class="form-group">
                        <label class="form-label">Skills (comma-separated)</label>
                        <textarea class="form-textarea" id="skills" placeholder="React, PHP, JavaScript, AWS, SQL"><?php echo htmlspecialchars($portfolio_data['skills']); ?></textarea>
                        <button class="ai-suggestion-btn" onclick="improveText('skills', 'professional')">
                            <i class="fas fa-wand-magic-sparkles"></i> Make Professional
                        </button>
                    </div>
                </div>
                
                <!-- Experience -->
                <div class="form-section">
                    <div class="section-title">💼 Experience</div>
                    <div id="experienceContainer"></div>
                    <button type="button" class="add-btn" onclick="addExperienceItem()">
                        <i class="fas fa-plus"></i> Add Experience
                    </button>
                </div>
                
                <!-- Projects -->
                <div class="form-section">
                    <div class="section-title">🚀 Projects</div>
                    <div id="projectsContainer"></div>
                    <button type="button" class="add-btn" onclick="addProjectItem()">
                        <i class="fas fa-plus"></i> Add Project
                    </button>
                </div>
                
                <!-- Certifications -->
                <div class="form-section">
                    <div class="section-title">🏆 Certifications</div>
                    <div id="certificationsContainer"></div>
                    <button type="button" class="add-btn" onclick="addCertificationItem()">
                        <i class="fas fa-plus"></i> Add Certification
                    </button>
                </div>

                <!-- Achievements -->
                <div class="form-section">
                    <div class="section-title">🌟 Achievements</div>
                    <div id="achievementsContainer"></div>
                    <button type="button" class="add-btn" onclick="addAchievementItem()">
                        <i class="fas fa-plus"></i> Add Achievement
                    </button>
                </div>

                <!-- Languages -->
                <div class="form-section">
                    <div class="section-title">🗣️ Languages</div>
                    <div id="languagesContainer"></div>
                    <button type="button" class="add-btn" onclick="addLanguageItem()">
                        <i class="fas fa-plus"></i> Add Language
                    </button>
                </div>

                <!-- Interests / Hobbies -->
                <div class="form-section">
                    <div class="section-title">🎯 Interests / Hobbies</div>
                    <div id="interestsContainer"></div>
                    <button type="button" class="add-btn" onclick="addInterestItem()">
                        <i class="fas fa-plus"></i> Add Interest
                    </button>
                </div>
                
                <!-- Contact Links -->
                <div class="form-section">
                    <div class="section-title">📞 Contact & Links</div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-input" id="email" placeholder="your@email.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" class="form-input" id="phone" placeholder="+1 (555) 123-4567">
                    </div>
                    <div class="form-group">
                        <label class="form-label">GitHub</label>
                        <input type="url" class="form-input" id="github" placeholder="github.com/username">
                    </div>
                    <div class="form-group">
                        <label class="form-label">LinkedIn</label>
                        <input type="url" class="form-input" id="linkedin" placeholder="linkedin.com/in/username">
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Panel: Live Preview -->
        <div class="preview-panel">
            <iframe class="preview-iframe" id="previewFrame"></iframe>
        </div>
    </div>
    
    <script>
        const TEMPLATE = '<?php echo htmlspecialchars($template); ?>';
        window.TEMPLATE = TEMPLATE; // make template available globally
        const BASE_URL = '<?php echo base_url(''); ?>';
        let profileImageData = '<?php echo htmlspecialchars($portfolio_data['profile_image']); ?>';
        
        // Initialize from stored data or defaults
        function initializeForm() {
            loadExperienceItems();
            loadProjectItems();
            loadCertificationItems();
            loadContactLinks();
            initProfileImage();
            loadAchievementItems();
            loadLanguageItems();
            loadInterestItems();
            
            // Add real-time preview updates on field changes
            ['name', 'title', 'summary', 'skills', 'email', 'phone', 'github', 'linkedin'].forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field) {
                    field.addEventListener('input', () => previewPortfolio());
                    field.addEventListener('change', () => previewPortfolio());
                }
            });
            
            setTimeout(previewPortfolio, 150);
        }

        function initProfileImage() {
            const preview = document.getElementById('profileImagePreview');
            const input = document.getElementById('profileImage');
            if (!preview || !input) {
                console.error('Profile image elements not found');
                return;
            }
            const placeholder = preview.dataset.placeholder || preview.src;
            if (profileImageData && profileImageData.trim()) {
                preview.src = profileImageData;
            } else {
                profileImageData = '';
                preview.src = placeholder;
            }
            input.addEventListener('change', function (e) {
                console.log('Profile image file selected');
                const file = e.target.files[0];
                if (!file) {
                    console.log('No file selected');
                    return;
                }
                console.log('Reading file:', file.name, file.size, 'bytes');
                const reader = new FileReader();
                reader.onload = function (event) {
                    profileImageData = event.target.result;
                    preview.src = profileImageData;
                    console.log('Profile image loaded, data length:', profileImageData.length);
                    console.log('Triggering preview update...');
                    previewPortfolio();
                };
                reader.onerror = function(error) {
                    console.error('Error reading file:', error);
                };
                reader.readAsDataURL(file);
            });
        }
        
        // Add experience item
        function addExperienceItem() {
            const container = document.getElementById('experienceContainer');
            const id = 'exp_' + Date.now();
            const item = document.createElement('div');
            item.className = 'item-box';
            item.innerHTML = `
                <button type="button" class="remove-btn" onclick="this.parentElement.remove(); previewPortfolio();"><i class="fas fa-times"></i></button>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" class="form-input" placeholder="Company Name" data-field="exp_company_${id}">
                </div>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" class="form-input" placeholder="Position" data-field="exp_position_${id}">
                </div>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" class="form-input" placeholder="Duration (2020-Present)" data-field="exp_duration_${id}">
                </div>
                <textarea class="form-textarea" placeholder="Description" data-field="exp_description_${id}" style="min-height: 60px;"></textarea>
            `;
            container.appendChild(item);
            previewPortfolio();
        }
        
        function loadExperienceItems() {
            try {
                const exp = JSON.parse('<?php echo addslashes($portfolio_data['experience']); ?>');
                const container = document.getElementById('experienceContainer');
                exp.forEach(e => {
                    if (e.company || e.position) {
                        const item = document.createElement('div');
                        item.className = 'item-box';
                        const id = 'exp_' + Date.now() + Math.random();
                        item.innerHTML = `
                            <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" class="form-input" placeholder="Company Name" value="${htmlEscape(e.company || '')}">
                            </div>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" class="form-input" placeholder="Position" value="${htmlEscape(e.position || '')}">
                            </div>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" class="form-input" placeholder="Duration" value="${htmlEscape(e.duration || '')}">
                            </div>
                            <textarea class="form-textarea" placeholder="Description" style="min-height: 60px;">${htmlEscape(e.description || '')}</textarea>
                        `;
                        container.appendChild(item);
                    }
                });
            } catch (e) {
                console.log('No experience data');
            }
        }
        
        // Add project item
        function addProjectItem() {
            const container = document.getElementById('projectsContainer');
            const item = document.createElement('div');
            item.className = 'item-box';
            item.innerHTML = `
                <button type="button" class="remove-btn" onclick="this.parentElement.remove(); previewPortfolio();"><i class="fas fa-times"></i></button>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" class="form-input" placeholder="Project Title">
                </div>
                <div class="form-group" style="margin-bottom: 10px;">
                    <textarea class="form-textarea" placeholder="Project Description" style="min-height: 60px;"></textarea>
                </div>
                <input type="url" class="form-input" placeholder="Project Link (optional)">
            `;
            container.appendChild(item);
            previewPortfolio();
        }
        
        function loadProjectItems() {
            try {
                const projects = JSON.parse('<?php echo addslashes($portfolio_data['projects']); ?>');
                const container = document.getElementById('projectsContainer');
                projects.forEach(p => {
                    if (p.title) {
                        const item = document.createElement('div');
                        item.className = 'item-box';
                        item.innerHTML = `
                            <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" class="form-input" placeholder="Project Title" value="${htmlEscape(p.title || '')}">
                            </div>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <textarea class="form-textarea" placeholder="Project Description" style="min-height: 60px;">${htmlEscape(p.description || '')}</textarea>
                            </div>
                            <input type="url" class="form-input" placeholder="Project Link" value="${htmlEscape(p.link || '')}">
                        `;
                        container.appendChild(item);
                    }
                });
            } catch (e) {
                console.log('No projects data');
            }
        }
        
        // Add certification item
        function addCertificationItem() {
            const container = document.getElementById('certificationsContainer');
            const item = document.createElement('div');
            item.className = 'item-box';
            item.innerHTML = `
                <button type="button" class="remove-btn" onclick="this.parentElement.remove(); previewPortfolio();"><i class="fas fa-times"></i></button>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" class="form-input" placeholder="Certification Name">
                </div>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" class="form-input" placeholder="Issuing Organization">
                </div>
                <input type="text" class="form-input" placeholder="Date (2023)">
            `;
            container.appendChild(item);
            previewPortfolio();
        }
        
        function loadCertificationItems() {
            try {
                const certs = JSON.parse('<?php echo addslashes($portfolio_data['certifications']); ?>');
                const container = document.getElementById('certificationsContainer');
                certs.forEach(c => {
                    if (c.name) {
                        const item = document.createElement('div');
                        item.className = 'item-box';
                        item.innerHTML = `
                            <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" class="form-input" placeholder="Certification Name" value="${htmlEscape(c.name || '')}">
                            </div>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" class="form-input" placeholder="Issuing Organization" value="${htmlEscape(c.issuer || '')}">
                            </div>
                            <input type="text" class="form-input" placeholder="Date" value="${htmlEscape(c.date || '')}">
                        `;
                        container.appendChild(item);
                    }
                });
            } catch (e) {
                console.log('No certifications data');
            }
        }

        // Add achievement item
        function addAchievementItem() {
            const container = document.getElementById('achievementsContainer');
            const item = document.createElement('div');
            item.className = 'item-box';
            item.innerHTML = `
                <button type="button" class="remove-btn" onclick="this.parentElement.remove(); previewPortfolio();"><i class="fas fa-times"></i></button>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" class="form-input" placeholder="Achievement Title">
                </div>
                <textarea class="form-textarea" placeholder="Description or context" style="min-height: 60px;"></textarea>
            `;
            container.appendChild(item);
            previewPortfolio();
        }

        function loadAchievementItems() {
            try {
                const items = JSON.parse('<?php echo addslashes($portfolio_data['achievements']); ?>');
                const container = document.getElementById('achievementsContainer');
                items.forEach(a => {
                    if (a.title || a.description) {
                        const item = document.createElement('div');
                        item.className = 'item-box';
                        item.innerHTML = `
                            <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" class="form-input" placeholder="Achievement Title" value="${htmlEscape(a.title || '')}">
                            </div>
                            <textarea class="form-textarea" placeholder="Description or context" style="min-height: 60px;">${htmlEscape(a.description || '')}</textarea>
                        `;
                        container.appendChild(item);
                    }
                });
            } catch (e) {
                console.log('No achievements data');
            }
        }

        // Add language item
        function addLanguageItem() {
            const container = document.getElementById('languagesContainer');
            const item = document.createElement('div');
            item.className = 'item-box';
            item.innerHTML = `
                <button type="button" class="remove-btn" onclick="this.parentElement.remove(); previewPortfolio();"><i class="fas fa-times"></i></button>
                <div class="form-group" style="margin-bottom: 10px;">
                    <input type="text" class="form-input" placeholder="Language (e.g., English)">
                </div>
                <input type="text" class="form-input" placeholder="Proficiency (e.g., Native, B2, Fluent)">
            `;
            container.appendChild(item);
            previewPortfolio();
        }

        function loadLanguageItems() {
            try {
                const items = JSON.parse('<?php echo addslashes($portfolio_data['languages']); ?>');
                const container = document.getElementById('languagesContainer');
                items.forEach(l => {
                    if (l.name || l.level) {
                        const item = document.createElement('div');
                        item.className = 'item-box';
                        item.innerHTML = `
                            <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" class="form-input" placeholder="Language" value="${htmlEscape(l.name || '')}">
                            </div>
                            <input type="text" class="form-input" placeholder="Proficiency" value="${htmlEscape(l.level || '')}">
                        `;
                        container.appendChild(item);
                    }
                });
            } catch (e) {
                console.log('No languages data');
            }
        }

        // Add interest item
        function addInterestItem() {
            const container = document.getElementById('interestsContainer');
            const item = document.createElement('div');
            item.className = 'item-box';
            item.innerHTML = `
                <button type="button" class="remove-btn" onclick="this.parentElement.remove(); previewPortfolio();"><i class="fas fa-times"></i></button>
                <input type="text" class="form-input" placeholder="Interest or hobby">
            `;
            container.appendChild(item);
            previewPortfolio();
        }

        function loadInterestItems() {
            try {
                const items = JSON.parse('<?php echo addslashes($portfolio_data['interests']); ?>');
                const container = document.getElementById('interestsContainer');
                items.forEach(i => {
                    if (i.name) {
                        const item = document.createElement('div');
                        item.className = 'item-box';
                        item.innerHTML = `
                            <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                            <input type="text" class="form-input" placeholder="Interest or hobby" value="${htmlEscape(i.name || '')}">
                        `;
                        container.appendChild(item);
                    }
                });
            } catch (e) {
                console.log('No interests data');
            }
        }
        
        function loadContactLinks() {
            try {
                const links = JSON.parse('<?php echo addslashes($portfolio_data['contact_links']); ?>');
                if (links.email) document.getElementById('email').value = links.email;
                if (links.phone) document.getElementById('phone').value = links.phone;
                if (links.github) document.getElementById('github').value = links.github;
                if (links.linkedin) document.getElementById('linkedin').value = links.linkedin;
            } catch (e) {
                console.log('No contact links');
            }
        }
        
        // Preview portfolio
        async function previewPortfolio() {
            try {
                const frame = document.getElementById('previewFrame');
                if (!frame) {
                    console.error('❌ Preview frame not found');
                    return;
                }

                console.log('🎨 Starting preview generation...');
                const data = collectFormData();
                console.log('📦 Collected data:', data);
                
                // Ensure we have minimum data
                if (!data.name || data.name === 'Your Name') {
                    data.name = 'Your Name';
                }
                if (!data.title || data.title === 'Your Professional Title') {
                    data.title = 'Your Professional Title';
                }
                
                const url = './render.php';
                console.log('🌐 Fetching from:', url);
                
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        template: TEMPLATE,
                        portfolio: data
                    })
                });
                
                console.log('📡 Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const html = await response.text();
                console.log('✅ Received HTML, length:', html.length);
                
                // Try to write to iframe
                if (frame.contentDocument) {
                    frame.contentDocument.open();
                    frame.contentDocument.write(html);
                    frame.contentDocument.close();
                    console.log('✨ Preview rendered successfully');
                } else {
                    console.warn('⚠️ contentDocument not available, using data URI');
                    frame.src = 'data:text/html;charset=utf-8,' + encodeURIComponent(html);
                }
            } catch (e) {
                console.error('❌ Preview error:', e);
                showToast('Preview error: ' + e.message, 'error');
            }
        }
        
        function collectFormData() {
            // Get all form fields safely
            const getValue = (id) => {
                const el = document.getElementById(id);
                return el ? el.value : '';
            };

            // Basic fields
            const data = {
                name: getValue('name') || 'Your Name',
                title: getValue('title') || 'Your Professional Title',
                summary: getValue('summary'),
                skills: getValue('skills'),
                profile_image: profileImageData || (document.getElementById('profileImagePreview')?.dataset.placeholder || ''),
                email: getValue('email'),
                phone: getValue('phone'),
                github: getValue('github'),
                linkedin: getValue('linkedin')
            };
            
            // Collect experience items
            const experienceItems = [];
            document.querySelectorAll('#experienceContainer .item-box').forEach(item => {
                const inputs = item.querySelectorAll('input, textarea');
                if (inputs.length >= 4) {
                    experienceItems.push({
                        company: inputs[0].value || '',
                        position: inputs[1].value || '',
                        duration: inputs[2].value || '',
                        description: inputs[3].value || ''
                    });
                }
            });
            data.experience = JSON.stringify(experienceItems);
            
            // Collect project items
            const projectItems = [];
            document.querySelectorAll('#projectsContainer .item-box').forEach(item => {
                const inputs = item.querySelectorAll('input, textarea');
                if (inputs.length >= 3) {
                    projectItems.push({
                        title: inputs[0].value || '',
                        description: inputs[1].value || '',
                        link: inputs[2].value || ''
                    });
                }
            });
            data.projects = JSON.stringify(projectItems);
            
            // Collect certification items
            const certificationItems = [];
            document.querySelectorAll('#certificationsContainer .item-box').forEach(item => {
                const inputs = item.querySelectorAll('input, textarea');
                if (inputs.length >= 3) {
                    certificationItems.push({
                        name: inputs[0].value || '',
                        issuer: inputs[1].value || '',
                        date: inputs[2].value || ''
                    });
                }
            });
            data.certifications = JSON.stringify(certificationItems);

            // Collect achievement items
            const achievementItems = [];
            document.querySelectorAll('#achievementsContainer .item-box').forEach(item => {
                const inputs = item.querySelectorAll('input, textarea');
                if (inputs.length >= 2) {
                    achievementItems.push({
                        title: inputs[0].value || '',
                        description: inputs[1].value || ''
                    });
                }
            });
            data.achievements = JSON.stringify(achievementItems);

            // Collect language items
            const languageItems = [];
            document.querySelectorAll('#languagesContainer .item-box').forEach(item => {
                const inputs = item.querySelectorAll('input');
                if (inputs.length >= 2) {
                    languageItems.push({
                        name: inputs[0].value || '',
                        level: inputs[1].value || ''
                    });
                }
            });
            data.languages = JSON.stringify(languageItems);

            // Collect interests
            const interestItems = [];
            document.querySelectorAll('#interestsContainer .item-box').forEach(item => {
                const inputs = item.querySelectorAll('input');
                if (inputs.length >= 1) {
                    interestItems.push({ name: inputs[0].value || '' });
                }
            });
            data.interests = JSON.stringify(interestItems);
            
            return data;
        }
        
        // AI improvement function
        async function improveText(fieldId, action) {
            const field = document.getElementById(fieldId);
            const originalText = field.value;
            
            if (!originalText.trim()) {
                showToast('Please add text first', 'info');
                return;
            }
            
            const btn = event.target.closest('button');
            btn.disabled = true;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Improving...';
            
            try {
                // Use Groq API for AI improvements
                const response = await fetch('../api/ai_handler.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        mode: action === 'bio' ? 'improve' : action,
                        text: originalText
                    })
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                
                const result = await response.json();
                
                if (result.error || result.status === 'error') {
                    showToast('Could not improve text: ' + (result.error || result.message), 'info');
                } else if (result.suggestion || result.response) {
                    const improved = result.suggestion || result.response;
                    if (improved && improved !== originalText) {
                        field.value = improved;
                        showToast('✨ Text improved!', 'success');
                        previewPortfolio();
                    } else {
                        showToast('No changes suggested', 'info');
                    }
                }
            } catch (e) {
                showToast('AI processing error — try again', 'error');
                console.error(e);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalHTML;
            }
        }
        
        // (Legacy upload handlers removed; new upload logic lives in portfolio/editor.js)
        
        // Save portfolio
        async function savePortfolio() {
            const data = collectFormData();
            try {
                const response = await fetch('../api/save_portfolio.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        template: TEMPLATE,
                        portfolio: data
                    })
                });
                
                const result = await response.json();
                if (result.success) {
                    showToast('✅ Portfolio saved!', 'success');
                } else {
                    showToast(result.error || 'Failed to save', 'error');
                }
            } catch (e) {
                showToast('Save error: ' + e.message, 'error');
            }
        }
        
        // Export portfolio
        async function exportPortfolio(format) {
            const data = collectFormData();
            try {
                const response = await fetch('../api/portfolio_export.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        template: TEMPLATE,
                        portfolio: data,
                        format: format
                    })
                });
                
                if (format === 'html') {
                    const html = await response.text();
                    const blob = new Blob([html], { type: 'text/html' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'portfolio.html';
                    a.click();
                    showToast('📥 Portfolio downloaded!', 'success');
                }
            } catch (e) {
                showToast('Export error: ' + e.message, 'error');
            }
        }
        
        function htmlEscape(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = 'toast ' + type;
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
        
        // Initialize on load
        window.addEventListener('load', () => {
            initializeForm();
            setTimeout(() => {
                console.log('Triggering initial preview after form init...');
                previewPortfolio();
            }, 500);
        });
        
        // Also trigger preview on DOMContentLoaded as fallback
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                if (document.getElementById('previewFrame')) {
                    console.log('DOMContentLoaded: triggering preview...');
                    previewPortfolio();
                }
            }, 300);
        });

        // Live update preview fields
        function bindLiveUpdate(inputId, previewId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);

            if(!input || !preview) return;

            input.addEventListener("input", function() {
                preview.innerText = this.value.trim() !== "" ? this.value : preview.dataset.default;
            });
        }

        // Bind all fields
        bindLiveUpdate("name", "preview_name");
        bindLiveUpdate("title", "preview_headline");
        bindLiveUpdate("summary", "preview_summary");
        bindLiveUpdate("skills", "preview_skills");
        bindLiveUpdate("experience", "preview_experience");
    </script>

        <!-- Client-side HTML export (uses rendered preview, no server dependency) -->
        <script>
            async function downloadPortfolioHTML() {
                try {
                    const data = collectFormData();
                    const templateToUse = window.TEMPLATE || '<?php echo htmlspecialchars($template); ?>';
                    const response = await fetch('./render.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ template: templateToUse, portfolio: data })
                    });

                    if (!response.ok) throw new Error(`HTTP ${response.status}`);

                    const html = await response.text();
                    const fileContent = '<!DOCTYPE html>' + html;

                    const blob = new Blob([fileContent], { type: 'text/html' });
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = 'Portfolio.html';
                    link.click();
                    URL.revokeObjectURL(link.href);
                } catch (e) {
                    console.error('Download HTML failed:', e);
                    alert('Download failed: ' + e.message);
                }
            }
        </script>
    <!-- Portfolio Editor & Exports -->
    <!-- Inline logic handles preview/save/export; external scripts removed to avoid conflicts -->
    <script src="editor.js"></script>

        <!-- Hard-bind profile image preview in case any other script fails early -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const preview = document.getElementById('profileImagePreview');
                const input = document.getElementById('profileImage');
                if (!preview || !input) return;

                // Set current image if already available
                if (typeof profileImageData !== 'undefined' && profileImageData) {
                    preview.src = profileImageData;
                }

                input.addEventListener('change', (e) => {
                    const file = e.target.files && e.target.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        profileImageData = ev.target.result;
                        preview.src = profileImageData;
                        if (typeof previewPortfolio === 'function') previewPortfolio();
                    };
                    reader.readAsDataURL(file);
                });
            });
        </script>
</body>
</html>
