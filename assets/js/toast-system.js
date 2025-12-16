/**
 * Toast Notification System
 * Replaces alert() with beautiful toast messages
 */

class Toast {
  constructor() {
    this.createContainer();
    this.queue = [];
    this.isDisplaying = false;
  }

  /**
   * Create toast container in DOM
   */
  createContainer() {
    if (document.getElementById('toast-container')) return;

    const container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 9999;
      max-width: 400px;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    `;
    document.body.appendChild(container);
  }

  /**
   * Show success toast
   */
  success(message, duration = 3000) {
    this.show(message, 'success', duration);
  }

  /**
   * Show error toast
   */
  error(message, duration = 4000) {
    this.show(message, 'error', duration);
  }

  /**
   * Show warning toast
   */
  warning(message, duration = 3500) {
    this.show(message, 'warning', duration);
  }

  /**
   * Show info toast
   */
  info(message, duration = 3000) {
    this.show(message, 'info', duration);
  }

  /**
   * Show loading toast
   */
  loading(message, id = 'loading-toast') {
    this.show(message, 'loading', 0, id);
    return id;
  }

  /**
   * Update loading toast
   */
  updateLoading(id, message) {
    const toast = document.getElementById(id);
    if (toast) {
      const messageEl = toast.querySelector('.toast-message');
      if (messageEl) messageEl.innerText = message;
    }
  }

  /**
   * Hide loading toast
   */
  hideLoading(id) {
    const toast = document.getElementById(id);
    if (toast) {
      toast.style.animation = 'slideOut 0.3s ease-out';
      setTimeout(() => toast.remove(), 300);
    }
  }

  /**
   * Main show function
   */
  show(message, type = 'info', duration = 3000, id = null) {
    const toastId = id || `toast-${Date.now()}`;
    const container = document.getElementById('toast-container');

    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = `toast toast-${type}`;
    toast.style.cssText = `
      animation: slideIn 0.3s ease-out;
      margin-bottom: 10px;
      padding: 16px 20px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      gap: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      font-size: 14px;
      line-height: 1.5;
      ${this.getToastStyles(type)}
    `;

    const icon = this.getIcon(type);
    const messageEl = document.createElement('span');
    messageEl.className = 'toast-message';
    messageEl.style.flex = '1';
    messageEl.innerText = message;

    toast.innerHTML = icon;
    toast.appendChild(messageEl);

    container.appendChild(toast);

    if (duration > 0) {
      setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
      }, duration);
    }
  }

  /**
   * Get CSS styles for toast type
   */
  getToastStyles(type) {
    const styles = {
      success: `
        background: #10b981;
        color: white;
      `,
      error: `
        background: #ef4444;
        color: white;
      `,
      warning: `
        background: #f59e0b;
        color: white;
      `,
      info: `
        background: #3b82f6;
        color: white;
      `,
      loading: `
        background: #6366f1;
        color: white;
      `
    };

    return styles[type] || styles.info;
  }

  /**
   * Get icon for toast type
   */
  getIcon(type) {
    const icons = {
      success: '✅',
      error: '❌',
      warning: '⚠️',
      info: 'ℹ️',
      loading: '⏳'
    };

    const icon = icons[type] || icons.info;
    const span = document.createElement('span');
    span.style.fontSize = '18px';
    span.innerText = icon;

    if (type === 'loading') {
      span.style.animation = 'spin 1s linear infinite';
    }

    return span;
  }

  /**
   * Create CSS animations if not already present
   */
  static initializeStyles() {
    if (document.getElementById('toast-styles')) return;

    const style = document.createElement('style');
    style.id = 'toast-styles';
    style.innerHTML = `
      @keyframes slideIn {
        from {
          transform: translateX(400px);
          opacity: 0;
        }
        to {
          transform: translateX(0);
          opacity: 1;
        }
      }

      @keyframes slideOut {
        from {
          transform: translateX(0);
          opacity: 1;
        }
        to {
          transform: translateX(400px);
          opacity: 0;
        }
      }

      @keyframes spin {
        from {
          transform: rotate(0deg);
        }
        to {
          transform: rotate(360deg);
        }
      }

      .toast {
        word-wrap: break-word;
        word-break: break-word;
        white-space: normal;
      }

      @media (max-width: 640px) {
        #toast-container {
          left: 10px !important;
          right: 10px !important;
          max-width: none !important;
        }

        .toast {
          margin-left: 10px;
          margin-right: 10px;
        }
      }
    `;
    document.head.appendChild(style);
  }
}

// Initialize toast system
Toast.initializeStyles();
window.toast = new Toast();

// Override alert() with toast
window.alertToast = function(message) {
  window.toast.info(message, 5000);
};

// Helper functions for common patterns
window.showSuccess = (msg) => window.toast.success(msg);
window.showError = (msg) => window.toast.error(msg);
window.showWarning = (msg) => window.toast.warning(msg);
window.showInfo = (msg) => window.toast.info(msg);
window.showLoading = (msg) => window.toast.loading(msg);
