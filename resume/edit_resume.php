<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: ' . base_url('dashboard/dashboard.php')); exit; }

$stmt = $pdo->prepare('SELECT * FROM resumes WHERE resume_id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$resume = $stmt->fetch();
if (!$resume) { echo 'Resume not found'; exit; }

$data = json_decode($resume['data'], true);

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Resume</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  <script>window.BASE_URL = '<?php echo rtrim(base_url(''), '/'); ?>';</script>
  <script src="<?php echo base_url('assets/js/app.js'); ?>" defer></script>
</head>
<body>
  <div class="container two-col">
    <form id="resume-form" class="panel" onsubmit="return updateResume(event, <?php echo $resume['resume_id']; ?>)" enctype="multipart/form-data">
      <h3>Edit Resume</h3>
      <label>Title<input name="title" id="title" required value="<?php echo htmlspecialchars($resume['title']); ?>"></label>
      <label>Full name<input name="full_name" id="full_name" value="<?php echo htmlspecialchars($data['full_name'] ?? ''); ?>"></label>
      <label>Email<input name="email" id="email" value="<?php echo htmlspecialchars($data['email'] ?? ''); ?>"></label>
      <label>Phone<input name="phone" id="phone" value="<?php echo htmlspecialchars($data['phone'] ?? ''); ?>"></label>
      <label>Profile Image<input type="file" id="profile_image" accept="image/*"></label>
      <?php if(!empty($data['profile_image'])): ?>
        <div>Current Image: <img src="<?php echo htmlspecialchars($data['profile_image']); ?>" style="max-width:120px;display:block;margin-top:8px"></div>
      <?php endif; ?>
      <label>Summary<textarea name="summary" id="summary" rows="4"><?php echo htmlspecialchars($data['summary'] ?? ''); ?></textarea></label>

      <h4>Education</h4>
      <div id="education-list"></div>
      <button type="button" class="btn" onclick="addEducationEntry()">Add Education</button>

      <h4>Experience</h4>
      <div id="experience-list"></div>
      <button type="button" class="btn" onclick="addExperienceEntry()">Add Experience</button>

      <h4>Skills (comma separated)</h4>
      <input id="skills" value="<?php echo htmlspecialchars(implode(',', $data['skills'] ?? [])); ?>">

      <button class="btn" type="submit">Update Resume</button>
    </form>

    <aside class="panel" id="preview-area">
      <h3>Live Preview</h3>
      <div id="preview-root" class="resume-card">Live preview while editing.</div>
    </aside>
  </div>

  <script>
  const UPDATE_API = '<?php echo base_url('api/update_resume.php'); ?>';
  // Pre-populate preview with existing data
  document.addEventListener('DOMContentLoaded', ()=>{
    const data = <?php echo json_encode($data); ?>;
    window.populateResumeForm && window.populateResumeForm(data);
  });
  </script>
</body>
</html>
