<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$user_id = $_SESSION['user_id'];

// Get user's theme preference
$user_theme = $_SESSION['theme_mode'] ?? 'light';
try {
    $stmt = $pdo->prepare('SELECT meta_value FROM user_meta WHERE user_id = ? AND meta_key = ? LIMIT 1');
    $stmt->execute([$user_id, 'theme_mode']);
    $result = $stmt->fetch();
    if ($result) {
        $user_theme = $result['meta_value'];
    }
} catch (Throwable $e) {
    // Table doesn't exist, use session fallback
}

$stmt = $pdo->prepare('SELECT resume_id, title, created_at FROM resumes WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user_id]);
$resumes = $stmt->fetchAll();

// Load templates (DB first, fallback to manifest)
$templates = [];
try {
    $stmt = $pdo->query('SELECT template_id as id, template_name as title, preview_image, file_name as file_path, created_at FROM resume_templates ORDER BY created_at DESC');
    $templates = $stmt->fetchAll();
} catch (Throwable $e) {
    $templatesManifest = __DIR__ . '/../assets/templates/templates.json';
    if (is_file($templatesManifest)) {
        $json = file_get_contents($templatesManifest);
        $templates = json_decode($json, true) ?: [];
    }
}

// If no templates found in DB/manifest, fallback to scanning resume_templates folders
if (empty($templates)) {
  $candidates = [
    __DIR__ . '/../resume/resume_templates',
    __DIR__ . '/../resume_templates',
    __DIR__ . '/../templates',
  ];
  $found = [];
  foreach ($candidates as $cand) {
    if (!is_dir($cand)) continue;
    $entries = scandir($cand);
    foreach ($entries as $entry) {
      if ($entry === '.' || $entry === '..') continue;
      $full = $cand . DIRECTORY_SEPARATOR . $entry;
      if (!is_dir($full)) continue;
      // try to find preview image
      $preview = null;
      foreach (['preview.png','preview.jpg','preview.jpeg','preview.webp'] as $p) {
        if (is_file($full . DIRECTORY_SEPARATOR . $p)) { $preview = 'resume/resume_templates/' . rawurlencode($entry) . '/' . $p; break; }
      }
      $cfg = $full . DIRECTORY_SEPARATOR . 'config.json';
      $title = $entry;
      $desc = 'Resume template';
      if (is_file($cfg)) {
        $j = @json_decode(@file_get_contents($cfg), true);
        if (is_array($j)) {
          if (!empty($j['name'])) $title = $j['name'];
          if (!empty($j['description'])) $desc = $j['description'];
        }
      }
      $found[] = [
        'id' => $entry,
        'title' => $title,
        'name' => $title,
        'description' => $desc,
        'preview_image' => $preview,
        'created_at' => date('Y-m-d H:i:s', filemtime($full) ?: time()),
      ];
    }
    if (!empty($found)) break; // prefer first candidate
  }
  if (!empty($found)) $templates = $found;
}

?>
<!doctype html>
<html class="h-full" data-theme="<?php echo htmlspecialchars($user_theme); ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard — Resume Builder</title>
  <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/dashboard.css'); ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --bg-primary: #F8FAFF;
      --bg-secondary: #FFFFFF;
      --text-primary: #111827;
      --text-secondary: #6B7280;
      --border: #E5E7EB;
    }
    html[data-theme="dark"] {
      --bg-primary: #1A1F35;
      --bg-secondary: #262E45;
      --text-primary: #E8EDF7;
      --text-secondary: #B8C5D6;
      --border: #3D4556;
    }
    body { background: var(--bg-primary); color: var(--text-primary); font-family: Inter, ui-sans-serif, system-ui, Segoe UI, Roboto, Arial; transition: background-color 0.3s ease, color 0.3s ease; }
    .nav-item { transition: all .18s ease; color: var(--text-primary); }
    .nav-item:hover { background: var(--bg-secondary); color: var(--text-primary); }
    .card { background: var(--bg-secondary); }
    .text-slate-700 { color: var(--text-primary) !important; }
    .text-slate-500 { color: var(--text-secondary) !important; }
    .text-slate-400 { color: var(--text-secondary) !important; }
    .text-slate-600 { color: var(--text-secondary) !important; }
    .hover\:bg-slate-100:hover { background-color: var(--bg-secondary) !important; }
    .hover\:text-slate-900:hover { color: var(--text-primary) !important; }
  </style>
