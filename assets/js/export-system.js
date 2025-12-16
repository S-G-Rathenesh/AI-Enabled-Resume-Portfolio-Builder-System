/**
 * Client-Side Resume Export System
 * Uses jsPDF and docx.js for browser-based exports
 * No server-side processing required
 */

// CDN Links (add to HTML head):
// <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
// <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
// <script src="https://cdn.jsdelivr.net/npm/docx@8.5.0/build/index.js"></script>

class ResumeExporter {
    constructor(previewSelector = '#preview', formSelector = '#resumeForm') {
        this.previewElement = document.querySelector(previewSelector);
        this.formElement = document.querySelector(formSelector);
        this.resumeData = this.extractFormData();
    }

    /**
     * Extract resume data from form fields
     */
    extractFormData() {
        return {
            name: this.getFieldValue('name') || 'Resume',
            title: this.getFieldValue('title') || '',
            summary: this.getFieldValue('summary') || '',
            skills: this.getFieldValue('skills') || '',
            experience: this.getFieldValue('experience') || '',
            education: this.getFieldValue('education') || '',
            contact: this.getFieldValue('contact') || '',
            email: this.getFieldValue('email') || '',
            phone: this.getFieldValue('phone') || '',
            website: this.getFieldValue('website') || ''
        };
    }

    /**
     * Get value from form field
     */
    getFieldValue(fieldName) {
        const field = document.querySelector(`[name="${fieldName}"], #${fieldName}`);
        return field ? field.value || field.innerHTML : '';
    }

    /**
     * Export resume as PDF using jsPDF
     */
    async exportPDF() {
        try {
            // Check if jsPDF is loaded
            if (typeof window.jspdf === 'undefined') {
                throw new Error('jsPDF library not loaded. Add script tag to HTML.');
            }

            // Get preview HTML
            const previewHTML = this.previewElement.innerHTML;
            
            // Create PDF document
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4'
            });

            // Use html2canvas to convert HTML to canvas
            if (typeof window.html2canvas === 'undefined') {
                throw new Error('html2canvas library not loaded. Add script tag to HTML.');
            }

            const canvas = await html2canvas(this.previewElement, {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff'
            });

            const imgData = canvas.toDataURL('image/png');
            const imgWidth = 210; // A4 width in mm
            const imgHeight = (canvas.height * imgWidth) / canvas.width;

            let heightLeft = imgHeight;
            let position = 0;

            // Add image to PDF
            doc.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
            heightLeft -= 297; // A4 height in mm

            // Add pages if content is longer than one page
            while (heightLeft >= 0) {
                position = heightLeft - imgHeight;
                doc.addPage();
                doc.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                heightLeft -= 297;
            }

            // Download PDF
            const fileName = `${this.resumeData.name.replace(/\s+/g, '_')}_Resume.pdf`;
            doc.save(fileName);

