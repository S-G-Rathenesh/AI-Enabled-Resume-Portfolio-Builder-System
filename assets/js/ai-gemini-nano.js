/**
 * Client-Side AI System - Gemini Nano (Browser-Based)
 * 
 * Features:
 * - Uses window.ai.gemini API if available (Chrome 126+)
 * - Falls back to local JavaScript processing
 * - NO server calls required
 * - Completely offline-capable
 * - Professional text rewriting for resumes
 */

class ClientAI {
  constructor() {
    this.geminiAvailable = false;
    this.checkGeminiAvailable();
    this.initializeLocalProcessors();
  }

  /**
   * Check if Gemini Nano is available in browser
   */
  async checkGeminiAvailable() {
    try {
      if (typeof window !== 'undefined' && window.ai && window.ai.gemini) {
        // Test if Gemini is actually usable
        const canCreate = await window.ai?.canCreateTextSession?.();
        if (canCreate === 'readily' || canCreate === 'after-download') {
          this.geminiAvailable = true;
          console.log('✅ Gemini Nano available - using browser AI');
        }
      }
    } catch (error) {
      console.log('⚠️ Gemini Nano not available - using local processing');
    }
  }

  /**
   * Initialize local text processing rules
   */
  initializeLocalProcessors() {
    this.localProcessors = {
      improve: this.improveTextLocal.bind(this),
      professional: this.makeProfessionalLocal.bind(this),
      ats: this.rewriteForATSLocal.bind(this),
      summarize: this.summarizeLocal.bind(this),
      expand: this.expandTextLocal.bind(this),
      shorten: this.shortenTextLocal.bind(this),
      title_summary: this.titleSummaryLocal.bind(this)
    };
  }

  /**
   * Extract optional context (title/skills/summary) when provided
   */
  extractContext(text) {
    const lines = (text || '').split('\n');
    let title = '';
    let skills = '';
    let summary = '';
    const contentLines = [];

    lines.forEach(line => {
      const trimmed = line.trim();
      const lower = trimmed.toLowerCase();

      if (lower.startsWith('title:')) {
        title = trimmed.split(':').slice(1).join(':').trim();
        return;
      }
      if (lower.startsWith('skills:')) {
        skills = trimmed.split(':').slice(1).join(':').trim();
        return;
      }
      if (lower.startsWith('current summary:') || lower.startsWith('summary:')) {
        summary = trimmed.split(':').slice(1).join(':').trim();
        return;
      }

      contentLines.push(line);
    });

    const content = contentLines.join('\n').trim() || (text || '').trim();
    return { title, skills, summary, content };
  }

  /**
   * Ensure the returned text differs from the input by adding context if needed
   */
  ensureChanged(original, updated, title, skills) {
    const normalize = (val) => (val || '').replace(/\s+/g, ' ').trim().toLowerCase();
    if (normalize(updated) === normalize(original)) {
      const base = (original || '').trim();
      // For very short text, just return it as-is
      if (base.length < 12) {
        return updated;
      }
      // Try harder to actually improve - apply multiple techniques
      let improved = base;
      
      // If no changes were made, at least try verb replacement one more time
      const hasWeakVerbs = /\b(do|does|went|was|were|is|are|be|being|been|have|has|had|get|got|good|bad|very|really|just|only|quite)\b/i.test(improved);
      
      if (hasWeakVerbs) {
        // Already applied replacements, so text should change
        return updated;
      }
      
      // If still no changes and it has some substance, return original unchanged
      // Better to show user the original than confuse them with fake improvements
      return original;
    }
    return updated;
  }

  /**
   * Main AI processing function - tries Gemini, falls back to local
   */
  async processText(text, action = 'improve') {
    if (!text || text.trim().length === 0) {
      throw new Error('Text cannot be empty');
    }

    // Try Gemini Nano first
    if (this.geminiAvailable) {
      try {
        return await this.processWithGemini(text, action);
      } catch (error) {
        console.warn('Gemini processing failed, using local:', error);
        // Fall through to local processing
      }
    }

    // Use local processing as fallback
    return this.processLocal(text, action);
  }

