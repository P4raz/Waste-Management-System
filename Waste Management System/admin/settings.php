<?php
// =============================================
// ADMIN SETTINGS
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAdmin();

$user = auth()->getCurrentUser();
$db = db();

$message = '';
$messageType = '';

// Handle general settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_general') {
        // For demo purposes, we'll just show a success message
        // In a real system, you'd save these settings to a settings table
        $message = 'Settings updated successfully!';
        $messageType = 'success';
    }
}

// Get system stats
$stats = [
    'total_users' => $db->fetch("SELECT COUNT(*) as count FROM users"),
    'total_areas' => $db->fetch("SELECT COUNT(*) as count FROM areas"),
    'total_notifications' => $db->fetch("SELECT COUNT(*) as count FROM notifications"),
    'total_reports' => $db->fetch("SELECT COUNT(*) as count FROM user_reports"),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings - Admin</title>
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
        .navbar { background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); box-shadow: 0 1px 20px rgba(0, 0, 0, 0.06); padding: 0 40px; position: fixed; top: 0; left: 0; right: 0; z-index: 1000; height: 80px; display: flex; align-items: center; border-bottom: 1px solid rgba(0, 0, 0, 0.04); }
        .navbar-container { max-width: 1280px; width: 100%; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .navbar-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .navbar-brand .brand-icon { width: 42px; height: 42px; background: linear-gradient(135deg, #2e7d32, #1b5e20); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 20px; }
        .navbar-brand .brand-text { font-size: 22px; font-weight: 800; color: #1a1a1a; letter-spacing: -0.5px; }
        .navbar-brand .brand-text span { color: #2e7d32; }
        .admin-badge { background: #ff6f00; color: white; font-size: 10px; font-weight: 700; padding: 2px 10px; border-radius: 50px; text-transform: uppercase; letter-spacing: 0.5px; margin-left: 4px; }
        .navbar-menu { display: flex; align-items: center; gap: 4px; }
        .navbar-menu a { color: #4a4a4a; text-decoration: none; padding: 10px 18px; border-radius: 10px; font-weight: 500; font-size: 14px; transition: all 0.3s ease; display: flex; align-items: center; gap: 8px; }
        .navbar-menu a:hover { background: rgba(46, 125, 50, 0.08); color: #2e7d32; }
        .navbar-menu a.active { color: #2e7d32; background: rgba(46, 125, 50, 0.1); }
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
        .dropdown-menu .logout-link { color: #d32f2f; }
        .dropdown-menu .logout-link:hover { background: #ffebee; color: #d32f2f; }

        .page-container { max-width: 1280px; margin: 0 auto; padding: 24px 20px 40px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px; }
        .page-header-left h1 { font-size: 28px; font-weight: 800; color: #1a1a1a; display: flex; align-items: center; gap: 12px; }
        .page-header-left h1 i { color: #2e7d32; }
        .page-header-left .subtitle { color: #6c757d; font-size: 14px; margin-top: 2px; }

        .btn-primary { padding: 10px 24px; background: #2e7d32; color: white; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-primary:hover { background: #1b5e20; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3); }
        .btn-secondary { padding: 10px 24px; background: #e8e8e8; color: #4a4a4a; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-secondary:hover { background: #d5d5d5; }

        .card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04); border: 1px solid rgba(0, 0, 0, 0.04); margin-bottom: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .card-header h3 { font-size: 18px; font-weight: 700; color: #1a1a1a; display: flex; align-items: center; gap: 10px; }
        .card-header h3 i { color: #2e7d32; }

        .settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; color: #1a1a1a; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 14px; border: 2px solid #e8e8e8; border-radius: 10px; font-size: 14px; font-family: 'Inter', sans-serif; transition: all 0.3s ease; background: #f8faf8; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #2e7d32; background: white; box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08); }

        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; }
        .alert .alert-icon { font-size: 18px; flex-shrink: 0; }
        .alert .alert-close { margin-left: auto; background: none; border: none; font-size: 18px; cursor: pointer; color: inherit; opacity: 0.7; }
        .alert .alert-close:hover { opacity: 1; }

        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .info-item { padding: 12px 16px; background: #f8faf8; border-radius: 10px; text-align: center; }
        .info-item .info-number { font-size: 28px; font-weight: 800; color: #2e7d32; }
        .info-item .info-label { font-size: 13px; color: #6c757d; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .settings-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
            .info-grid { grid-template-columns: 1fr 1fr; }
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
            .info-grid { grid-template-columns: 1fr; }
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
            <a href="index.php" class="navbar-brand">
                <div class="brand-icon"><i class="fas fa-trash-alt"></i></div>
                <span class="brand-text">Waste<span>Alert</span></span>
                <span class="admin-badge">Admin</span>
            </a>
            <div class="navbar-menu">
                <a href="index.php"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
                <a href="notifications.php"><i class="fas fa-bell"></i><span>Notifications</span></a>
                <a href="users.php"><i class="fas fa-users"></i><span>Users</span></a>
                <a href="areas.php"><i class="fas fa-map-marker-alt"></i><span>Areas</span></a>
                <a href="reports.php"><i class="fas fa-flag"></i><span>Reports</span></a>
                <a href="schedule.php"><i class="fas fa-calendar-alt"></i><span>Schedule</span></a>
                <a href="settings.php" class="active"><i class="fas fa-cog"></i><span>Settings</span></a>
                <div class="dropdown">
                    <button class="dropdown-toggle">
                        <div class="avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                        <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>
                        <i class="fas fa-chevron-down" style="font-size: 12px; opacity: 0.6;"></i>
                    </button>
                    <div class="dropdown-menu">
                        <a href="../public/profile.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="settings.php"><i class="fas fa-cog"></i> Admin Settings</a>
                        <a href="../public/recycling-tips.php"><i class="fas fa-recycle"></i> Recycling Tips</a>
                        <hr>
                        <a href="../api/logout.php" class="logout-link" id="logoutBtn">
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
                <h1>
                    <i class="fas fa-cog"></i>
                    Admin Settings
                </h1>
                <div class="subtitle">System settings and configuration</div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <span class="alert-icon"><i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i></span>
                <span><?php echo $message; ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <div class="settings-grid">
            <!-- System Information -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-server"></i> System Information</h3>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-number"><?php echo $stats['total_users']['count']; ?></div>
                        <div class="info-label"><i class="fas fa-users"></i> Total Users</div>
                    </div>
                    <div class="info-item">
                        <div class="info-number"><?php echo $stats['total_areas']['count']; ?></div>
                        <div class="info-label"><i class="fas fa-map-marker-alt"></i> Total Areas</div>
                    </div>
                    <div class="info-item">
                        <div class="info-number"><?php echo $stats['total_notifications']['count']; ?></div>
                        <div class="info-label"><i class="fas fa-bell"></i> Notifications</div>
                    </div>
                    <div class="info-item">
                        <div class="info-number"><?php echo $stats['total_reports']['count']; ?></div>
                        <div class="info-label"><i class="fas fa-flag"></i> Reports</div>
                    </div>
                </div>
            </div>

            <!-- General Settings -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-sliders-h"></i> General Settings</h3>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_general">

                    <div class="form-group">
                        <label for="site_name">Site Name</label>
                        <input type="text" id="site_name" value="WasteAlert Lusaka" disabled>
                        <div style="font-size: 12px; color: #6c757d; margin-top: 4px;">
                            <i class="fas fa-info-circle"></i> Site name is configured in config.php
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="default_area">Default Area</label>
                        <select id="default_area" disabled>
                            <option>Configure in database</option>
                        </select>
                        <div style="font-size: 12px; color: #6c757d; margin-top: 4px;">
                            <i class="fas fa-info-circle"></i> Default area is set in the database
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notification_frequency">Notification Frequency</label>
                        <select id="notification_frequency" disabled>
                            <option>Real-time</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary" disabled>
                        <i class="fas fa-save"></i> Update Settings
                    </button>
                    <div style="font-size: 12px; color: #6c757d; margin-top: 8px;">
                        <i class="fas fa-info-circle"></i> Settings are managed in config.php
                    </div>
                </form>
            </div>
        </div>

        <!-- System Information -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-info-circle"></i> System Information</h3>
            </div>
            <div style="display: grid; gap: 8px;">
                <div><strong>PHP Version:</strong> <?php echo phpversion(); ?></div>
                <div><strong>Database:</strong> MySQL <?php echo $db->getConnection()->getAttribute(PDO::ATTR_SERVER_VERSION); ?></div>
                <div><strong>Environment:</strong> <?php echo APP_ENV; ?></div>
                <div><strong>Server Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></div>
                <div><strong>Timezone:</strong> <?php echo date_default_timezone_get(); ?></div>
                <div><strong>Document Root:</strong> <?php echo $_SERVER['DOCUMENT_ROOT']; ?></div>
            </div>
        </div>
    </div>

    <script>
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
                document.querySelectorAll('.dropdown').forEach(el => el.classList.remove('active'));
            }
        });

        console.log('⚙️ Admin Settings page loaded');
    </script>
</body>
</html>