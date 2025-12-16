/**
 * Portfolio Editor - Complete JS Handler
 * Handles live preview, add/remove sections, and HTML download
 */

document.addEventListener('DOMContentLoaded', () => {
  // Guard: Only run on portfolio editor page
  const portfolioEditorRoot = document.querySelector('.editor-container') || 
                              document.querySelector('#portfolio-editor');
  
  if (!portfolioEditorRoot) {
    console.log('Portfolio editor root not found, skipping portfolio-editor.js');
    return;
  }

  console.log('Portfolio Editor initialized');

  // Simple data-target binder for direct text sync
  document.querySelectorAll('input, textarea').forEach(field => {
    field.addEventListener('input', () => {
      const target = field.dataset.target;
      if (target) {
        const t = document.querySelector(target);
        if (t) t.innerText = field.value;
      }
    });
  });

  // ============================================
  // 1. ELEMENT REFERENCES
  // ============================================
  
  const previewFrame = document.getElementById('previewFrame');
  
  // Basic info fields
  const nameField = document.getElementById('name');
  const titleField = document.getElementById('title');
  const summaryField = document.getElementById('summary');
  const skillsField = document.getElementById('skills');
  const emailField = document.getElementById('email');
  const phoneField = document.getElementById('phone');
  const githubField = document.getElementById('github');
  const linkedinField = document.getElementById('linkedin');

  // Section containers
  const experienceContainer = document.getElementById('experienceContainer');
  const projectsContainer = document.getElementById('projectsContainer');
  const certificationsContainer = document.getElementById('certificationsContainer');

  // Add buttons
  const addExperienceBtn = document.querySelector('[onclick="addExperienceItem()"]');
  const addProjectBtn = document.querySelector('[onclick="addProjectItem()"]');
  const addCertBtn = document.querySelector('[onclick="addCertificationItem()"]');

  // Action buttons
  const downloadHtmlBtn = document.querySelector('[onclick="exportPortfolio(\'html\')"]');
  const saveBtn = document.querySelector('[onclick="savePortfolio()"]');

  // ============================================
  // 2. LIVE PREVIEW - TEXT FIELDS
  // ============================================

  function setupFieldBindings() {
    const fields = [
      { input: nameField, previewSelector: '#preview_name' },
      { input: titleField, previewSelector: '#preview_headline' },
      { input: summaryField, previewSelector: '#preview_summary' },
      { input: skillsField, previewSelector: '#preview_skills' },
      { input: emailField, previewSelector: '#preview_email' },
      { input: phoneField, previewSelector: '#preview_phone' },
      { input: githubField, previewSelector: '#preview_github' },
      { input: linkedinField, previewSelector: '#preview_linkedin' },
    ];

    fields.forEach(({ input, previewSelector }) => {
      if (!input || !previewFrame) return;

      const updatePreview = () => {
        try {
          const targetEl = previewFrame.contentDocument?.querySelector(previewSelector);
          if (targetEl) {
            targetEl.textContent = input.value;
          }
        } catch (e) {
          console.error('Error updating preview:', e);
        }
      };

      input.addEventListener('input', updatePreview);
      updatePreview(); // Initial sync
    });
  }

  // ============================================
  // 3. ADD/REMOVE ROWS FOR SECTIONS
  // ============================================

  /**
   * Add a new row to experience/project/certification list
   */
  function addRow(container, type) {
    if (!container) return;

    const rowId = `${type}_${Date.now()}`;
    const row = document.createElement('div');
    row.className = 'item-box';
    row.id = rowId;

    if (type === 'experience') {
      row.innerHTML = `
        <button type="button" class="remove-btn" onclick="document.getElementById('${rowId}').remove(); window.portfolioPreviewRefresh?.();">
          <i class="fas fa-times"></i>
        </button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input portfolio-exp-company" placeholder="Company Name">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input portfolio-exp-position" placeholder="Position">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input portfolio-exp-duration" placeholder="Duration (2020-Present)">
        </div>
        <textarea class="form-textarea portfolio-exp-description" placeholder="Description" style="min-height: 60px;"></textarea>
      `;
    } else if (type === 'project') {
      row.innerHTML = `
        <button type="button" class="remove-btn" onclick="document.getElementById('${rowId}').remove(); window.portfolioPreviewRefresh?.();">
          <i class="fas fa-times"></i>
        </button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input portfolio-proj-title" placeholder="Project Title">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <textarea class="form-textarea portfolio-proj-description" placeholder="Project Description" style="min-height: 60px;"></textarea>
        </div>
        <input type="url" class="form-input portfolio-proj-link" placeholder="Project Link (optional)">
      `;
    } else if (type === 'certification') {
      row.innerHTML = `
        <button type="button" class="remove-btn" onclick="document.getElementById('${rowId}').remove(); window.portfolioPreviewRefresh?.();">
          <i class="fas fa-times"></i>
        </button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input portfolio-cert-name" placeholder="Certification Name">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input portfolio-cert-issuer" placeholder="Issuing Organization">
        </div>
        <input type="text" class="form-input portfolio-cert-date" placeholder="Date (2023)">
      `;
    }

    container.appendChild(row);

    // Add input listeners to refresh preview
    row.querySelectorAll('input, textarea').forEach(field => {
      field.addEventListener('input', () => {
        if (window.portfolioPreviewRefresh) {
          window.portfolioPreviewRefresh();
        }
      });
    });

    // Trigger preview refresh
    if (window.portfolioPreviewRefresh) {
      window.portfolioPreviewRefresh();
    }
  }

  // ============================================
  // 4. PREVIEW REFRESH
  // ============================================

  /**
   * Refresh preview with current form data
   */
  function refreshPreview() {
    if (!previewFrame) return;

    try {
      // Get current form values
      const formData = collectFormData();

      // Make API call to render preview
      fetch('/resume_builder/resume_builder/portfolio/render.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          template: window.TEMPLATE || 'portfolio01',
          portfolio: formData
        })
      })
      .then(response => response.text())
      .then(html => {
        // Update iframe
        try {
          previewFrame.contentDocument.open();
          previewFrame.contentDocument.write(html);
          previewFrame.contentDocument.close();
        } catch (e) {
          // Fallback: try data URL
          previewFrame.src = 'data:text/html;charset=utf-8,' + encodeURIComponent(html);
        }
      })
      .catch(e => console.error('Preview refresh error:', e));
    } catch (e) {
      console.error('Error refreshing preview:', e);
    }
  }

  // Make refresh available globally for remove buttons
  window.portfolioPreviewRefresh = refreshPreview;

  // ============================================
  // 5. COLLECT FORM DATA
  // ============================================

  function collectFormData() {
    const data = {
      name: nameField?.value || 'Your Name',
      title: titleField?.value || 'Your Professional Title',
      summary: summaryField?.value || '',
      skills: skillsField?.value || '',
      email: emailField?.value || '',
      phone: phoneField?.value || '',
      github: githubField?.value || '',
      linkedin: linkedinField?.value || '',
    };

    // Collect experience
    const experience = [];
    if (experienceContainer) {
      experienceContainer.querySelectorAll('.item-box').forEach(row => {
        const company = row.querySelector('.portfolio-exp-company')?.value || '';
        const position = row.querySelector('.portfolio-exp-position')?.value || '';
        const duration = row.querySelector('.portfolio-exp-duration')?.value || '';
        const description = row.querySelector('.portfolio-exp-description')?.value || '';
        if (company || position) {
          experience.push({ company, position, duration, description });
        }
      });
    }
    data.experience = JSON.stringify(experience);

    // Collect projects
    const projects = [];
    if (projectsContainer) {
      projectsContainer.querySelectorAll('.item-box').forEach(row => {
        const title = row.querySelector('.portfolio-proj-title')?.value || '';
        const description = row.querySelector('.portfolio-proj-description')?.value || '';
        const link = row.querySelector('.portfolio-proj-link')?.value || '';
        if (title) {
          projects.push({ title, description, link });
        }
      });
    }
    data.projects = JSON.stringify(projects);

    // Collect certifications
    const certifications = [];
    if (certificationsContainer) {
      certificationsContainer.querySelectorAll('.item-box').forEach(row => {
        const name = row.querySelector('.portfolio-cert-name')?.value || '';
        const issuer = row.querySelector('.portfolio-cert-issuer')?.value || '';
        const date = row.querySelector('.portfolio-cert-date')?.value || '';
        if (name) {
          certifications.push({ name, issuer, date });
        }
      });
    }
    data.certifications = JSON.stringify(certifications);

    return data;
  }

  // ============================================
  // 6. EVENT LISTENERS
  // ============================================

  // Add Experience
  if (addExperienceBtn) {
    addExperienceBtn.addEventListener('click', (e) => {
      e.preventDefault();
      addRow(experienceContainer, 'experience');
    });
  }

  // Add Project
  if (addProjectBtn) {
    addProjectBtn.addEventListener('click', (e) => {
      e.preventDefault();
      addRow(projectsContainer, 'project');
    });
  }

  // Add Certification
  if (addCertBtn) {
    addCertBtn.addEventListener('click', (e) => {
      e.preventDefault();
      addRow(certificationsContainer, 'certification');
    });
  }

  // Download HTML (Client-side fallback)
  if (downloadHtmlBtn) {
    downloadHtmlBtn.addEventListener('click', (e) => {
      e.preventDefault();
      
      if (previewFrame && previewFrame.contentDocument) {
        const html = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portfolio</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2/dist/tailwind.min.css" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; }
  </style>
</head>
<body>
${previewFrame.contentDocument.documentElement.innerHTML}
</body>
</html>`;

        const blob = new Blob([html], { type: 'text/html' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'portfolio.html';
        a.click();
        URL.revokeObjectURL(url);

        console.log('Portfolio HTML downloaded');
      }
    });
  }

  // Make collectFormData available globally
  window.collectFormData = collectFormData;

  // ============================================
  // 7. AUTO-PREVIEW ON INPUT
  // ============================================

  [nameField, titleField, summaryField, skillsField, emailField, phoneField, githubField, linkedinField].forEach(field => {
    if (field) {
      field.addEventListener('input', () => {
        clearTimeout(window.previewTimeout);
        window.previewTimeout = setTimeout(refreshPreview, 800);
      });
    }
  });

  // ============================================
  // 8. INITIAL LOAD
  // ============================================

  setupFieldBindings();
  
  // Initial preview after a short delay to ensure render.php is ready
  setTimeout(refreshPreview, 500);

  console.log('Portfolio Editor ready');
});
