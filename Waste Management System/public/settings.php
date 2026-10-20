<?php
// =============================================
// USER SETTINGS PAGE - WITH PROPER LOGOUT
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAuth();

$user = auth()->getCurrentUser();
$db = db();

// Get unread count
$unreadResult = $db->fetch(
    "SELECT COUNT(DISTINCT n.notification_id) as count
     FROM notifications n
     LEFT JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
         AND nd.user_id = ?
         AND nd.delivery_method = 'in_app'
     WHERE n.is_active = 1 
     AND n.status = 'sent'
     AND (n.target_area_id IS NULL OR n.target_area_id = ?)
     AND nd.read_at IS NULL",
    [$user['user_id'], $user['area_id']]
);
$unreadCount = ($unreadResult && isset($unreadResult['count'])) ? (int)$unreadResult['count'] : 0;

// Get notification preferences
$preferences = json_decode($user['notification_preferences'], true);
if (!$preferences) {
    $preferences = array('sms' => true, 'email' => true, 'in_app' => true);
}

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'update_preferences') {
        $preferences = array(
            'sms' => isset($_POST['sms']),
            'email' => isset($_POST['email']),
            'in_app' => isset($_POST['in_app'])
        );
        
        $result = $db->update(
            'users',
            array('notification_preferences' => json_encode($preferences)),
            'user_id = :user_id',
            array('user_id' => $user['user_id'])
        );
        
        if ($result) {
            $message = 'Notification preferences updated successfully!';
            $messageType = 'success';
            $user = auth()->getCurrentUser();
            $preferences = json_decode($user['notification_preferences'], true);
        } else {
            $message = 'Failed to update preferences.';
            $messageType = 'error';
        }
    }
    
    if ($action === 'update_password') {
        $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        
        $userData = $db->fetch("SELECT password_hash FROM users WHERE user_id = ?", [$user['user_id']]);
        
        if (!$userData || !password_verify($currentPassword, $userData['password_hash'])) {
            $message = 'Current password is incorrect.';
            $messageType = 'error';
        } elseif (strlen($newPassword) < 8) {
            $message = 'New password must be at least 8 characters.';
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
                array('password_hash' => $hashedPassword),
                'user_id = :user_id',
                array('user_id' => $user['user_id'])
            );
            
            if ($result) {
                $message = 'Password updated successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to update password.';
                $messageType = 'error';
            }
        }
    }
}

