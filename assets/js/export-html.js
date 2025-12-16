/**
 * Client-side HTML export for Portfolio Editor
 */
(function() {
  window.downloadHTML = function downloadHTML() {
    try {
      // Prefer iframe preview content if available
      const frame = document.getElementById('previewFrame');
      if (frame && frame.contentDocument) {
        const html = frame.contentDocument.documentElement.outerHTML;
        const blob = new Blob([html], { type: 'text/html' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'portfolio.html';
        a.click();
        URL.revokeObjectURL(url);
        return;
      }

      // Fallback to current document
      const html = document.documentElement.outerHTML;
      const blob = new Blob([html], { type: 'text/html' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'portfolio.html';
      a.click();
      URL.revokeObjectURL(url);
    } catch (e) {
      console.error('HTML export failed:', e);
      alert('HTML export failed: ' + e.message);
    }
  };
})();
