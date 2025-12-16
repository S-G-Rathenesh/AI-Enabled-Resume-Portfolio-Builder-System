/**
 * Resume File Parsing System
 * 
 * Supports:
 * - PDF parsing (pdf.js library)
 * - DOCX parsing (mammoth.js library)
 * - TXT parsing (native)
 * 
 * All processing is client-side, NO server calls
 */

class ResumeParser {
  constructor() {
    this.loadExternalLibraries();
  }

  /**
   * Load required external libraries
   */
  loadExternalLibraries() {
    // pdf.js
    if (!window.pdfjsWorker) {
      const pdfScript = document.createElement('script');
      pdfScript.src = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@4.0.0/build/pdf.min.js';
      document.head.appendChild(pdfScript);
    }

    // mammoth.js for DOCX
    if (!window.mammoth) {
      const mammothScript = document.createElement('script');
      mammothScript.src = 'https://cdn.jsdelivr.net/npm/mammoth@1.6.0/mammoth.browser.min.js';
      document.head.appendChild(mammothScript);
    }
  }

  /**
   * Main parse function - delegates to format-specific parsers
   */
  async parseFile(file) {
    if (!file || !(file instanceof File)) {
      throw new Error('Invalid file object');
    }

    const fileName = file.name.toLowerCase();
    
    if (fileName.endsWith('.pdf')) {
      return await this.parsePDF(file);
    } else if (fileName.endsWith('.docx') || fileName.endsWith('.doc')) {
      return await this.parseDOCX(file);
    } else if (fileName.endsWith('.txt')) {
      return await this.parseTXT(file);
    } else {
      throw new Error('Unsupported file format. Please upload PDF, DOCX, or TXT');
    }
  }

  /**
   * Parse PDF file using pdf.js
   */
  async parsePDF(file) {
    try {
      // Wait for pdf.js to load
      if (!window.pdfjsLib) {
        await new Promise((resolve, reject) => {
          const checkInterval = setInterval(() => {
            if (window.pdfjsLib) {
              clearInterval(checkInterval);
              resolve();
            }
          }, 100);
          setTimeout(() => {
            clearInterval(checkInterval);
            reject(new Error('pdf.js failed to load'));
          }, 10000);
        });
      }

      const pdf = window.pdfjsLib;
      const fileReader = new FileReader();

      return new Promise((resolve, reject) => {
        fileReader.onload = async (e) => {
          try {
            const pdfData = e.target.result;
            const pdfDoc = await pdf.getDocument({ data: pdfData }).promise;
            
            let fullText = '';
            for (let i = 1; i <= pdfDoc.numPages; i++) {
              const page = await pdfDoc.getPage(i);
              const textContent = await page.getTextContent();
              const pageText = textContent.items.map(item => item.str).join(' ');
              fullText += pageText + '\n';
            }

            const parsed = this.extractResumeFields(fullText);
            resolve({
              success: true,
              rawText: fullText,
              fields: parsed,
              format: 'PDF'
            });
          } catch (error) {
            reject(new Error(`PDF parsing failed: ${error.message}`));
          }
        };

        fileReader.onerror = () => reject(new Error('Failed to read PDF file'));
        fileReader.readAsArrayBuffer(file);
      });
    } catch (error) {
      throw new Error(`PDF parsing error: ${error.message}`);
    }
  }

  /**
   * Parse DOCX file using mammoth.js
   */
  async parseDOCX(file) {
    try {
      // Wait for mammoth to load
      if (!window.mammoth) {
        await new Promise((resolve, reject) => {
          const checkInterval = setInterval(() => {
            if (window.mammoth) {
              clearInterval(checkInterval);
              resolve();
            }
          }, 100);
          setTimeout(() => {
            clearInterval(checkInterval);
            reject(new Error('mammoth.js failed to load'));
          }, 10000);
        });
      }

      const fileReader = new FileReader();

      return new Promise((resolve, reject) => {
        fileReader.onload = async (e) => {
          try {
            const result = await window.mammoth.extractRawText({
              arrayBuffer: e.target.result
            });

            const fullText = result.value;
            const parsed = this.extractResumeFields(fullText);

            resolve({
              success: true,
              rawText: fullText,
              fields: parsed,
              format: 'DOCX'
            });
          } catch (error) {
            reject(new Error(`DOCX parsing failed: ${error.message}`));
          }
        };

        fileReader.onerror = () => reject(new Error('Failed to read DOCX file'));
        fileReader.readAsArrayBuffer(file);
      });
    } catch (error) {
      throw new Error(`DOCX parsing error: ${error.message}`);
    }
  }

  /**
   * Parse TXT file
   */
  async parseTXT(file) {
    try {
      const fileReader = new FileReader();

      return new Promise((resolve, reject) => {
        fileReader.onload = (e) => {
          try {
            const fullText = e.target.result;
            const parsed = this.extractResumeFields(fullText);

            resolve({
              success: true,
              rawText: fullText,
              fields: parsed,
              format: 'TXT'
            });
          } catch (error) {
            reject(new Error(`TXT parsing failed: ${error.message}`));
          }
        };

        fileReader.onerror = () => reject(new Error('Failed to read TXT file'));
        fileReader.readAsText(file);
      });
    } catch (error) {
      throw new Error(`TXT parsing error: ${error.message}`);
    }
  }

  /**
   * Extract resume fields from raw text using pattern matching
   */
  extractResumeFields(text) {
    const fields = {
      name: this.extractName(text),
      headline: this.extractHeadline(text),
      email: this.extractEmail(text),
      phone: this.extractPhone(text),
      website: this.extractWebsite(text),
      summary: this.extractSummary(text),
      skills: this.extractSkills(text),
      experience: this.extractExperience(text),
      education: this.extractEducation(text)
    };

    return fields;
  }

