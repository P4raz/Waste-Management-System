<?php
// =============================================
// ADMIN DASHBOARD - WITH PROPER LOGOUT
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../includes/config.php';

// =============================================
// ADMIN AUTHENTICATION CHECK
// =============================================
if (!auth()->isAuthenticated()) {
    header('Location: login.php?error=' . urlencode('Please login to access the admin dashboard.'));
    exit;
}

$user = auth()->getCurrentUser();
if (!$user || !in_array($user['role'], ['admin', 'super_admin'])) {
    auth()->logout();
    header('Location: login.php?error=' . urlencode('You do not have admin privileges.'));
    exit;
}

$db = db();

// Get statistics
$stats = [
    'total_users' => $db->fetch("SELECT COUNT(*) as count FROM users WHERE role = 'user'"),
    'total_admins' => $db->fetch("SELECT COUNT(*) as count FROM users WHERE role IN ('admin', 'super_admin')"),
    'total_notifications' => $db->fetch("SELECT COUNT(*) as count FROM notifications"),
    'sent_notifications' => $db->fetch("SELECT COUNT(*) as count FROM notifications WHERE status = 'sent'"),
    'scheduled_notifications' => $db->fetch("SELECT COUNT(*) as count FROM notifications WHERE status = 'scheduled'"),
    'total_reports' => $db->fetch("SELECT COUNT(*) as count FROM user_reports"),
    'pending_reports' => $db->fetch("SELECT COUNT(*) as count FROM user_reports WHERE status = 'pending'"),
    'resolved_reports' => $db->fetch("SELECT COUNT(*) as count FROM user_reports WHERE status = 'resolved'"),
    'total_areas' => $db->fetch("SELECT COUNT(*) as count FROM areas"),
    'active_areas' => $db->fetch("SELECT COUNT(*) as count FROM areas WHERE is_active = 1"),
    'recent_users' => $db->fetchAll(
        "SELECT user_id, full_name, email, created_at, is_verified, is_active 
         FROM users 
         ORDER BY created_at DESC 
         LIMIT 5"
    ),
    'recent_reports' => $db->fetchAll(
        "SELECT r.*, u.full_name 
         FROM user_reports r 
         JOIN users u ON r.user_id = u.user_id 
         ORDER BY r.created_at DESC 
         LIMIT 5"
    ),
    'recent_notifications' => $db->fetchAll(
        "SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5"
    ),
];

$totalUsers = ($stats['total_users'] && isset($stats['total_users']['count'])) ? $stats['total_users']['count'] : 0;
$totalAdmins = ($stats['total_admins'] && isset($stats['total_admins']['count'])) ? $stats['total_admins']['count'] : 0;
$totalNotifications = ($stats['total_notifications'] && isset($stats['total_notifications']['count'])) ? $stats['total_notifications']['count'] : 0;
$totalReports = ($stats['total_reports'] && isset($stats['total_reports']['count'])) ? $stats['total_reports']['count'] : 0;
$activeAreas = ($stats['active_areas'] && isset($stats['active_areas']['count'])) ? $stats['active_areas']['count'] : 0;

function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-pending"><i class="fas fa-clock"></i> Pending</span>',
        'in_progress' => '<span class="badge badge-progress"><i class="fas fa-spinner"></i> In Progress</span>',
        'resolved' => '<span class="badge badge-resolved"><i class="fas fa-check-circle"></i> Resolved</span>',
        'rejected' => '<span class="badge badge-rejected"><i class="fas fa-times-circle"></i> Rejected</span>',
        'sent' => '<span class="badge badge-sent"><i class="fas fa-check-circle"></i> Sent</span>',
        'scheduled' => '<span class="badge badge-scheduled"><i class="fas fa-clock"></i> Scheduled</span>',
        'draft' => '<span class="badge badge-draft"><i class="fas fa-pencil"></i> Draft</span>'
    ];
    return isset($badges[$status]) ? $badges[$status] : '<span class="badge badge-default">' . ucfirst($status) . '</span>';
}

function getReportTypeLabel($type) {
    $labels = [
        'missed_collection' => 'Missed Collection',
        'illegal_dumping' => 'Illegal Dumping',
        'overflowing_bins' => 'Overflowing Bins',
        'service_complaint' => 'Service Complaint',
        'suggestion' => 'Suggestion',
        'other' => 'Other'
    ];
    return isset($labels[$type]) ? $labels[$type] : ucfirst(str_replace('_', ' ', $type));
}

