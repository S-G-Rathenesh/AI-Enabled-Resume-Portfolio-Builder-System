/**
 * Advanced Client-Side Export System (v2)
 * 
 * Features:
 * - PDF export with html2pdf.js
 * - Word export with docx.js
 * - Text export
 * - All processing in browser - NO server calls
 * - Real-time preview updates
 */

class AdvancedResumeExporter {
  constructor(previewSelector = '#preview', formSelector = 'form') {
    this.previewSelector = previewSelector;
    this.formSelector = formSelector;
    this.data = {};
    this.isProcessing = false;
    this.loadExternalLibraries();
    this.attachEventListeners();
  }

  /**
   * Load external export libraries
   */
  loadExternalLibraries() {
    // html2pdf - for advanced PDF export
    if (!window.html2pdf) {
      const html2pdfScript = document.createElement('script');
      html2pdfScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
      document.head.appendChild(html2pdfScript);
    }

    // jsPDF for fallback
    if (!window.jsPDF) {
      const jsPdfScript = document.createElement('script');
      jsPdfScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js';
      document.head.appendChild(jsPdfScript);
    }

    // html2canvas for PDF generation
    if (!window.html2canvas) {
      const html2canvasScript = document.createElement('script');
      html2canvasScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
      document.head.appendChild(html2canvasScript);
    }

    // docx.js for Word export
    if (!window.docx) {
      const docxScript = document.createElement('script');
      docxScript.src = 'https://cdn.jsdelivr.net/npm/docx@8.5.0/build/index.js';
      document.head.appendChild(docxScript);
    }
  }

  /**
   * Attach event listeners to export buttons
   */
  attachEventListeners() {
    document.addEventListener('DOMContentLoaded', () => {
      const pdfBtn = document.getElementById('downloadPdfBtn');
      const wordBtn = document.getElementById('downloadWordBtn');
      const textBtn = document.getElementById('downloadTextBtn');

      if (pdfBtn) pdfBtn.addEventListener('click', () => this.exportPDF());
      if (wordBtn) wordBtn.addEventListener('click', () => this.exportWord());
      if (textBtn) textBtn.addEventListener('click', () => this.exportText());
    });
  }

  /**
   * Extract form data
   */
  extractFormData() {
    const data = {};
    const inputs = document.querySelectorAll('[id^="f_"]');

    inputs.forEach(input => {
      const fieldName = input.id.replace('f_', '');
      data[fieldName] = input.value || '';
    });

    return data;
  }

  /**
   * Generate filename from resume name
   */
  generateFilename(extension = 'pdf') {
    const nameField = document.getElementById('f_name') || document.getElementById('resumeName');
    const name = (nameField?.value || 'Resume')
      .toLowerCase()
      .trim()
      .replace(/\s+/g, '-')
      .replace(/[^a-z0-9-]/g, '');

    return `${name}-${new Date().getFullYear()}.${extension}`;
  }

  /**
   * Set button state (disabled/loading)
   */
  setButtonState(button, isProcessing) {
    if (!button) return;

    if (isProcessing) {
      button.disabled = true;
      button.style.opacity = '0.6';
      button.style.cursor = 'not-allowed';
      button.dataset.originalText = button.innerText;
      button.innerText = '⏳ Processing...';
    } else {
      button.disabled = false;
      button.style.opacity = '1';
      button.style.cursor = 'pointer';
      button.innerText = button.dataset.originalText || button.innerText;
    }
  }

