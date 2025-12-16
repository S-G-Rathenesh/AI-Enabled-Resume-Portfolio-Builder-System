// Portfolio Builder Script
let portfolioData = {
  name: '',
  title: '',
  summary: '',
  skills: '',
  experience: '',
  education: '',
  email: '',
  phone: '',
  portfolio: '',
  github: '',
  linkedin: ''
};

let selectedTemplate = null;

const templates = [
  { id: 1, name: 'Dark Gradient', file: 'template01.html', thumb: 'dark-gradient.jpg' },
  { id: 2, name: 'Minimal White', file: 'template02.html', thumb: 'minimal-white.jpg' },
  { id: 3, name: 'Split Sidebar', file: 'template03.html', thumb: 'split-sidebar.jpg' },
  { id: 4, name: 'Hero Image', file: 'template04.html', thumb: 'hero-image.jpg' },
  { id: 5, name: 'Neon Tech', file: 'template05.html', thumb: 'neon-tech.jpg' },
  { id: 6, name: 'Photo-centric', file: 'template06.html', thumb: 'photo-centric.jpg' },
  { id: 7, name: 'Timeline', file: 'template07.html', thumb: 'timeline.jpg' },
  { id: 8, name: 'Card Grid', file: 'template08.html', thumb: 'card-grid.jpg' },
  { id: 9, name: 'Full Screen', file: 'template09.html', thumb: 'full-screen.jpg' },
  { id: 10, name: 'Classic', file: 'template10.html', thumb: 'classic.jpg' }
];

// Initialize template grid
function initTemplates() {
  const grid = document.getElementById('templateGrid');
  templates.forEach(template => {
    const card = document.createElement('div');
    card.className = 'template-card';
    card.onclick = () => selectTemplate(template.id);
    card.innerHTML = `
      <div style="width:100%; height:120px; background: linear-gradient(135deg, ${getTemplateGradient(template.id)}); border-radius: 8px; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
        ${template.name}
      </div>
      <h4>${template.name}</h4>
    `;
    grid.appendChild(card);
  });
}

function getTemplateGradient(id) {
  const gradients = [
    '#1e3a8a, #7c3aed', // Dark Gradient
    '#f3f4f6, #e5e7eb', // Minimal White
    '#374151, #1f2937', // Split Sidebar
    '#0891b2, #06b6d4', // Hero Image
    '#ec4899, #8b5cf6', // Neon Tech
    '#059669, #10b981', // Photo-centric
    '#ea580c, #f97316', // Timeline
    '#4f46e5, #6366f1', // Card Grid
    '#2563eb, #3b82f6', // Full Screen
    '#64748b, #475569'  // Classic
  ];
  return gradients[id - 1] || '#667eea, #764ba2';
}

function selectTemplate(id) {
  selectedTemplate = templates.find(t => t.id === id);
  
  // Update UI
  document.querySelectorAll('.template-card').forEach((card, idx) => {
    card.classList.toggle('active', idx === id - 1);
  });
  
  // Show edit form
  document.getElementById('editForm').classList.remove('hidden');
  
  // Update preview
  updatePreview();
  
  showToast(`Template "${selectedTemplate.name}" selected`, 'success', 2000);
}

// File upload handler
async function handleFileUpload(event) {
  const file = event.target.files[0];
  if (!file) return;
  
  showToast('Processing file...', 'info', 2000);
  
  try {
    const ext = file.name.split('.').pop().toLowerCase();
    
    if (ext === 'json') {
      await parseJSON(file);
    } else if (ext === 'pdf') {
      await parsePDF(file);
    } else if (ext === 'docx') {
      await parseDOCX(file);
    } else {
      showToast('Unsupported file format', 'error', 3000);
      return;
    }
    
    showToast('File parsed successfully!', 'success', 3000);
    updateFormFields();
    updatePreview();
  } catch (error) {
    console.error('Parse error:', error);
    showToast('Failed to parse file', 'error', 3000);
  }
}

async function parseJSON(file) {
  const text = await file.text();
  const data = JSON.parse(text);
  Object.assign(portfolioData, data);
}

async function parsePDF(file) {
  const arrayBuffer = await file.arrayBuffer();
  const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;
  
  let fullText = '';
  for (let i = 1; i <= pdf.numPages; i++) {
    const page = await pdf.getPage(i);
    const textContent = await page.getTextContent();
    const pageText = textContent.items.map(item => item.str).join(' ');
    fullText += pageText + '\n';
  }
  
  extractDataFromText(fullText);
}

async function parseDOCX(file) {
  const arrayBuffer = await file.arrayBuffer();
  const result = await mammoth.extractRawText({ arrayBuffer });
  extractDataFromText(result.value);
}

