<?php
// =============================================
// USER REPORT PAGE - COMPLETE FIXED VERSION
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAuth();

$user = auth()->getCurrentUser();
$db = db();

// =============================================
// HANDLE REPORT SUBMISSION (POST)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Get input
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    // Validate required fields
    $reportType = isset($input['report_type']) ? trim($input['report_type']) : '';
    $title = isset($input['title']) ? trim($input['title']) : '';
    $description = isset($input['description']) ? trim($input['description']) : '';
    $location = isset($input['location']) ? trim($input['location']) : '';
    
    if (empty($reportType)) {
        echo json_encode(['status' => 'error', 'message' => 'Report type is required']);
        exit;
    }
    
    if (empty($title)) {
        echo json_encode(['status' => 'error', 'message' => 'Title is required']);
        exit;
    }
    
    if (empty($description)) {
        echo json_encode(['status' => 'error', 'message' => 'Description is required']);
        exit;
    }
    
    // Validate report type
    $validTypes = ['missed_collection', 'illegal_dumping', 'overflowing_bins', 'service_complaint', 'suggestion', 'other'];
    if (!in_array($reportType, $validTypes)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid report type']);
        exit;
    }
    
    // Prepare data
    $reportData = [
        'user_id' => $user['user_id'],
        'area_id' => isset($user['area_id']) ? $user['area_id'] : null,
        'report_type' => $reportType,
        'title' => $title,
        'description' => $description,
        'status' => 'pending',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Parse location if provided
    if (!empty($location)) {
        if (preg_match('/Lat:\s*([\d.-]+),\s*Lng:\s*([\d.-]+)/', $location, $matches)) {
            $reportData['latitude'] = (float)$matches[1];
            $reportData['longitude'] = (float)$matches[2];
        }
    }
    
    // Insert into database
    try {
        $reportId = $db->insert('user_reports', $reportData);
        
        if ($reportId) {
            // Notify admins about the new report
            try {
                $admins = $db->fetchAll(
                    "SELECT user_id FROM users WHERE role IN ('admin', 'super_admin') AND is_active = 1"
                );
                
                if (is_array($admins) && !empty($admins)) {
                    // Create a notification for the report
                    $notificationId = $db->insert('notifications', [
                        'title' => 'New Report: ' . $title,
                        'message' => 'A new ' . str_replace('_', ' ', $reportType) . ' report has been submitted by ' . $user['full_name'] . ' from area ID ' . $user['area_id'] . '. Please review it.',
                        'type' => 'alert',
                        'priority' => 'high',
                        'target_area_id' => null,
                        'created_by' => $user['user_id'],
                        'status' => 'sent',
                        'sent_at' => date('Y-m-d H:i:s'),
                        'is_active' => 1,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                    
                    // Create delivery records for all admins
                    if ($notificationId) {
                        foreach ($admins as $admin) {
                            $db->insert('notification_delivery', [
                                'notification_id' => $notificationId,
                                'user_id' => $admin['user_id'],
                                'delivery_method' => 'in_app',
                                'status' => 'pending',
                                'created_at' => date('Y-m-d H:i:s')
                            ]);
                        }
                    }
                }
            } catch (Exception $e) {
                // Silently fail if notification creation fails - don't block the report submission
                error_log('Report notification error: ' . $e->getMessage());
            }
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Report submitted successfully! Admins have been notified.',
                'data' => ['report_id' => $reportId]
            ]);
            exit;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save report. Please try again.']);
            exit;
        }
    } catch (Exception $e) {
        error_log('Report submission error: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// =============================================
// GET USER'S AREA
// =============================================
$areaResult = $db->fetch(
    "SELECT area_id, area_name FROM areas WHERE area_id = ?",
    [$user['area_id']]
);
$area = array('area_name' => 'Not set');
if ($areaResult && is_array($areaResult)) {
    $area['area_name'] = isset($areaResult['area_name']) ? $areaResult['area_name'] : 'Not set';
}

// =============================================
// GET UNREAD COUNT
// =============================================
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

// =============================================
// GET USER'S REPORTS
// =============================================
$userReports = $db->fetchAll(
    "SELECT * FROM user_reports 
     WHERE user_id = ? 
     ORDER BY created_at DESC 
     LIMIT 10",
    [$user['user_id']]
);
if (!is_array($userReports)) $userReports = array();

function getReportStatusBadge($status) {
    $badges = array(
        'pending' => '<span class="status-badge pending"><i class="fas fa-clock"></i> Pending</span>',
        'in_progress' => '<span class="status-badge in-progress"><i class="fas fa-spinner"></i> In Progress</span>',
        'resolved' => '<span class="status-badge resolved"><i class="fas fa-check-circle"></i> Resolved</span>',
        'rejected' => '<span class="status-badge rejected"><i class="fas fa-times-circle"></i> Rejected</span>'
    );
    return isset($badges[$status]) ? $badges[$status] : '<span class="status-badge pending">' . ucfirst($status) . '</span>';
}

function getReportTypeIcon($type) {
    $icons = array(
        'missed_collection' => 'fa-calendar-times',
        'illegal_dumping' => 'fa-trash',
        'overflowing_bins' => 'fa-exclamation-triangle',
        'service_complaint' => 'fa-comment-dots',
        'suggestion' => 'fa-lightbulb',
        'other' => 'fa-ellipsis-h'
    );
    return isset($icons[$type]) ? $icons[$type] : 'fa-flag';
}

function getReportTypeLabel($type) {
    $labels = array(
        'missed_collection' => 'Missed Collection',
        'illegal_dumping' => 'Illegal Dumping',
        'overflowing_bins' => 'Overflowing Bins',
        'service_complaint' => 'Service Complaint',
        'suggestion' => 'Suggestion',
        'other' => 'Other'
    );
    return isset($labels[$type]) ? $labels[$type] : ucfirst(str_replace('_', ' ', $type));
}

function formatDate($date, $format = 'M d, Y h:i A') {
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
    <title>Report Issue - WasteLink Lusaka</title>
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
        .navbar-menu a.active { color: #2e7d32; background: rgba(46, 125, 50, 0.1); }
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

        .page-container { max-width: 1280px; margin: 0 auto; padding: 24px 20px 40px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px; }
        .page-header-left h1 { font-size: 28px; font-weight: 800; color: #1a1a1a; display: flex; align-items: center; gap: 12px; }
        .page-header-left h1 i { color: #2e7d32; }
        .page-header-left .subtitle { color: #6c757d; font-size: 14px; margin-top: 2px; }

        .report-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04); border: 1px solid rgba(0, 0, 0, 0.04); }
        .card-title { font-size: 18px; font-weight: 700; color: #1a1a1a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .card-title i { color: #2e7d32; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; color: #1a1a1a; }
        .form-group label .required { color: #d32f2f; }
        .form-group select, .form-group input, .form-group textarea { width: 100%; padding: 10px 14px; border: 2px solid #e8e8e8; border-radius: 10px; font-size: 14px; font-family: 'Inter', sans-serif; transition: all 0.3s ease; background: #f8faf8; }
        .form-group select:focus, .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #2e7d32; background: white; box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08); }
        .form-group textarea { resize: vertical; min-height: 120px; }
        .form-group .helper-text { font-size: 12px; color: #6c757d; margin-top: 4px; }

        .btn-submit { width: 100%; padding: 14px; background: #2e7d32; color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 700; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-submit:hover { background: #1b5e20; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3); }
        .btn-submit:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        .btn-submit .spinner { display: none; animation: spin 1s linear infinite; }
        .btn-submit.loading .spinner { display: inline-block; }
        .btn-submit.loading .btn-text { display: none; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        .btn-location { background: none; border: none; color: #2e7d32; font-weight: 600; cursor: pointer; font-family: 'Inter', sans-serif; font-size: 13px; padding: 4px 12px; border-radius: 6px; transition: all 0.3s ease; }
        .btn-location:hover { background: rgba(46, 125, 50, 0.1); }

        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; display: flex; align-items: center; gap: 12px; }
        .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; }
        .alert-info { background: #e3f2fd; color: #0d47a1; border: 1px solid #90caf9; }
        .alert .alert-icon { font-size: 18px; flex-shrink: 0; }
        .alert .alert-close { margin-left: auto; background: none; border: none; font-size: 18px; cursor: pointer; color: inherit; opacity: 0.7; }

        .report-item { padding: 14px 16px; border-radius: 10px; background: #f8faf8; margin-bottom: 10px; border-left: 4px solid #e8e8e8; }
        .report-item:last-child { margin-bottom: 0; }
        .report-item .report-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
        .report-item .report-title { font-weight: 600; color: #1a1a1a; display: flex; align-items: center; gap: 8px; }
        .report-item .report-title i { color: #2e7d32; }
        .report-item .report-message { font-size: 14px; color: #4a4a4a; margin: 4px 0 8px; }
        .report-item .report-meta { font-size: 12px; color: #6c757d; display: flex; gap: 12px; flex-wrap: wrap; }

        .status-badge { font-size: 11px; font-weight: 600; padding: 3px 12px; border-radius: 50px; }
        .status-badge.pending { background: #fff3e0; color: #f57c00; }
        .status-badge.in-progress { background: #e3f2fd; color: #1976d2; }
        .status-badge.resolved { background: #e8f5e9; color: #2e7d32; }
        .status-badge.rejected { background: #ffebee; color: #d32f2f; }

        .empty-reports { text-align: center; padding: 30px 20px; color: #6c757d; }
        .empty-reports i { font-size: 48px; color: #e0e0e0; display: block; margin-bottom: 12px; }

        #debugInfo {
            margin-top: 16px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 12px;
            font-family: monospace;
            color: #495057;
            display: none;
            border: 1px solid #dee2e6;
            max-height: 200px;
            overflow: auto;
            white-space: pre-wrap;
        }

        #debugInfo.show { display: block; }

        @media (max-width: 1024px) { .report-grid { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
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
            .card { padding: 18px; }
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
                <a href="report.php" class="active"><i class="fas fa-flag"></i><span>Report</span></a>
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
                <h1><i class="fas fa-flag"></i> Report an Issue</h1>
                <div class="subtitle">Help us keep <?php echo htmlspecialchars($area['area_name']); ?> clean</div>
            </div>
        </div>

        <div class="report-grid">
            <div>
                <div class="card">
                    <div class="card-title"><i class="fas fa-pen"></i> Submit a Report</div>
                    <div id="alertMessage" class="alert" style="display:none;"></div>

                    <form id="reportForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                        <div class="form-group">
                            <label for="report_type">Report Type <span class="required">*</span></label>
                            <select id="report_type" name="report_type" required>
                                <option value="">Select a report type</option>
                                <option value="missed_collection">Missed Collection</option>
                                <option value="illegal_dumping">Illegal Dumping</option>
                                <option value="overflowing_bins">Overflowing Bins</option>
                                <option value="service_complaint">Service Complaint</option>
                                <option value="suggestion">Suggestion</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="title">Title <span class="required">*</span></label>
                            <input type="text" id="title" name="title" placeholder="Brief title of the issue" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description <span class="required">*</span></label>
                            <textarea id="description" name="description" placeholder="Describe the issue in detail..." required></textarea>
                            <div class="helper-text">Please provide as much detail as possible to help us resolve the issue quickly.</div>
                        </div>

                        <div class="form-group">
                            <label for="location">Location</label>
                            <div style="display: flex; gap: 8px; align-items: center;">
                                <input type="text" id="location" name="location" placeholder="Specific location" style="flex: 1;">
                                <button type="button" id="getLocationBtn" class="btn-location">
                                    <i class="fas fa-map-pin"></i>
                                </button>
                            </div>
                            <div class="helper-text">
                                <span id="locationStatus"><i class="fas fa-info-circle"></i> Click the pin icon to use your current location</span>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit" id="submitBtn">
                            <span class="spinner"><i class="fas fa-spinner"></i></span>
                            <span class="btn-text"><i class="fas fa-paper-plane"></i> Submit Report</span>
                        </button>

                        <!-- Debug Info -->
                        <div id="debugInfo"></div>
                    </form>
                </div>
            </div>

            <div>
                <div class="card">
                    <div class="card-title"><i class="fas fa-history"></i> Your Reports</div>

                    <?php if (empty($userReports)): ?>
                        <div class="empty-reports">
                            <i class="fas fa-file-alt"></i>
                            <p>You haven't submitted any reports yet.</p>
                            <small style="color: #6c757d;">Use the form to report an issue.</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($userReports as $report): ?>
                            <div class="report-item" style="border-left-color: <?php 
                                echo $report['status'] === 'resolved' ? '#2e7d32' : 
                                    ($report['status'] === 'rejected' ? '#d32f2f' : 
                                    ($report['status'] === 'in_progress' ? '#1976d2' : '#f57c00')); 
                            ?>;">
                                <div class="report-header">
                                    <div class="report-title">
                                        <i class="fas <?php echo getReportTypeIcon($report['report_type']); ?>"></i>
                                        <?php echo htmlspecialchars($report['title']); ?>
                                    </div>
                                    <?php echo getReportStatusBadge($report['status']); ?>
                                </div>
                                <div class="report-message">
                                    <?php echo htmlspecialchars(substr($report['description'], 0, 100)); ?>
                                    <?php if (strlen($report['description']) > 100): ?>...<?php endif; ?>
                                </div>
                                <div class="report-meta">
                                    <span><i class="fas fa-tag"></i> <?php echo getReportTypeLabel($report['report_type']); ?></span>
                                    <span><i class="far fa-clock"></i> <?php echo formatDate($report['created_at']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // =============================================
        // LOGOUT HANDLER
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

        // =============================================
        // REPORT FORM HANDLING
        // =============================================
        const form = document.getElementById('reportForm');
        const submitBtn = document.getElementById('submitBtn');
        const alertMessage = document.getElementById('alertMessage');
        const debugInfo = document.getElementById('debugInfo');

        function showAlert(message, type) {
            type = type || 'info';
            alertMessage.style.display = 'flex';
            alertMessage.className = 'alert alert-' + type;
            alertMessage.innerHTML = '<span class="alert-icon"><i class="fas ' + 
                (type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle') + 
                '"></i></span><span>' + message + '</span><button class="alert-close" onclick="this.parentElement.style.display=\'none\'">&times;</button>';
        }

        function showDebug(data) {
            debugInfo.classList.add('show');
            debugInfo.textContent = 'Debug Info:\n' + JSON.stringify(data, null, 2);
        }

        document.getElementById('getLocationBtn')?.addEventListener('click', function() {
            const statusEl = document.getElementById('locationStatus');
            const locationInput = document.getElementById('location');
            
            if (!navigator.geolocation) {
                statusEl.innerHTML = '<i class="fas fa-exclamation-circle"></i> Geolocation is not supported';
                return;
            }
            statusEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting location...';
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    locationInput.value = 'Lat: ' + position.coords.latitude.toFixed(6) + ', Lng: ' + position.coords.longitude.toFixed(6);
                    statusEl.innerHTML = '<i class="fas fa-check-circle" style="color: #2e7d32;"></i> Location captured!';
                },
                function(error) {
                    statusEl.innerHTML = '<i class="fas fa-exclamation-circle" style="color: #d32f2f;"></i> Unable to get location';
                }
            );
        });

        form?.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(form);
            const data = {};
            formData.forEach(function(value, key) { data[key] = value; });
            delete data.csrf_token;

            if (!data.report_type || !data.title || !data.description) {
                showAlert('Please fill in all required fields.', 'error');
                return;
            }

            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            alertMessage.style.display = 'none';
            debugInfo.classList.remove('show');

            // =============================================
            // FIXED: Post to this same file (report.php)
            // instead of /api/reports.php
            // =============================================
            const apiUrl = 'report.php';
            console.log('Sending report to:', apiUrl);

            try {
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
                });

                const responseText = await response.text();
                console.log('Raw response:', responseText);

                showDebug({
                    url: apiUrl,
                    status: response.status,
                    statusText: response.statusText,
                    response: responseText.substring(0, 500)
                });

                // Check if HTML response (error page)
                if (responseText.trim().startsWith('<!DOCTYPE') || responseText.trim().startsWith('<html')) {
                    showAlert('Server returned HTML instead of JSON. Please check debug info.', 'error');
                    submitBtn.classList.remove('loading');
                    submitBtn.disabled = false;
                    return;
                }

                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    showAlert('Invalid server response. Please check debug info.', 'error');
                    submitBtn.classList.remove('loading');
                    submitBtn.disabled = false;
                    return;
                }

                if (result.status === 'success') {
                    showAlert(result.message || 'Report submitted successfully! Admins have been notified.', 'success');
                    form.reset();
                    setTimeout(function() { location.reload(); }, 2000);
                } else {
                    showAlert(result.message || 'Failed to submit report.', 'error');
                }
            } catch (error) {
                console.error('Network Error:', error);
                showDebug({ error: error.message, type: 'Network Error' });
                showAlert('Network error: ' + error.message, 'error');
            } finally {
                submitBtn.classList.remove('loading');
                submitBtn.disabled = false;
            }
        });

        console.log('📝 Report page loaded');
    </script>
</body>
</html>