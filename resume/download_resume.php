<?php
require_once __DIR__ . '/../config/db.php';
require_login();

$format = $_GET['format'] ?? 'html';

if (empty($_SESSION['generated_resume_html']) || empty($_SESSION['generated_resume_file'])) {
    echo 'No generated resume found in session. Please generate a resume first.'; exit;
}

$html = $_SESSION['generated_resume_html'];
$generated_file = $_SESSION['generated_resume_file'];
$filename_base = pathinfo($_SESSION['generated_resume_filename'] ?? 'resume.html', PATHINFO_FILENAME);

// Ensure composer autoloader is available when needed
$vendor = __DIR__ . '/../vendor/autoload.php';

// Basic HTML sanitizer: remove scripts, event handlers and javascript: URIs
function sanitize_html_for_export($html) {
    libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    // Preserve utf-8
    $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

    // Remove script and noscript tags
    $removeTags = ['script','noscript','object','embed','iframe','form','input','button'];
    foreach ($removeTags as $tag) {
        $nodes = $doc->getElementsByTagName($tag);
        for ($i = $nodes->length - 1; $i >= 0; $i--) {
            $node = $nodes->item($i);
            if ($node) $node->parentNode->removeChild($node);
        }
    }

    // Remove event handler attributes (onclick, onload, etc.) and javascript: URIs
    $xpath = new DOMXPath($doc);
    foreach ($xpath->query('//*') as $el) {
        if (!$el->hasAttributes()) continue;
        $attrs = [];
        foreach ($el->attributes as $attr) {
            $attrs[$attr->name] = $attr->value;
        }
        foreach ($attrs as $name => $value) {
            if (stripos($name, 'on') === 0) {
                $el->removeAttribute($name);
                continue;
            }
            // remove javascript: URIs
            if (is_string($value) && preg_match('/^\s*javascript:/i', $value)) {
                $el->removeAttribute($name);
                continue;
            }
        }
    }

    $out = '';
    foreach ($doc->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return $out;
}

// Prepare cache paths
$uploads_dir = dirname($generated_file);
$pdf_cache = $uploads_dir . DIRECTORY_SEPARATOR . $filename_base . '.pdf';
$docx_cache = $uploads_dir . DIRECTORY_SEPARATOR . $filename_base . '.docx';

if ($format === 'html') {
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename_base . '.html"');
    echo $html;
    exit;
}

if ($format === 'pdf') {
    // If cached PDF exists, serve it
    if (is_file($pdf_cache)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename_base . '.pdf"');
        readfile($pdf_cache);
        exit;
    }
    // Ensure composer autoloader exists and Dompdf is available
    if (!file_exists($vendor)) {
        // Friendly fallback message
        echo 'PDF export is not available on this server. Please install <code>dompdf/dompdf</code> via Composer to enable PDF downloads.';
        exit;
    }
    require_once $vendor;

    if (!class_exists('Dompdf\\Dompdf')) {
        echo 'PDF export is not available: <code>dompdf/dompdf</code> is not installed.'; exit;
    }

    // Sanitize HTML before rendering to PDF and wrap with full document including UTF-8 meta
    $safeBody = sanitize_html_for_export($html);
    $css = "<style>
        @page { margin: 20mm; }
        body { font-family: 'DejaVu Sans', 'Helvetica', Arial, sans-serif; font-size:12pt; color:#222; }
        h1,h2,h3,h4 { color:#111; }
        .container { padding: 0; }
        img { max-width: 100%; height: auto; }
    </style>";
    $fullHtml = '<!doctype html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" />' . $css . '</head><body>' . $safeBody . '</body></html>';

    // Use Dompdf to render PDF with UTF-8 support and remote assets enabled
    $options = new \Dompdf\Options();
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');
    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->loadHtml($fullHtml, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Save to cache
    $pdfOutput = $dompdf->output();
    file_put_contents($pdf_cache, $pdfOutput);

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename_base . '.pdf"');
    echo $pdfOutput;
    exit;
}

if ($format === 'docx') {
    // If cached DOCX exists, serve it
    if (is_file($docx_cache)) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $filename_base . '.docx"');
        readfile($docx_cache);
        exit;
    }

    if (!file_exists($vendor)) {
        echo 'DOCX export requires phpoffice/phpword. Run: composer require phpoffice/phpword'; exit;
    }
    require $vendor;

    // Sanitize HTML before importing to Word
    $safeHtml = sanitize_html_for_export($html);

    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    $section = $phpWord->addSection();
    // Import HTML into the Word section
    \PhpOffice\PhpWord\Shared\Html::addHtml($section, $safeHtml, false, false);

    // Save to temporary stream then cache
    $tmpFile = tempnam(sys_get_temp_dir(), 'resume_docx_');
    $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $objWriter->save($tmpFile);
    // Move to cache
    rename($tmpFile, $docx_cache);

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $filename_base . '.docx"');
    readfile($docx_cache);
    exit;
}

echo 'Unknown format';