function extractDataFromText(text) {
  // Extract email
  const emailMatch = text.match(/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/);
  if (emailMatch) portfolioData.email = emailMatch[0];
  
  // Extract phone
  const phoneMatch = text.match(/(\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/);
  if (phoneMatch) portfolioData.phone = phoneMatch[0];
  
  // Extract GitHub
  const githubMatch = text.match(/github\.com\/[\w-]+/i);
  if (githubMatch) portfolioData.github = 'https://' + githubMatch[0];
  
  // Extract LinkedIn
  const linkedinMatch = text.match(/linkedin\.com\/in\/[\w-]+/i);
  if (linkedinMatch) portfolioData.linkedin = 'https://' + linkedinMatch[0];
  
  // Extract name (first line usually)
  const lines = text.split('\n').filter(l => l.trim());
  if (lines.length > 0) portfolioData.name = lines[0].trim();
  
  // Try to find title (usually near name)
  if (lines.length > 1) {
    const potentialTitle = lines[1].trim();
    if (potentialTitle.length < 50) portfolioData.title = potentialTitle;
  }
  
  // Extract summary (look for summary/about section)
  const summaryMatch = text.match(/(?:summary|about|profile)[:\s]+(.{50,300})/i);
  if (summaryMatch) portfolioData.summary = summaryMatch[1].trim();
  
  // Extract skills
  const skillsMatch = text.match(/(?:skills?|technologies?|expertise)[:\s]+(.{20,200})/i);
  if (skillsMatch) portfolioData.skills = skillsMatch[1].trim();
  
  // Extract experience
  const expMatch = text.match(/(?:experience|employment|work history)[:\s]+([\s\S]{50,500})/i);
  if (expMatch) portfolioData.experience = expMatch[1].trim();
  
  // Extract education
  const eduMatch = text.match(/(?:education|academic)[:\s]+([\s\S]{20,300})/i);
  if (eduMatch) portfolioData.education = eduMatch[1].trim();
}

function updateFormFields() {
  Object.keys(portfolioData).forEach(key => {
    const field = document.getElementById(key);
    if (field) field.value = portfolioData[key] || '';
  });
}

function updatePreview() {
  if (!selectedTemplate) return;
  
  // Sync form to data
  Object.keys(portfolioData).forEach(key => {
    const field = document.getElementById(key);
    if (field) portfolioData[key] = field.value;
  });
  
  const preview = document.getElementById('previewFrame');
  preview.innerHTML = generatePortfolioHTML();
}

function generatePortfolioHTML() {
  if (!selectedTemplate) return '<div style="padding: 60px; text-align: center; color: #9ca3af;"><p>Select a template</p></div>';
  
  const templateFunctions = [
    generateTemplate01, generateTemplate02, generateTemplate03, generateTemplate04,
    generateTemplate05, generateTemplate06, generateTemplate07, generateTemplate08,
    generateTemplate09, generateTemplate10
  ];
  
  const generator = templateFunctions[selectedTemplate.id - 1];
  return generator ? generator(portfolioData) : '<p>Template not found</p>';
}

// Template generators (will create these next)
function generateTemplate01(data) {
  return `
    <div style="background: linear-gradient(135deg, #1e3a8a 0%, #7c3aed 100%); color: white; min-height: 600px; padding: 60px 40px; font-family: 'Inter', sans-serif;">
      <div style="max-width: 800px; margin: 0 auto;">
        <h1 style="font-size: 48px; font-weight: 700; margin-bottom: 12px;">${data.name || 'Your Name'}</h1>
        <h2 style="font-size: 24px; font-weight: 400; opacity: 0.9; margin-bottom: 32px;">${data.title || 'Your Title'}</h2>
        
        <div style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 16px; padding: 32px; margin-bottom: 32px;">
          <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 16px;">About</h3>
          <p style="line-height: 1.8; opacity: 0.95;">${data.summary || 'Your professional summary goes here...'}</p>
        </div>
        
        <div style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 16px; padding: 32px; margin-bottom: 32px;">
          <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 16px;">Skills</h3>
          <p style="line-height: 1.8; opacity: 0.95;">${data.skills || 'Your skills go here...'}</p>
        </div>
        
        <div style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 16px; padding: 32px; margin-bottom: 32px;">
          <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 16px;">Experience</h3>
          <p style="line-height: 1.8; opacity: 0.95; white-space: pre-line;">${data.experience || 'Your experience goes here...'}</p>
        </div>
        
        <div style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 16px; padding: 32px; margin-bottom: 32px;">
          <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 16px;">Education</h3>
          <p style="line-height: 1.8; opacity: 0.95; white-space: pre-line;">${data.education || 'Your education goes here...'}</p>
        </div>
        
        <div style="display: flex; gap: 24px; flex-wrap: wrap; margin-top: 32px;">
          ${data.email ? `<a href="mailto:${data.email}" style="color: white; text-decoration: none; opacity: 0.9;">📧 ${data.email}</a>` : ''}
          ${data.phone ? `<span style="opacity: 0.9;">📞 ${data.phone}</span>` : ''}
          ${data.github ? `<a href="${data.github}" style="color: white; text-decoration: none; opacity: 0.9;">💻 GitHub</a>` : ''}
          ${data.linkedin ? `<a href="${data.linkedin}" style="color: white; text-decoration: none; opacity: 0.9;">💼 LinkedIn</a>` : ''}
        </div>
      </div>
    </div>
  `;
}

function generateTemplate02(data) {
  return `
    <div style="background: #ffffff; min-height: 600px; padding: 80px 60px; font-family: 'Inter', sans-serif; color: #1f2937;">
      <div style="max-width: 700px; margin: 0 auto;">
        <h1 style="font-size: 42px; font-weight: 700; margin-bottom: 8px; color: #111827;">${data.name || 'Your Name'}</h1>
        <h2 style="font-size: 20px; font-weight: 400; color: #6b7280; margin-bottom: 40px;">${data.title || 'Your Title'}</h2>
        
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9ca3af; margin-bottom: 12px;">Summary</h3>
          <p style="line-height: 1.7; color: #374151;">${data.summary || 'Your professional summary...'}</p>
        </div>
        
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9ca3af; margin-bottom: 12px;">Skills</h3>
          <p style="line-height: 1.7; color: #374151;">${data.skills || 'Your skills...'}</p>
        </div>
        
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9ca3af; margin-bottom: 12px;">Experience</h3>
          <p style="line-height: 1.7; color: #374151; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
        </div>
        
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9ca3af; margin-bottom: 12px;">Education</h3>
          <p style="line-height: 1.7; color: #374151; white-space: pre-line;">${data.education || 'Your education...'}</p>
        </div>
        
        <div style="display: flex; gap: 20px; flex-wrap: wrap; padding-top: 20px; border-top: 1px solid #e5e7eb;">
          ${data.email ? `<a href="mailto:${data.email}" style="color: #6b7280; text-decoration: none; font-size: 14px;">${data.email}</a>` : ''}
          ${data.phone ? `<span style="color: #6b7280; font-size: 14px;">${data.phone}</span>` : ''}
          ${data.github ? `<a href="${data.github}" style="color: #6b7280; text-decoration: none; font-size: 14px;">GitHub</a>` : ''}
          ${data.linkedin ? `<a href="${data.linkedin}" style="color: #6b7280; text-decoration: none; font-size: 14px;">LinkedIn</a>` : ''}
        </div>
      </div>
    </div>
  `;
}

// Template 3: Split Sidebar
function generateTemplate03(data) {
  return `
    <div style="display: flex; min-height: 600px; font-family: 'Inter', sans-serif;">
      <div style="width: 300px; background: #374151; color: white; padding: 40px 30px;">
        <h1 style="font-size: 28px; font-weight: 700; margin-bottom: 8px;">${data.name || 'Your Name'}</h1>
        <h2 style="font-size: 16px; font-weight: 400; color: #d1d5db; margin-bottom: 32px;">${data.title || 'Your Title'}</h2>
        
        <div style="margin-bottom: 32px;">
          <h3 style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #9ca3af; margin-bottom: 12px;">Contact</h3>
          ${data.email ? `<p style="font-size: 13px; margin-bottom: 8px; color: #e5e7eb;">${data.email}</p>` : ''}
          ${data.phone ? `<p style="font-size: 13px; margin-bottom: 8px; color: #e5e7eb;">${data.phone}</p>` : ''}
          ${data.github ? `<p style="font-size: 13px; margin-bottom: 8px;"><a href="${data.github}" style="color: #60a5fa; text-decoration: none;">GitHub</a></p>` : ''}
          ${data.linkedin ? `<p style="font-size: 13px; margin-bottom: 8px;"><a href="${data.linkedin}" style="color: #60a5fa; text-decoration: none;">LinkedIn</a></p>` : ''}
        </div>
        
        <div>
          <h3 style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #9ca3af; margin-bottom: 12px;">Skills</h3>
          <p style="font-size: 13px; line-height: 1.6; color: #e5e7eb;">${data.skills || 'Your skills...'}</p>
        </div>
      </div>
      
      <div style="flex: 1; padding: 40px 50px; background: #f9fafb;">
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; margin-bottom: 12px;">Summary</h3>
          <p style="line-height: 1.7; color: #1f2937;">${data.summary || 'Your professional summary...'}</p>
        </div>
        
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; margin-bottom: 12px;">Experience</h3>
          <p style="line-height: 1.7; color: #1f2937; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
        </div>
        
        <div>
          <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; margin-bottom: 12px;">Education</h3>
          <p style="line-height: 1.7; color: #1f2937; white-space: pre-line;">${data.education || 'Your education...'}</p>
        </div>
      </div>
    </div>
  `;
}

// Template 4: Hero Image
function generateTemplate04(data) {
  return `
    <div style="min-height: 600px; font-family: 'Inter', sans-serif;">
      <div style="background: linear-gradient(135deg, #0891b2 0%, #06b6d4 100%); color: white; padding: 100px 60px; text-align: center;">
        <h1 style="font-size: 56px; font-weight: 700; margin-bottom: 16px;">${data.name || 'Your Name'}</h1>
        <h2 style="font-size: 28px; font-weight: 400; opacity: 0.95; margin-bottom: 24px;">${data.title || 'Your Title'}</h2>
        <p style="max-width: 600px; margin: 0 auto; font-size: 18px; line-height: 1.6; opacity: 0.9;">${data.summary || 'Your professional summary...'}</p>
      </div>
      
      <div style="max-width: 900px; margin: -40px auto 0; position: relative; z-index: 10; background: white; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.15); padding: 50px;">
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 18px; font-weight: 700; color: #0891b2; margin-bottom: 16px;">Skills</h3>
          <p style="line-height: 1.7; color: #374151;">${data.skills || 'Your skills...'}</p>
        </div>
        
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 18px; font-weight: 700; color: #0891b2; margin-bottom: 16px;">Experience</h3>
          <p style="line-height: 1.7; color: #374151; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
        </div>
        
        <div style="margin-bottom: 40px;">
          <h3 style="font-size: 18px; font-weight: 700; color: #0891b2; margin-bottom: 16px;">Education</h3>
          <p style="line-height: 1.7; color: #374151; white-space: pre-line;">${data.education || 'Your education...'}</p>
        </div>
        
        <div style="display: flex; gap: 24px; justify-content: center; padding-top: 24px; border-top: 2px solid #e5e7eb;">
          ${data.email ? `<a href="mailto:${data.email}" style="color: #0891b2; text-decoration: none; font-weight: 500;">${data.email}</a>` : ''}
          ${data.phone ? `<span style="color: #6b7280;">${data.phone}</span>` : ''}
          ${data.github ? `<a href="${data.github}" style="color: #0891b2; text-decoration: none; font-weight: 500;">GitHub</a>` : ''}
          ${data.linkedin ? `<a href="${data.linkedin}" style="color: #0891b2; text-decoration: none; font-weight: 500;">LinkedIn</a>` : ''}
        </div>
      </div>
      <div style="height: 80px;"></div>
    </div>
  `;
}

// Template 5: Neon Tech
function generateTemplate05(data) {
  return `
    <div style="background: #0f172a; color: #e2e8f0; min-height: 600px; padding: 60px 40px; font-family: 'Inter', sans-serif;">
      <div style="max-width: 900px; margin: 0 auto;">
        <div style="border-left: 4px solid #ec4899; padding-left: 24px; margin-bottom: 48px;">
          <h1 style="font-size: 48px; font-weight: 700; color: #ec4899; margin-bottom: 8px; text-shadow: 0 0 20px rgba(236, 72, 153, 0.5);">${data.name || 'Your Name'}</h1>
          <h2 style="font-size: 24px; font-weight: 400; color: #8b5cf6; text-shadow: 0 0 15px rgba(139, 92, 246, 0.5);">${data.title || 'Your Title'}</h2>
        </div>
        
        <div style="background: rgba(236, 72, 153, 0.05); border: 1px solid rgba(236, 72, 153, 0.3); border-radius: 12px; padding: 32px; margin-bottom: 32px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #ec4899; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 2px;">// About</h3>
          <p style="line-height: 1.8; color: #cbd5e1;">${data.summary || 'Your professional summary...'}</p>
        </div>
        
        <div style="background: rgba(139, 92, 246, 0.05); border: 1px solid rgba(139, 92, 246, 0.3); border-radius: 12px; padding: 32px; margin-bottom: 32px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #8b5cf6; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 2px;">// Skills</h3>
          <p style="line-height: 1.8; color: #cbd5e1;">${data.skills || 'Your skills...'}</p>
        </div>
        
        <div style="background: rgba(236, 72, 153, 0.05); border: 1px solid rgba(236, 72, 153, 0.3); border-radius: 12px; padding: 32px; margin-bottom: 32px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #ec4899; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 2px;">// Experience</h3>
          <p style="line-height: 1.8; color: #cbd5e1; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
        </div>
        
        <div style="background: rgba(139, 92, 246, 0.05); border: 1px solid rgba(139, 92, 246, 0.3); border-radius: 12px; padding: 32px; margin-bottom: 32px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #8b5cf6; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 2px;">// Education</h3>
          <p style="line-height: 1.8; color: #cbd5e1; white-space: pre-line;">${data.education || 'Your education...'}</p>
        </div>
        
        <div style="display: flex; gap: 32px; flex-wrap: wrap; padding-top: 24px; border-top: 1px solid rgba(236, 72, 153, 0.3);">
          ${data.email ? `<a href="mailto:${data.email}" style="color: #ec4899; text-decoration: none;">${data.email}</a>` : ''}
          ${data.phone ? `<span style="color: #8b5cf6;">${data.phone}</span>` : ''}
          ${data.github ? `<a href="${data.github}" style="color: #ec4899; text-decoration: none;">GitHub</a>` : ''}
          ${data.linkedin ? `<a href="${data.linkedin}" style="color: #8b5cf6; text-decoration: none;">LinkedIn</a>` : ''}
        </div>
      </div>
    </div>
  `;
}

// Template 6: Photo-centric
function generateTemplate06(data) {
  return `
    <div style="min-height: 600px; font-family: 'Inter', sans-serif; background: #f8f9fa;">
      <div style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); padding: 60px; text-align: center; color: white;">
        <div style="width: 150px; height: 150px; border-radius: 50%; background: white; margin: 0 auto 24px; display: flex; align-items: center; justify-content: center; font-size: 64px; color: #059669; font-weight: 700;">
          ${(data.name || 'Y')[0].toUpperCase()}
        </div>
        <h1 style="font-size: 42px; font-weight: 700; margin-bottom: 12px;">${data.name || 'Your Name'}</h1>
        <h2 style="font-size: 22px; font-weight: 400; opacity: 0.95;">${data.title || 'Your Title'}</h2>
      </div>
      
      <div style="max-width: 800px; margin: -30px auto 0; background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); padding: 50px;">
        <div style="margin-bottom: 32px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #059669; margin-bottom: 12px;">About Me</h3>
          <p style="line-height: 1.7; color: #374151;">${data.summary || 'Your professional summary...'}</p>
        </div>
        
        <div style="margin-bottom: 32px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #059669; margin-bottom: 12px;">Skills & Expertise</h3>
          <p style="line-height: 1.7; color: #374151;">${data.skills || 'Your skills...'}</p>
        </div>
        
        <div style="margin-bottom: 32px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #059669; margin-bottom: 12px;">Professional Experience</h3>
          <p style="line-height: 1.7; color: #374151; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
        </div>
        
        <div style="margin-bottom: 32px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #059669; margin-bottom: 12px;">Education</h3>
          <p style="line-height: 1.7; color: #374151; white-space: pre-line;">${data.education || 'Your education...'}</p>
        </div>
        
        <div style="display: flex; gap: 20px; justify-content: center; padding-top: 24px; border-top: 2px solid #e5e7eb; flex-wrap: wrap;">
          ${data.email ? `<a href="mailto:${data.email}" style="color: #059669; text-decoration: none; font-weight: 500;">📧 ${data.email}</a>` : ''}
          ${data.phone ? `<span style="color: #6b7280;">📞 ${data.phone}</span>` : ''}
          ${data.github ? `<a href="${data.github}" style="color: #059669; text-decoration: none; font-weight: 500;">💻 GitHub</a>` : ''}
          ${data.linkedin ? `<a href="${data.linkedin}" style="color: #059669; text-decoration: none; font-weight: 500;">💼 LinkedIn</a>` : ''}
        </div>
      </div>
      <div style="height: 60px;"></div>
    </div>
  `;
}

// Template 7: Timeline
function generateTemplate07(data) {
  return `
    <div style="background: #fff7ed; min-height: 600px; padding: 60px 40px; font-family: 'Inter', sans-serif;">
      <div style="max-width: 800px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 60px;">
          <h1 style="font-size: 48px; font-weight: 700; color: #ea580c; margin-bottom: 12px;">${data.name || 'Your Name'}</h1>
          <h2 style="font-size: 24px; font-weight: 400; color: #f97316;">${data.title || 'Your Title'}</h2>
        </div>
        
        <div style="border-left: 3px solid #fed7aa; padding-left: 32px; margin-bottom: 48px; position: relative;">
          <div style="position: absolute; left: -9px; top: 0; width: 16px; height: 16px; background: #ea580c; border-radius: 50%;"></div>
          <h3 style="font-size: 18px; font-weight: 700; color: #ea580c; margin-bottom: 12px;">About</h3>
          <p style="line-height: 1.7; color: #292524;">${data.summary || 'Your professional summary...'}</p>
        </div>
        
        <div style="border-left: 3px solid #fed7aa; padding-left: 32px; margin-bottom: 48px; position: relative;">
          <div style="position: absolute; left: -9px; top: 0; width: 16px; height: 16px; background: #f97316; border-radius: 50%;"></div>
          <h3 style="font-size: 18px; font-weight: 700; color: #f97316; margin-bottom: 12px;">Skills</h3>
          <p style="line-height: 1.7; color: #292524;">${data.skills || 'Your skills...'}</p>
        </div>
        
        <div style="border-left: 3px solid #fed7aa; padding-left: 32px; margin-bottom: 48px; position: relative;">
          <div style="position: absolute; left: -9px; top: 0; width: 16px; height: 16px; background: #ea580c; border-radius: 50%;"></div>
          <h3 style="font-size: 18px; font-weight: 700; color: #ea580c; margin-bottom: 12px;">Experience</h3>
          <p style="line-height: 1.7; color: #292524; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
        </div>
        
        <div style="border-left: 3px solid #fed7aa; padding-left: 32px; margin-bottom: 48px; position: relative;">
          <div style="position: absolute; left: -9px; top: 0; width: 16px; height: 16px; background: #f97316; border-radius: 50%;"></div>
          <h3 style="font-size: 18px; font-weight: 700; color: #f97316; margin-bottom: 12px;">Education</h3>
          <p style="line-height: 1.7; color: #292524; white-space: pre-line;">${data.education || 'Your education...'}</p>
        </div>
        
        <div style="text-align: center; padding: 24px; background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
          <div style="display: flex; gap: 24px; justify-content: center; flex-wrap: wrap;">
            ${data.email ? `<a href="mailto:${data.email}" style="color: #ea580c; text-decoration: none; font-weight: 500;">${data.email}</a>` : ''}
            ${data.phone ? `<span style="color: #78716c;">${data.phone}</span>` : ''}
            ${data.github ? `<a href="${data.github}" style="color: #ea580c; text-decoration: none; font-weight: 500;">GitHub</a>` : ''}
            ${data.linkedin ? `<a href="${data.linkedin}" style="color: #ea580c; text-decoration: none; font-weight: 500;">LinkedIn</a>` : ''}
          </div>
        </div>
      </div>
    </div>
  `;
}

// Template 8: Card Grid
function generateTemplate08(data) {
  return `
    <div style="background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%); min-height: 600px; padding: 60px 40px; font-family: 'Inter', sans-serif;">
      <div style="max-width: 1000px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 48px;">
          <h1 style="font-size: 48px; font-weight: 700; color: #4f46e5; margin-bottom: 12px;">${data.name || 'Your Name'}</h1>
          <h2 style="font-size: 24px; font-weight: 400; color: #6366f1;">${data.title || 'Your Title'}</h2>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;">
          <div style="background: white; border-radius: 16px; padding: 32px; box-shadow: 0 4px 16px rgba(79, 70, 229, 0.1);">
            <h3 style="font-size: 18px; font-weight: 700; color: #4f46e5; margin-bottom: 16px;">👤 Summary</h3>
            <p style="line-height: 1.7; color: #374151; font-size: 14px;">${data.summary || 'Your professional summary...'}</p>
          </div>
          
          <div style="background: white; border-radius: 16px; padding: 32px; box-shadow: 0 4px 16px rgba(79, 70, 229, 0.1);">
            <h3 style="font-size: 18px; font-weight: 700; color: #6366f1; margin-bottom: 16px;">⚡ Skills</h3>
            <p style="line-height: 1.7; color: #374151; font-size: 14px;">${data.skills || 'Your skills...'}</p>
          </div>
          
          <div style="background: white; border-radius: 16px; padding: 32px; box-shadow: 0 4px 16px rgba(79, 70, 229, 0.1); grid-column: span 2;">
            <h3 style="font-size: 18px; font-weight: 700; color: #4f46e5; margin-bottom: 16px;">💼 Experience</h3>
            <p style="line-height: 1.7; color: #374151; font-size: 14px; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
          </div>
          
          <div style="background: white; border-radius: 16px; padding: 32px; box-shadow: 0 4px 16px rgba(79, 70, 229, 0.1);">
            <h3 style="font-size: 18px; font-weight: 700; color: #6366f1; margin-bottom: 16px;">🎓 Education</h3>
            <p style="line-height: 1.7; color: #374151; font-size: 14px; white-space: pre-line;">${data.education || 'Your education...'}</p>
          </div>
          
          <div style="background: white; border-radius: 16px; padding: 32px; box-shadow: 0 4px 16px rgba(79, 70, 229, 0.1);">
            <h3 style="font-size: 18px; font-weight: 700; color: #4f46e5; margin-bottom: 16px;">📞 Contact</h3>
            <div style="font-size: 14px; color: #374151; line-height: 1.8;">
              ${data.email ? `<p>${data.email}</p>` : ''}
              ${data.phone ? `<p>${data.phone}</p>` : ''}
              ${data.github ? `<p><a href="${data.github}" style="color: #4f46e5; text-decoration: none;">GitHub</a></p>` : ''}
              ${data.linkedin ? `<p><a href="${data.linkedin}" style="color: #4f46e5; text-decoration: none;">LinkedIn</a></p>` : ''}
            </div>
          </div>
        </div>
      </div>
    </div>
  `;
}

// Template 9: Full Screen Scroll
function generateTemplate09(data) {
  return `
    <div style="font-family: 'Inter', sans-serif;">
      <div style="min-height: 400px; background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); color: white; display: flex; align-items: center; justify-content: center; text-align: center; padding: 60px 40px;">
        <div>
          <h1 style="font-size: 56px; font-weight: 700; margin-bottom: 16px;">${data.name || 'Your Name'}</h1>
          <h2 style="font-size: 28px; font-weight: 400; opacity: 0.95;">${data.title || 'Your Title'}</h2>
        </div>
      </div>
      
      <div style="min-height: 300px; background: white; display: flex; align-items: center; padding: 60px 40px;">
        <div style="max-width: 800px; margin: 0 auto;">
          <h3 style="font-size: 32px; font-weight: 700; color: #1e40af; margin-bottom: 24px;">About Me</h3>
          <p style="font-size: 18px; line-height: 1.8; color: #374151;">${data.summary || 'Your professional summary...'}</p>
        </div>
      </div>
      
      <div style="min-height: 300px; background: #eff6ff; display: flex; align-items: center; padding: 60px 40px;">
        <div style="max-width: 800px; margin: 0 auto;">
          <h3 style="font-size: 32px; font-weight: 700; color: #1e40af; margin-bottom: 24px;">Skills</h3>
          <p style="font-size: 18px; line-height: 1.8; color: #374151;">${data.skills || 'Your skills...'}</p>
        </div>
      </div>
      
      <div style="min-height: 300px; background: white; display: flex; align-items: center; padding: 60px 40px;">
        <div style="max-width: 800px; margin: 0 auto;">
          <h3 style="font-size: 32px; font-weight: 700; color: #1e40af; margin-bottom: 24px;">Experience</h3>
          <p style="font-size: 18px; line-height: 1.8; color: #374151; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
        </div>
      </div>
      
      <div style="min-height: 300px; background: #eff6ff; display: flex; align-items: center; padding: 60px 40px;">
        <div style="max-width: 800px; margin: 0 auto;">
          <h3 style="font-size: 32px; font-weight: 700; color: #1e40af; margin-bottom: 24px;">Education</h3>
          <p style="font-size: 18px; line-height: 1.8; color: #374151; white-space: pre-line;">${data.education || 'Your education...'}</p>
        </div>
      </div>
      
      <div style="background: #1e3a8a; color: white; padding: 48px 40px; text-align: center;">
        <h3 style="font-size: 24px; font-weight: 600; margin-bottom: 24px;">Get In Touch</h3>
        <div style="display: flex; gap: 32px; justify-content: center; flex-wrap: wrap; font-size: 16px;">
          ${data.email ? `<a href="mailto:${data.email}" style="color: white; text-decoration: none;">${data.email}</a>` : ''}
          ${data.phone ? `<span>${data.phone}</span>` : ''}
          ${data.github ? `<a href="${data.github}" style="color: white; text-decoration: none;">GitHub</a>` : ''}
          ${data.linkedin ? `<a href="${data.linkedin}" style="color: white; text-decoration: none;">LinkedIn</a>` : ''}
        </div>
      </div>
    </div>
  `;
}

// Template 10: Classic
function generateTemplate10(data) {
  return `
    <div style="background: #ffffff; min-height: 600px; padding: 60px 80px; font-family: Georgia, 'Times New Roman', serif; color: #1a1a1a;">
      <div style="max-width: 750px; margin: 0 auto;">
        <div style="text-align: center; border-bottom: 3px double #64748b; padding-bottom: 32px; margin-bottom: 40px;">
          <h1 style="font-size: 40px; font-weight: 400; margin-bottom: 12px; letter-spacing: 2px;">${data.name || 'YOUR NAME'}</h1>
          <h2 style="font-size: 20px; font-weight: 400; font-style: italic; color: #475569;">${data.title || 'Your Title'}</h2>
          <div style="margin-top: 16px; font-size: 14px; color: #64748b;">
            ${data.email || ''} ${data.phone ? '• ' + data.phone : ''}
          </div>
        </div>
        
        <div style="margin-bottom: 36px;">
          <h3 style="font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; border-bottom: 2px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 16px; color: #334155;">Summary</h3>
          <p style="line-height: 1.8; text-align: justify; color: #1e293b;">${data.summary || 'Your professional summary...'}</p>
        </div>
        
        <div style="margin-bottom: 36px;">
          <h3 style="font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; border-bottom: 2px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 16px; color: #334155;">Skills</h3>
          <p style="line-height: 1.8; color: #1e293b;">${data.skills || 'Your skills...'}</p>
        </div>
        
        <div style="margin-bottom: 36px;">
          <h3 style="font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; border-bottom: 2px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 16px; color: #334155;">Professional Experience</h3>
          <p style="line-height: 1.8; color: #1e293b; white-space: pre-line;">${data.experience || 'Your experience...'}</p>
        </div>
        
        <div style="margin-bottom: 36px;">
          <h3 style="font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; border-bottom: 2px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 16px; color: #334155;">Education</h3>
          <p style="line-height: 1.8; color: #1e293b; white-space: pre-line;">${data.education || 'Your education...'}</p>
        </div>
        
        ${data.github || data.linkedin ? `
        <div style="margin-top: 40px; padding-top: 24px; border-top: 1px solid #e2e8f0; text-align: center;">
          ${data.github ? `<a href="${data.github}" style="color: #64748b; text-decoration: none; margin: 0 16px; font-size: 14px;">GitHub Profile</a>` : ''}
          ${data.linkedin ? `<a href="${data.linkedin}" style="color: #64748b; text-decoration: none; margin: 0 16px; font-size: 14px;">LinkedIn Profile</a>` : ''}
        </div>
        ` : ''}
      </div>
    </div>
  `;
}

// AI improvement function
async function improveField(fieldId, promptType) {
  const field = document.getElementById(fieldId);
  if (!field || !field.value.trim()) {
    showToast('Field is empty', 'warning', 2000);
    return;
  }
  
  showToast('AI processing...', 'info', 2000);
  
  const prompt = `${promptType}: ${field.value}`;
  const improved = await askAI(prompt);
  
  if (improved) {
    field.value = improved;
    portfolioData[fieldId] = improved;
    updatePreview();
    showToast('AI suggestion applied', 'success', 2000);
  }
}

// Save portfolio
async function savePortfolio() {
  if (!selectedTemplate) {
    showToast('Please select a template first', 'warning', 3000);
    return;
  }
  
  const html = generatePortfolioHTML();
  const userId = window.portfolioUserId || 0;
  
  try {
    const baseUrl = window.portfolioBaseUrl || '';
    const response = await fetch(baseUrl + '/api/save_portfolio.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        user_id: userId,
        template_id: selectedTemplate.id,
        data: portfolioData,
        html: html
      })
    });
    
    const result = await response.json();
    if (result.success) {
      showToast('Portfolio saved successfully!', 'success', 3000);
    } else {
      showToast(result.message || 'Failed to save', 'error', 3000);
    }
  } catch (error) {
    console.error('Save error:', error);
    showToast('Failed to save portfolio', 'error', 3000);
  }
}

// Download portfolio
function downloadPortfolio() {
  if (!selectedTemplate) {
    showToast('Please select a template first', 'warning', 3000);
    return;
  }
  
  const html = generatePortfolioHTML();
  const fullHTML = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${portfolioData.name || 'Portfolio'} - ${portfolioData.title || ''}</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body style="margin: 0; padding: 0;">
${html}
</body>
</html>`;
  
  const blob = new Blob([fullHTML], { type: 'text/html' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `portfolio_${Date.now()}.html`;
  a.click();
  URL.revokeObjectURL(url);
  
  showToast('Portfolio downloaded!', 'success', 2000);
}

// Auto-update preview on field changes
document.addEventListener('DOMContentLoaded', () => {
  initTemplates();
  
  // Add listeners to all form fields
  ['name', 'title', 'summary', 'skills', 'experience', 'education', 'email', 'phone', 'portfolio', 'github', 'linkedin'].forEach(fieldId => {
    const field = document.getElementById(fieldId);
    if (field) {
      field.addEventListener('input', updatePreview);
    }
  });
});
