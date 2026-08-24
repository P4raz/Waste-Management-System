<?php
// =============================================
// ADMIN REPORTS MANAGEMENT - COMPLETE FIXED VERSION
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAdmin();

$user = auth()->getCurrentUser();
$db = db();

// =============================================
// HANDLE ACTIONS
// =============================================
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;

    switch ($action) {
        case 'update_status':
            $newStatus = isset($_POST['status']) ? $_POST['status'] : 'pending';
            $adminNotes = isset($_POST['admin_notes']) ? trim($_POST['admin_notes']) : '';
            
            // Validate status
            $validStatuses = ['pending', 'in_progress', 'resolved', 'rejected'];
            if (!in_array($newStatus, $validStatuses)) {
                $message = 'Invalid status value.';
                $messageType = 'error';
                break;
            }
            
            // Check if report exists
            $report = $db->fetch(
                "SELECT * FROM user_reports WHERE report_id = ?",
                [$reportId]
            );
            
            if (!$report) {
                $message = 'Report not found.';
                $messageType = 'error';
                break;
            }
            
            // Prepare update data
            $updateData = [
                'status' => $newStatus,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // If status is resolved, add resolved info
            if ($newStatus === 'resolved') {
                $updateData['resolved_at'] = date('Y-m-d H:i:s');
                $updateData['resolved_by'] = $user['user_id'];
            } else {
                // Clear resolved info if status changed from resolved
                if ($report['status'] === 'resolved') {
                    $updateData['resolved_at'] = null;
                    $updateData['resolved_by'] = null;
                }
            }
            
            // Add admin notes if provided
            if (!empty($adminNotes)) {
                $existingNotes = isset($report['admin_notes']) ? $report['admin_notes'] : '';
                if (!empty($existingNotes)) {
                    $updateData['admin_notes'] = $existingNotes . "\n\n[" . date('Y-m-d H:i:s') . "] " . $adminNotes;
                } else {
                    $updateData['admin_notes'] = "[" . date('Y-m-d H:i:s') . "] " . $adminNotes;
                }
            }
            
            // Execute update using direct query with parameters (same as debug version)
            $sql = "UPDATE user_reports SET ";
            $updates = [];
            foreach ($updateData as $key => $value) {
                $updates[] = "$key = ?";
            }
            $sql .= implode(', ', $updates);
            $sql .= " WHERE report_id = ?";
            
            $params = array_values($updateData);
            $params[] = $reportId;
            
            try {
                $stmt = $db->getConnection()->prepare($sql);
                $result = $stmt->execute($params);
                
                if ($result) {
                    $affectedRows = $stmt->rowCount();
                    
                    if ($affectedRows > 0) {
                        $message = 'Report status updated successfully!';
                        $messageType = 'success';
                        
                        // Log activity
                        logActivity($user['user_id'], 'update_report_status', 'user_reports', $reportId, [
                            'old_status' => $report['status'],
                            'new_status' => $newStatus
                        ]);
                    } else {
                        // No rows affected - status might already be the same
                        $message = 'No changes were made. The report status is already set to "' . $newStatus . '".';
                        $messageType = 'warning';
                    }
                } else {
                    $message = 'Failed to update report status. Please try again.';
                    $messageType = 'error';
                }
            } catch (Exception $e) {
                $message = 'Error: ' . $e->getMessage();
                $messageType = 'error';
            }
            break;

        case 'delete':
            $result = $db->delete(
                'user_reports',
                'report_id = :id',
                ['id' => $reportId]
            );
            if ($result) {
                $message = 'Report deleted successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to delete report.';
                $messageType = 'error';
            }
            break;
    }
}

// =============================================
// PAGINATION & FILTERS
// =============================================
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$typeFilter = isset($_GET['type']) ? $_GET['type'] : '';

$whereConditions = ["1=1"];
$params = [];

if ($statusFilter) {
    $whereConditions[] = "r.status = ?";
    $params[] = $statusFilter;
}

