/**
 * Resume Builder - API Helper Functions
 * Integrations for AI suggestions, exports, and operations
 */

const ResumeAPI = {
    baseUrl: '/resume_builder',

    /**
     * Get AI suggestion for text
     * @param {string} text - Text to improve
     * @param {string} mode - 'improve', 'ats', 'expand', 'shorten', 'professional'
     * @returns {Promise<string>}
     */
    async getSuggestion(text, mode = 'improve') {
        try {
            const response = await fetch(this.baseUrl + '/api/ai_suggest.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ text, mode })
            });

            if (!response.ok) throw new Error('API error');

            const data = await response.json();
            if (data.error) throw new Error(data.error);

            return data.suggestion || text;
        } catch (error) {
            console.error('AI suggestion error:', error);
            throw error;
        }
    },

    /**
     * Export resume as PDF
     * @param {number} resumeId - Resume ID
     */
    exportPDF(resumeId) {
        window.location.href = this.baseUrl + '/api/export_pdf.php?id=' + resumeId;
    },

    /**
     * Export resume as Word DOCX
     * @param {string} html - HTML content
     */
    async exportWord(html) {
        try {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = this.baseUrl + '/api/export_word.php';

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'html';
            input.value = html;

            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        } catch (error) {
            console.error('Word export error:', error);
            throw error;
        }
    },

    /**
     * Parse resume from upload
     * @param {File} file - PDF or DOCX file
     * @returns {Promise<Object>}
     */
    async parseResume(file) {
        try {
            const formData = new FormData();
            formData.append('resume', file);

            const response = await fetch(this.baseUrl + '/api/parse_resume.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) throw new Error('Parse error');

            const data = await response.json();
            if (data.error) throw new Error(data.error);

            return data.data || {};
        } catch (error) {
            console.error('Resume parse error:', error);
            throw error;
        }
    },

    /**
     * Save portfolio
     * @param {string} template - Template ID
     * @param {Object} portfolio - Portfolio data
     * @returns {Promise<Object>}
     */
    async savePortfolio(template, portfolio) {
        try {
            const response = await fetch(this.baseUrl + '/api/portfolio_save.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ template, portfolio })
            });

            if (!response.ok) throw new Error('Save error');

            const data = await response.json();
            if (!data.success) throw new Error(data.error);

            return data;
        } catch (error) {
            console.error('Portfolio save error:', error);
            throw error;
        }
    },

    /**
     * Export portfolio
     * @param {string} template - Template ID
     * @param {Object} portfolio - Portfolio data
     * @param {string} format - 'html' or 'zip'
     */
    async exportPortfolio(template, portfolio, format = 'html') {
        try {
            const response = await fetch(this.baseUrl + '/api/portfolio_export.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ template, portfolio, format })
            });

            if (format === 'html') {
                const html = await response.text();
                const blob = new Blob([html], { type: 'text/html' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'portfolio.html';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            } else if (format === 'zip') {
                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'portfolio.zip';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            }
        } catch (error) {
            console.error('Portfolio export error:', error);
            throw error;
        }
    }
};

/**
 * UI Helper - Toast notifications
 */
const Toast = {
    show(message, type = 'info', duration = 3000) {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            z-index: 9999;
            border-left: 4px solid ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#0ea5e9'};
            animation: slideIn 0.3s ease;
        `;

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },

    success(message, duration) {
        this.show(message, 'success', duration);
    },

    error(message, duration) {
        this.show(message, 'error', duration);
    },

    info(message, duration) {
        this.show(message, 'info', duration);
    }
};

/**
 * Debounce helper - prevent excessive function calls
 */
function debounce(func, delay) {
    let timeout;
    return function (...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), delay);
    };
}

/**
 * Throttle helper - limit function calls
 */
function throttle(func, limit) {
    let inThrottle;
    return function (...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Add slide animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(400px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(400px); opacity: 0; }
    }
`;
document.head.appendChild(style);
