<?php
// =============================================
// ADMIN AREAS MANAGEMENT
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAdmin();

$user = auth()->getCurrentUser();
$db = db();

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $areaId = isset($_POST['area_id']) ? (int)$_POST['area_id'] : 0;

    switch ($action) {
        case 'create':
            $areaName = trim($_POST['area_name'] ?? '');
            $wardNumber = trim($_POST['ward_number'] ?? '');
            $frequency = $_POST['collection_frequency'] ?? 'weekly';
            
            if (empty($areaName)) {
                $message = 'Area name is required.';
                $messageType = 'error';
            } else {
                $data = [
                    'area_name' => $areaName,
                    'ward_number' => $wardNumber,
                    'collection_frequency' => $frequency,
                    'is_active' => 1
                ];
                $result = $db->insert('areas', $data);
                if ($result) {
                    $message = 'Area created successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to create area.';
                    $messageType = 'error';
                }
            }
            break;

        case 'update':
            $areaName = trim($_POST['area_name'] ?? '');
            $wardNumber = trim($_POST['ward_number'] ?? '');
            $frequency = $_POST['collection_frequency'] ?? 'weekly';
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($areaName)) {
                $message = 'Area name is required.';
                $messageType = 'error';
            } else {
                $data = [
                    'area_name' => $areaName,
                    'ward_number' => $wardNumber,
                    'collection_frequency' => $frequency,
                    'is_active' => $isActive
                ];
                $result = $db->update(
                    'areas',
                    $data,
                    'area_id = :id',
                    ['id' => $areaId]
                );
                if ($result) {
                    $message = 'Area updated successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to update area.';
                    $messageType = 'error';
                }
            }
            break;

        case 'delete':
            $result = $db->update(
                'areas',
                ['is_active' => 0],
                'area_id = :id',
                ['id' => $areaId]
            );
            if ($result) {
                $message = 'Area deleted successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to delete area.';
                $messageType = 'error';
            }
            break;
    }
}

// Get all areas
$areas = $db->fetchAll("SELECT * FROM areas ORDER BY area_name");

