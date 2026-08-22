<?php
// =============================================
// PROFILE PAGE - User Profile
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAuth();

$user = auth()->getCurrentUser();
$db = db();

// Get user's area name
$area = $db->fetch(
    "SELECT area_name FROM areas WHERE area_id = ?",
    [$user['area_id']]
);

// Get user statistics
$stats = [
    'notifications' => $db->fetch(
        "SELECT COUNT(*) as count FROM notification_delivery WHERE user_id = ?",
        [$user['user_id']]
    ),
    'reports' => $db->fetch(
        "SELECT COUNT(*) as count FROM user_reports WHERE user_id = ?",
        [$user['user_id']]
    ),
    'resolved_reports' => $db->fetch(
        "SELECT COUNT(*) as count FROM user_reports WHERE user_id = ? AND status = 'resolved'",
        [$user['user_id']]
    )
];

// Handle profile update
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');
    
    if (strlen($fullName) < 2) {
        $message = 'Full name must be at least 2 characters.';
        $messageType = 'error';
    } elseif (!preg_match('/^(\+260|0)[0-9]{9}$/', $phone)) {
        $message = 'Please enter a valid Zambian phone number.';
        $messageType = 'error';
    } else {
        $result = $db->update(
            'users',
            [
                'full_name' => $fullName,
                'phone_number' => $phone
            ],
            'user_id = :user_id',
            ['user_id' => $user['user_id']]
        );
        
        if ($result) {
            $message = 'Profile updated successfully!';
            $messageType = 'success';
            // Refresh user data
            $user = auth()->getCurrentUser();
        } else {
            $message = 'Failed to update profile. Please try again.';
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - WasteAlert Lusaka</title>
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

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .card {
            background: white;
            border-radius: 16px;
            padding: 28px 32px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .card-full {
            grid-column: 1 / -1;
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i { color: #2e7d32; }

        .profile-avatar {
            text-align: center;
            margin-bottom: 20px;
        }

        .profile-avatar .avatar-large {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            font-weight: 700;
            margin: 0 auto 12px;
            box-shadow: 0 4px 20px rgba(46, 125, 50, 0.2);
        }

        .profile-avatar .profile-name {
            font-size: 20px;
            font-weight: 700;
            color: #1a1a1a;
        }

        .profile-avatar .profile-email {
            font-size: 14px;
            color: #6c757d;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin: 20px 0;
        }

        .stat-box {
            text-align: center;
            padding: 16px;
            background: #f8faf8;
            border-radius: 12px;
        }

        .stat-box .stat-number {
            font-size: 24px;
            font-weight: 800;
            color: #2e7d32;
        }

        .stat-box .stat-label {
            font-size: 12px;
            color: #6c757d;
            margin-top: 2px;
        }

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

        .form-group input {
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

        .form-group input:disabled {
            background: #f0f0f0;
            cursor: not-allowed;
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

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-row:last-child { border-bottom: none; }

        .info-row .info-label {
            color: #6c757d;
            font-size: 14px;
        }

        .info-row .info-value {
            font-weight: 500;
            color: #1a1a1a;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .profile-grid { grid-template-columns: 1fr; }
            .card { padding: 20px; }
            .stats-grid { grid-template-columns: repeat(3, 1fr); }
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
            .card { padding: 16px; }
            .stats-grid { grid-template-columns: 1fr; }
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
                <a href="profile.php" class="active"><i class="fas fa-user"></i><span>Profile</span></a>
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
                <h1><i class="fas fa-user"></i> My Profile</h1>
                <div class="subtitle">View and manage your profile information</div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <span class="alert-icon"><i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i></span>
                <span><?php echo $message; ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <!-- Profile Card -->
            <div class="card card-full">
                <div class="profile-avatar">
                    <div class="avatar-large">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <div class="profile-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>

                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $stats['notifications']['count']; ?></div>
                        <div class="stat-label">Notifications</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $stats['reports']['count']; ?></div>
                        <div class="stat-label">Reports</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $stats['resolved_reports']['count']; ?></div>
                        <div class="stat-label">Resolved</div>
                    </div>
                </div>
            </div>

            <!-- Edit Profile -->
            <div class="card card-full">
                <div class="card-title">
                    <i class="fas fa-edit"></i> Edit Profile
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                    <div class="form-group">
                        <label for="full_name">Full Name <span class="required">*</span></label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        <div class="helper-text">Email cannot be changed. Contact support for assistance.</div>
                    </div>

                    <div class="form-group">
                        <label for="phone_number">Phone Number <span class="required">*</span></label>
                        <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>" required>
                        <div class="helper-text">Format: +260970000001 or 0970000001</div>
                    </div>

                    <div class="form-group">
                        <label for="area">Area</label>
                        <input type="text" id="area" value="<?php echo htmlspecialchars($area['area_name'] ?? 'Not set'); ?>" disabled>
                        <div class="helper-text">Contact support to change your area.</div>
                    </div>

                    <div style="margin-top: 20px;">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </div>
                </form>
            </div>

            <!-- Account Information -->
            <div class="card card-full">
                <div class="card-title">
                    <i class="fas fa-info-circle"></i> Account Information
                </div>
                <div class="info-row">
                    <span class="info-label">Member Since</span>
                    <span class="info-value"><?php echo formatDate($user['created_at'], 'F d, Y'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Last Login</span>
                    <span class="info-value"><?php echo $user['last_login'] ? formatDate($user['last_login'], 'F d, Y h:i A') : 'First login'; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Account Status</span>
                    <span class="info-value">
                        <?php if ($user['is_active']): ?>
                            <span style="color: #2e7d32;"><i class="fas fa-check-circle"></i> Active</span>
                        <?php else: ?>
                            <span style="color: #d32f2f;"><i class="fas fa-times-circle"></i> Inactive</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email Verified</span>
                    <span class="info-value">
                        <?php if ($user['is_verified']): ?>
                            <span style="color: #2e7d32;"><i class="fas fa-check-circle"></i> Yes</span>
                        <?php else: ?>
                            <span style="color: #f57c00;"><i class="fas fa-exclamation-circle"></i> No</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">User Role</span>
                    <span class="info-value">
                        <span style="text-transform: uppercase; font-size: 12px; font-weight: 600;">
                            <?php echo $user['role'] === 'super_admin' ? 'Administrator' : ucfirst($user['role']); ?>
                        </span>
                    </span>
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

        console.log('👤 Profile page loaded');
    </script>
</body>
</html>