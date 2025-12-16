<?php
/**
 * convert_template_via_grok.php
 * Provides a function to convert a PDF or DOCX template to reusable HTML using Grok (Responses API).
 */

function convert_template_via_grok($sourcePath, $targetPath) {
    if (!is_file($sourcePath)) return false;
    require_once __DIR__ . '/utils.php';
    $config = include __DIR__ . '/../config/openai.php';
    $apiKey = trim($config['api_key'] ?? '');

    $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
    $templateHtml = '';

    if ($ext === 'docx') {
        $templateText = extract_docx_text($sourcePath);
        if ($templateText !== false) {
            $templateHtml = '<div>' . nl2br(htmlspecialchars($templateText)) . '</div>';
        }
    } elseif ($ext === 'pdf') {
        $templateText = extract_pdf_text($sourcePath);
        if ($templateText === false && !empty($apiKey)) {
            $templateText = grok_file_extract_text($sourcePath);
        }
        if ($templateText !== false) {
            $templateHtml = '<div>' . nl2br(htmlspecialchars($templateText)) . '</div>';
        }
    }

    // If we still don't have HTML, try to extract via Grok file upload when API key is present
    if (trim($templateHtml) === '' && !empty($apiKey)) {
        $extracted = grok_file_extract_text($sourcePath);
        if ($extracted !== false) {
            $templateHtml = '<div>' . nl2br(htmlspecialchars($extracted)) . '</div>';
        }
    }

    // If we have some HTML/text, ask Grok to convert/clean it into placeholders, else fall back to a simple placeholder template
    $finalHtml = '';
    if (trim($templateHtml) !== '' && !empty($apiKey)) {
        $try = grok_fill_template($templateHtml, ['name'=>'{{name}}','email'=>'{{email}}','phone'=>'{{phone}}','summary'=>'{{summary}}','education'=>'{{education}}','skills'=>'{{skills}}','experience'=>'{{experience}}','projects'=>'{{projects}}']);
        if ($try !== false) {
            $finalHtml = $try;
        } else {
            error_log('convert_template_via_grok: Grok refinement failed; falling back to basic placeholder conversion.');
        }
    }

    if (trim($finalHtml) === '') {
        // Final fallback: simple wrapping with placeholders if no Grok output
        if (trim($templateHtml) !== '') {
            $finalHtml = $templateHtml;
        } else {
            $finalHtml = "<div><h1>{{name}}</h1><p>{{summary}}</p><h3>Experience</h3><p>{{experience}}</p></div>";
        }
    }

    $dir = dirname($targetPath);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    file_put_contents($targetPath, $finalHtml);
    return is_file($targetPath);
}
