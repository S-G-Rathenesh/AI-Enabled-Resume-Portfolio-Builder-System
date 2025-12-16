<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/utils.php';
require_login();

// Composer autoload (optional)
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Utility modules
// Grok parser removed; do not include AI parsing modules.
// legacy: if (is_file(__DIR__ . '/utils/grok_parser.php')) require_once __DIR__ . '/utils/grok_parser.php';
if (is_file(__DIR__ . '/utils/docx_mapper.php'))
    require_once __DIR__ . '/utils/docx_mapper.php';
if (is_file(__DIR__ . '/utils/pdf_export.php'))
    require_once __DIR__ . '/utils/pdf_export.php';

// Legacy flow removed: this path is deprecated. Redirect users to the new builder.
header('Location: ' . base_url('resume/create_resume.php'));
exit;

// 1) Resolve template selection
$templateRaw = $_POST['template'] ?? '';
$templatesDir = __DIR__ . '/resume_templates';
$templatePath = '';
if (empty($templateRaw)) {
    set_flash('error', 'No template selected.');
    header('Location: ' . base_url('resume/create_resume.php'));
    exit;
}

$candidate = $templatesDir . '/' . basename($templateRaw);
if (is_file($candidate)) {
    $templatePath = $candidate;
} else {
    // search map by base name
    $map = get_templates_map($templatesDir);
    $key = basename($templateRaw);
    if (isset($map[$key])) {
        $entry = $map[$key];
        if (!empty($entry['html']))
            $templatePath = $entry['html'];
        elseif (!empty($entry['docx']))
            $templatePath = $entry['docx'];
    }
}

if (empty($templatePath) || !is_file($templatePath)) {
    set_flash('error', 'Template not found.');
    header('Location: ' . base_url('resume/create_resume.php'));
    exit;
}

// 2) Upload parsing removed: the builder is manual-only. Uploaded files are not auto-parsed.

// 3) Gather form inputs (user-entered) and normalize
$fields = ['name', 'email', 'phone', 'headline', 'summary', 'education', 'experience', 'skills', 'projects', 'linkedin', 'website'];
$posted = [];
foreach ($fields as $f) {
    $posted[$f] = trim((string) ($_POST[$f] ?? ''));
}

// 4) Merge: parsed upload takes precedence for populated fields, else use posted values
$structured = [];
foreach ($fields as $f) {
    if ($uploadedParsed && isset($parsed[$f]) && $parsed[$f] !== '') {
        $structured[$f] = $parsed[$f];
    } else {
        $structured[$f] = $posted[$f] ?? '';
    }
}

// Ensure arrays where appropriate
$structured['education'] = is_array($structured['education']) ? $structured['education'] : array_values(array_filter(array_map('trim', preg_split('/\r?\n+/', (string) $structured['education']))));
$structured['experience'] = is_array($structured['experience']) ? $structured['experience'] : array_values(array_filter(array_map('trim', preg_split('/\r?\n+/', (string) $structured['experience']))));
$structured['skills'] = is_array($structured['skills']) ? $structured['skills'] : array_values(array_filter(array_map('trim', preg_split('/[\,\r?\n]+/', (string) $structured['skills']))));
$structured['projects'] = is_array($structured['projects']) ? $structured['projects'] : array_values(array_filter(array_map('trim', preg_split('/\r?\n+/', (string) $structured['projects']))));

// 5) Build replacement map (HTML-safe strings for HTML templates, plain text for DOCX)
function html_escape_block($items)
{
    if (empty($items))
        return '';
    $out = '';
    foreach ($items as $it) {
        if (is_array($it)) {
            $parts = array_values($it);
            $line = implode(' — ', array_filter($parts));
            $out .= '<p>' . htmlspecialchars($line) . '</p>' . "\n";
            if (!empty($it['bullets']) && is_array($it['bullets'])) {
                $out .= '<ul>' . PHP_EOL;
                foreach ($it['bullets'] as $b)
                    $out .= '<li>' . htmlspecialchars($b) . '</li>' . PHP_EOL;
                $out .= '</ul>' . PHP_EOL;
            }
        } else {
            $out .= '<p>' . htmlspecialchars($it) . '</p>' . "\n";
        }
    }
    return $out;
}

