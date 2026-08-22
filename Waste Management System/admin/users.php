<?php
// =============================================
// ADMIN USERS MANAGEMENT
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAdmin();

$user = auth()->getCurrentUser();
$db = db();

// Get all areas for dropdown
$areas = $db->fetchAll("SELECT area_id, area_name FROM areas WHERE is_active = 1 ORDER BY area_name");

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

    switch ($action) {
        case 'toggle_status':
            $userData = $db->fetch("SELECT is_active FROM users WHERE user_id = ?", [$userId]);
            if ($userData) {
                $newStatus = $userData['is_active'] ? 0 : 1;
                $db->update(
                    'users',
                    ['is_active' => $newStatus],
                    'user_id = :id',
                    ['id' => $userId]
                );
                $message = 'User status updated successfully!';
                $messageType = 'success';
            }
            break;

        case 'toggle_verify':
            $userData = $db->fetch("SELECT is_verified FROM users WHERE user_id = ?", [$userId]);
            if ($userData) {
                $newStatus = $userData['is_verified'] ? 0 : 1;
                $db->update(
                    'users',
                    ['is_verified' => $newStatus],
                    'user_id = :id',
                    ['id' => $userId]
                );
                $message = 'User verification status updated!';
                $messageType = 'success';
            }
            break;

        case 'change_role':
            $newRole = $_POST['role'] ?? 'user';
            $db->update(
                'users',
                ['role' => $newRole],
                'user_id = :id',
                ['id' => $userId]
            );
            $message = 'User role updated successfully!';
            $messageType = 'success';
            break;

        case 'delete':
            if ($userId != $user['user_id']) {
                $db->update(
                    'users',
                    ['is_active' => 0],
                    'user_id = :id',
                    ['id' => $userId]
                );
                $message = 'User deleted successfully!';
                $messageType = 'success';
            } else {
                $message = 'You cannot delete your own account!';
                $messageType = 'error';
            }
            break;
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$roleFilter = isset($_GET['role']) ? $_GET['role'] : '';

$whereConditions = ["is_active = 1"];
$params = [];

if ($search) {
    $whereConditions[] = "(full_name LIKE ? OR email LIKE ? OR phone_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($roleFilter) {
    $whereConditions[] = "role = ?";
    $params[] = $roleFilter;
}

$whereClause = implode(' AND ', $whereConditions);

// Get total count
$countSql = "SELECT COUNT(*) as count FROM users WHERE {$whereClause}";
$totalCount = $db->fetch($countSql, $params);
$totalPages = ceil($totalCount['count'] / $limit);

// Get users
$params[] = $limit;
$params[] = $offset;

$users = $db->fetchAll(
    "SELECT u.*, a.area_name 
     FROM users u
     LEFT JOIN areas a ON u.area_id = a.area_id
     WHERE {$whereClause}
     ORDER BY u.created_at DESC
     LIMIT ? OFFSET ?",
    $params
);

function getRoleBadge($role) {
    $badges = [
        'user' => '<span class="badge badge-user"><i class="fas fa-user"></i> User</span>',
        'admin' => '<span class="badge badge-admin"><i class="fas fa-user-shield"></i> Admin</span>',
        'super_admin' => '<span class="badge badge-super-admin"><i class="fas fa-crown"></i> Super Admin</span>'
    ];
    return $badges[$role] ?? '<span class="badge badge-default">' . ucfirst($role) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        /* Same base styles as notifications.php - keeping it consistent */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
            color: #1a1a1a;
            padding-top: 80px;
            min-height: 100vh;
        }

        .navbar { /* Same as notifications.php */ }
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

        .filter-bar {
            background: white;
            border-radius: 16px;
            padding: 16px 24px;
            margin-bottom: 24px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .filter-bar input,
        .filter-bar select {
            padding: 8px 14px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: #f8faf8;
            transition: all 0.3s ease;
            min-width: 180px;
        }

        .filter-bar input:focus,
        .filter-bar select:focus {
            outline: none;
            border-color: #2e7d32;
            background: white;
        }

        .filter-bar .search-wrapper {
            position: relative;
            flex: 1;
        }

        .filter-bar .search-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .filter-bar .search-wrapper input {
            width: 100%;
            padding-left: 40px;
            min-width: 0;
        }

        .btn-primary { padding: 10px 24px; background: #2e7d32; color: white; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-primary:hover { background: #1b5e20; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3); }

        .card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04); border: 1px solid rgba(0, 0, 0, 0.04); margin-bottom: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .card-header h3 { font-size: 18px; font-weight: 700; color: #1a1a1a; display: flex; align-items: center; gap: 10px; }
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

        .badge-user { background: #e3f2fd; color: #1976d2; }
        .badge-admin { background: #fff3e0; color: #f57c00; }
        .badge-super-admin { background: #ffcdd2; color: #d32f2f; }
        .badge-active { background: #e8f5e9; color: #2e7d32; }
        .badge-inactive { background: #ffebee; color: #d32f2f; }
        .badge-verified { background: #e8f5e9; color: #2e7d32; }
        .badge-unverified { background: #fff3e0; color: #f57c00; }

        .action-buttons { display: flex; gap: 6px; flex-wrap: wrap; }
        .action-btn {
            padding: 4px 10px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .action-btn.toggle { background: #e3f2fd; color: #1976d2; }
        .action-btn.toggle:hover { background: #1976d2; color: white; }
        .action-btn.role { background: #fff3e0; color: #f57c00; }
        .action-btn.role:hover { background: #f57c00; color: white; }
        .action-btn.delete { background: #ffebee; color: #d32f2f; }
        .action-btn.delete:hover { background: #d32f2f; color: white; }

        .pagination { display: flex; justify-content: center; gap: 6px; margin-top: 20px; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 8px 16px; border-radius: 8px; border: 2px solid #e8e8e8; text-decoration: none; color: #1a1a1a; transition: all 0.3s ease; font-weight: 500; font-size: 14px; }
        .pagination a:hover { border-color: #2e7d32; background: #e8f5e9; }
        .pagination .active { background: #2e7d32; color: white; border-color: #2e7d32; }
        .pagination .disabled { opacity: 0.4; cursor: not-allowed; }

        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; }
        .alert .alert-icon { font-size: 18px; flex-shrink: 0; }
        .alert .alert-close { margin-left: auto; background: none; border: none; font-size: 18px; cursor: pointer; color: inherit; opacity: 0.7; }
        .alert .alert-close:hover { opacity: 1; }

        .empty-state { text-align: center; padding: 40px 20px; color: #6c757d; }
        .empty-state i { font-size: 48px; color: #e0e0e0; margin-bottom: 12px; display: block; }

        .modal-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0, 0, 0, 0.5); z-index: 2000; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.active { display: flex; }
        .modal { background: white; border-radius: 16px; max-width: 500px; width: 100%; padding: 32px; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h2 { font-size: 22px; font-weight: 700; color: #1a1a1a; display: flex; align-items: center; gap: 10px; }
        .modal-header h2 i { color: #2e7d32; }
        .modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #6c757d; transition: all 0.3s ease; }
        .modal-close:hover { color: #1a1a1a; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; color: #1a1a1a; }
        .form-group select { width: 100%; padding: 10px 14px; border: 2px solid #e8e8e8; border-radius: 10px; font-size: 14px; font-family: 'Inter', sans-serif; transition: all 0.3s ease; background: #f8faf8; }
        .form-group select:focus { outline: none; border-color: #2e7d32; background: white; box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08); }

        .btn-secondary { padding: 10px 24px; background: #e8e8e8; color: #4a4a4a; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-secondary:hover { background: #d5d5d5; }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .filter-bar { flex-direction: column; }
            .filter-bar .search-wrapper { width: 100%; }
            .filter-bar input, .filter-bar select { width: 100%; min-width: 0; }
            .modal { padding: 20px; }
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
            .action-buttons { flex-direction: column; }
            .action-btn { width: 100%; justify-content: center; }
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
                <a href="users.php" class="active"><i class="fas fa-users"></i><span>Users</span></a>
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
                    <i class="fas fa-users"></i>
                    Manage Users
                </h1>
                <div class="subtitle">View and manage all registered users</div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <span class="alert-icon"><i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i></span>
                <span><?php echo $message; ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <div class="filter-bar">
            <div class="search-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search users by name, email, or phone..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       onkeyup="if(event.keyCode===13) this.form.submit()">
            </div>
            <select id="roleFilter" onchange="applyFilters()">
                <option value="">All Roles</option>
                <option value="user" <?php echo $roleFilter === 'user' ? 'selected' : ''; ?>>User</option>
                <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="super_admin" <?php echo $roleFilter === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
            </select>
            <button class="btn-primary" onclick="applyFilters()">
                <i class="fas fa-filter"></i> Filter
            </button>
            <button class="btn-secondary" onclick="clearFilters()">
                <i class="fas fa-times"></i> Clear
            </button>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> All Users</h3>
                <span style="font-size: 14px; color: #6c757d;">Total: <?php echo $totalCount['count']; ?></span>
            </div>

            <?php if (empty($users)): ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <p>No users found</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Area</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($u['full_name']); ?></strong>
                                        <div style="font-size: 12px; color: #6c757d;">
                                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($u['phone_number']); ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><?php echo htmlspecialchars($u['area_name'] ?? 'Not set'); ?></td>
                                    <td><?php echo getRoleBadge($u['role']); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                            <?php if ($u['is_active']): ?>
                                                <span class="badge badge-active"><i class="fas fa-check"></i> Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-inactive"><i class="fas fa-times"></i> Inactive</span>
                                            <?php endif; ?>
                                            <?php if ($u['is_verified']): ?>
                                                <span class="badge badge-verified"><i class="fas fa-check-circle"></i> Verified</span>
                                            <?php else: ?>
                                                <span class="badge badge-unverified"><i class="fas fa-clock"></i> Unverified</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn toggle" onclick="toggleUser(<?php echo $u['user_id']; ?>, 'status')">
                                                <i class="fas <?php echo $u['is_active'] ? 'fa-pause' : 'fa-play'; ?>"></i>
                                                <?php echo $u['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                            </button>
                                            <button class="action-btn toggle" onclick="toggleUser(<?php echo $u['user_id']; ?>, 'verify')">
                                                <i class="fas <?php echo $u['is_verified'] ? 'fa-times' : 'fa-check'; ?>"></i>
                                                <?php echo $u['is_verified'] ? 'Unverify' : 'Verify'; ?>
                                            </button>
                                            <button class="action-btn role" onclick="openRoleModal(<?php echo $u['user_id']; ?>, '<?php echo $u['role']; ?>')">
                                                <i class="fas fa-user-shield"></i> Role
                                            </button>
                                            <?php if ($u['user_id'] != $user['user_id']): ?>
                                                <button class="action-btn delete" onclick="deleteUser(<?php echo $u['user_id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-chevron-left"></i> Previous</span>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="disabled">Next <i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Role Modal -->
    <div class="modal-overlay" id="roleModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-user-shield"></i> Change User Role</h2>
                <button class="modal-close" onclick="closeRoleModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="change_role">
                <input type="hidden" name="user_id" id="roleUserId">

                <div class="form-group">
                    <label for="role">Select Role</label>
                    <select id="role" name="role">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>

                <div style="display: flex; gap: 12px; margin-top: 20px;">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Update Role
                    </button>
                    <button type="button" class="btn-secondary" onclick="closeRoleModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function applyFilters() {
            const search = document.getElementById('searchInput').value;
            const role = document.getElementById('roleFilter').value;
            window.location.href = `?search=${encodeURIComponent(search)}&role=${encodeURIComponent(role)}`;
        }

        function clearFilters() {
            window.location.href = '?';
        }

        function toggleUser(id, action) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="toggle_${action}">
                <input type="hidden" name="user_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function openRoleModal(id, currentRole) {
            document.getElementById('roleModal').classList.add('active');
            document.getElementById('roleUserId').value = id;
            document.getElementById('role').value = currentRole;
        }

        function closeRoleModal() {
            document.getElementById('roleModal').classList.remove('active');
        }

        function deleteUser(id) {
            if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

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

        document.getElementById('roleModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeRoleModal();
        });

        // Enter key for search
        document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') applyFilters();
        });

        console.log('👥 Admin Users page loaded');
    </script>
</body>
</html>