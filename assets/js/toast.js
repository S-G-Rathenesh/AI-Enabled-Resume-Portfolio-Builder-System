// Toast Notification System
(function() {
  // Create toast container if it doesn't exist
  function getToastContainer() {
    let container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }

  // Show toast notification
  window.showToast = function(message, type = 'info', duration = 4000) {
    const container = getToastContainer();
    
    const icons = {
      success: '✓',
      error: '✕',
      warning: '⚠',
      info: 'ℹ'
    };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
      <span class="toast-icon">${icons[type] || icons.info}</span>
      <span class="toast-message">${message}</span>
      <button class="toast-close" onclick="this.parentElement.remove()">×</button>
    `;

    container.appendChild(toast);

    // Auto remove after duration
    setTimeout(() => {
      toast.classList.add('removing');
      setTimeout(() => toast.remove(), 300);
    }, duration);
  };
})();

// Updated AI Helper with direct Groq calls and toast notifications
window.askAI = async function(promptText) {
  try {
    const response = await fetch("https://api.groq.com/openai/v1/chat/completions", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        // Authorization header must be set server-side; no static tokens in client
      },
      body: JSON.stringify({
        model: "llama-3.1-70b-versatile",
        messages: [{ role: "user", content: promptText }]
      })
    });

    if (!response.ok) {
      throw new Error("AI service unavailable. Try again later.");
    }

    const result = await response.json();
    return result.choices[0].message.content;

  } catch (error) {
    showToast(error.message, "error");
    return null;
  }
};