if ($typeFilter) {
    $whereConditions[] = "r.report_type = ?";
    $params[] = $typeFilter;
}

$whereClause = implode(' AND ', $whereConditions);

// Get total count
$countSql = "SELECT COUNT(*) as count FROM user_reports r WHERE {$whereClause}";
$totalCountResult = $db->fetch($countSql, $params);
$totalCount = ($totalCountResult && isset($totalCountResult['count'])) ? $totalCountResult['count'] : 0;
$totalPages = $totalCount > 0 ? ceil($totalCount / $limit) : 1;

// Get reports
$params[] = $limit;
$params[] = $offset;

$reports = $db->fetchAll(
    "SELECT r.*, u.full_name as user_name, u.email as user_email, u.phone_number as user_phone,
            a.area_name, res.full_name as resolver_name
     FROM user_reports r
     JOIN users u ON r.user_id = u.user_id
     LEFT JOIN areas a ON r.area_id = a.area_id
     LEFT JOIN users res ON r.resolved_by = res.user_id
     WHERE {$whereClause}
     ORDER BY 
         CASE r.status 
             WHEN 'pending' THEN 1 
             WHEN 'in_progress' THEN 2 
             WHEN 'resolved' THEN 3 
             WHEN 'rejected' THEN 4 
         END,
         r.created_at DESC
     LIMIT ? OFFSET ?",
    $params
);

// Get single report for viewing
$viewReport = null;
$viewReportId = isset($_GET['view']) ? (int)$_GET['view'] : 0;

if ($viewReportId) {
    $viewReport = $db->fetch(
        "SELECT r.*, u.full_name as user_name, u.email as user_email, u.phone_number as user_phone,
                a.area_name, res.full_name as resolver_name
         FROM user_reports r
         JOIN users u ON r.user_id = u.user_id
         LEFT JOIN areas a ON r.area_id = a.area_id
         LEFT JOIN users res ON r.resolved_by = res.user_id
         WHERE r.report_id = ?",
        [$viewReportId]
    );
}

// =============================================
// HELPER FUNCTIONS
// =============================================

function getReportStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-pending"><i class="fas fa-clock"></i> Pending</span>',
        'in_progress' => '<span class="badge badge-progress"><i class="fas fa-spinner"></i> In Progress</span>',
        'resolved' => '<span class="badge badge-resolved"><i class="fas fa-check-circle"></i> Resolved</span>',
        'rejected' => '<span class="badge badge-rejected"><i class="fas fa-times-circle"></i> Rejected</span>'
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

function getReportTypeIcon($type) {
    $icons = [
        'missed_collection' => 'fa-calendar-times',
        'illegal_dumping' => 'fa-trash',
        'overflowing_bins' => 'fa-exclamation-triangle',
        'service_complaint' => 'fa-comment-dots',
        'suggestion' => 'fa-lightbulb',
        'other' => 'fa-ellipsis-h'
    ];
    return isset($icons[$type]) ? $icons[$type] : 'fa-flag';
}

