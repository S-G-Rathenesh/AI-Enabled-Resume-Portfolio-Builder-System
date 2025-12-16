/**
 * Client-side PDF export for Portfolio Editor
 * Requires html2canvas and jsPDF (already loaded in portfolio/editor.php)
 */
(function() {
  window.downloadPDF = async function downloadPDF() {
    try {
      const frame = document.getElementById('previewFrame');
      if (!frame || !frame.contentDocument) {
        alert('Preview not ready for PDF export');
        return;
      }

      const target = frame.contentDocument.documentElement;
      const canvas = await html2canvas(target, { scale: 2, useCORS: true });
      const imgData = canvas.toDataURL('image/png');

      const pdf = new jspdf.jsPDF('p', 'pt', 'a4');
      const pageWidth = pdf.internal.pageSize.getWidth();
      const pageHeight = pdf.internal.pageSize.getHeight();

      // Fit image to page width
      const imgWidth = pageWidth;
      const imgHeight = (canvas.height * pageWidth) / canvas.width;

      let position = 0;
      if (imgHeight < pageHeight) {
        pdf.addImage(imgData, 'PNG', 0, 0, imgWidth, imgHeight);
      } else {
        let remainingHeight = imgHeight;
        let offset = 0;
        while (remainingHeight > 0) {
          pdf.addImage(imgData, 'PNG', 0, offset, imgWidth, imgHeight);
          remainingHeight -= pageHeight;
          offset -= pageHeight;
          if (remainingHeight > 0) pdf.addPage();
        }
      }

      pdf.save('portfolio.pdf');
    } catch (e) {
      console.error('PDF export failed:', e);
      alert('PDF export failed: ' + e.message);
    }
  };
})();