$processed = [];
$processed['name'] = htmlspecialchars($structured['name'] ?? '');
$processed['email'] = htmlspecialchars($structured['email'] ?? '');
$processed['phone'] = htmlspecialchars($structured['phone'] ?? '');
$processed['headline'] = htmlspecialchars($structured['headline'] ?? '');
$processed['summary'] = nl2br(htmlspecialchars($structured['summary'] ?? ''));
$processed['education'] = html_escape_block($structured['education'] ?? []);
$processed['experience'] = html_escape_block($structured['experience'] ?? []);
$processed['skills'] = htmlspecialchars(implode(', ', $structured['skills'] ?? []));
$processed['projects'] = html_escape_block($structured['projects'] ?? []);

$outDir = __DIR__ . '/../generated_resumes';
if (!is_dir($outDir))
    @mkdir($outDir, 0755, true);
$userId = $_SESSION['user_id'] ?? 'guest';
$basename = 'resume_' . $userId . '_' . time();

$ext = strtolower(pathinfo($templatePath, PATHINFO_EXTENSION));
$docxLink = $htmlLink = $pdfLink = null;
$previewHtml = '';

if ($ext === 'html') {
    // Load HTML template and replace placeholders
    $tpl = file_get_contents($templatePath);
    foreach ($processed as $k => $v) {
        $tpl = str_replace('{{' . $k . '}}', $v, $tpl);
    }
    // cleanup empty tags
    $tpl = preg_replace('/<p>\s*<\/p>/', '', $tpl);

    $filenameHtml = $basename . '.html';
    $pathHtml = $outDir . '/' . $filenameHtml;
    file_put_contents($pathHtml, $tpl);
    $htmlLink = base_url('download_resume.php') . '?file=' . rawurlencode('generated_resumes/' . $filenameHtml);
    $previewHtml = $tpl;
    // Generate PDF
    $pdfPath = $outDir . '/' . $basename . '.pdf';
    if (function_exists('html_to_pdf')) {
        if (html_to_pdf($tpl, $pdfPath)) {
            $pdfLink = base_url('download_resume.php') . '?file=' . rawurlencode('generated_resumes/' . basename($pdfPath));
        }
    }

} elseif ($ext === 'docx') {
    // Build placeholders for DOCX mapper (plain text)
    $toPlain = function ($items) {
        if (empty($items))
            return '';
        $out = '';
        foreach ($items as $it) {
            if (is_array($it)) {
                $parts = [];
                if (!empty($it['role']))
                    $parts[] = $it['role'];
                if (!empty($it['company']))
                    $parts[] = $it['company'];
                if (!empty($it['period']))
                    $parts[] = $it['period'];
                $out .= implode(' – ', $parts) . "\n";
                if (!empty($it['bullets']) && is_array($it['bullets'])) {
                    foreach ($it['bullets'] as $b)
                        $out .= "• " . $b . "\n";
                }
                $out .= "\n";
            } else {
                $out .= $it . "\n";
            }
        }
        return trim($out);
    };

    $placeholders = [
        'name' => $structured['name'] ?? '',
        'email' => $structured['email'] ?? '',
        'phone' => $structured['phone'] ?? '',
        'headline' => $structured['headline'] ?? '',
        'summary' => is_array($structured['summary']) ? implode("\n", $structured['summary']) : ($structured['summary'] ?? ''),
        'education' => $toPlain($structured['education'] ?? []),
        'experience' => $toPlain($structured['experience'] ?? []),
        'skills' => implode(', ', $structured['skills'] ?? []),
    ];

    $target = $outDir . '/' . $basename . '.docx';
    $ok = (function_exists('replace_docx_placeholders')) ? replace_docx_placeholders($templatePath, $placeholders, $target) : copy($templatePath, $target);
    if (!$ok) {
        set_flash('error', 'Failed to generate DOCX');
        header('Location: ' . base_url('resume/create_resume.php'));
        exit;
    }
    $docxLink = base_url('download_resume.php') . '?file=' . rawurlencode('generated_resumes/' . basename($target));

    // simple preview
    $previewHtml = '<div class="resume"><h1>' . $processed['name'] . '</h1><div class="contact">' . ($processed['email'] ? '<span>' . $processed['email'] . '</span> ' : '') . ($processed['phone'] ? '<span>' . $processed['phone'] . '</span> ' : '') . '</div>';
    if (!empty($processed['headline']))
        $previewHtml .= '<h3>' . $processed['headline'] . '</h3>';
    if (!empty($processed['summary']))
        $previewHtml .= '<section><h4>Summary</h4>' . $processed['summary'] . '</section>';
    if (!empty($processed['education']))
        $previewHtml .= '<section><h4>Education</h4>' . $processed['education'] . '</section>';
    if (!empty($processed['experience']))
        $previewHtml .= '<section><h4>Experience</h4>' . $processed['experience'] . '</section>';
    if (!empty($processed['projects']))
        $previewHtml .= '<section><h4>Projects</h4>' . $processed['projects'] . '</section>';
    if (!empty($processed['skills']))
        $previewHtml .= '<section><h4>Skills</h4><p>' . $processed['skills'] . '</p></section>';
    $previewHtml .= '</div>';

    $htmlFile = $basename . '.html';
    file_put_contents($outDir . '/' . $htmlFile, '<!doctype html><html><head><meta charset="utf-8"></head><body>' . $previewHtml . '</body></html>');
    $htmlLink = base_url('download_resume.php') . '?file=' . rawurlencode('generated_resumes/' . $htmlFile);

    $pdfPath = $outDir . '/' . $basename . '.pdf';
    if (function_exists('html_to_pdf')) {
        if (html_to_pdf(file_get_contents($outDir . '/' . $htmlFile), $pdfPath)) {
            $pdfLink = base_url('download_resume.php') . '?file=' . rawurlencode('generated_resumes/' . basename($pdfPath));
        }
    }

} else {
    set_flash('error', 'Unsupported template type');
    header('Location: ' . base_url('resume/create_resume.php'));
    exit;
}