function formatDate($date, $format = 'M d, Y') {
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
    <title>Manage Reports - Admin</title>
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
        .dropdown-menu .logout-link { color: #d32f2f; cursor: pointer; }
        .dropdown-menu .logout-link:hover { background: #ffebee; color: #d32f2f; }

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

        .filter-bar select {
            padding: 8px 14px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: #f8faf8;
            transition: all 0.3s ease;
            min-width: 160px;
        }

        .filter-bar select:focus {
            outline: none;
            border-color: #2e7d32;
            background: white;
        }

        .btn-primary { 
            padding: 10px 24px; 
            background: #2e7d32; 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-size: 14px; 
            font-weight: 600; 
            font-family: 'Inter', sans-serif; 
            cursor: pointer; 
            transition: all 0.3s ease; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            text-decoration: none; 
        }
        .btn-primary:hover { 
            background: #1b5e20; 
            transform: translateY(-2px); 
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3); 
        }
        .btn-secondary { 
            padding: 10px 24px; 
            background: #e8e8e8; 
            color: #4a4a4a; 
            border: none; 
            border-radius: 10px; 
            font-size: 14px; 
            font-weight: 600; 
            font-family: 'Inter', sans-serif; 
            cursor: pointer; 
            transition: all 0.3s ease; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            text-decoration: none; 
        }
        .btn-secondary:hover { background: #d5d5d5; }

        .card { 
            background: white; 
            border-radius: 16px; 
            padding: 24px; 
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04); 
            border: 1px solid rgba(0, 0, 0, 0.04); 
            margin-bottom: 24px; 
        }
        .card-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 16px; 
        }
        .card-header h3 { 
            font-size: 18px; 
            font-weight: 700; 
            color: #1a1a1a; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
        }
        .card-header h3 i { color: #2e7d32; }

        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table thead th { 
            text-align: left; 
            padding: 10px 12px; 
            font-weight: 600; 
            color: #6c757d; 
            border-bottom: 2px solid #e8e8e8; 
            font-size: 12px; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
        }
        table tbody td { 
            padding: 10px 12px; 
            border-bottom: 1px solid #f0f0f0; 
            vertical-align: middle; 
        }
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
        .badge-default { background: #e8e8e8; color: #6c757d; }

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
        .action-btn.view { background: #e3f2fd; color: #1976d2; }
        .action-btn.view:hover { background: #1976d2; color: white; }
        .action-btn.delete { background: #ffebee; color: #d32f2f; }
        .action-btn.delete:hover { background: #d32f2f; color: white; }

        .pagination { 
            display: flex; 
            justify-content: center; 
            gap: 6px; 
            margin-top: 20px; 
            flex-wrap: wrap; 
        }
        .pagination a, .pagination span { 
            padding: 8px 16px; 
            border-radius: 8px; 
            border: 2px solid #e8e8e8; 
            text-decoration: none; 
            color: #1a1a1a; 
            transition: all 0.3s ease; 
            font-weight: 500; 
            font-size: 14px; 
        }
        .pagination a:hover { border-color: #2e7d32; background: #e8f5e9; }
        .pagination .active { background: #2e7d32; color: white; border-color: #2e7d32; }
        .pagination .disabled { opacity: 0.4; cursor: not-allowed; }

        .alert { 
            padding: 14px 18px; 
            border-radius: 10px; 
            margin-bottom: 16px; 
            font-size: 14px; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        }
        .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; }
        .alert-warning { background: #fff3e0; color: #e65100; border: 1px solid #ffe0b2; }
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

        .empty-state { text-align: center; padding: 40px 20px; color: #6c757d; }
        .empty-state i { font-size: 48px; color: #e0e0e0; margin-bottom: 12px; display: block; }

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: white;
            border-radius: 16px;
            max-width: 700px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            padding: 32px;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e8e8e8;
        }
        .modal-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a1a;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .modal-header h2 i { color: #2e7d32; }
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #6c757d;
            transition: all 0.3s ease;
        }
        .modal-close:hover { color: #1a1a1a; }

        .form-group { margin-bottom: 18px; }
        .form-group label { 
            display: block; 
            margin-bottom: 6px; 
            font-weight: 600; 
            font-size: 14px; 
            color: #1a1a1a; 
        }
        .form-group select, .form-group textarea { 
            width: 100%; 
            padding: 10px 14px; 
            border: 2px solid #e8e8e8; 
            border-radius: 10px; 
            font-size: 14px; 
            font-family: 'Inter', sans-serif; 
            transition: all 0.3s ease; 
            background: #f8faf8; 
        }
        .form-group select:focus, .form-group textarea:focus { 
            outline: none; 
            border-color: #2e7d32; 
            background: white; 
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08); 
        }
        .form-group textarea { resize: vertical; min-height: 100px; }

        .detail-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-row .detail-label {
            font-weight: 600;
            color: #6c757d;
            width: 140px;
            flex-shrink: 0;
        }
        .detail-row .detail-value { color: #1a1a1a; }

        .status-update-form {
            background: #f8faf8;
            border-radius: 10px;
            padding: 16px;
            margin-top: 16px;
        }

        .status-update-form .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .filter-bar { flex-direction: column; }
            .filter-bar select { width: 100%; }
            .modal { padding: 20px; }
            .dropdown-menu { right: -20px; }
            .detail-row { flex-direction: column; }
            .detail-row .detail-label { width: 100%; }
            .status-update-form .form-row { grid-template-columns: 1fr; }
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
            .modal { padding: 16px; }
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
                <a href="reports.php" class="active"><i class="fas fa-flag"></i><span>Reports</span></a>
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
                    <i class="fas fa-flag"></i>
                    Manage Reports
                </h1>
                <div class="subtitle">View and manage user reports</div>
            </div>
        </div>

        <!-- Display Success/Error Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <span class="alert-icon">
                    <i class="fas <?php 
                        echo $messageType === 'success' ? 'fa-check-circle' : 
                            ($messageType === 'warning' ? 'fa-exclamation-triangle' : 'fa-exclamation-circle'); 
                    ?>"></i>
                </span>
                <span><?php echo $message; ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <div class="filter-bar">
            <select id="statusFilter" onchange="applyFilters()">
                <option value="">All Status</option>
                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="in_progress" <?php echo $statusFilter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                <option value="resolved" <?php echo $statusFilter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
            <select id="typeFilter" onchange="applyFilters()">
                <option value="">All Types</option>
                <option value="missed_collection" <?php echo $typeFilter === 'missed_collection' ? 'selected' : ''; ?>>Missed Collection</option>
                <option value="illegal_dumping" <?php echo $typeFilter === 'illegal_dumping' ? 'selected' : ''; ?>>Illegal Dumping</option>
                <option value="overflowing_bins" <?php echo $typeFilter === 'overflowing_bins' ? 'selected' : ''; ?>>Overflowing Bins</option>
                <option value="service_complaint" <?php echo $typeFilter === 'service_complaint' ? 'selected' : ''; ?>>Service Complaint</option>
                <option value="suggestion" <?php echo $typeFilter === 'suggestion' ? 'selected' : ''; ?>>Suggestion</option>
                <option value="other" <?php echo $typeFilter === 'other' ? 'selected' : ''; ?>>Other</option>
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
                <h3><i class="fas fa-list"></i> All Reports</h3>
                <span style="font-size: 14px; color: #6c757d;">Total: <?php echo $totalCount; ?></span>
            </div>

            <?php if (empty($reports)): ?>
                <div class="empty-state">
                    <i class="fas fa-flag"></i>
                    <p>No reports found</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Type</th>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($report['user_name']); ?></strong>
                                        <div style="font-size: 12px; color: #6c757d;">
                                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($report['user_email']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <i class="fas <?php echo getReportTypeIcon($report['report_type']); ?>" style="color: #2e7d32;"></i>
                                        <?php echo getReportTypeLabel($report['report_type']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($report['title']); ?></td>
                                    <td><?php echo getReportStatusBadge($report['status']); ?></td>
                                    <td style="font-size: 13px; color: #6c757d;">
                                        <?php echo formatDate($report['created_at']); ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?view=<?php echo $report['report_id']; ?>" class="action-btn view">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            <button class="action-btn delete" onclick="deleteReport(<?php echo $report['report_id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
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
                            <a href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($statusFilter); ?>&type=<?php echo urlencode($typeFilter); ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-chevron-left"></i> Previous</span>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>&type=<?php echo urlencode($typeFilter); ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($statusFilter); ?>&type=<?php echo urlencode($typeFilter); ?>">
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

    <!-- View Report Modal -->
    <?php if ($viewReport): ?>
    <div class="modal-overlay active" id="viewModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-file-alt"></i> Report Details</h2>
                <a href="reports.php" class="modal-close">&times;</a>
            </div>
            <div id="reportDetails">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="report_id" value="<?php echo $viewReport['report_id']; ?>">

                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-user"></i> User</span>
                        <span class="detail-value">
                            <?php echo htmlspecialchars($viewReport['user_name']); ?>
                            <div style="font-size: 12px; color: #6c757d;">
                                <?php echo htmlspecialchars($viewReport['user_email']); ?>
                            </div>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-tag"></i> Type</span>
                        <span class="detail-value"><?php echo getReportTypeLabel($viewReport['report_type']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-heading"></i> Title</span>
                        <span class="detail-value"><?php echo htmlspecialchars($viewReport['title']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-align-left"></i> Description</span>
                        <span class="detail-value"><?php echo nl2br(htmlspecialchars($viewReport['description'])); ?></span>
                    </div>
                    <?php if ($viewReport['area_name']): ?>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-map-marker-alt"></i> Area</span>
                        <span class="detail-value"><?php echo htmlspecialchars($viewReport['area_name']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($viewReport['latitude'] && $viewReport['longitude']): ?>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-location-dot"></i> Location</span>
                        <span class="detail-value">
                            Lat: <?php echo $viewReport['latitude']; ?>, Lng: <?php echo $viewReport['longitude']; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-calendar"></i> Submitted</span>
                        <span class="detail-value"><?php echo formatDate($viewReport['created_at'], 'F d, Y h:i A'); ?></span>
                    </div>
                    <?php if ($viewReport['status'] === 'resolved' && $viewReport['resolved_at']): ?>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-check-circle"></i> Resolved</span>
                        <span class="detail-value">
                            <?php echo formatDate($viewReport['resolved_at'], 'F d, Y h:i A'); ?>
                            <?php if ($viewReport['resolver_name']): ?>
                                by <?php echo htmlspecialchars($viewReport['resolver_name']); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-flag"></i> Current Status</span>
                        <span class="detail-value"><?php echo getReportStatusBadge($viewReport['status']); ?></span>
                    </div>

                    <?php if ($viewReport['admin_notes']): ?>
                    <div class="detail-row">
                        <span class="detail-label"><i class="fas fa-sticky-note"></i> Admin Notes</span>
                        <span class="detail-value"><?php echo nl2br(htmlspecialchars($viewReport['admin_notes'])); ?></span>
                    </div>
                    <?php endif; ?>

                    <!-- Status Update Form -->
                    <div class="status-update-form">
                        <h4 style="margin-bottom: 12px; color: #2e7d32;">
                            <i class="fas fa-edit"></i> Update Status
                        </h4>
                        <div class="form-row">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="status">New Status</label>
                                <select id="status" name="status" required>
                                    <option value="pending" <?php echo $viewReport['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $viewReport['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="resolved" <?php echo $viewReport['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="rejected" <?php echo $viewReport['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="admin_notes">Admin Notes</label>
                                <textarea id="admin_notes" name="admin_notes" placeholder="Add notes about this report..." style="min-height: 60px;"><?php echo htmlspecialchars($viewReport['admin_notes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <div style="display: flex; gap: 12px; margin-top: 16px;">
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-save"></i> Update Status
                            </button>
                            <a href="reports.php" class="btn-secondary">
                                <i class="fas fa-times"></i> Close
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function applyFilters() {
            var status = document.getElementById('statusFilter').value;
            var type = document.getElementById('typeFilter').value;
            window.location.href = '?status=' + encodeURIComponent(status) + '&type=' + encodeURIComponent(type);
        }

        function clearFilters() {
            window.location.href = '?';
        }

        function deleteReport(id) {
            if (confirm('Delete this report?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="report_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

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

        console.log('📋 Admin Reports page loaded');
    </script>
</body>
</html>