  /**
   * Extract name (usually first line with capital letters)
   */
  extractName(text) {
    const lines = text.split('\n');
    for (const line of lines) {
      const trimmed = line.trim();
      // Look for lines with 2-4 words, mostly capitals
      if (trimmed.length > 0 && trimmed.length < 50) {
        const words = trimmed.split(/\s+/);
        if (words.length <= 4 && /^[A-Z]/.test(trimmed)) {
          return trimmed;
        }
      }
    }
    return '';
  }

  /**
   * Extract email address
   */
  extractEmail(text) {
    const emailRegex = /\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b/;
    const match = text.match(emailRegex);
    return match ? match[0] : '';
  }

  /**
   * Extract phone number
   */
  extractPhone(text) {
    const phoneRegex = /(?:\+?1[-.\s]?)?\(?([0-9]{3})\)?[-.\s]?([0-9]{3})[-.\s]?([0-9]{4})/;
    const match = text.match(phoneRegex);
    return match ? match[0] : '';
  }

  /**
   * Extract website/LinkedIn
   */
  extractWebsite(text) {
    const websiteRegex = /(https?:\/\/[^\s]+|www\.[^\s]+|linkedin\.com\/in\/[^\s]+)/;
    const match = text.match(websiteRegex);
    return match ? match[0] : '';
  }

  /**
   * Extract headline/title (usually near name)
   */
  extractHeadline(text) {
    const lines = text.split('\n');
    // Look in first 5 lines after name
    for (let i = 1; i < Math.min(5, lines.length); i++) {
      const line = lines[i].trim();
      // Job titles usually have words like: Developer, Manager, Engineer, Designer, etc.
      if (/(?:Developer|Engineer|Manager|Designer|Analyst|Specialist|Consultant|Director|Lead|Architect|Scientist|Administrator|Coordinator|Technician|Officer)/i.test(line)) {
        return line;
      }
    }
    return '';
  }

  /**
   * Extract professional summary
   */
  extractSummary(text) {
    const summaryKeywords = ['summary', 'profile', 'objective', 'about', 'background', 'overview'];
    const lines = text.split('\n');

    for (let i = 0; i < lines.length; i++) {
      const line = lines[i].toLowerCase();
      if (summaryKeywords.some(keyword => line.includes(keyword))) {
        // Get next few lines as summary
        let summary = '';
        for (let j = i + 1; j < Math.min(i + 4, lines.length); j++) {
          const nextLine = lines[j].trim();
          if (nextLine && !this.isHeaderLine(nextLine)) {
            summary += (summary ? ' ' : '') + nextLine;
          }
        }
        if (summary.length > 20) return summary;
      }
    }
    return '';
  }

  /**
   * Extract skills
   */
  extractSkills(text) {
    const skillsKeywords = ['skills', 'technical skills', 'core competencies', 'expertise'];
    const lines = text.split('\n');
    let skills = [];

    for (let i = 0; i < lines.length; i++) {
      if (skillsKeywords.some(keyword => lines[i].toLowerCase().includes(keyword))) {
        // Get next 5 lines
        for (let j = i + 1; j < Math.min(i + 6, lines.length); j++) {
          const line = lines[j].trim();
          if (line && !this.isHeaderLine(line)) {
            // Split by common delimiters
            const skillList = line.split(/[,•\-|]/);
            skills.push(...skillList.map(s => s.trim()).filter(s => s.length > 0));
          }
        }
        break;
      }
    }

    return skills.slice(0, 15).join(', ');
  }

  /**
   * Extract experience section
   */
  extractExperience(text) {
    const expKeywords = ['experience', 'employment', 'work history', 'professional experience'];
    const lines = text.split('\n');
    let experience = [];

    let inExperienceSection = false;
    for (let i = 0; i < lines.length; i++) {
      const line = lines[i].trim();

      if (expKeywords.some(keyword => line.toLowerCase().includes(keyword))) {
        inExperienceSection = true;
        continue;
      }

      if (inExperienceSection) {
        if (this.isHeaderLine(line) && line.toLowerCase().includes('education')) {
          break;
        }

        if (line && !this.isHeaderLine(line)) {
          experience.push(line);
        }
      }
    }

    return experience.slice(0, 10).join('\n');
  }

  /**
   * Extract education section
   */
  extractEducation(text) {
    const eduKeywords = ['education', 'degree', 'university', 'college', 'school'];
    const lines = text.split('\n');
    let education = [];

    let inEduSection = false;
    for (let i = 0; i < lines.length; i++) {
      const line = lines[i].trim();

      if (eduKeywords.some(keyword => line.toLowerCase().includes(keyword))) {
        inEduSection = true;
        continue;
      }

      if (inEduSection) {
        if (this.isHeaderLine(line) && !eduKeywords.some(keyword => line.toLowerCase().includes(keyword))) {
          break;
        }

        if (line && !this.isHeaderLine(line)) {
          education.push(line);
        }
      }
    }

    return education.slice(0, 5).join('\n');
  }

  /**
   * Check if line is a section header
   */
  isHeaderLine(line) {
    // Headers are usually short, all caps or title case
    return line.length < 40 && (
      /^[A-Z\s]{3,}$/.test(line) ||
      /^[A-Z][a-z\s]+$/.test(line)
    );
  }
}

// Initialize globally
window.resumeParser = new ResumeParser();