</head>
<body class="min-h-screen">

  <div class="flex">
    <!-- Sidebar -->
    <nav id="sidebar" class="fixed z-50 left-0 top-0 h-screen w-64 shadow-lg transform transition-transform duration-300 -translate-x-full md:translate-x-0" style="background:var(--bg-secondary);color:var(--text-primary)">
      <div class="h-full flex flex-col">
        <div class="p-6">
          <a href="#" class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-sky-500 to-indigo-600 text-white rounded flex items-center justify-center font-bold">RB</div>
            <div>
              <div class="text-lg font-semibold">Resume Builder</div>
              <div class="text-sm text-slate-500">Welcome back</div>
            </div>
          </a>
        </div>

        <div class="flex-1 px-2 space-y-1">
          <a href="<?php echo base_url('dashboard/dashboard.php'); ?>" class="block nav-item px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-slate-100 hover:text-slate-900">
            <i class="fa fa-home mr-3"></i> Dashboard
          </a>
          <a href="<?php echo base_url('dashboard/dashboard.php') . '#my-resumes'; ?>" class="block nav-item px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-slate-100 hover:text-slate-900">
            <i class="fa fa-file-lines mr-3"></i> My Resumes
          </a>
          <a href="<?php echo base_url('dashboard/dashboard.php') . '#templates'; ?>" class="block nav-item px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-slate-100 hover:text-slate-900">
            <i class="fa fa-th mr-3"></i> Templates
          </a>
          <a href="<?php echo base_url('portfolio/gallery.php'); ?>" class="block nav-item px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-slate-100 hover:text-slate-900">
            <i class="fa fa-wand-magic-sparkles mr-3"></i> Portfolio Templates
          </a>
          <a href="<?php echo base_url('portfolio/choose_theme.php'); ?>" class="block nav-item px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-slate-100 hover:text-slate-900">
            <i class="fa fa-image mr-3"></i> My Portfolio
          </a>
          <a href="#" class="block nav-item px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-slate-100 hover:text-slate-900">
            <i class="fa fa-robot mr-3"></i> AI Suggestions
          </a>
          <a href="#" class="block nav-item px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-slate-100 hover:text-slate-900">
            <i class="fa fa-save mr-3"></i> Saved Drafts
          </a>
          <a href="<?php echo base_url('dashboard/settings.php'); ?>" class="block nav-item px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-slate-100 hover:text-slate-900">
            <i class="fa fa-gear mr-3"></i> Settings
          </a>
        </div>

        <div class="p-4">
          <a href="<?php echo base_url('auth/logout.php'); ?>" class="block px-3 py-2 rounded-lg mx-2 text-slate-700 hover:bg-red-50 hover:text-red-600 flex items-center gap-3">
            <i class="fa fa-door-open"></i> Logout
          </a>
        </div>
      </div>
    </nav>

    <!-- Content -->
    <section class="flex-1 p-6 md:ml-64">
      <div class="max-w-7xl mx-auto">
        <header class="flex items-center justify-between mb-6">
          <div class="flex items-center gap-3">
            <button id="menu-toggle" class="md:hidden p-2 rounded shadow" style="background:var(--bg-secondary);color:var(--text-primary)"><i class="fa fa-bars"></i></button>
            <div>
              <h1 class="text-2xl font-poppins font-bold" style="color:var(--text-primary)">Templates</h1>
              <p class="text-slate-500 mt-1">Choose a resume template and start editing — fast and beautiful.</p>
            </div>
          </div>
          <div class="flex items-center gap-4">
            <div class="text-right">
              <div class="text-sm text-slate-500">Welcome</div>
              <div class="font-medium"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
            </div>
          </div>
        </header>

        <section class="mb-8">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="p-6 rounded-xl shadow-sm hover:shadow-md transition-all duration-300 transform hover:scale-105 cursor-default" style="background:var(--bg-secondary)">
              <div class="flex items-center justify-between">
                <div>
                  <div class="text-sm font-medium" style="color:var(--text-secondary)">Total Resumes</div>
                  <div class="text-3xl font-bold mt-3 text-sky-600"><span id="resumesCount"><?php echo count($resumes); ?></span></div>
                </div>
                <div class="text-4xl opacity-20"><i class="fa fa-file-lines"></i></div>
              </div>
            </div>
            <div class="p-6 rounded-xl shadow-sm hover:shadow-md transition-all duration-300 transform hover:scale-105 cursor-default" style="background:var(--bg-secondary)">
              <div class="flex items-center justify-between">
                <div>
                  <div class="text-sm font-medium" style="color:var(--text-secondary)">Available Templates</div>
                  <div class="text-3xl font-bold mt-3 text-indigo-600"><?php echo count($templates); ?></div>
                </div>
                <div class="text-4xl opacity-20"><i class="fa fa-th"></i></div>
              </div>
            </div>
          </div>
        </section>

        <section id="templates" class="mt-12 mb-12">
          <div class="mb-6">
            <h2 class="text-2xl font-poppins font-bold" style="color:var(--text-primary)">Template Gallery</h2>
            <p class="text-sm mt-1" style="color:var(--text-secondary)">Choose a professional resume template and customize it with your information. Click a template to preview or use it to start editing.</p>
          </div>

          <div id="templatesGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($templates as $tpl) {
                $tid = $tpl['id'] ?? ($tpl['title'] ?? 'template');
                $title = $tpl['title'] ?? ($tpl['name'] ?? $tid);
                $label = $tpl['category'] ?? 'Free';

                // Try to load rich preview if template.json is present
                $tplDir = realpath(__DIR__ . '/../resume/resume_templates/' . $tid);
                $previewHtml = null;
                $themeClass = '';
                if ($tplDir && is_dir($tplDir)) {
                    $tplJson = $tplDir . DIRECTORY_SEPARATOR . 'template.json';
                    if (is_file($tplJson)) {
                        $tj = @json_decode(@file_get_contents($tplJson), true);
                        if (is_array($tj) && !empty($tj['sections'])) {
                            $s = $tj['sections'];
                            // build inline preview block
                            $name = htmlspecialchars($s['name'] ?? $title);
                            $position = htmlspecialchars($s['title'] ?? ($s['headline'] ?? ''));
                            $summary = htmlspecialchars($s['summary'] ?? '');
                            $skills = $s['skills'] ?? '';
                            $education = htmlspecialchars($s['education'] ?? '');
                            $contact = htmlspecialchars($s['contact'] ?? '');
                            $links = $s['links'] ?? [];
                            $theme = intval(preg_replace('/[^0-9]/','', $tid)) ?: rand(1,10);
                            $themeClass = 'theme-' . (($theme%10)?:10);
                            ob_start();
                            ?>
                            <div class="template-preview <?php echo $themeClass; ?>">
                              <h3><?php echo $name; ?></h3>
                              <div class="title"><?php echo $position; ?></div>
                              <div class="contact"><?php echo $contact; ?></div>
                              <p class="summary"><?php echo $summary; ?></p>
                              <?php if (!empty($skills)): ?>
                                <div style="margin-top:8px">
                                  <?php foreach (preg_split('/[•,]/', $skills) as $sk){ $sk=trim($sk); if(!$sk) continue; ?>
                                    <span style="display:inline-block;background:var(--bg-primary);color:var(--text-primary);padding:6px 8px;border-radius:999px;margin-right:6px;font-size:12px;border:1px solid var(--border)"><?php echo htmlspecialchars($sk); ?></span>
                                  <?php } ?>
                                </div>
                              <?php endif; ?>
                              <?php if (!empty($education)): ?>
                                <div style="margin-top:8px;font-size:12px;color:var(--text-secondary)"><?php echo $education; ?></div>
                              <?php endif; ?>
                              <?php if (!empty($links) && is_array($links)): ?>
                                <div style="margin-top:8px;font-size:12px;color:var(--text-secondary)">
                                  <?php foreach ($links as $lnk){ echo '<a href="'.htmlspecialchars($lnk).'" target="_blank" style="margin-right:8px;color:#5DADE2;text-decoration:none">'.htmlspecialchars(preg_replace('#https?://#','',$lnk)).'</a>'; } ?>
                                </div>
                              <?php endif; ?>
                            </div>
                            <?php
                            $previewHtml = ob_get_clean();
                        }
                    }
                }
            ?>
            <article class="template-card dashboard-fade" data-template-id="<?php echo htmlspecialchars($tid); ?>" data-tooltip="<?php echo htmlspecialchars($title); ?>">
              <a class="template-link" href="<?php echo base_url('editor/builder/editor.php') . '?template=' . rawurlencode($tid); ?>">
                <div class="template-thumb">
                  <?php if ($previewHtml): ?>
                    <?php echo $previewHtml; ?>
                  <?php else: ?>
                    <?php
                      // fallback SVG
                      $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 720 480"><rect width="100%" height="100%" fill="#f8fafc"/><rect x="24" y="24" width="672" height="432" rx="10" fill="#fff" stroke="#eef2ff"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#cbd5e1" font-size="20">Preview</text></svg>';
                      echo '<img src="data:image/svg+xml;utf8,'.rawurlencode($svg).'" alt="'.htmlspecialchars($title).'">';
                    ?>
                  <?php endif; ?>
                </div>
                <div class="template-body">
                  <div class="template-title"><?php echo htmlspecialchars($title); ?></div>
                  <div class="template-desc"><?php echo htmlspecialchars($tpl['description'] ?? $tpl['name'] ?? 'Modern resume template'); ?></div>
                </div>
              </a>
                <div class="template-actions">
                <a class="btn btn-primary" href="<?php echo base_url('editor/builder/editor.php') . '?template=' . rawurlencode($tid); ?>">Use Template</a>
              </div>
            </article>
            <?php } ?>
          </div>
        </section>

        <section id="my-resumes" class="mt-12 mb-12">
          <div class="mb-6">
            <h2 class="text-2xl font-poppins font-bold" style="color:var(--text-primary)">Your Resumes</h2>
            <p class="text-sm mt-1" style="color:var(--text-secondary)"><?php echo count($resumes) > 0 ? 'Manage and edit your saved resumes' : 'Create your first resume using a template'; ?></p>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (empty($resumes)): ?>
                <div class="p-8 rounded-xl shadow-sm text-center col-span-full py-12" style="background:var(--bg-secondary)">
                  <div class="text-4xl mb-4 opacity-40"><i class="fa fa-file-circle-plus"></i></div>
                  <div style="color:var(--text-secondary)">No resumes yet. Start by choosing a template above.</div>
                </div>
              <?php else: foreach ($resumes as $r): ?>
                <div class="rounded-xl shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden resume-row group" style="background:var(--bg-secondary)" data-id="<?php echo (int)$r['resume_id']; ?>">
                  <div class="p-5 bg-gradient-to-r from-sky-500 to-indigo-600 text-white h-20 flex items-center">
                    <div>
                      <div class="font-bold text-lg truncate"><?php echo htmlspecialchars($r['title']); ?></div>
                      <div class="text-xs opacity-80"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></div>
                    </div>
                  </div>
                  <div class="p-5">
                    <div class="flex gap-2">
                      <a class="flex-1 px-3 py-2 rounded-lg text-sm font-medium transition-colors text-center" style="background:var(--bg-primary);color:var(--text-primary)" href="<?php echo base_url('resume/edit_resume.php') . '?id=' . $r['resume_id']; ?>"><i class="fa fa-pen-to-square mr-1"></i> Edit</a>
                      <a class="flex-1 px-3 py-2 rounded-lg text-sm font-medium transition-colors text-center" style="background:var(--bg-primary);color:var(--text-secondary)" href="<?php echo base_url('resume/resume_preview.php') . '?id=' . $r['resume_id']; ?>" target="_blank"><i class="fa fa-eye mr-1"></i> Preview</a>
                      <button class="px-3 py-2 rounded-lg bg-red-50 text-red-600 text-sm font-medium hover:bg-red-100 transition-colors delete-resume-btn" data-id="<?php echo (int)$r['resume_id']; ?>" title="Delete"><i class="fa fa-trash"></i></button>
                    </div>
                  </div>
                </div>
              <?php endforeach; endif; ?>
          </div>
        </section>
      </div>
    </section>
  </div>

  <script src="<?php echo base_url('assets/js/dashboard_templates.js'); ?>"></script>
  
  <script>
    // Apply theme from localStorage or session
    function applyTheme() {
      const stored = localStorage.getItem('resume-builder-theme');
      const htmlTheme = document.documentElement.getAttribute('data-theme');
      const theme = stored || htmlTheme || 'light';
      if (['light', 'dark'].includes(theme)) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('resume-builder-theme', theme);
      }
    }
    
    // Apply theme on load
    document.addEventListener('DOMContentLoaded', applyTheme);
    applyTheme();
  </script>
  <script>
    // Sidebar toggle for mobile
    document.getElementById('menu-toggle').addEventListener('click', () => {
      document.getElementById('sidebar').classList.toggle('-translate-x-full');
    });
  </script>
    <script>
      // Delete resume via AJAX
      document.querySelectorAll('.delete-resume-btn').forEach(btn=>{
        btn.addEventListener('click', async (ev)=>{
          const id = btn.getAttribute('data-id');
          if (!id) return;
          if (!confirm('Delete this resume? This action cannot be undone.')) return;
          try {
            const res = await fetch('<?php echo base_url('api/delete_resume.php'); ?>', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id: id }) });
            const j = await res.json();
            if (j.success) {
              const row = document.querySelector('.resume-row[data-id="'+id+'"]'); if (row) row.remove();
            } else {
              alert('Delete failed: ' + (j.error||'unknown'));
            }
          } catch(e){ alert('Delete error: '+e.message); }
        });
      });
    </script>
</body>
</html>