  /**
   * Export to PDF using html2pdf
   */
  async exportPDF() {
    try {
      const pdfBtn = document.getElementById('downloadPdfBtn');
      this.setButtonState(pdfBtn, true);

      window.showLoading('📄 Generating PDF...');

      // Wait for html2pdf to load
      if (!window.html2pdf) {
        await new Promise(resolve => {
          const checkInterval = setInterval(() => {
            if (window.html2pdf) {
              clearInterval(checkInterval);
              resolve();
            }
          }, 100);
          setTimeout(() => {
            clearInterval(checkInterval);
            resolve();
          }, 5000);
        });
      }

      const element = document.querySelector(this.previewSelector);
      if (!element) {
        throw new Error('Preview element not found');
      }

      const filename = this.generateFilename('pdf');

      const options = {
        margin: [10, 10, 10, 10],
        filename: filename,
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { orientation: 'portrait', unit: 'mm', format: 'a4' }
      };

      // Use html2pdf if available, otherwise fallback
      if (window.html2pdf) {
        await html2pdf().set(options).from(element).save();
      } else {
        // Fallback to canvas-based approach
        await this.exportPDFFallback(element, filename);
      }

      window.toast.hideLoading('loading-toast');
      window.showSuccess(`✅ PDF exported: ${filename}`);

    } catch (error) {
      window.toast.hideLoading('loading-toast');
      console.error('PDF export error:', error);
      window.showError(`❌ PDF export failed: ${error.message}`);
    } finally {
      const pdfBtn = document.getElementById('downloadPdfBtn');
      this.setButtonState(pdfBtn, false);
    }
  }

  /**
   * Fallback PDF export using jsPDF + html2canvas
   */
  async exportPDFFallback(element, filename) {
    if (!window.html2canvas || !window.jsPDF) {
      throw new Error('PDF libraries not available');
    }

    const canvas = await html2canvas(element, { scale: 2 });
    const imgData = canvas.toDataURL('image/jpeg', 0.98);
    const pdf = new window.jsPDF.jsPDF('p', 'mm', 'a4');

    const pdfWidth = pdf.internal.pageSize.getWidth();
    const pdfHeight = pdf.internal.pageSize.getHeight();
    const canvasWidth = canvas.width;
    const canvasHeight = canvas.height;
    const ratio = canvasHeight / canvasWidth;

    let height = pdfHeight - 20;
    let width = pdfWidth - 20;
    if (width * ratio > height) {
      width = height / ratio;
    }

    let y = 10;
    const imgWidth = width;
    let imgHeight = width * ratio;
    let remainingHeight = imgHeight;

    let currentY = 0;
    const pageHeight = pdfHeight - 20;

    while (remainingHeight > 0) {
      const sourceY = currentY * (canvasHeight / (imgHeight / ratio));
      const sourceHeight = Math.min((pageHeight / (imgHeight / ratio)), canvasHeight - sourceY);

      const tempCanvas = document.createElement('canvas');
      tempCanvas.width = canvasWidth;
      tempCanvas.height = sourceHeight;
      const ctx = tempCanvas.getContext('2d');
      ctx.drawImage(canvas, 0, -sourceY, canvasWidth, canvasHeight);

      const pageImgData = tempCanvas.toDataURL('image/jpeg', 0.98);
      const pageImgHeight = Math.min(pageHeight, remainingHeight);

      pdf.addImage(pageImgData, 'JPEG', 10, y, imgWidth, pageImgHeight);

      currentY += pageHeight / (imgHeight / ratio);
      remainingHeight -= pageHeight;

      if (remainingHeight > 0) {
        pdf.addPage();
        y = 10;
      }
    }

    pdf.save(filename);
  }