$_SESSION['generated_resume'] = ['docx' => $docxLink, 'html' => $htmlLink, 'pdf' => $pdfLink];

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Resume Generated</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  <style>.actions .btn{display:inline-block;padding:8px 12px;background:#1976d2;color:#fff;border-radius:4px;text-decoration:none;margin-right:8px}.actions .btn-ghost{background:transparent;color:#444;border:1px solid #ccc;padding:8px 12px;border-radius:4px;text-decoration:none}</style>
</head>
<body>
  <div class="container">
    <h2>Resume Generated</h2>
    <div class="actions">
      <?php if (!empty($docxLink)): ?>
            <a class="btn" href="<?php echo htmlspecialchars($docxLink); ?>">Download DOCX</a>
      <?php endif; ?>
      <?php if (!empty($htmlLink)): ?>
            <a class="btn" href="<?php echo htmlspecialchars($htmlLink); ?>">Download HTML</a>
            <a class="btn" href="<?php echo htmlspecialchars($htmlLink); ?>" target="_blank">Open HTML</a>
      <?php endif; ?>
      <?php if (!empty($pdfLink)): ?>
            <a class="btn" href="<?php echo htmlspecialchars($pdfLink); ?>">Download PDF</a>
      <?php endif; ?>
      <a class="btn-ghost" href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back</a>
    </div>
    <hr>
    <h3>Preview</h3>
    <div style="border:1px solid #ccc;padding:10px;background:#fff">
      <?php echo $previewHtml ?: '<p>No preview available.</p>'; ?>
    </div>
  </div>
</body>
</html>
 
