<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get current theme setting
$user_theme = $_SESSION['theme_mode'] ?? 'light';

// Try to load from database if user_meta table exists
try {
    $stmt = $pdo->prepare('SELECT meta_value FROM user_meta WHERE user_id = ? AND meta_key = ? LIMIT 1');
    $stmt->execute([$user_id, 'theme_mode']);
    $result = $stmt->fetch();
    if ($result) {
        $user_theme = $result['meta_value'];
    }
} catch (Throwable $e) {
    // Table doesn't exist or error - use session fallback
    error_log("Theme fetch error (expected if user_meta table doesn't exist): " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_theme') {
        $theme = $_POST['theme'] ?? 'light';
        if (in_array($theme, ['light', 'dark'])) {
            // Always save to session
            $_SESSION['theme_mode'] = $theme;
            $user_theme = $theme;
            
            // Try to save to database if table exists
            try {
                $stmt = $pdo->prepare('
                    INSERT INTO user_meta (user_id, meta_key, meta_value) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE meta_value = ?
                ');
                $stmt->execute([$user_id, 'theme_mode', $theme, $theme]);
            } catch (Throwable $e) {
                // Table doesn't exist - just use session
                error_log("Theme save error (expected if user_meta table doesn't exist): " . $e->getMessage());
            }
            $message = 'Theme updated successfully!';
        }
    }
    
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        if (empty($full_name) || empty($email)) {
            $error = 'Name and email are required.';
        } else {
            try {
                // Try updating with 'full_name' column first (new schema)
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ? WHERE user_id = ?');
                $result = $stmt->execute([$full_name, $email, $user_id]);
                
                // If that fails, try with 'name' column (old schema)
                if ($stmt->rowCount() === 0) {
                    $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE user_id = ?');
                    $stmt->execute([$full_name, $email, $user_id]);
                }
                
                $_SESSION['user_name'] = $full_name;
                $message = 'Profile updated successfully!';
            } catch (Throwable $e) {
                $error = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            try {
                // Get current password hash
                $stmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ?');
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                if (!$user) {
                    $error = 'User not found.';
                } elseif (!password_verify($current_password, $user['password'])) {
                    $error = 'Current password is incorrect.';
                } else {
                    // Update password
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
                    $stmt->execute([$hashed, $user_id]);
                    $message = 'Password changed successfully!';
                }
            } catch (Throwable $e) {
                $error = 'Failed to change password: ' . $e->getMessage();
            }
        }
    }
}

// Get user info
$user_info = [];
try {
    // Try with 'full_name' column first (new schema)
    $stmt = $pdo->prepare('SELECT user_id, full_name, email, created_at FROM users WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    // If no full_name, try 'name' column (old schema)
    if (!$user_info) {
        $stmt = $pdo->prepare('SELECT user_id, name as full_name, email, created_at FROM users WHERE user_id = ?');
        $stmt->execute([$user_id]);
        $user_info = $stmt->fetch();
    }
} catch (Throwable $e) {
    error_log("User fetch error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo htmlspecialchars($user_theme); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Resume Builder</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #F8FAFF;
            --bg-secondary: #FFFFFF;
            --bg-tertiary: #F3F4F6;
            --text-primary: #111827;
            --text-secondary: #6B7280;
            --border-color: #E5E7EB;
            --accent: #3B82F6;
            --accent-hover: #2563EB;
        }

        html[data-theme="dark"] {
            --bg-primary: #0F172A;
            --bg-secondary: #1E293B;
            --bg-tertiary: #334155;
            --text-primary: #F1F5F9;
            --text-secondary: #CBD5E1;
            --border-color: #475569;
            --accent: #3B82F6;
            --accent-hover: #60A5FA;
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            font-family: 'Inter', system-ui, sans-serif;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .nav-item {
            color: var(--text-secondary);
            transition: all 0.18s ease;
        }

        .nav-item:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }

        .nav-item.active {
            background-color: var(--accent);
            color: white;
        }

        .card {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            background-color: var(--accent);
            color: white;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            background-color: var(--accent-hover);
        }

        .form-input, .form-select {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
            border-color: var(--border-color);
            transition: all 0.2s ease;
        }

        .form-input:focus, .form-select:focus {
            border-color: var(--accent);
            background-color: var(--bg-secondary);
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 28px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 28px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--accent);
        }

        input:checked + .slider:before {
            transform: translateX(22px);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
        }

        .alert-success {
            background-color: #DBEAFE;
            color: #1E40AF;
            border: 1px solid #93C5FD;
        }

        .alert-error {
            background-color: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        html[data-theme="dark"] .alert-success {
            background-color: rgba(30, 64, 175, 0.2);
            color: #60A5FA;
            border-color: #3B82F6;
        }

        html[data-theme="dark"] .alert-error {
            background-color: rgba(153, 27, 27, 0.2);
            color: #F87171;
            border-color: #DC2626;
        }

        .theme-preview {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 16px;
            border-radius: 8px;
            border: 2px solid var(--border-color);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .theme-preview:hover {
            border-color: var(--accent);
        }

        .theme-preview.active {
            border-color: var(--accent);
            background-color: var(--bg-tertiary);
        }
    </style>
</head>
<body class="min-h-screen">
    <div class="flex">
        <!-- Sidebar -->
        <nav class="fixed z-50 left-0 top-0 w-64 h-screen shadow-lg border-r" style="background-color: var(--bg-secondary); border-color: var(--border-color);">
            <div class="h-full flex flex-col">
                <div class="p-6">
                    <a href="<?php echo base_url('dashboard/dashboard.php'); ?>" class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-sky-500 to-indigo-600 text-white rounded flex items-center justify-center font-bold">RB</div>
                        <div>
                            <div class="text-lg font-semibold">Resume Builder</div>
                            <div class="text-sm" style="color: var(--text-secondary);">Welcome back</div>
                        </div>
                    </a>
                </div>

                <div class="flex-1 px-2 space-y-1">
                    <a href="<?php echo base_url('dashboard/dashboard.php'); ?>" class="nav-item block px-3 py-2 rounded-lg mx-2">
                        <i class="fa fa-home mr-3"></i> Dashboard
                    </a>
                    <a href="<?php echo base_url('portfolio/choose_theme.php'); ?>" class="nav-item block px-3 py-2 rounded-lg mx-2">
                        <i class="fa fa-image mr-3"></i> My Portfolio
                    </a>
                    <a href="<?php echo base_url('dashboard/settings.php'); ?>" class="nav-item active block px-3 py-2 rounded-lg mx-2">
                        <i class="fa fa-gear mr-3"></i> Settings
                    </a>
                </div>

                <div class="p-4">
                    <a href="<?php echo base_url('auth/logout.php'); ?>" class="nav-item block px-3 py-2 rounded-lg mx-2">
                        <i class="fa fa-door-open"></i> Logout
                    </a>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="flex-1 ml-64 p-8">
            <div class="max-w-4xl">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold font-poppins mb-2">Settings</h1>
                    <p style="color: var(--text-secondary);">Manage your preferences and account settings</p>
                </div>

                <!-- Messages -->
                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fa fa-check-circle mr-2"></i> <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fa fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Appearance Section -->
                <div class="card card mb-8 p-6 rounded-lg border">
                    <div class="flex items-center mb-6">
                        <i class="fa fa-palette text-2xl mr-3" style="color: var(--accent);"></i>
                        <div>
                            <h2 class="text-xl font-semibold">Appearance</h2>
                            <p style="color: var(--text-secondary); font-size: 14px;">Customize how the app looks</p>
                        </div>
                    </div>

                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="update_theme">

                        <div>
                            <label class="block font-semibold mb-4">Theme Mode</label>
                            <div class="flex gap-4">
                                <label class="theme-preview <?php echo $user_theme === 'light' ? 'active' : ''; ?>">
                                    <input type="radio" name="theme" value="light" <?php echo $user_theme === 'light' ? 'checked' : ''; ?> onchange="this.form.submit()">
                                    <i class="fa fa-sun mr-2"></i> Light Mode
                                </label>
                                <label class="theme-preview <?php echo $user_theme === 'dark' ? 'active' : ''; ?>">
                                    <input type="radio" name="theme" value="dark" <?php echo $user_theme === 'dark' ? 'checked' : ''; ?> onchange="this.form.submit()">
                                    <i class="fa fa-moon mr-2"></i> Dark Mode
                                </label>
                            </div>
                            <p style="color: var(--text-secondary); font-size: 13px; margin-top: 12px;">
                                Choose your preferred theme. This will be saved and applied across all your sessions.
                            </p>
                        </div>
                    </form>

                    <div style="border-top: 1px solid var(--border-color); margin-top: 16px; padding-top: 16px;">
                        <h3 class="font-semibold mb-4">Preview</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="card border p-4 rounded-lg">
                                <div class="text-sm font-semibold mb-2">Light Mode Preview</div>
                                <div style="background: white; color: #111; border: 1px solid #e5e7eb; padding: 12px; border-radius: 6px; font-size: 13px;">
                                    <div style="background: #f3f4f6; padding: 4px 8px; border-radius: 4px; margin-bottom: 8px;">Content Preview</div>
                                    Lorem ipsum dolor sit amet
                                </div>
                            </div>
                            <div class="card border p-4 rounded-lg">
                                <div class="text-sm font-semibold mb-2">Dark Mode Preview</div>
                                <div style="background: #1e293b; color: #f1f5f9; border: 1px solid #475569; padding: 12px; border-radius: 6px; font-size: 13px;">
                                    <div style="background: #334155; padding: 4px 8px; border-radius: 4px; margin-bottom: 8px;">Content Preview</div>
                                    Lorem ipsum dolor sit amet
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Section -->
                <div class="card card mb-8 p-6 rounded-lg border">
                    <div class="flex items-center mb-6">
                        <i class="fa fa-user text-2xl mr-3" style="color: var(--accent);"></i>
                        <div>
                            <h2 class="text-xl font-semibold">Profile</h2>
                            <p style="color: var(--text-secondary); font-size: 14px;">Update your personal information</p>
                        </div>
                    </div>

                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="update_profile">

                        <div>
                            <label class="block text-sm font-semibold mb-2">Full Name</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_info['full_name'] ?? ''); ?>" required class="form-input w-full border rounded-lg px-4 py-2">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2">Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user_info['email'] ?? ''); ?>" required class="form-input w-full border rounded-lg px-4 py-2">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2">Member Since</label>
                            <input type="text" disabled value="<?php echo htmlspecialchars($user_info['created_at'] ?? ''); ?>" class="form-input w-full border rounded-lg px-4 py-2 opacity-70">
                        </div>

                        <button type="submit" class="btn-primary px-6 py-2 rounded-lg font-semibold transition">
                            <i class="fa fa-save mr-2"></i> Save Changes
                        </button>
                    </form>
                </div>

                <!-- Account Section -->
                <div class="card card p-6 rounded-lg border">
                    <div class="flex items-center mb-6">
                        <i class="fa fa-shield text-2xl mr-3" style="color: var(--accent);"></i>
                        <div>
                            <h2 class="text-xl font-semibold">Account</h2>
                            <p style="color: var(--text-secondary); font-size: 14px;">Manage your account security</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-4" style="background-color: var(--bg-tertiary); border-radius: 8px;">
                            <div>
                                <div class="font-semibold">Password</div>
                                <p style="color: var(--text-secondary); font-size: 13px;">Keep your account secure</p>
                            </div>
                            <button type="button" onclick="openPasswordModal()" class="btn-primary px-4 py-2 rounded-lg text-sm">Change Password</button>
                        </div>

                        <div class="flex items-center justify-between p-4" style="background-color: var(--bg-tertiary); border-radius: 8px;">
                            <div>
                                <div class="font-semibold">Two-Factor Authentication</div>
                                <p style="color: var(--text-secondary); font-size: 13px;">Enhance your account security</p>
                            </div>
                            <button class="btn-primary px-4 py-2 rounded-lg text-sm">Enable</button>
                        </div>

                        <div class="flex items-center justify-between p-4" style="background-color: var(--bg-tertiary); border-radius: 8px;">
                            <div>
                                <div class="font-semibold">Delete Account</div>
                                <p style="color: var(--text-secondary); font-size: 13px;">Permanently delete your account and data</p>
                            </div>
                            <button class="px-4 py-2 rounded-lg text-sm border" style="border-color: var(--border-color); color: var(--text-secondary);">Delete</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    </div>

    <!-- Password Change Modal -->
    <div id="passwordModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card card rounded-lg p-8 max-w-md w-full" style="background-color: var(--bg-secondary);">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Change Password</h3>
                <button type="button" onclick="closePasswordModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">×</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-2">Current Password</label>
                    <input type="password" name="current_password" required class="form-input w-full border rounded-lg px-4 py-2">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-2">New Password</label>
                    <input type="password" name="new_password" required class="form-input w-full border rounded-lg px-4 py-2">
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-semibold mb-2">Confirm New Password</label>
                    <input type="password" name="confirm_password" required class="form-input w-full border rounded-lg px-4 py-2">
                </div>
                
                <div class="flex gap-3">
                    <button type="submit" class="btn-primary px-4 py-2 rounded-lg font-semibold flex-1">
                        Change Password
                    </button>
                    <button type="button" onclick="closePasswordModal()" class="px-4 py-2 rounded-lg border" style="border-color: var(--border-color); color: var(--text-secondary); flex-basis: auto;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
        function openPasswordModal() {
            document.getElementById('passwordModal').style.display = 'flex';
        }

        function closePasswordModal() {
            document.getElementById('passwordModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('passwordModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePasswordModal();
            }
        });

        // Theme management with localStorage + session fallback
        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('resume-builder-theme', theme);
        }

        function getTheme() {
            // Priority: localStorage > php session > 'light'
            const stored = localStorage.getItem('resume-builder-theme');
            if (stored && ['light', 'dark'].includes(stored)) {
                return stored;
            }
            const phpTheme = document.documentElement.getAttribute('data-theme');
            return phpTheme || 'light';
        }

        // Apply theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            const theme = getTheme();
            applyTheme(theme);
        });

        // Listen for theme changes via radio buttons
        document.querySelectorAll('input[name="theme"]').forEach(input => {
            input.addEventListener('change', function() {
                const theme = this.value;
                applyTheme(theme);
                // Form will auto-submit, so theme will also be saved to session
            });
        });

        // Apply theme immediately on script load
        const initialTheme = getTheme();
        applyTheme(initialTheme);
    </script>
</body>
</html>