  /**
   * Process text using Gemini Nano in browser
   */
  async processWithGemini(text, action) {
    try {
      const session = await window.ai.gemini.createTextSession();
      
      const prompts = {
        improve: `Improve this resume text to be more impactful and professional. Keep it concise:\n\n${text}`,
        professional: `Rewrite this text in a highly professional tone suitable for a resume:\n\n${text}`,
        ats: `Rewrite this text to be ATS (Applicant Tracking System) friendly by including relevant keywords and formatting properly:\n\n${text}`,
        summarize: `Create a brief 1-2 sentence summary of this:\n\n${text}`,
        title_summary: `You are drafting a resume professional summary. Given the title and skills, write a concise 2-3 sentence summary in first person removed (no I/we), focused on impact, domain expertise, and strengths. Title/Skills/Input:\n\n${text}`
      };

      const prompt = prompts[action] || prompts.improve;
      const result = await session.prompt(prompt);
      
      await session.destroy();
      return result;
    } catch (error) {
      throw new Error(`Gemini processing failed: ${error.message}`);
    }
  }

  /**
   * Local text processing - Improve mode
   * Enhances text with stronger action verbs and better structure
   */
  improveTextLocal(text) {
    const { title, skills, summary, content } = this.extractContext(text);
    let improved = summary || content || text || '';

    const actionVerbs = {
      'worked': 'Engineered, Developed, Architected',
      'responsible': 'Drove, Spearheaded, Championed',
      'helped': 'Enabled, Facilitated, Accelerated',
      'made': 'Crafted, Produced, Delivered',
      'did': 'Executed, Implemented, Completed',
      'was involved': 'Contributed, Participated, Collaborated',
      'managed': 'Directed, Led, Oversaw',
      'improved': 'Enhanced, Optimized, Elevated',
      'increased': 'Boosted, Amplified, Expanded',
      'reduced': 'Minimized, Decreased, Streamlined',
      'created': 'Pioneered, Established, Launched',
      'used': 'Leveraged, Utilized, Employed',
      'good': 'Exemplary, Outstanding, Exceptional',
      'bad': 'Problematic, Suboptimal, Challenging'
    };

    // Replace weak verbs with strong ones
    Object.entries(actionVerbs).forEach(([weak, strong]) => {
      const regex = new RegExp(`\\b${weak}\\b`, 'gi');
      if (regex.test(improved)) {
        improved = improved.replace(regex, strong.split(', ')[0]);
      }
    });

    // Add metrics where possible (pattern matching)
    improved = improved.replace(/(\d+)\s*(people|team members|users|customers)/gi, '$1+ $2');
    improved = improved.replace(/(\d+)\s*(%|percent|%?)/gi, '$1%');

    // Capitalize properly
    improved = improved.split('. ').map(sentence => {
      const trimmed = sentence.trim();
      return trimmed.charAt(0).toUpperCase() + trimmed.slice(1);
    }).join('. ');

    // Add brief context if available
    const contextBits = [];
    if (title) contextBits.push(`Role: ${title}`);
    if (skills) contextBits.push(`Strengths: ${skills.replace(/[|•]/g, ', ')}`);
    if (contextBits.length) {
      improved = `${contextBits.join(' | ')}\n${improved}`;
    }

    return this.ensureChanged(text, improved, title, skills);
  }

