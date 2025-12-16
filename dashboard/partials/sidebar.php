<aside class="sidebar" role="navigation">
  <div style="margin-bottom:20px">
    <div style="display:flex;align-items:center;gap:12px">
      <div style="width:44px;height:44px;border-radius:8px;background:linear-gradient(90deg,#3b82f6,#06b6d4);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700">RB</div>
      <div>
        <div style="font-weight:700">Resume Builder</div>
        <div style="font-size:12px;color:#6b7280">Welcome back</div>
      </div>
    </div>
  </div>
  <nav style="display:flex;flex-direction:column;gap:6px">
    <a class="nav-item<?php echo (basename($_SERVER['PHP_SELF'])==='dashboard.php')? ' active':''; ?>" href="<?php echo base_url('dashboard/dashboard.php'); ?>"><i class="bi bi-house" style="font-size:18px"></i> Dashboard</a>
    <a class="nav-item" href="<?php echo base_url('dashboard/dashboard.php') . '#my-resumes'; ?>"><i class="bi bi-file-earmark-text" style="font-size:18px"></i> My Resumes</a>
    <a class="nav-item" href="<?php echo base_url('dashboard/templates.php'); ?>"><i class="bi bi-grid-3x3-gap" style="font-size:18px"></i> Templates</a>
    <a class="nav-item" href="<?php echo base_url('portfolio/templates.php'); ?>"><i class="fas fa-image" style="font-size:18px"></i> Portfolio Templates</a>
    <a class="nav-item" href="<?php echo base_url('portfolio.php'); ?>"><i class="fas fa-id-card" style="font-size:18px"></i> My Portfolio</a>
    <a class="nav-item" href="#"><i class="bi bi-bookmark" style="font-size:18px"></i> Saved Drafts</a>
    <a class="nav-item" href="#"><i class="bi bi-robot" style="font-size:18px"></i> AI Suggestions</a>
    <a class="nav-item" href="#"><i class="bi bi-gear" style="font-size:18px"></i> Settings</a>
  </nav>

  <div style="margin-top:auto;padding-top:18px">
  </div>
</aside>