  /**
   * Export to Word using docx.js
   */
  async exportWord() {
    try {
      const wordBtn = document.getElementById('downloadWordBtn');
      this.setButtonState(wordBtn, true);

      const loadingId = window.showLoading('📝 Generating Word document...');

      // Wait for docx to load
      if (!window.docx) {
        await new Promise(resolve => {
          const checkInterval = setInterval(() => {
            if (window.docx) {
              clearInterval(checkInterval);
              resolve();
            }
          }, 100);
          setTimeout(() => {
            clearInterval(checkInterval);
            resolve();
          }, 5000);
        });
      }

      if (!window.docx) {
        throw new Error('docx.js library not loaded');
      }

      const data = this.extractFormData();
      const filename = this.generateFilename('docx');

      const { Document, Packer, Paragraph, TextRun, Table, TableCell, TableRow, BorderStyle, convertInchesToTwip } = window.docx;

      const sections = [];

      // Header with name
      if (data.name) {
        sections.push(
          new Paragraph({
            text: data.name,
            style: 'Heading1',
            bold: true,
            size: 32,
            spacing: { after: 100 }
          })
        );
      }

      // Headline/contact
      if (data.headline) {
        sections.push(
          new Paragraph({
            text: data.headline,
            style: 'Normal',
            size: 20,
            spacing: { after: 200 }
          })
        );
      }

      // Summary
      if (data.summary) {
        sections.push(
          this.createWordSection('PROFESSIONAL SUMMARY', data.summary)
        );
      }

      // Skills
      if (data.skills) {
        sections.push(
          this.createWordSection('SKILLS', data.skills)
        );
      }

      // Experience
      if (data.experience) {
        sections.push(
          this.createWordSection('EXPERIENCE', data.experience)
        );
      }

      // Education
      if (data.education) {
        sections.push(
          this.createWordSection('EDUCATION', data.education)
        );
      }

      const doc = new Document({
        sections: [{
          children: sections
        }]
      });

      Packer.toBlob(doc).then(blob => {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);

        window.toast.hideLoading(loadingId);
        window.showSuccess(`✅ Word document exported: ${filename}`);
      });

    } catch (error) {
      window.toast.hideLoading('loading-toast');
      console.error('Word export error:', error);
      window.showError(`❌ Word export failed: ${error.message}`);
    } finally {
      const wordBtn = document.getElementById('downloadWordBtn');
      this.setButtonState(wordBtn, false);
    }
  }

  /**
   * Create formatted section for Word document
   */
  createWordSection(title, content) {
    const { Paragraph, TextRun } = window.docx;

    const titleParagraph = new Paragraph({
      text: title,
      bold: true,
      size: 24,
      spacing: { before: 200, after: 100 }
    });

    const contentLines = content.split('\n').map(line =>
      new Paragraph({
        text: line.trim(),
        size: 22,
        spacing: { after: 50 }
      })
    );

    return [titleParagraph, ...contentLines];
  }

  /**
   * Export to plain text
   */
  exportText() {
    try {
      const textBtn = document.getElementById('downloadTextBtn');
      this.setButtonState(textBtn, true);

      const data = this.extractFormData();
      const filename = this.generateFilename('txt');

      let text = '';
      if (data.name) text += `${data.name}\n${'='.repeat(data.name.length)}\n\n`;
      if (data.headline) text += `${data.headline}\n\n`;
      if (data.summary) text += `PROFESSIONAL SUMMARY\n${'-'.repeat(20)}\n${data.summary}\n\n`;
      if (data.skills) text += `SKILLS\n${'-'.repeat(20)}\n${data.skills}\n\n`;
      if (data.experience) text += `EXPERIENCE\n${'-'.repeat(20)}\n${data.experience}\n\n`;
      if (data.education) text += `EDUCATION\n${'-'.repeat(20)}\n${data.education}\n\n`;

      const blob = new Blob([text], { type: 'text/plain' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);

      window.showSuccess(`✅ Text file exported: ${filename}`);

    } catch (error) {
      console.error('Text export error:', error);
      window.showError(`❌ Text export failed: ${error.message}`);
    } finally {
      const textBtn = document.getElementById('downloadTextBtn');
      this.setButtonState(textBtn, false);
    }
  }

  /**
   * Update data from form inputs
   */
  updateData() {
    this.data = this.extractFormData();
  }
}

// Initialize on page load
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    window.resumeExporter = new AdvancedResumeExporter();
  });
} else {
  window.resumeExporter = new AdvancedResumeExporter();
}
