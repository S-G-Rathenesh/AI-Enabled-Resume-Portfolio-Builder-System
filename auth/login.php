<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare('SELECT user_id, password, name FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
          $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_name'] = $user['name'];
            header('Location: ' . base_url('dashboard/dashboard.php'));
            exit;
        }
        $error = 'Invalid credentials.';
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
  <title>Login</title>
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
          <div class="subtitle">Sign in to access your resumes</div>
        </div>
      </div>

      <?php if (!empty($_GET['registered'])): ?><div class="success" style="color:#1b6b2f;background:rgba(0,0,0,0.12);padding:8px;border-radius:6px;margin-bottom:12px">Registered. Please login.</div><?php endif; ?>
      <?php if (!empty($error)): ?><div class="error" style="margin-bottom:12px"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

      <form method="post" novalidate>
        <div class="field"><input name="email" id="email" type="email" placeholder=" " required><label for="email">Email</label></div>
        <div class="field"><input name="password" id="password" type="password" placeholder=" " required><label for="password">Password</label></div>
        <button type="submit" class="btn-cta">Sign in</button>
      </form>

      <div class="auth-actions">
        <small style="opacity:.9">Don't have an account?</small>
        <a class="link" href="<?php echo base_url('auth/register.php'); ?>">Create one</a>
      </div>
    </div>
  </div>

  <script src="<?php echo base_url('assets/js/auth.js'); ?>" defer></script>
</body>
</html>
