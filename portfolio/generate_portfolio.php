<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/openai.php';
require_once __DIR__ . '/../resume/utils.php';
require_once __DIR__ . '/../resume/grok_client.php';
require_login();

// Load centralized config
$config = include __DIR__ . '/../config/openai.php';
$apiKey = trim($config['api_key'] ?? '');

// Logging helper (safe path)
function log_grok($msg)
{
  $logDir = __DIR__ . '/../logs';
  if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
  $logFile = $logDir . '/grok.log';
  $time = date('Y-m-d H:i:s');
  @file_put_contents($logFile, "[$time] " . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Find first .html file inside a theme folder. Accepts a path relative to project root or an absolute path.
function findThemeTemplate($themePath)
{
  // Resolve relative path (project root is one level up from this file)
  $candidate = $themePath;
  if (!preg_match('#^(?:[A-Za-z]:|\\/|/)#', $candidate)) {
    $candidate = realpath(__DIR__ . '/../' . $themePath) ?: (__DIR__ . '/../' . $themePath);
  }

  if (!is_dir($candidate)) {
    log_grok("findThemeTemplate: missing theme folder: {$candidate}");
    return false;
  }

  $files = @scandir($candidate);
  if ($files === false) {
    log_grok("findThemeTemplate: failed to scandir folder: {$candidate}");
    return false;
  }

  foreach ($files as $f) {
    if ($f === '.' || $f === '..') continue;
    $full = $candidate . DIRECTORY_SEPARATOR . $f;
    if (is_file($full)) {
      $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
      if ($ext === 'html') {
        log_grok("findThemeTemplate: found template: {$full}");
        return $full;
      }
    }
  }

  log_grok("findThemeTemplate: no .html file found in {$candidate}");
  return false;
}

// Support two flows:
// 1) legacy: ?resume_id=...&theme=... (resume parsed & saved in DB)
// 2) upload flow: session contains resume_raw_text and selected_theme -> generate via Grok
$resume_id = $_GET['resume_id'] ?? null;
$theme = $_GET['theme'] ?? 'theme1';

// If an uploaded file was saved in session by upload_resume.php, send the file + theme HTML to Grok
if (!empty($_SESSION['uploaded_resume_tmp']) && is_file($_SESSION['uploaded_resume_tmp'])) {
  $tmpPath = $_SESSION['uploaded_resume_tmp'];
  $theme = $_SESSION['selected_theme'] ?? $theme;

  // Normalize/sanitize theme name to a safe folder name
  $theme_folder = preg_replace('/[^a-zA-Z0-9_\-]/', '', basename($theme));
  // Build the theme folder path relative to project root as requested
  $themeFolder = 'portfolio/themes/' . $theme_folder;
  // Prefer index.html inside theme folder, otherwise pick first .html
  $indexPath = realpath(__DIR__ . '/../' . $themeFolder . '/index.html') ?: (__DIR__ . '/../' . $themeFolder . '/index.html');
  if (is_file($indexPath)) {
    $templateFile = $indexPath;
    log_grok("generate_portfolio: using index.html for theme {$theme_folder}: {$templateFile}");
  } else {
    $templateFile = findThemeTemplate($themeFolder);
  }

  if ($templateFile === false) {
    // Friendly message and do not break execution
    $msg = 'No HTML template found in this theme folder.';
    echo '<!doctype html><html><head><meta charset="utf-8"><title>Template Missing</title></head><body>';
    echo '<div style="padding:20px;font-family:Arial,Helvetica,sans-serif">';
    echo '<h2>' . htmlspecialchars($msg) . '</h2>';
    echo '<p>Please ensure the theme folder contains at least one <code>.html</code> file.</p>';
    echo '<p><a href="' . base_url('dashboard/dashboard.php') . '">Back to dashboard</a></p>';
    echo '</div></body></html>';
    // cleanup uploaded tmp file and session entries
    @unlink($tmpPath);
    unset($_SESSION['uploaded_resume_tmp']);
    unset($_SESSION['selected_theme']);
    exit;
  }

  $theme_html = file_get_contents($templateFile);

  // Attempt to extract resume text locally or via Grok, then parse into structured fields
  // Prefer text extracted at upload time if available
  $extracted = '';
  if (!empty($_SESSION['uploaded_resume_text'])) {
    $extracted = $_SESSION['uploaded_resume_text'];
  } else {
    // Try local DOCX/PDF extraction using helpers
    $extTmp = strtolower(pathinfo($tmpPath, PATHINFO_EXTENSION));
    if (in_array($extTmp, ['docx'])) {
      $extracted = extract_docx_text($tmpPath) ?: '';
      if ($extracted === '' && !empty($apiKey)) $extracted = grok_file_extract_text($tmpPath) ?: '';
    } elseif (in_array($extTmp, ['pdf'])) {
      $extracted = extract_pdf_text($tmpPath) ?: '';
      if ($extracted === '' && !empty($apiKey)) $extracted = grok_file_extract_text($tmpPath) ?: '';
    } else {
      $extracted = file_get_contents($tmpPath);
    }
  }

  $ai_unavailable_msg = '';

  // Try to get structured JSON from Grok
  $structured = false;
  if (!empty($apiKey)) {
    $structured = grok_extract_structured_resume($extracted);
    if (is_array($structured) && isset($structured['error'])) {
      if ($structured['error'] === 'invalid_api_key') {
        // invalid API key - show friendly message and skip AI
        log_grok('generate_portfolio: Invalid API key when calling Grok.');
        $ai_unavailable_msg = 'Invalid API key for AI parsing.';
        $structured = false;
      } elseif ($structured['error'] === 'insufficient_credits') {
        // account forbidden / out of credits
        log_grok('generate_portfolio: Grok reported insufficient credits/forbidden: ' . substr($structured['raw'] ?? '', 0, 200));
        $ai_unavailable_msg = 'AI parsing disabled: account has no credits or is forbidden. Using best-effort extraction.';
        $structured = false;
      }
    } elseif ($structured !== false) {
      log_grok('generate_portfolio: Grok returned structured JSON: ' . substr(json_encode($structured), 0, 2000));
    } else {
      log_grok('generate_portfolio: Grok failed to return structured JSON; will fallback to heuristic parsing.');
      $ai_unavailable_msg = 'AI parsing unavailable, using best-effort extraction.';
    }
  } else {
    log_grok('generate_portfolio: API key missing; skipping Grok structured extraction.');
    $ai_unavailable_msg = 'AI parsing unavailable, using best-effort extraction.';
  }

  // Map Grok output or fallback heuristics into expected $data array
  $data = [
    'name' => '', 'title' => '', 'summary' => '', 'skills' => '', 'experience' => '', 'projects' => '', 'education' => '', 'contact' => '', 'profile_image' => ''
  ];

  if ($structured !== false && is_array($structured)) {
    // Normalize fields: accept strings or arrays
    foreach (['name','title','summary','skills','experience','projects','education','contact','profile_image'] as $k) {
      if (isset($structured[$k])) {
        $v = $structured[$k];
        if (is_array($v)) {
          // join arrays with double newlines for readability
          $data[$k] = implode("\n\n", array_map(function($it){ return is_scalar($it)?$it:json_encode($it); }, $v));
        } else {
          $data[$k] = (string)$v;
        }
      }
    }
  } else {
    // Heuristic fallback parsing
    // Extract email
    $email = '';
    if (preg_match('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $extracted, $m)) { $email = $m[0]; }
    // Extract phone
    $phone = '';
    if (preg_match('/(\+?\d[\d\s().-]{6,}\d)/', $extracted, $m2)) { $phone = trim($m2[0]); }
    // Name: first non-empty line
    $lines = preg_split('/\r?\n/', trim($extracted));
    $nameGuess = '';
    foreach ($lines as $ln) { $ln = trim($ln); if ($ln !== '') { $nameGuess = $ln; break; } }
    $summaryGuess = substr(trim($extracted), 0, 600);
    $data['name'] = $nameGuess;
    $data['contact'] = trim(($email ? $email . ($phone? ' | '.$phone : '') : $phone));
    $data['summary'] = $summaryGuess;
    // For skills/experience/projects/education, try to find sections by headers
    $lower = strtolower($extracted);
    // simple split by keywords
    $data['skills'] = '';
    if (strpos($lower, 'skills') !== false) {
      if (preg_match('/skills[:\s-\n]+([^\n\r]{20,300})/si', $extracted, $ms)) { $data['skills'] = trim($ms[1]); }
    }
    $data['experience'] = '';
    if (strpos($lower, 'experience') !== false) {
      if (preg_match('/experience[:\s-\n]+([\s\S]{20,2000})/si', $extracted, $me)) { $data['experience'] = trim($me[1]); }
    }
    $data['education'] = '';
    if (strpos($lower, 'education') !== false) {
      if (preg_match('/education[:\s-\n]+([\s\S]{20,1000})/si', $extracted, $med)) { $data['education'] = trim($med[1]); }
    }
    $data['projects'] = '';
    if (strpos($lower, 'project') !== false) {
      if (preg_match('/projects?[:\s-\n]+([\s\S]{20,1000})/si', $extracted, $mp)) { $data['projects'] = trim($mp[1]); }
    }
    // If all heuristics empty, set experience to the extracted text
    if ($data['experience'] === '' && $data['skills'] === '' && $data['education'] === '') {
      $data['experience'] = trim($extracted);
    }
  }

  // Now fill the template safely per user's requested fillTemplate behavior
  function fillTemplateForPortfolio($template, $data) {
    foreach ($data as $key => $value) {
      $template = str_replace('{{' . $key . '}}', nl2br($value), $template);
    }
    return $template;
  }

  $finalHtml = fillTemplateForPortfolio($theme_html, $data);

  // Save output and show download/view links
  $user_folder = __DIR__ . '/../uploads'; if (!is_dir($user_folder)) @mkdir($user_folder,0755,true);
  $file_name = 'generated_portfolio_' . $_SESSION['user_id'] . '_' . time() . '.html';
  $file_path = $user_folder . '/' . $file_name;
  file_put_contents($file_path, $finalHtml);

  // Cleanup: remove temp uploaded file and clear session entries
  @unlink($tmpPath);
  unset($_SESSION['uploaded_resume_tmp']);
  unset($_SESSION['selected_theme']);

  // Render a simple page with links to view/download
  ?>
  <!doctype html>
  <html>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Generated Portfolio</title>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  </head>
  <body>
    <div class="container">
      <h2>Portfolio Generated</h2>
      <p><?php echo htmlspecialchars($ai_unavailable_msg); ?></p>
      <div class="actions">
        <a class="btn" href="<?php echo base_url('uploads/' . $file_name); ?>" target="_blank">View</a>
        <a class="btn" href="<?php echo base_url('uploads/' . $file_name); ?>" download>Download</a>
        <a class="btn" href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back</a>
      </div>
      <hr>
      <h3>Preview</h3>
      <iframe style="width:100%;height:600px;border:1px solid #ccc" src="<?php echo base_url('uploads/' . $file_name); ?>"></iframe>
    </div>
  </body>
  </html>
  <?php
  exit;
}

// Legacy flow: resume_id present -> render using stored parsed JSON and theme template
if ($resume_id) {
  $stmt = $pdo->prepare('SELECT * FROM resumes WHERE resume_id = ? AND user_id = ?');
  $stmt->execute([$resume_id, $_SESSION['user_id']]);
  $resume = $stmt->fetch();
  if (!$resume) { echo 'Resume not found'; exit; }

  $data = json_decode($resume['data'], true);

  // Legacy flow: normalize theme folder and ensure template exists
  $theme_folder = preg_replace('/[^a-zA-Z0-9_\-]/', '', basename($theme));
  $themeFolder = 'portfolio/themes/' . $theme_folder;
  $templateFile = findThemeTemplate($themeFolder);

  if ($templateFile === false) {
    echo '<!doctype html><html><head><meta charset="utf-8"><title>Template Missing</title></head><body>';
    echo '<div style="padding:20px;font-family:Arial,Helvetica,sans-serif">';
    echo '<h2>No HTML template found in this theme folder.</h2>';
    echo '<p><a href="' . base_url('dashboard/dashboard.php') . '">Back to dashboard</a></p>';
    echo '</div></body></html>';
    exit;
  }

  $html = file_get_contents($templateFile);

  // Attempt to use Grok to merge structured resume data into the template
  if (!empty($apiKey) && function_exists('grok_fill_template')) {
    $grokPayload = $data;
    // add instruction so Grok knows what to do
    $grokPayload['instruction'] = 'Fill this theme template using these resume details';
    $grokResult = grok_fill_template($html, $grokPayload);
    if ($grokResult !== false) {
      log_grok("generate_portfolio: Grok response for resume_id {$resume_id}: " . substr(strip_tags($grokResult), 0, 1000));
      $html = $grokResult;
    } else {
      log_grok("generate_portfolio: Grok failed for resume_id {$resume_id}, falling back to template placeholders.");
      // fall back: attempt simple placeholder replacement if common keys exist
      foreach ($data as $k => $v) {
        if (!is_scalar($v)) continue;
        $html = str_replace('{{' . $k . '}}', htmlspecialchars($v), $html);
      }
    }
  } else {
    log_grok("generate_portfolio: Grok not available or API key missing for resume_id {$resume_id}");
    foreach ($data as $k => $v) {
      if (!is_scalar($v)) continue;
      $html = str_replace('{{' . $k . '}}', htmlspecialchars($v), $html);
    }
  }

  // Save generated html into uploads for download
  $user_folder = __DIR__ . '/../uploads';
  if (!is_dir($user_folder)) @mkdir($user_folder, 0755, true);
  $file_name = 'generated_portfolio_' . $resume_id . '.html';
  $file_path = $user_folder . '/' . $file_name;
  file_put_contents($file_path, $html);

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Generated Portfolio</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
</head>
<body>
  <div class="container">
    <h2>Portfolio Generated</h2>
    <p>You can view, edit or download your generated portfolio below.</p>
    <div class="actions">
      <a class="btn" href="<?php echo base_url('uploads/' . $file_name); ?>" target="_blank">View</a>
      <a class="btn" href="<?php echo base_url('uploads/' . $file_name); ?>" download>Download</a>
      <a class="btn" href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back</a>
    </div>
    <hr>
    <h3>Preview</h3>
    <iframe style="width:100%;height:600px;border:1px solid #ccc" src="<?php echo base_url('uploads/' . $file_name); ?>"></iframe>
  </div>
</body>
</html>
  <?php
  // close the legacy if block
  }