// Get area for editing
$editArea = null;
if (isset($_GET['edit']) && $_GET['edit']) {
    $editArea = $db->fetch(
        "SELECT * FROM areas WHERE area_id = ?",
        [(int)$_GET['edit']]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Areas - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        /* Same base styles - keeping it consistent with other admin pages */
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
        .btn-danger { padding: 10px 24px; background: #d32f2f; color: white; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-danger:hover { background: #b71c1c; transform: translateY(-2px); }

        .card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04); border: 1px solid rgba(0, 0, 0, 0.04); margin-bottom: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .card-header h3 { font-size: 18px; font-weight: 700; color: #1a1a1a; display: flex; align-items: center; gap: 10px; }
        .card-header h3 i { color: #2e7d32; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; color: #1a1a1a; }
        .form-group label .required { color: #d32f2f; }
        .form-group input, .form-group select { width: 100%; padding: 10px 14px; border: 2px solid #e8e8e8; border-radius: 10px; font-size: 14px; font-family: 'Inter', sans-serif; transition: all 0.3s ease; background: #f8faf8; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #2e7d32; background: white; box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08); }
        .form-group .checkbox-group { display: flex; align-items: center; gap: 10px; padding: 4px 0; }
        .form-group .checkbox-group input[type="checkbox"] { width: 20px; height: 20px; accent-color: #2e7d32; cursor: pointer; }
        .form-group .checkbox-group label { font-weight: 400; font-size: 14px; color: #4a4a4a; cursor: pointer; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; }
        .alert .alert-icon { font-size: 18px; flex-shrink: 0; }
        .alert .alert-close { margin-left: auto; background: none; border: none; font-size: 18px; cursor: pointer; color: inherit; opacity: 0.7; }
        .alert .alert-close:hover { opacity: 1; }

        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table thead th { text-align: left; padding: 10px 12px; font-weight: 600; color: #6c757d; border-bottom: 2px solid #e8e8e8; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
        table tbody td { padding: 10px 12px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
        table tbody tr:hover { background: #f8faf8; }

        .badge { font-size: 11px; font-weight: 600; padding: 3px 12px; border-radius: 50px; display: inline-flex; align-items: center; gap: 4px; }
        .badge-active { background: #e8f5e9; color: #2e7d32; }
        .badge-inactive { background: #ffebee; color: #d32f2f; }
        .badge-daily { background: #e3f2fd; color: #1976d2; }
        .badge-weekly { background: #e8f5e9; color: #2e7d32; }
        .badge-bi-weekly { background: #fff3e0; color: #f57c00; }
        .badge-monthly { background: #f3e5f5; color: #7b1fa2; }

        .action-buttons { display: flex; gap: 6px; flex-wrap: wrap; }
        .action-btn { padding: 4px 10px; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; font-family: 'Inter', sans-serif; display: inline-flex; align-items: center; gap: 4px; }
        .action-btn.edit { background: #e3f2fd; color: #1976d2; }
        .action-btn.edit:hover { background: #1976d2; color: white; }
        .action-btn.delete { background: #ffebee; color: #d32f2f; }
        .action-btn.delete:hover { background: #d32f2f; color: white; }

        .empty-state { text-align: center; padding: 40px 20px; color: #6c757d; }
        .empty-state i { font-size: 48px; color: #e0e0e0; margin-bottom: 12px; display: block; }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .form-row { grid-template-columns: 1fr; }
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
                <a href="users.php"><i class="fas fa-users"></i><span>Users</span></a>
                <a href="areas.php" class="active"><i class="fas fa-map-marker-alt"></i><span>Areas</span></a>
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
                    <i class="fas fa-map-marker-alt"></i>
                    Manage Areas
                </h1>
                <div class="subtitle">Add and manage service areas in Lusaka</div>
            </div>
            <a href="?action=new" class="btn-primary">
                <i class="fas fa-plus-circle"></i> Add New Area
            </a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <span class="alert-icon"><i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i></span>
                <span><?php echo $message; ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['action']) && $_GET['action'] === 'new'): ?>
            <!-- Create/Edit Form -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas <?php echo $editArea ? 'fa-edit' : 'fa-plus-circle'; ?>"></i>
                        <?php echo $editArea ? 'Edit Area' : 'Add New Area'; ?>
                    </h3>
                    <a href="areas.php" class="btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="<?php echo $editArea ? 'update' : 'create'; ?>">
                    <?php if ($editArea): ?>
                        <input type="hidden" name="area_id" value="<?php echo $editArea['area_id']; ?>">
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="area_name">Area Name <span class="required">*</span></label>
                            <input type="text" id="area_name" name="area_name" 
                                   value="<?php echo $editArea ? htmlspecialchars($editArea['area_name']) : ''; ?>" 
                                   placeholder="Enter area name" required>
                        </div>
                        <div class="form-group">
                            <label for="ward_number">Ward Number</label>
                            <input type="text" id="ward_number" name="ward_number" 
                                   value="<?php echo $editArea ? htmlspecialchars($editArea['ward_number']) : ''; ?>" 
                                   placeholder="Enter ward number">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="collection_frequency">Collection Frequency</label>
                            <select id="collection_frequency" name="collection_frequency">
                                <option value="daily" <?php echo ($editArea && $editArea['collection_frequency'] === 'daily') ? 'selected' : ''; ?>>Daily</option>
                                <option value="weekly" <?php echo ($editArea && $editArea['collection_frequency'] === 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                                <option value="bi-weekly" <?php echo ($editArea && $editArea['collection_frequency'] === 'bi-weekly') ? 'selected' : ''; ?>>Bi-Weekly</option>
                                <option value="monthly" <?php echo ($editArea && $editArea['collection_frequency'] === 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <div class="checkbox-group" style="padding-top: 28px;">
                                <input type="checkbox" id="is_active" name="is_active" 
                                       <?php echo (!$editArea || $editArea['is_active']) ? 'checked' : ''; ?>>
                                <label for="is_active">Active</label>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 12px; margin-top: 20px;">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> <?php echo $editArea ? 'Update Area' : 'Create Area'; ?>
                        </button>
                        <a href="areas.php" class="btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Areas List -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> All Areas</h3>
                <span style="font-size: 14px; color: #6c757d;">Total: <?php echo count($areas); ?></span>
            </div>

            <?php if (empty($areas)): ?>
                <div class="empty-state">
                    <i class="fas fa-map-marker-alt"></i>
                    <p>No areas added yet</p>
                    <a href="?action=new" class="btn-primary" style="margin-top: 12px;">
                        <i class="fas fa-plus-circle"></i> Add Your First Area
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Area Name</th>
                                <th>Ward</th>
                                <th>Frequency</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($areas as $area): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($area['area_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($area['ward_number'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php
                                        $freqBadges = [
                                            'daily' => 'badge-daily',
                                            'weekly' => 'badge-weekly',
                                            'bi-weekly' => 'badge-bi-weekly',
                                            'monthly' => 'badge-monthly'
                                        ];
                                        $freqClass = $freqBadges[$area['collection_frequency']] ?? 'badge-weekly';
                                        ?>
                                        <span class="badge <?php echo $freqClass; ?>">
                                            <?php echo ucfirst(str_replace('-', ' ', $area['collection_frequency'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($area['is_active']): ?>
                                            <span class="badge badge-active"><i class="fas fa-check"></i> Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive"><i class="fas fa-times"></i> Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?php echo $area['area_id']; ?>" class="action-btn edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <button class="action-btn delete" onclick="deleteArea(<?php echo $area['area_id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function deleteArea(id) {
            if (confirm('Delete this area? This will affect users assigned to this area.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="area_id" value="${id}">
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

        console.log('📍 Admin Areas page loaded');
    </script>
</body>
</html>