function getNotificationTypeLabel($type) {
    $labels = [
        'schedule_update' => 'Schedule Update',
        'emergency' => 'Emergency',
        'general' => 'General',
        'recycling_tip' => 'Recycling Tip',
        'event' => 'Event',
        'alert' => 'Alert'
    ];
    return isset($labels[$type]) ? $labels[$type] : ucfirst(str_replace('_', ' ', $type));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - WasteAlert Lusaka</title>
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
        .admin-badge {
            background: #ff6f00;
            color: white;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-left: 4px;
        }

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
        
        /* =============================================
           ADMIN LOGOUT BUTTON STYLES
           ============================================= */
        .dropdown-menu .logout-link {
            color: #d32f2f;
            font-weight: 600;
            cursor: pointer;
        }
        .dropdown-menu .logout-link:hover {
            background: #ffebee;
            color: #b71c1c;
        }
        .dropdown-menu .logout-link i {
            color: #d32f2f;
        }
        .dropdown-menu .logout-link:hover i {
            color: #b71c1c;
        }

        .page-container {
            max-width: 1280px;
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

        .page-header-right .admin-badge-large {
            background: #ff6f00;
            color: white;
            padding: 8px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }

        .stat-card .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .stat-card .stat-icon.green { background: rgba(46, 125, 50, 0.1); color: #2e7d32; }
        .stat-card .stat-icon.blue { background: rgba(25, 118, 210, 0.1); color: #1976d2; }
        .stat-card .stat-icon.orange { background: rgba(245, 124, 0, 0.1); color: #f57c00; }
        .stat-card .stat-icon.red { background: rgba(211, 47, 47, 0.1); color: #d32f2f; }

        .stat-card .stat-info { flex: 1; }
        .stat-card .stat-info .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: #1a1a1a;
            line-height: 1.2;
        }
        .stat-card .stat-info .stat-label {
            font-size: 14px;
            color: #6c757d;
            font-weight: 500;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .card-header h3 {
            font-size: 17px;
            font-weight: 700;
            color: #1a1a1a;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header h3 i { color: #2e7d32; }

        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table thead th { text-align: left; padding: 10px 12px; font-weight: 600; color: #6c757d; border-bottom: 2px solid #e8e8e8; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
        table tbody td { padding: 10px 12px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
        table tbody tr:hover { background: #f8faf8; }

        .badge {
            font-size: 11px;
            font-weight: 600;
            padding: 3px 12px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-pending { background: #fff3e0; color: #f57c00; }
        .badge-progress { background: #e3f2fd; color: #1976d2; }
        .badge-resolved { background: #e8f5e9; color: #2e7d32; }
        .badge-rejected { background: #ffebee; color: #d32f2f; }
        .badge-sent { background: #e8f5e9; color: #2e7d32; }
        .badge-scheduled { background: #e3f2fd; color: #1976d2; }
        .badge-draft { background: #f5f5f5; color: #6c757d; }
        .badge-default { background: #e8e8e8; color: #6c757d; }

        .empty-state { text-align: center; padding: 20px; color: #6c757d; }
        .empty-state i { font-size: 32px; color: #e0e0e0; display: block; margin-bottom: 8px; }

        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
        }

        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 16px;
            background: #f8faf8;
            border-radius: 12px;
            text-decoration: none;
            color: #1a1a1a;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            gap: 8px;
        }

        .quick-action-btn:hover {
            background: #e8f5e9;
            border-color: #2e7d32;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(46, 125, 50, 0.12);
        }

        .quick-action-btn i {
            font-size: 28px;
            color: #2e7d32;
        }
        .quick-action-btn span {
            font-size: 13px;
            font-weight: 500;
            text-align: center;
        }

        @media (max-width: 1024px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .content-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .page-header-right { width: 100%; }
            .page-header-right .admin-badge-large { width: 100%; justify-content: center; }
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
            .stat-card { padding: 16px; }
            .stat-card .stat-icon { width: 44px; height: 44px; font-size: 18px; }
            .stat-card .stat-info .stat-number { font-size: 22px; }
            .card { padding: 18px; }
            .quick-actions-grid { grid-template-columns: repeat(2, 1fr); }
            .dropdown-menu { right: -20px; }
        }

        @media (max-width: 480px) {
            .navbar { padding: 0 12px; height: 60px; }
            body { padding-top: 60px; }
            .navbar-brand .brand-icon { width: 34px; height: 34px; font-size: 16px; }
            .navbar-brand .brand-text { font-size: 16px; }
            .navbar-menu a { padding: 4px 8px; font-size: 12px; }
            .navbar-menu a .badge { font-size: 9px; padding: 1px 6px; }
            .dropdown-toggle { padding: 4px 8px; font-size: 12px; }
            .dropdown-toggle .avatar { width: 28px; height: 28px; font-size: 12px; }
            .page-container { padding: 16px 12px 30px; }
            .page-header-left h1 { font-size: 20px; }
            .stats-grid { grid-template-columns: 1fr; }
            .quick-actions-grid { grid-template-columns: 1fr 1fr; }
            .card { padding: 16px; }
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
                <a href="index.php" class="active"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a>
                <a href="notifications.php"><i class="fas fa-bell"></i><span>Notifications</span></a>
                <a href="users.php"><i class="fas fa-users"></i><span>Users</span></a>
                <a href="areas.php"><i class="fas fa-map-marker-alt"></i><span>Areas</span></a>
                <a href="reports.php"><i class="fas fa-flag"></i><span>Reports</span></a>
                <a href="schedule.php"><i class="fas fa-calendar-alt"></i><span>Schedule</span></a>
                <div class="dropdown">
                    <button class="dropdown-toggle">
                        <div class="avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                        <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>
                        <i class="fas fa-chevron-down" style="font-size: 12px; opacity: 0.6;"></i>
                    </button>
                    <div class="dropdown-menu">
                        <a href="../public/profile.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="settings.php"><i class="fas fa-cog"></i> Admin Settings</a>
                        <hr>
                        <!-- =============================================
                        ADMIN LOGOUT - Redirects to Admin Login
                        ============================================= -->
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
                <h1><i class="fas fa-chart-pie"></i> Admin Dashboard</h1>
                <div class="subtitle">Overview of your waste management system</div>
            </div>
            <div class="page-header-right">
                <div class="admin-badge-large">
                    <i class="fas fa-shield-alt"></i>
                    <?php echo ucfirst($user['role']); ?> Access
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $totalUsers + $totalAdmins; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-bell"></i></div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $totalNotifications; ?></div>
                    <div class="stat-label">Notifications</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-flag"></i></div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $totalReports; ?></div>
                    <div class="stat-label">Reports</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red"><i class="fas fa-map-marker-alt"></i></div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $activeAreas; ?></div>
                    <div class="stat-label">Active Areas</div>
                </div>
            </div>
        </div>

        <div class="content-grid">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="quick-actions-grid">
                    <a href="notifications.php?action=create" class="quick-action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>New Notification</span>
                    </a>
                    <a href="users.php" class="quick-action-btn">
                        <i class="fas fa-user-plus"></i>
                        <span>Manage Users</span>
                    </a>
                    <a href="areas.php" class="quick-action-btn">
                        <i class="fas fa-plus"></i>
                        <span>Add Area</span>
                    </a>
                    <a href="reports.php" class="quick-action-btn">
                        <i class="fas fa-check-double"></i>
                        <span>Review Reports</span>
                    </a>
                    <a href="schedule.php" class="quick-action-btn">
                        <i class="fas fa-calendar-plus"></i>
                        <span>Update Schedule</span>
                    </a>
                    <a href="../public/recycling-tips.php" class="quick-action-btn">
                        <i class="fas fa-recycle"></i>
                        <span>Recycling Tips</span>
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-users"></i> Recent Users</h3>
                    <a href="users.php" style="color: #2e7d32; font-size: 13px; font-weight: 500; text-decoration: none;">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (empty($stats['recent_users'])): ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <p>No users registered yet</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['recent_users'] as $u): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td>
                                            <?php if (!$u['is_active']): ?>
                                                <span class="badge badge-rejected"><i class="fas fa-times"></i> Inactive</span>
                                            <?php elseif (!$u['is_verified']): ?>
                                                <span class="badge badge-pending"><i class="fas fa-clock"></i> Unverified</span>
                                            <?php else: ?>
                                                <span class="badge badge-resolved"><i class="fas fa-check"></i> Active</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- =============================================
    ADMIN LOGOUT SCRIPT
    ============================================= -->
    <script>
        // =============================================
        // ADMIN LOGOUT - Redirects to Admin Login
        // =============================================
        document.getElementById('logoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../api/admin_logout.php';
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

        console.log('🔐 Admin Dashboard loaded');
        console.log('👤 Admin:', '<?php echo htmlspecialchars($user['full_name']); ?>');
        console.log('📊 Total Users:', <?php echo $totalUsers + $totalAdmins; ?>);
        console.log('📊 Total Notifications:', <?php echo $totalNotifications; ?>);
        console.log('📊 Total Reports:', <?php echo $totalReports; ?>);
        console.log('🚪 Click Logout to return to admin login');
    </script>

</body>
</html>