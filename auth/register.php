<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';

// Simple registration form and processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name && $email && $password) {
        // Check existing (schema uses `user_id` as the primary key)
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $hash]);
            header('Location: ' . base_url('dashboard/auth/login.php') . '?registered=1');
            exit;
        }
    } else {
        $error = 'Please fill all fields.';
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  <link rel="stylesheet" href="<?php echo base_url('assets/css/auth.css'); ?>">
</head>
<body class="auth-page">
  <div class="auth-wrap">
    <div class="auth-card">
      <div class="brand">
        <div class="logo">B</div>
        <div>
          <div class="title">Build-it</div>
          <div class="subtitle">Create your account — craft your future</div>
        </div>
      </div>

      <?php if (!empty($error)): ?><div class="error" style="color:#ffb4b4;background:rgba(0,0,0,0.2);padding:8px;border-radius:6px;margin-bottom:12px"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

      <form method="post" novalidate>
        <div class="field"><input name="name" id="name" placeholder=" " required><label for="name">Full name</label></div>
        <div class="field"><input name="email" id="email" type="email" placeholder=" " required><label for="email">Email</label></div>
        <div class="field"><input name="password" id="password" type="password" placeholder=" " required><label for="password">Password</label></div>
        <button type="submit" class="btn-cta">Create account</button>
      </form>

      <div class="auth-actions">
        <small style="opacity:.9">Already have an account?</small>
        <a class="link" href="<?php echo base_url('dashboard/auth/login.php'); ?>">Login</a>
      </div>
    </div>
  </div>

  <script src="<?php echo base_url('assets/js/auth.js'); ?>" defer></script>
</body>
</html>
