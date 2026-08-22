<?php
// =============================================
// SETTINGS PAGE - User Settings
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAuth();

$user = auth()->getCurrentUser();
$db = db();

// Get user's notification preferences
$preferences = json_decode($user['notification_preferences'], true);
if (!$preferences) {
    $preferences = ['sms' => true, 'email' => true, 'in_app' => true];
}

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_preferences') {
        $preferences = [
            'sms' => isset($_POST['sms']),
            'email' => isset($_POST['email']),
            'in_app' => isset($_POST['in_app'])
        ];
        
        $result = $db->update(
            'users',
            ['notification_preferences' => json_encode($preferences)],
            'user_id = :user_id',
            ['user_id' => $user['user_id']]
        );
        
        if ($result) {
            $message = 'Notification preferences updated successfully!';
            $messageType = 'success';
            // Refresh user data
            $user = auth()->getCurrentUser();
            $preferences = json_decode($user['notification_preferences'], true);
        } else {
            $message = 'Failed to update preferences. Please try again.';
            $messageType = 'error';
        }
    }
    
    if ($action === 'update_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Verify current password
        $userData = $db->fetch(
            "SELECT password_hash FROM users WHERE user_id = ?",
            [$user['user_id']]
        );
        
        if (!password_verify($currentPassword, $userData['password_hash'])) {
            $message = 'Current password is incorrect.';
            $messageType = 'error';
        } elseif (strlen($newPassword) < 8) {
            $message = 'New password must be at least 8 characters long.';
            $messageType = 'error';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'Passwords do not match.';
            $messageType = 'error';
        } elseif (!preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            $message = 'Password must contain uppercase, lowercase, and a number.';
            $messageType = 'error';
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            $result = $db->update(
                'users',
                ['password_hash' => $hashedPassword],
                'user_id = :user_id',
                ['user_id' => $user['user_id']]
            );
            
            if ($result) {
                $message = 'Password updated successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to update password. Please try again.';
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - WasteAlert Lusaka</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
            color: #1a1a1a;
            padding-top: 80px;
            min-height: 100vh;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            box-shadow: 0 1px 20px rgba(0, 0, 0, 0.06);
            padding: 0 40px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            height: 80px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.04);
        }

        .navbar-container {
            max-width: 1280px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .navbar-brand .brand-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .navbar-brand .brand-text {
            font-size: 22px;
            font-weight: 800;
            color: #1a1a1a;
            letter-spacing: -0.5px;
        }

        .navbar-brand .brand-text span { color: #2e7d32; }

        .navbar-menu {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .navbar-menu a {
            color: #4a4a4a;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .navbar-menu a:hover {
            background: rgba(46, 125, 50, 0.08);
            color: #2e7d32;
        }

        .navbar-menu a.active {
            color: #2e7d32;
            background: rgba(46, 125, 50, 0.1);
        }

        .dropdown {
            position: relative;
            cursor: pointer;
        }

        .dropdown-toggle {
            padding: 10px 18px;
            border-radius: 10px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            font-size: 14px;
            color: #4a4a4a;
            background: none;
            border: none;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
        }

        .dropdown-toggle:hover {
            background: rgba(46, 125, 50, 0.08);
            color: #2e7d32;
        }

        .dropdown-toggle .avatar {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            min-width: 220px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.12);
            margin-top: 8px;
            padding: 8px 0;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .dropdown:hover .dropdown-menu,
        .dropdown.active .dropdown-menu { display: block; }

        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 20px;
            color: #4a4a4a;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .dropdown-menu a:hover {
            background: #f8faf8;
            color: #2e7d32;
        }

        .dropdown-menu a i { width: 20px; text-align: center; }
        .dropdown-menu hr { border: none; border-top: 1px solid #e8e8e8; margin: 4px 0; }
        .dropdown-menu .logout-link { color: #d32f2f; }
        .dropdown-menu .logout-link:hover { background: #ffebee; color: #d32f2f; }

        .page-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 24px 20px 40px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .page-header-left h1 {
            font-size: 28px;
            font-weight: 800;
            color: #1a1a1a;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header-left h1 i { color: #2e7d32; }
        .page-header-left .subtitle { color: #6c757d; font-size: 14px; margin-top: 2px; }

        .settings-card {
            background: white;
            border-radius: 16px;
            padding: 28px 32px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
            margin-bottom: 24px;
        }

        .settings-card .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .settings-card .card-title i { color: #2e7d32; }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 14px;
            color: #1a1a1a;
        }

        .form-group label .required { color: #d32f2f; }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: #f8faf8;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2e7d32;
            background: white;
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08);
        }

        .form-group .helper-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: #2e7d32;
            cursor: pointer;
            flex-shrink: 0;
        }

        .checkbox-group label {
            font-weight: 400;
            font-size: 14px;
            color: #4a4a4a;
            cursor: pointer;
        }

        .checkbox-group .checkbox-desc {
            font-size: 13px;
            color: #6c757d;
            display: block;
            font-weight: 400;
        }

        .btn-save {
            padding: 12px 32px;
            background: #2e7d32;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-save:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3);
        }

        .btn-save:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-save .spinner { display: none; animation: spin 1s linear infinite; }
        .btn-save.loading .spinner { display: inline-block; }
        .btn-save.loading .btn-text { display: none; }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #1b5e20;
            border: 1px solid #a5d6a7;
        }

        .alert-error {
            background: #ffebee;
            color: #b71c1c;
            border: 1px solid #ef9a9a;
        }

        .alert-info {
            background: #e3f2fd;
            color: #0d47a1;
            border: 1px solid #90caf9;
        }

        .alert .alert-icon { font-size: 18px; flex-shrink: 0; }
        .alert .alert-close {
            margin-left: auto;
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
        }
        .alert .alert-close:hover { opacity: 1; }

        .divider {
            border: none;
            border-top: 1px solid #e8e8e8;
            margin: 20px 0;
        }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .settings-card { padding: 20px; }
            .dropdown-menu { right: -20px; }
        }

        @media (max-width: 480px) {
            .navbar { padding: 0 12px; height: 60px; }
            body { padding-top: 60px; }
            .navbar-brand .brand-icon { width: 34px; height: 34px; font-size: 16px; }
            .navbar-brand .brand-text { font-size: 16px; }
            .navbar-menu a { padding: 4px 8px; font-size: 12px; }
            .dropdown-toggle { padding: 4px 8px; font-size: 12px; }
            .dropdown-toggle .avatar { width: 28px; height: 28px; font-size: 12px; }
            .page-container { padding: 16px 12px 30px; }
            .page-header-left h1 { font-size: 20px; }
            .settings-card { padding: 16px; }
            .btn-save { width: 100%; justify-content: center; }
            .dropdown-menu { right: -30px; min-width: 180px; }
        }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f0f0f0; border-radius: 4px; }
        ::-webkit-scrollbar-thumb { background: #c8e6c9; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #a5d6a7; }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="brand-icon"><i class="fas fa-trash-alt"></i></div>
                <span class="brand-text">Waste<span>Alert</span></span>
            </a>
            <div class="navbar-menu">
                <a href="dashboard.php"><i class="fas fa-home"></i><span>Dashboard</span></a>
                <a href="notifications.php"><i class="fas fa-bell"></i><span>Alerts</span></a>
                <a href="schedule.php"><i class="fas fa-calendar-alt"></i><span>Schedule</span></a>
                <a href="report.php"><i class="fas fa-flag"></i><span>Report</span></a>
                <a href="settings.php" class="active"><i class="fas fa-cog"></i><span>Settings</span></a>
                <div class="dropdown">
                    <button class="dropdown-toggle">
                        <div class="avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                        <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>
                        <i class="fas fa-chevron-down" style="font-size: 12px; opacity: 0.6;"></i>
                    </button>
                    <div class="dropdown-menu">
                        <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                        <a href="#"><i class="fas fa-question-circle"></i> Help</a>
                        <hr>
                        <a href="/api/auth.php?action=logout" class="logout-link" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="page-container">
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-cog"></i> Settings</h1>
                <div class="subtitle">Manage your account preferences</div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <span class="alert-icon"><i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i></span>
                <span><?php echo $message; ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <!-- Notification Preferences -->
        <div class="settings-card">
            <div class="card-title">
                <i class="fas fa-bell"></i> Notification Preferences
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_preferences">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="checkbox-group">
                    <input type="checkbox" id="sms" name="sms" <?php echo $preferences['sms'] ? 'checked' : ''; ?>>
                    <div>
                        <label for="sms">SMS Notifications</label>
                        <span class="checkbox-desc">Receive notifications via SMS on your phone</span>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="email" name="email" <?php echo $preferences['email'] ? 'checked' : ''; ?>>
                    <div>
                        <label for="email">Email Notifications</label>
                        <span class="checkbox-desc">Receive notifications via email</span>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="in_app" name="in_app" <?php echo $preferences['in_app'] ? 'checked' : ''; ?>>
                    <div>
                        <label for="in_app">In-App Notifications</label>
                        <span class="checkbox-desc">Receive notifications within the app</span>
                    </div>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Save Preferences
                    </button>
                </div>
            </form>
        </div>

        <!-- Change Password -->
        <div class="settings-card">
            <div class="card-title">
                <i class="fas fa-lock"></i> Change Password
            </div>
            <form method="POST" action="" id="passwordForm">
                <input type="hidden" name="action" value="update_password">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-group">
                    <label for="current_password">Current Password <span class="required">*</span></label>
                    <input type="password" id="current_password" name="current_password" placeholder="Enter your current password" required>
                </div>

                <div class="form-group">
                    <label for="new_password">New Password <span class="required">*</span></label>
                    <input type="password" id="new_password" name="new_password" placeholder="Enter a strong password" required minlength="8">
                    <div class="helper-text">Must be at least 8 characters with uppercase, lowercase, and a number</div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your new password" required>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-save" id="passwordBtn">
                        <i class="fas fa-key"></i> Update Password
                    </button>
                </div>
            </form>
        </div>

        <!-- Account Info -->
        <div class="settings-card">
            <div class="card-title">
                <i class="fas fa-info-circle"></i> Account Information
            </div>
            <div style="display: grid; gap: 12px;">
                <div>
                    <strong style="color: #6c757d; font-size: 13px;">Name</strong>
                    <div style="font-size: 15px;"><?php echo htmlspecialchars($user['full_name']); ?></div>
                </div>
                <div>
                    <strong style="color: #6c757d; font-size: 13px;">Email</strong>
                    <div style="font-size: 15px;"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                <div>
                    <strong style="color: #6c757d; font-size: 13px;">Phone</strong>
                    <div style="font-size: 15px;"><?php echo htmlspecialchars($user['phone_number']); ?></div>
                </div>
                <div>
                    <strong style="color: #6c757d; font-size: 13px;">Area</strong>
                    <div style="font-size: 15px;">
                        <?php 
                        $area = $db->fetch("SELECT area_name FROM areas WHERE area_id = ?", [$user['area_id']]);
                        echo htmlspecialchars($area['area_name'] ?? 'Not set'); 
                        ?>
                    </div>
                </div>
                <div>
                    <strong style="color: #6c757d; font-size: 13px;">Member Since</strong>
                    <div style="font-size: 15px;"><?php echo formatDate($user['created_at'], 'F d, Y'); ?></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('logoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '/api/auth.php?action=logout';
            }
        });

        document.querySelector('.dropdown-toggle')?.addEventListener('click', function(e) {
            e.stopPropagation();
            this.closest('.dropdown').classList.toggle('active');
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown').forEach(el => el.classList.remove('active'));
            }
        });

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert-success, .alert-error').forEach(alert => {
            setTimeout(() => {
                alert.style.display = 'none';
            }, 5000);
        });

        console.log('⚙️ Settings page loaded');
    </script>
</body>
</html>