  /**
   * Local text processing - Professional mode
   * Converts casual language to formal resume language
   */
  makeProfessionalLocal(text) {
    const { title, skills, summary, content } = this.extractContext(text);
    let professional = summary || content || text || '';

    const formalReplacements = {
      'gonna': 'will',
      'wanna': 'want to',
      'kinda': 'somewhat',
      'sorta': 'rather',
      'pretty': 'quite',
      'really': 'exceptionally',
      'very': 'highly',
      'a lot': 'significantly',
      'stuff': 'responsibilities',
      'things': 'deliverables',
      'thing': 'project',
      'got': 'acquired',
      'got experience': 'developed expertise',
      'good at': 'proficient in',
      'bad at': 'challenged by',
      'had': 'possessed',
      'learning': 'developing proficiency',
      'picked up': 'acquired',
      'cool': 'innovative',
      'awesome': 'excellent',
      'amazing': 'remarkable',
      'okay': 'adequate',
      'deal with': 'manage',
      'trying to': 'working to',
      'trying': 'endeavoring to',
      'helps': 'facilitates',
      'helps with': 'supports',
      'etc.': 'among others'
    };

    Object.entries(formalReplacements).forEach(([casual, formal]) => {
      const regex = new RegExp(`\\b${casual}\\b`, 'gi');
      professional = professional.replace(regex, formal);
    });

    // Remove contractions
    professional = professional
      .replace(/don't/gi, 'do not')
      .replace(/doesn't/gi, 'does not')
      .replace(/didn't/gi, 'did not')
      .replace(/can't/gi, 'cannot')
      .replace(/couldn't/gi, 'could not')
      .replace(/won't/gi, 'will not')
      .replace(/wouldn't/gi, 'would not')
      .replace(/shouldn't/gi, 'should not')
      .replace(/aren't/gi, 'are not')
      .replace(/isn't/gi, 'is not')
      .replace(/wasn't/gi, 'was not')
      .replace(/weren't/gi, 'were not')
      .replace(/hasn't/gi, 'has not')
      .replace(/haven't/gi, 'have not')
      .replace(/hadn't/gi, 'had not')
      .replace(/i'm/gi, 'I am')
      .replace(/you're/gi, 'you are')
      .replace(/he's/gi, 'he is')
      .replace(/she's/gi, 'she is')
      .replace(/it's/gi, 'it is')
      .replace(/we're/gi, 'we are')
      .replace(/they're/gi, 'they are');

    // Add passive voice for achievements
    professional = professional.replace(
      /^(.*?)(developed|created|built|designed|implemented)(.*?)$/gmi,
      (match, before, verb, after) => {
        return `${before}${verb}${after} with notable success`;
      }
    );

    if (title || skills) {
      const header = [title ? `Role: ${title}` : '', skills ? `Core skills: ${skills.replace(/[|•]/g, ', ')}` : ''].filter(Boolean).join(' | ');
      if (header) {
        professional = `${header}\n${professional}`;
      }
    }

    return this.ensureChanged(text, professional, title, skills);
  }

  /**
   * Local text processing - ATS Rewrite
   * Optimizes for Applicant Tracking Systems by adding keywords
   */
  rewriteForATSLocal(text) {
    const { title, skills, summary, content } = this.extractContext(text);
    let atsOptimized = summary || content || text || '';

    // Common ATS-friendly keywords by category
    const atsKeywords = {
      'development': ['developed', 'engineered', 'implemented', 'designed', 'architected', 'built', 'created'],
      'leadership': ['led', 'managed', 'directed', 'supervised', 'oversaw', 'coordinated', 'spearheaded'],
      'improvement': ['optimized', 'enhanced', 'improved', 'streamlined', 'accelerated', 'elevated'],
      'results': ['achieved', 'delivered', 'generated', 'produced', 'accomplished', 'exceeded'],
      'collaboration': ['collaborated', 'partnered', 'coordinated', 'worked with', 'teamed with'],
      'analysis': ['analyzed', 'evaluated', 'assessed', 'reviewed', 'examined', 'investigated']
    };

    // Ensure bullet points are properly formatted
    const lines = atsOptimized.split('\n');
    atsOptimized = lines.map(line => {
      const trimmed = line.trim();
      // Add bullet if not present
      if (trimmed && !trimmed.startsWith('•') && !trimmed.startsWith('-')) {
        return '• ' + trimmed;
      }
      return line;
    }).join('\n');

    // Add quantifiable metrics format
    atsOptimized = atsOptimized.replace(
      /improved (\w+)/gi,
      'improved $1 by X%'
    );

    atsOptimized = atsOptimized.replace(
      /increased (\w+)/gi,
      'increased $1 by X%'
    );

    atsOptimized = atsOptimized.replace(
      /reduced (\w+)/gi,
      'reduced $1 by X%'
    );

    // Ensure proper tense (past tense is ATS-friendly)
    atsOptimized = atsOptimized
      .replace(/\bmanaging\b/gi, 'managed')
      .replace(/\bdeveloping\b/gi, 'developed')
      .replace(/\bcreating\b/gi, 'created')
      .replace(/\bbuilding\b/gi, 'built')
      .replace(/\bimproving\b/gi, 'improved')
      .replace(/\bleading\b/gi, 'led');

    // Add power phrases
    const powerPhrases = [
      'Proven ability to',
      'Successfully delivered',
      'Consistently achieved',
      'Demonstrated expertise in',
      'Actively contributed to',
      'Key player in'
    ];

    // Check if text lacks these and add relevant one
    const hasGoodPhrase = powerPhrases.some(phrase => atsOptimized.includes(phrase));
    if (!hasGoodPhrase && atsOptimized.length > 0) {
      const firstLine = atsOptimized.split('\n')[0];
      if (!firstLine.includes('•')) {
        atsOptimized = 'Proven ability to: ' + atsOptimized;
      }
    }

    // Add context-driven keywords
    const skillKeywords = (skills || '').split(/[|,•]/).map(s => s.trim()).filter(Boolean);
    if (skillKeywords.length && !atsOptimized.toLowerCase().includes('keywords:')) {
      atsOptimized += `\n• Keywords: ${skillKeywords.slice(0, 8).join(', ')}`;
    }

    if (title && !atsOptimized.toLowerCase().includes(title.toLowerCase())) {
      const skillSnippet = skillKeywords.length ? ` | ${skillKeywords.slice(0, 3).join(', ')}` : '';
      atsOptimized = `• ${title}${skillSnippet}\n${atsOptimized}`;
    }

    return this.ensureChanged(text, atsOptimized, title, skills);
  }

  /**
   * Local text processing - Summarize mode
   * Creates a concise 1-2 sentence summary
   */
  summarizeLocal(text) {
    // Remove extra whitespace
    const cleaned = text.trim().replace(/\s+/g, ' ');

    // Find main subjects and topics
    const sentences = cleaned.split(/[.!?]+/).filter(s => s.trim());
    if (sentences.length === 0) return cleaned;

    // Extract key information
    let summary = '';
    let wordCount = 0;
    const maxWords = 50;

    for (const sentence of sentences) {
      const trimmed = sentence.trim();
      const words = trimmed.split(' ').length;
      
      if (wordCount + words <= maxWords) {
        if (summary) summary += ' ';
        summary += trimmed;
        wordCount += words;
      } else {
        break;
      }
    }

    // Ensure it ends properly
    if (!summary.endsWith('.') && summary.length > 0) {
      summary += '.';
    }

    return summary || cleaned.substring(0, 100) + '...';
  }

  /**
   * Local text processing - Expand mode
   * Adds more details and context to make text more comprehensive
   */
  expandTextLocal(text) {
    // Don't modify empty text
    if (!text || text.trim().length === 0) return text;

    const { title, skills, summary, content } = this.extractContext(text);
    let expanded = summary || content || text.trim();

    // Add impact language
    const impactPhrases = [
      'resulting in',
      'thereby',
      'which led to',
      'ultimately enabling',
      'successfully delivering',
      'demonstrating proficiency in'
    ];

    // Expand abbreviations
    const abbreviations = {
      'ASAP': 'as soon as possible',
      'FYI': 'for your information',
      'CEO': 'Chief Executive Officer',
      'CTO': 'Chief Technology Officer',
      'UX': 'User Experience',
      'UI': 'User Interface',
      'API': 'Application Programming Interface',
      'MVP': 'Minimum Viable Product',
      'KPI': 'Key Performance Indicator',
      'ROI': 'Return on Investment'
    };

    Object.entries(abbreviations).forEach(([abbr, full]) => {
      const regex = new RegExp(`\\b${abbr}\\b`, 'g');
      expanded = expanded.replace(regex, `${abbr} (${full})`);
    });

    // Expand with context if sentence seems incomplete
    if (expanded.length < 50) {
      expanded += ' and contributed to ongoing success in this area.';
    }

    // Add role/skills context if available
    const skillSnippet = (skills || '').split(/[|,•]/).map(s => s.trim()).filter(Boolean).slice(0, 4).join(', ');
    const header = [title ? `Role: ${title}` : '', skillSnippet ? `Skills: ${skillSnippet}` : ''].filter(Boolean).join(' | ');
    if (header) {
      expanded = `${header}\n${expanded}`;
    }

    return this.ensureChanged(text, expanded, title, skills);
  }

  /**
   * Local text processing - Shorten mode
   * Removes redundant words and makes text more concise
   */
  shortenTextLocal(text) {
    // Don't modify empty text
    if (!text || text.trim().length === 0) return text;

    const { title, skills, summary, content } = this.extractContext(text);
    let shortened = summary || content || text.trim();

    // Remove redundant phrases
    const redundantPhrases = [
      { pattern: /\b(very\s+|really\s+|quite\s+|rather\s+|somewhat\s+)/gi, replacement: '' },
      { pattern: /\b(in order to|so that|in such a way that)\b/gi, replacement: 'to' },
      { pattern: /\b(is able to|was able to)\b/gi, replacement: 'can' },
      { pattern: /\b(due to the fact that|because of the fact that)\b/gi, replacement: 'because' },
      { pattern: /\b(for the purpose of)\b/gi, replacement: 'to' },
      { pattern: /\b(at this point in time|at the present time)\b/gi, replacement: 'now' },
      { pattern: /\b(on a daily basis|on a regular basis)\b/gi, replacement: 'daily' },
      { pattern: /\s+and\s+also\b/gi, replacement: ' and' },
      { pattern: /\s{2,}/g, replacement: ' ' }
    ];

    redundantPhrases.forEach(({ pattern, replacement }) => {
      shortened = shortened.replace(pattern, replacement);
    });

    // Remove trailing articles and prepositions if they make the text awkward
    shortened = shortened.replace(/\s+(and|or|the)\s*$/, '');

    // Capitalize first letter
    shortened = shortened.charAt(0).toUpperCase() + shortened.slice(1);

    if (title || skills) {
      const skillSnippet = (skills || '').split(/[|,•]/).map(s => s.trim()).filter(Boolean).slice(0, 3).join(', ');
      const header = [title ? `Role: ${title}` : '', skillSnippet ? `Key skills: ${skillSnippet}` : ''].filter(Boolean).join(' | ');
      if (header) {
        shortened = `${header}\n${shortened}`;
      }
    }

    return this.ensureChanged(text, shortened, title, skills);
  }

  /**
   * Local text processing - create summary from title/skills/context
   */
  titleSummaryLocal(text) {
    const safe = (text || '').trim();
    if (!safe) return 'Results-driven professional delivering high-quality outcomes and business impact.';

    // Extract title and skills if present
    const titleMatch = safe.match(/title:\s*(.+)/i);
    const skillsMatch = safe.match(/skills:\s*(.+)/i);
    const existingSummaryMatch = safe.match(/current summary:\s*(.+)/i);

    const title = (titleMatch && titleMatch[1]) ? titleMatch[1].trim() : safe.split('\n')[0].trim();
    const skills = (skillsMatch && skillsMatch[1]) ? skillsMatch[1].trim() : '';
    const existingSummary = (existingSummaryMatch && existingSummaryMatch[1]) ? existingSummaryMatch[1].trim() : '';

    const skillSnippet = skills ? ` Skilled in ${skills.replace(/[,|•]+/g, ', ').replace(/\s+/g, ' ').trim()}.` : '';

    let summary = `Results-driven ${title} with a track record of delivering high-quality solutions and measurable impact.${skillSnippet}`;

    if (existingSummary) {
      summary += ` ${existingSummary.length > 180 ? existingSummary.slice(0, 180).trim() + '…' : existingSummary}`;
    }

    return summary.trim();
  }

  /**
   * Process text using local methods
   */
  processLocal(text, action) {
    const processor = this.localProcessors[action];
    if (!processor) {
      console.warn(`Unknown action: ${action}, using improve`);
      return this.improveTextLocal(text);
    }
    return processor(text);
  }

  /**
   * Batch process multiple fields
   */
  async processBatch(fieldsObject, action) {
    const results = {};
    for (const [key, value] of Object.entries(fieldsObject)) {
      if (typeof value === 'string' && value.trim()) {
        results[key] = await this.processText(value, action);
      } else {
        results[key] = value;
      }
    }
    return results;
  }

  /**
   * Get status message
   */
  getStatusMessage() {
    if (this.geminiAvailable) {
      return '🚀 Using Gemini Nano (Browser AI)';
    }
    return '📱 Using Local Processing Mode';
  }
}

// Initialize globally
window.clientAI = new ClientAI();

// Make available globally
if (typeof window !== 'undefined') {
  window.aiProcessText = (text, action = 'improve') => window.clientAI.processText(text, action);
}
