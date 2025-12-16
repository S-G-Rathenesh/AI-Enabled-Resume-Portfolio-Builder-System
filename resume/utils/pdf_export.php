<?php
// resume/utils/pdf_export.php
// Simple wrapper to convert HTML (string or file) to PDF using Dompdf

function html_to_pdf(string $htmlOrPath, string $targetPath): bool
{
    // Ensure Dompdf exists
    if (!class_exists('Dompdf\\Dompdf')) return false;

    $html = '';
    // If $htmlOrPath looks like a path to an existing file, load it
    if (is_file($htmlOrPath)) {
        $html = file_get_contents($htmlOrPath);
    } else {
        $html = $htmlOrPath;
    }
    if ($html === '') return false;

    try {
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $out = $dompdf->output();
        file_put_contents($targetPath, $out);
        return true;
    } catch (\Throwable $e) {
        error_log('html_to_pdf error: ' . $e->getMessage());
        return false;
    }
}

?>