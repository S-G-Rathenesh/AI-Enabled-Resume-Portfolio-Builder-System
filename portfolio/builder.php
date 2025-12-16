<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../resume/utils.php';
require_login();

$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portfolio Builder - Resume Builder</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?php echo base_url('assets/css/toast.css'); ?>">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      padding: 20px;
    }
    
    .container {
      max-width: 1600px;
      margin: 0 auto;
      background: white;
      border-radius: 24px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.3);
      overflow: hidden;
      min-height: calc(100vh - 40px);
      display: flex;
      flex-direction: column;
    }
    
    .header {
      background: linear-gradient(90deg, #667eea, #764ba2);
      color: white;
      padding: 24px 32px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .header h1 {
      font-family: 'Poppins', sans-serif;
      font-size: 28px;
      font-weight: 700;
    }
    
    .header .actions {
      display: flex;
      gap: 12px;
    }
    
    .btn {
      padding: 10px 20px;
      border-radius: 10px;
      border: none;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      font-size: 14px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }
    
    .btn-primary {
      background: white;
      color: #667eea;
    }
    
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    }
    
    .btn-secondary {
      background: rgba(255,255,255,0.2);
      color: white;
      border: 1px solid rgba(255,255,255,0.3);
    }
    
    .main-content {
      display: flex;
      flex: 1;
      overflow: hidden;
    }
    
    .sidebar-left {
      width: 380px;
      background: #f9fafb;
      border-right: 1px solid #e5e7eb;
      overflow-y: auto;
      padding: 24px;
    }
    
    .upload-section {
      background: white;
      border-radius: 16px;
      padding: 24px;
      margin-bottom: 24px;
      border: 2px dashed #d1d5db;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .upload-section:hover {
      border-color: #667eea;
      background: #f8f9ff;
    }
    
    .upload-section i {
      font-size: 48px;
      color: #667eea;
      margin-bottom: 12px;
    }
    
    .upload-section h3 {
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 8px;
      color: #1f2937;
    }
    
    .upload-section p {
      font-size: 13px;
      color: #6b7280;
    }
    
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-group label {
      display: block;
      font-weight: 600;
      font-size: 13px;
      color: #374151;
      margin-bottom: 8px;
    }
    
    .form-group input,
    .form-group textarea {
      width: 100%;
      padding: 12px;
      border: 1.5px solid #e5e7eb;
      border-radius: 10px;
      font-size: 14px;
      transition: all 0.2s;
      font-family: inherit;
    }
    
    .form-group input:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .form-group textarea {
      resize: vertical;
      min-height: 100px;
    }
    
    .ai-buttons {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      margin-top: 8px;
    }
    
    .btn-ai {
      padding: 6px 12px;
      border-radius: 8px;
      border: 1px solid #e5e7eb;
      background: white;
      font-size: 12px;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.2s;
      color: #6b7280;
    }
    
    .btn-ai:hover {
      background: #667eea;
      color: white;
      border-color: #667eea;
    }
    
    .preview-area {
      flex: 1;
      background: #ffffff;
      overflow-y: auto;
      padding: 40px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }
    
    .preview-frame {
      width: 100%;
      max-width: 900px;
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.08);
      min-height: 600px;
      overflow: auto;
    }
    
    .template-selector {
      margin-bottom: 24px;
    }
    
    .template-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
    }
    
    .template-card {
      border: 2px solid #e5e7eb;
      border-radius: 12px;
      padding: 12px;
      cursor: pointer;
      transition: all 0.2s;
      text-align: center;
    }
    
    .template-card:hover {
      border-color: #667eea;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
    }
    
    .template-card.active {
      border-color: #667eea;
      background: #f8f9ff;
    }
    
    .template-card img {
      width: 100%;
      height: 120px;
      object-fit: cover;
      border-radius: 8px;
      margin-bottom: 8px;
    }
    
    .template-card h4 {
      font-size: 13px;
      font-weight: 600;
      color: #1f2937;
    }
    
    .hidden {
      display: none;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1><i class="bi bi-briefcase"></i> Portfolio Builder</h1>
      <div class="actions">
        <button class="btn btn-secondary" onclick="window.location.href='<?php echo base_url('dashboard/dashboard.php'); ?>'">
          <i class="bi bi-arrow-left"></i> Back to Dashboard
        </button>
        <button class="btn btn-primary" onclick="savePortfolio()">
          <i class="bi bi-save"></i> Save Portfolio
        </button>
        <button class="btn btn-primary" onclick="downloadPortfolio()">
          <i class="bi bi-download"></i> Download HTML
        </button>
      </div>
    </div>
    
    <div class="main-content">
      <div class="sidebar-left">
        <div class="upload-section" onclick="document.getElementById('fileInput').click()">
          <i class="bi bi-cloud-upload"></i>
          <h3>Upload Resume</h3>
          <p>PDF, DOCX, or JSON</p>
          <input type="file" id="fileInput" accept=".pdf,.docx,.json" style="display:none" onchange="handleFileUpload(event)">
        </div>
        
        <div class="template-selector">
          <h3 style="font-size: 14px; font-weight: 600; margin-bottom: 12px; color: #374151;">Choose Template</h3>
          <div class="template-grid" id="templateGrid"></div>
        </div>
        
        <div id="editForm" class="hidden">
          <h3 style="font-size: 16px; font-weight: 600; margin-bottom: 16px; color: #1f2937;">Edit Portfolio</h3>
          
          <div class="form-group">
            <label>Name</label>
            <input type="text" id="name" placeholder="Your Full Name">
          </div>
          
          <div class="form-group">
            <label>Title</label>
            <input type="text" id="title" placeholder="e.g., Full Stack Developer">
          </div>
          
          <div class="form-group">
            <label>Summary</label>
            <textarea id="summary" placeholder="Brief professional summary"></textarea>
            <div class="ai-buttons">
              <button class="btn-ai" onclick="improveField('summary', 'Improve Summary')">✍ Improve</button>
              <button class="btn-ai" onclick="improveField('summary', 'Rewrite for Professional Tone')">🔥 Professional</button>
              <button class="btn-ai" onclick="improveField('summary', 'ATS Friendly Rewrite')">⚡ ATS Friendly</button>
            </div>
          </div>
          
          <div class="form-group">
            <label>Skills</label>
            <textarea id="skills" placeholder="Comma separated skills"></textarea>
          </div>
          
          <div class="form-group">
            <label>Experience</label>
            <textarea id="experience" placeholder="Your work experience"></textarea>
          </div>
          
          <div class="form-group">
            <label>Education</label>
            <textarea id="education" placeholder="Your education background"></textarea>
          </div>
          
          <div class="form-group">
            <label>Email</label>
            <input type="email" id="email" placeholder="your@email.com">
          </div>
          
          <div class="form-group">
            <label>Phone</label>
            <input type="tel" id="phone" placeholder="+1 234 567 8900">
          </div>
          
          <div class="form-group">
            <label>Portfolio Link</label>
            <input type="url" id="portfolio" placeholder="https://yourportfolio.com">
          </div>
          
          <div class="form-group">
            <label>GitHub</label>
            <input type="url" id="github" placeholder="https://github.com/username">
          </div>
          
          <div class="form-group">
            <label>LinkedIn</label>
            <input type="url" id="linkedin" placeholder="https://linkedin.com/in/username">
          </div>
        </div>
      </div>
      
      <div class="preview-area">
        <div class="preview-frame" id="previewFrame">
          <div style="padding: 60px; text-align: center; color: #9ca3af;">
            <i class="bi bi-file-earmark-text" style="font-size: 64px; margin-bottom: 16px;"></i>
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 8px;">No Template Selected</h3>
            <p>Upload a resume or select a template to get started</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js"></script>
  <script>
    window.portfolioUserId = <?php echo $user_id; ?>;
    window.portfolioBaseUrl = '<?php echo rtrim(base_url(), '/'); ?>';
  </script>
  <script src="<?php echo base_url('assets/js/toast.js'); ?>"></script>
  <script src="<?php echo base_url('assets/js/portfolio-builder.js'); ?>"></script>
</body>
</html>