            console.log('✓ PDF exported successfully:', fileName);
            return { success: true, fileName };

        } catch (error) {
            console.error('✗ PDF export failed:', error.message);
            alert('PDF Export Error: ' + error.message);
            return { success: false, error: error.message };
        }
    }

    /**
     * Export resume as Word document using docx.js
     */
    async exportWord() {
        try {
            // Check if docx library is loaded
            if (typeof window.docx === 'undefined') {
                throw new Error('docx library not loaded. Add script tag to HTML.');
            }

            const { Document, Packer, Paragraph, TextRun, Table, TableCell, TableRow, UnderlineType, VerticalAlign, BorderStyle } = window.docx;

            // Create document sections
            const sections = [];

            // Header with name and title
            sections.push(
                new Paragraph({
                    text: this.resumeData.name,
                    bold: true,
                    size: 32,
                    spacing: { after: 100 }
                })
            );

            if (this.resumeData.title) {
                sections.push(
                    new Paragraph({
                        text: this.resumeData.title,
                        italics: true,
                        size: 22,
                        spacing: { after: 200 }
                    })
                );
            }

            // Contact Information
            if (this.resumeData.email || this.resumeData.phone || this.resumeData.website) {
                const contactText = [
                    this.resumeData.email,
                    this.resumeData.phone,
                    this.resumeData.website
                ].filter(Boolean).join(' • ');

                sections.push(
                    new Paragraph({
                        text: contactText,
                        size: 20,
                        spacing: { after: 200 }
                    })
                );
            }

            // Summary Section
            if (this.resumeData.summary) {
                sections.push(this.createSection('PROFESSIONAL SUMMARY', this.resumeData.summary));
            }

            // Skills Section
            if (this.resumeData.skills) {
                sections.push(this.createSection('SKILLS', this.resumeData.skills));
            }

            // Experience Section
            if (this.resumeData.experience) {
                sections.push(this.createSection('EXPERIENCE', this.resumeData.experience));
            }

            // Education Section
            if (this.resumeData.education) {
                sections.push(this.createSection('EDUCATION', this.resumeData.education));
            }

            // Create document
            const doc = new Document({
                sections: [{
                    children: sections
                }]
            });

            // Generate and download
            const blob = await Packer.toBlob(doc);
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            const fileName = `${this.resumeData.name.replace(/\s+/g, '_')}_Resume.docx`;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(url);

            console.log('✓ Word document exported successfully:', fileName);
            return { success: true, fileName };

        } catch (error) {
            console.error('✗ Word export failed:', error.message);
            alert('Word Export Error: ' + error.message);
            return { success: false, error: error.message };
        }
    }

    /**
     * Create a formatted section with title
     */
    createSection(title, content) {
        const { Paragraph, TextRun } = window.docx;

        const paragraphs = [];

        // Section title
        paragraphs.push(
            new Paragraph({
                text: title,
                bold: true,
                size: 24,
                spacing: { before: 100, after: 100 },
                border: {
                    bottom: {
                        color: '000000',
                        space: 1,
                        style: 'single',
                        size: 6
                    }
                }
            })
        );

        // Section content
        paragraphs.push(
            new Paragraph({
                text: content,
                size: 22,
                spacing: { after: 200 }
            })
        );

        return paragraphs;
    }

    /**
     * Export as plain text
     */
    exportText() {
        try {
            const text = `
${this.resumeData.name.toUpperCase()}
${this.resumeData.title}

CONTACT INFORMATION
${this.resumeData.email}
${this.resumeData.phone}
${this.resumeData.website}

PROFESSIONAL SUMMARY
${this.resumeData.summary}

SKILLS
${this.resumeData.skills}

EXPERIENCE
${this.resumeData.experience}

EDUCATION
${this.resumeData.education}
            `;

            const blob = new Blob([text], { type: 'text/plain' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            const fileName = `${this.resumeData.name.replace(/\s+/g, '_')}_Resume.txt`;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(url);

            console.log('✓ Text file exported successfully:', fileName);
            return { success: true, fileName };

        } catch (error) {
            console.error('✗ Text export failed:', error.message);
            return { success: false, error: error.message };
        }
    }

    /**
     * Update data and refresh export preview
     */
    updateData() {
        this.resumeData = this.extractFormData();
        console.log('Resume data updated:', this.resumeData);
    }
}

/**
 * Initialize export buttons
 */
document.addEventListener('DOMContentLoaded', function() {
    // Create exporter instance
    const exporter = new ResumeExporter('#preview', '#resumeForm');

    // Attach event listeners to buttons
    const pdfBtn = document.querySelector('#downloadPdfBtn, .btn-pdf, [data-export="pdf"]');
    const wordBtn = document.querySelector('#downloadWordBtn, .btn-word, [data-export="word"]');
    const textBtn = document.querySelector('#downloadTextBtn, .btn-text, [data-export="text"]');

    if (pdfBtn) {
        pdfBtn.addEventListener('click', async function() {
            this.disabled = true;
            this.textContent = 'Exporting...';
            const result = await exporter.exportPDF();
            this.disabled = false;
            this.textContent = 'Download PDF';
            if (result.success) {
                console.log('PDF downloaded:', result.fileName);
            }
        });
    }

    if (wordBtn) {
        wordBtn.addEventListener('click', async function() {
            this.disabled = true;
            this.textContent = 'Exporting...';
            const result = await exporter.exportWord();
            this.disabled = false;
            this.textContent = 'Download Word';
            if (result.success) {
                console.log('Word document downloaded:', result.fileName);
            }
        });
    }

    if (textBtn) {
        textBtn.addEventListener('click', async function() {
            this.disabled = true;
            this.textContent = 'Exporting...';
            const result = await exporter.exportText();
            this.disabled = false;
            this.textContent = 'Download Text';
            if (result.success) {
                console.log('Text file downloaded:', result.fileName);
            }
        });
    }

    // Update data when form inputs change
    const formInputs = document.querySelectorAll('input, textarea, select');
    formInputs.forEach(input => {
        input.addEventListener('change', () => exporter.updateData());
    });

    // Expose exporter to global scope for manual access
    window.resumeExporter = exporter;
});
