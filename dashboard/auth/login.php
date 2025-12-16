<?php
// Wrapper to serve the project's login page under /dashboard/auth/login.php
// This ensures links that expect the login page at /resume_builder/dashboard/auth/login.php work.
// It includes the canonical auth/login.php implementation.
$orig = __DIR__ . '/../../auth/login.php';
if (is_file($orig)) {
    require_once $orig;
    exit;
}

// Fallback: simple placeholder login form
?><!doctype html>
<html><head><meta charset="utf-8"><title>Login</title></head><body>
<h2>Login (placeholder)</h2>
<form method="post" action="<?php echo htmlspecialchars(dirname($_SERVER['SCRIPT_NAME']) . '/../../auth/login.php'); ?>">
  <label>Email <input name="email" type="email"></label><br>
  <label>Password <input name="password" type="password"></label><br>
  <button type="submit">Sign in</button>
</form>
</body></html>