function formatDate($date, $format = 'F d, Y') {
    if (empty($date)) return '';
    $timestamp = is_numeric($date) ? (int)$date : strtotime($date);
    if ($timestamp === false || $timestamp === -1) return '';
    return date($format, $timestamp);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - WasteLink Lusaka</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f2f5; color: #1a1a1a; padding-top: 80px; min-height: 100vh; }

        .navbar { background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); box-shadow: 0 1px 20px rgba(0, 0, 0, 0.06); padding: 0 40px; position: fixed; top: 0; left: 0; right: 0; z-index: 1000; height: 80px; display: flex; align-items: center; border-bottom: 1px solid rgba(0, 0, 0, 0.04); }
        .navbar-container { max-width: 1280px; width: 100%; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .navbar-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .navbar-brand .brand-icon { width: 42px; height: 42px; background: linear-gradient(135deg, #2e7d32, #1b5e20); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 20px; }
        .navbar-brand .brand-text { font-size: 22px; font-weight: 800; color: #1a1a1a; letter-spacing: -0.5px; }
        .navbar-brand .brand-text span { color: #2e7d32; }

        .navbar-menu { display: flex; align-items: center; gap: 4px; }
        .navbar-menu a { color: #4a4a4a; text-decoration: none; padding: 10px 18px; border-radius: 10px; font-weight: 500; font-size: 14px; transition: all 0.3s ease; display: flex; align-items: center; gap: 8px; }
        .navbar-menu a:hover { background: rgba(46, 125, 50, 0.08); color: #2e7d32; }
        .navbar-menu a .badge { background: #d32f2f; color: white; font-size: 11px; padding: 2px 8px; border-radius: 50px; margin-left: 2px; font-weight: 700; }

        .dropdown { position: relative; cursor: pointer; }
        .dropdown-toggle { padding: 10px 18px; border-radius: 10px; transition: all 0.3s ease; display: flex; align-items: center; gap: 10px; font-weight: 500; font-size: 14px; color: #4a4a4a; background: none; border: none; font-family: 'Inter', sans-serif; cursor: pointer; }
        .dropdown-toggle:hover { background: rgba(46, 125, 50, 0.08); color: #2e7d32; }
        .dropdown-toggle .avatar { width: 32px; height: 32px; background: linear-gradient(135deg, #2e7d32, #1b5e20); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 14px; }

        .dropdown-menu { display: none; position: absolute; right: 0; top: 100%; background: white; min-width: 220px; border-radius: 12px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.12); margin-top: 8px; padding: 8px 0; border: 1px solid rgba(0, 0, 0, 0.04); }
        .dropdown:hover .dropdown-menu, .dropdown.active .dropdown-menu { display: block; }
        .dropdown-menu a { display: flex; align-items: center; gap: 12px; padding: 10px 20px; color: #4a4a4a; text-decoration: none; transition: all 0.3s ease; font-size: 14px; }
        .dropdown-menu a:hover { background: #f8faf8; color: #2e7d32; }
        .dropdown-menu a i { width: 20px; text-align: center; }
        .dropdown-menu hr { border: none; border-top: 1px solid #e8e8e8; margin: 4px 0; }
        .dropdown-menu .logout-link { color: #d32f2f; font-weight: 600; cursor: pointer; }
        .dropdown-menu .logout-link:hover { background: #ffebee; color: #b71c1c; }
        .dropdown-menu .logout-link i { color: #d32f2f; }

        .page-container { max-width: 800px; margin: 0 auto; padding: 24px 20px 40px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px; }
        .page-header-left h1 { font-size: 28px; font-weight: 800; color: #1a1a1a; display: flex; align-items: center; gap: 12px; }
        .page-header-left h1 i { color: #2e7d32; }
        .page-header-left .subtitle { color: #6c757d; font-size: 14px; margin-top: 2px; }

        .settings-card { background: white; border-radius: 16px; padding: 28px 32px; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04); border: 1px solid rgba(0, 0, 0, 0.04); margin-bottom: 24px; }
        .settings-card .card-title { font-size: 18px; font-weight: 700; color: #1a1a1a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .settings-card .card-title i { color: #2e7d32; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; color: #1a1a1a; }
        .form-group label .required { color: #d32f2f; }
        .form-group input { width: 100%; padding: 10px 14px; border: 2px solid #e8e8e8; border-radius: 10px; font-size: 14px; font-family: 'Inter', sans-serif; transition: all 0.3s ease; background: #f8faf8; }
        .form-group input:focus { outline: none; border-color: #2e7d32; background: white; box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08); }
        .form-group .helper-text { font-size: 12px; color: #6c757d; margin-top: 4px; }

        .checkbox-group { display: flex; align-items: center; gap: 12px; padding: 8px 0; }
        .checkbox-group input[type="checkbox"] { width: 20px; height: 20px; accent-color: #2e7d32; cursor: pointer; flex-shrink: 0; }
        .checkbox-group label { font-weight: 400; font-size: 14px; color: #4a4a4a; cursor: pointer; }
        .checkbox-group .checkbox-desc { font-size: 13px; color: #6c757d; display: block; font-weight: 400; }

        .btn-save { padding: 12px 32px; background: #2e7d32; color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 10px; }
        .btn-save:hover { background: #1b5e20; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3); }

        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; }
        .alert .alert-icon { font-size: 18px; }
        .alert .alert-close { margin-left: auto; background: none; border: none; font-size: 18px; cursor: pointer; color: inherit; opacity: 0.7; }

        .divider { border: none; border-top: 1px solid #e8e8e8; margin: 20px 0; }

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
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="brand-icon"><i class="fas fa-trash-alt"></i></div>
                <span class="brand-text">Waste<span>Link</span></span>
            </a>
            <div class="navbar-menu">
                <a href="dashboard.php"><i class="fas fa-home"></i><span>Dashboard</span></a>
                <a href="notifications.php"><i class="fas fa-bell"></i><span>Alerts</span>
                    <?php if ($unreadCount > 0): ?><span class="badge"><?php echo $unreadCount; ?></span><?php endif; ?>
                </a>
                <a href="schedule.php"><i class="fas fa-calendar-alt"></i><span>Schedule</span></a>
                <a href="report.php"><i class="fas fa-flag"></i><span>Report</span></a>
                <div class="dropdown">
                    <button class="dropdown-toggle">
                        <div class="avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                        <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>
                        <i class="fas fa-chevron-down" style="font-size: 12px; opacity: 0.6;"></i>
                    </button>
                    <div class="dropdown-menu">
                        <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                        <a href="recycling-tips.php"><i class="fas fa-recycle"></i> Recycling Tips</a>
                        <hr>
                        <a href="#" class="logout-link" id="logoutBtn">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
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

        <div class="settings-card">
            <div class="card-title"><i class="fas fa-bell"></i> Notification Preferences</div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_preferences">

                <div class="checkbox-group">
                    <input type="checkbox" id="sms" name="sms" <?php echo isset($preferences['sms']) && $preferences['sms'] ? 'checked' : ''; ?>>
                    <div>
                        <label for="sms">SMS Notifications</label>
                        <span class="checkbox-desc">Receive notifications via SMS on your phone</span>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="email" name="email" <?php echo isset($preferences['email']) && $preferences['email'] ? 'checked' : ''; ?>>
                    <div>
                        <label for="email">Email Notifications</label>
                        <span class="checkbox-desc">Receive notifications via email</span>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="in_app" name="in_app" <?php echo isset($preferences['in_app']) && $preferences['in_app'] ? 'checked' : ''; ?>>
                    <div>
                        <label for="in_app">In-App Notifications</label>
                        <span class="checkbox-desc">Receive notifications within the app</span>
                    </div>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Save Preferences</button>
                </div>
            </form>
        </div>

        <div class="settings-card">
            <div class="card-title"><i class="fas fa-lock"></i> Change Password</div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_password">

                <div class="form-group">
                    <label for="current_password">Current Password <span class="required">*</span></label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>

                <div class="form-group">
                    <label for="new_password">New Password <span class="required">*</span></label>
                    <input type="password" id="new_password" name="new_password" required minlength="8">
                    <div class="helper-text">Must be at least 8 characters with uppercase, lowercase, and a number</div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-save"><i class="fas fa-key"></i> Update Password</button>
                </div>
            </form>
        </div>

        <div class="settings-card">
            <div class="card-title"><i class="fas fa-info-circle"></i> Account Information</div>
            <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                <span style="color: #6c757d; font-size: 14px;">Name</span>
                <span style="font-weight: 500; font-size: 14px;"><?php echo htmlspecialchars($user['full_name']); ?></span>
            </div>
            <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                <span style="color: #6c757d; font-size: 14px;">Email</span>
                <span style="font-weight: 500; font-size: 14px;"><?php echo htmlspecialchars($user['email']); ?></span>
            </div>
            <div class="info-row" style="display: flex; justify-content: space-between; padding: 12px 0;">
                <span style="color: #6c757d; font-size: 14px;">Member Since</span>
                <span style="font-weight: 500; font-size: 14px;"><?php echo formatDate($user['created_at']); ?></span>
            </div>
        </div>
    </div>

    <script>
        // =============================================
        // LOGOUT HANDLER - Redirects to Landing Page
        // =============================================
        document.getElementById('logoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../api/logout.php';
            }
        });

        document.querySelector('.dropdown-toggle')?.addEventListener('click', function(e) {
            e.stopPropagation();
            this.closest('.dropdown').classList.toggle('active');
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown').forEach(function(el) {
                    el.classList.remove('active');
                });
            }
        });

        document.querySelectorAll('.alert-success, .alert-error').forEach(function(alert) {
            setTimeout(function() { alert.style.display = 'none'; }, 5000);
        });

        console.log('⚙️ Settings page loaded');
    </script>
</body>
</html>