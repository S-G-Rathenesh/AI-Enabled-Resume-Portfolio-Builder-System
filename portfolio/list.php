<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_login();

$stmt = $pdo->prepare('SELECT * FROM portfolio_profile WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->fetchAll();

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Your Portfolios</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
</head>
<body>
  <div class="container">
    <h1>Your Saved Portfolios</h1>
    <p><a class="btn" href="<?php echo base_url('dashboard/dashboard.php'); ?>">Back to Dashboard</a></p>
    <?php if (empty($rows)): ?>
      <p>No saved portfolios yet.</p>
    <?php else: ?>
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Theme</th>
            <th>Created</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?php echo (int)$r['id']; ?></td>
              <td><?php echo htmlspecialchars($r['name']); ?></td>
              <td><?php echo htmlspecialchars($r['theme']); ?></td>
              <td><?php echo htmlspecialchars($r['created_at']); ?></td>
              <td>
                <a class="btn" href="<?php echo base_url('portfolio/render_profile.php?id=' . (int)$r['id']); ?>">Generate / View</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>
