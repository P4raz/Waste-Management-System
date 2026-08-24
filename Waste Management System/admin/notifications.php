<?php
// =============================================
// ADMIN NOTIFICATIONS - COMPLETE REWRITE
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
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $notificationId = isset($_POST['notification_id']) ? (int)$_POST['notification_id'] : 0;

    switch ($action) {
        case 'create':
            $title = trim($_POST['title'] ?? '');
            $messageText = trim($_POST['message'] ?? '');
            $type = $_POST['type'] ?? 'general';
            $priority = $_POST['priority'] ?? 'medium';
            $targetArea = isset($_POST['target_area']) ? (int)$_POST['target_area'] : 0;
            $scheduledFor = $_POST['scheduled_for'] ?? '';
            $status = $_POST['status'] ?? 'draft';
            
            if (empty($title) || empty($messageText)) {
                $message = 'Title and message are required.';
                $messageType = 'error';
                break;
            }
            
            // Insert notification
            $data = [
                'title' => $title,
                'message' => $messageText,
                'type' => $type,
                'priority' => $priority,
                'target_area_id' => $targetArea > 0 ? $targetArea : null,
                'scheduled_for' => $scheduledFor ?: null,
                'status' => $scheduledFor ? 'scheduled' : ($status === 'sent' ? 'sent' : 'draft'),
                'created_by' => $user['user_id'],
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $notificationId = $db->insert('notifications', $data);
            
            if ($notificationId) {
                $message = 'Notification created successfully!';
                $messageType = 'success';
                
                // If status is 'sent', send immediately
                if ($status === 'sent') {
                    $sentCount = sendNotificationToUsers($notificationId);
                    $message .= ' Sent to ' . $sentCount . ' users!';
                } else {
                    $message .= ' Ready to send.';
                }
            } else {
                $message = 'Failed to create notification.';
                $messageType = 'error';
            }
            break;
            
        case 'update':
            $title = trim($_POST['title'] ?? '');
            $messageText = trim($_POST['message'] ?? '');
            $type = $_POST['type'] ?? 'general';
            $priority = $_POST['priority'] ?? 'medium';
            $targetArea = isset($_POST['target_area']) ? (int)$_POST['target_area'] : 0;
            $scheduledFor = $_POST['scheduled_for'] ?? '';
            $status = $_POST['status'] ?? 'draft';
            
            if (empty($title) || empty($messageText)) {
                $message = 'Title and message are required.';
                $messageType = 'error';
                break;
            }
            
            $data = [
                'title' => $title,
                'message' => $messageText,
                'type' => $type,
                'priority' => $priority,
                'target_area_id' => $targetArea > 0 ? $targetArea : null,
                'scheduled_for' => $scheduledFor ?: null,
                'status' => $scheduledFor ? 'scheduled' : ($status === 'sent' ? 'sent' : 'draft')
            ];
            
            $result = $db->update(
                'notifications',
                $data,
                'notification_id = :id',
                ['id' => $notificationId]
            );
            
            if ($result) {
                $message = 'Notification updated successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to update notification.';
                $messageType = 'error';
            }
            break;
            
        case 'send':
            $sentCount = sendNotificationToUsers($notificationId);
            if ($sentCount !== false) {
                $message = 'Notification sent to ' . $sentCount . ' users!';
                $messageType = 'success';
            } else {
                $message = 'Failed to send notification. Please try again.';
                $messageType = 'error';
            }
            break;
            
        case 'delete':
            $result = $db->update(
                'notifications',
                ['is_active' => 0],
                'notification_id = :id',
                ['id' => $notificationId]
            );
            if ($result) {
                $message = 'Notification deleted successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to delete notification.';
                $messageType = 'error';
            }
            break;
    }
}

// =============================================
// FUNCTION TO SEND NOTIFICATION TO USERS
// =============================================
function sendNotificationToUsers($notificationId) {
    global $db, $user;
    
    // Get notification details
    $notification = $db->fetch(
        "SELECT * FROM notifications WHERE notification_id = ?",
        [$notificationId]
    );
    
    if (!$notification) {
        return false;
    }
    
    // Build query to get target users
    $sql = "SELECT user_id, notification_preferences FROM users WHERE is_active = 1 AND is_verified = 1";
    $params = [];
    
    // If target area is specified, only send to users in that area
    if ($notification['target_area_id']) {
        $sql .= " AND area_id = ?";
        $params[] = $notification['target_area_id'];
    }
    
    $users = $db->fetchAll($sql, $params);
    
    if (empty($users)) {
        return 0;
    }
    
    $sentCount = 0;
    
    foreach ($users as $u) {
        // Decode preferences
        $preferences = json_decode($u['notification_preferences'], true);
        if (!$preferences) {
            $preferences = ['sms' => true, 'email' => true, 'in_app' => true];
        }
        
        // Check if delivery already exists
        $existing = $db->fetch(
            "SELECT delivery_id FROM notification_delivery 
             WHERE notification_id = ? AND user_id = ? AND delivery_method = 'in_app'",
            [$notificationId, $u['user_id']]
        );
        
        // In-app notification
        if (!$existing) {
            $result = $db->insert('notification_delivery', [
                'notification_id' => $notificationId,
                'user_id' => $u['user_id'],
                'delivery_method' => 'in_app',
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($result) {
                $sentCount++;
            }
        } else {
            // Update existing to pending if not read
            $db->update(
                'notification_delivery',
                ['status' => 'pending', 'read_at' => null],
                'delivery_id = :id',
                ['id' => $existing['delivery_id']]
            );
            $sentCount++;
        }
        
        // SMS notification (if user prefers)
        if (isset($preferences['sms']) && $preferences['sms']) {
            $existingSms = $db->fetch(
                "SELECT delivery_id FROM notification_delivery 
                 WHERE notification_id = ? AND user_id = ? AND delivery_method = 'sms'",
                [$notificationId, $u['user_id']]
            );
            
            if (!$existingSms) {
                $db->insert('notification_delivery', [
                    'notification_id' => $notificationId,
                    'user_id' => $u['user_id'],
                    'delivery_method' => 'sms',
                    'status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
        
        // Email notification (if user prefers)
        if (isset($preferences['email']) && $preferences['email']) {
            $existingEmail = $db->fetch(
                "SELECT delivery_id FROM notification_delivery 
                 WHERE notification_id = ? AND user_id = ? AND delivery_method = 'email'",
                [$notificationId, $u['user_id']]
            );
            
            if (!$existingEmail) {
                $db->insert('notification_delivery', [
                    'notification_id' => $notificationId,
                    'user_id' => $u['user_id'],
                    'delivery_method' => 'email',
                    'status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
    }
    
    // Update notification status
    $db->update(
        'notifications',
        [
            'status' => 'sent', 
            'sent_at' => date('Y-m-d H:i:s')
        ],
        'notification_id = :id',
        ['id' => $notificationId]
    );
    
    return $sentCount;
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get total count
$totalCount = $db->fetch("SELECT COUNT(*) as count FROM notifications WHERE is_active = 1");
$totalCount = ($totalCount && isset($totalCount['count'])) ? $totalCount['count'] : 0;
$totalPages = $totalCount > 0 ? ceil($totalCount / $limit) : 1;

// Get notifications
$notifications = $db->fetchAll(
    "SELECT n.*, u.full_name as creator_name,
            a.area_name as target_area_name
     FROM notifications n
     LEFT JOIN users u ON n.created_by = u.user_id
     LEFT JOIN areas a ON n.target_area_id = a.area_id
     WHERE n.is_active = 1
     ORDER BY n.created_at DESC
     LIMIT ? OFFSET ?",
    [$limit, $offset]
);

// Get notification for editing
$editNotification = null;
if (isset($_GET['edit']) && $_GET['edit']) {
    $editNotification = $db->fetch(
        "SELECT * FROM notifications WHERE notification_id = ? AND is_active = 1",
        [(int)$_GET['edit']]
    );
}

// Get delivery stats for each notification
foreach ($notifications as &$notif) {
    $stats = $db->fetch(
        "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
            SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read_count,
            SUM(CASE WHEN delivery_method = 'in_app' THEN 1 ELSE 0 END) as in_app_count,
            SUM(CASE WHEN delivery_method = 'sms' THEN 1 ELSE 0 END) as sms_count,
            SUM(CASE WHEN delivery_method = 'email' THEN 1 ELSE 0 END) as email_count
         FROM notification_delivery
         WHERE notification_id = ?",
        [$notif['notification_id']]
    );
    $notif['stats'] = $stats;
}

function getStatusBadge($status) {
    $badges = [
        'draft' => '<span class="badge badge-draft"><i class="fas fa-pencil"></i> Draft</span>',
        'scheduled' => '<span class="badge badge-scheduled"><i class="fas fa-clock"></i> Scheduled</span>',
        'sent' => '<span class="badge badge-sent"><i class="fas fa-check-circle"></i> Sent</span>',
        'failed' => '<span class="badge badge-rejected"><i class="fas fa-times-circle"></i> Failed</span>',
        'cancelled' => '<span class="badge badge-default"><i class="fas fa-ban"></i> Cancelled</span>'
    ];
    return isset($badges[$status]) ? $badges[$status] : '<span class="badge badge-default">' . ucfirst($status) . '</span>';
}

function getPriorityBadge($priority) {
    $badges = [
        'urgent' => '<span class="badge badge-urgent"><i class="fas fa-exclamation-circle"></i> Urgent</span>',
        'high' => '<span class="badge badge-high"><i class="fas fa-arrow-up"></i> High</span>',
        'medium' => '<span class="badge badge-medium"><i class="fas fa-minus"></i> Medium</span>',
        'low' => '<span class="badge badge-low"><i class="fas fa-arrow-down"></i> Low</span>'
    ];
    return isset($badges[$priority]) ? $badges[$priority] : '';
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

function getNotificationIcon($type) {
    $icons = [
        'schedule_update' => 'fa-calendar-alt',
        'emergency' => 'fa-exclamation-triangle',
        'general' => 'fa-bullhorn',
        'recycling_tip' => 'fa-recycle',
        'event' => 'fa-calendar-check',
        'alert' => 'fa-bell'
    ];
    return isset($icons[$type]) ? $icons[$type] : 'fa-bell';
}

function formatDate($date, $format = 'M d, Y H:i') {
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
    <title>Manage Notifications - Admin</title>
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

        .btn-primary { padding: 10px 24px; background: #2e7d32; color: white; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-primary:hover { background: #1b5e20; transform: translateY(-2px); box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3); }
        .btn-secondary { padding: 10px 24px; background: #e8e8e8; color: #4a4a4a; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-secondary:hover { background: #d5d5d5; }

        .card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04); border: 1px solid rgba(0, 0, 0, 0.04); margin-bottom: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .card-header h3 { font-size: 18px; font-weight: 700; color: #1a1a1a; display: flex; align-items: center; gap: 10px; }
        .card-header h3 i { color: #2e7d32; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; color: #1a1a1a; }
        .form-group label .required { color: #d32f2f; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 14px; border: 2px solid #e8e8e8; border-radius: 10px; font-size: 14px; font-family: 'Inter', sans-serif; transition: all 0.3s ease; background: #f8faf8; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #2e7d32; background: white; box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08); }
        .form-group textarea { resize: vertical; min-height: 120px; }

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

        .badge {
            font-size: 11px;
            font-weight: 600;
            padding: 3px 12px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .badge-draft { background: #f5f5f5; color: #6c757d; }
        .badge-scheduled { background: #e3f2fd; color: #1976d2; }
        .badge-sent { background: #e8f5e9; color: #2e7d32; }
        .badge-urgent { background: #ffcdd2; color: #d32f2f; }
        .badge-high { background: #ffe0b2; color: #f57c00; }
        .badge-medium { background: #bbdefb; color: #1976d2; }
        .badge-low { background: #e8e8e8; color: #6c757d; }
        .badge-default { background: #e8e8e8; color: #6c757d; }
        .badge-rejected { background: #ffebee; color: #d32f2f; }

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
        .action-btn.edit { background: #e3f2fd; color: #1976d2; }
        .action-btn.edit:hover { background: #1976d2; color: white; }
        .action-btn.send { background: #e8f5e9; color: #2e7d32; }
        .action-btn.send:hover { background: #2e7d32; color: white; }
        .action-btn.delete { background: #ffebee; color: #d32f2f; }
        .action-btn.delete:hover { background: #d32f2f; color: white; }

        .pagination { display: flex; justify-content: center; gap: 6px; margin-top: 20px; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 8px 16px; border-radius: 8px; border: 2px solid #e8e8e8; text-decoration: none; color: #1a1a1a; transition: all 0.3s ease; font-weight: 500; font-size: 14px; }
        .pagination a:hover { border-color: #2e7d32; background: #e8f5e9; }
        .pagination .active { background: #2e7d32; color: white; border-color: #2e7d32; }
        .pagination .disabled { opacity: 0.4; cursor: not-allowed; }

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
            max-width: 600px;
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

        @media (max-width: 1024px) {
            .form-row { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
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
                <a href="notifications.php" class="active"><i class="fas fa-bell"></i><span>Notifications</span></a>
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
                    <i class="fas fa-bell"></i>
                    Manage Notifications
                </h1>
                <div class="subtitle">Create and manage system notifications</div>
            </div>
            <button class="btn-primary" onclick="openModal()">
                <i class="fas fa-plus-circle"></i> New Notification
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <span class="alert-icon"><i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i></span>
                <span><?php echo $message; ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> All Notifications</h3>
                <span style="font-size: 14px; color: #6c757d;">Total: <?php echo $totalCount; ?></span>
            </div>

            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No notifications created yet</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Priority</th>
                                <th>Target Area</th>
                                <th>Status</th>
                                <th>Deliveries</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($notifications as $notif): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                                        <div style="font-size: 12px; color: #6c757d;">
                                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($notif['creator_name']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <i class="fas <?php echo getNotificationIcon($notif['type']); ?>" style="color: #2e7d32;"></i>
                                        <?php echo getNotificationTypeLabel($notif['type']); ?>
                                    </td>
                                    <td><?php echo getPriorityBadge($notif['priority']); ?></td>
                                    <td>
                                        <?php if ($notif['target_area_id']): ?>
                                            <span class="badge badge-default">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <?php echo htmlspecialchars($notif['target_area_name'] ?? 'Unknown Area'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-default">
                                                <i class="fas fa-globe"></i> All Areas
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo getStatusBadge($notif['status']); ?></td>
                                    <td>
                                        <?php if ($notif['stats']): ?>
                                            <span style="font-size: 12px; color: #2e7d32;">
                                                <i class="fas fa-check-circle"></i> <?php echo isset($notif['stats']['sent']) ? $notif['stats']['sent'] : 0; ?>
                                            </span>
                                            <span style="font-size: 12px; color: #1976d2;">
                                                <i class="fas fa-eye"></i> <?php echo isset($notif['stats']['read_count']) ? $notif['stats']['read_count'] : 0; ?>
                                            </span>
                                            <span style="font-size: 12px; color: #6c757d;">
                                                <i class="fas fa-users"></i> <?php echo isset($notif['stats']['total']) ? $notif['stats']['total'] : 0; ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="font-size: 12px; color: #6c757d;">No deliveries</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 13px; color: #6c757d;">
                                        <?php echo formatDate($notif['created_at']); ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn edit" onclick="editNotification(<?php echo $notif['notification_id']; ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <?php if ($notif['status'] === 'draft' || $notif['status'] === 'scheduled'): ?>
                                                <button class="action-btn send" onclick="sendNotification(<?php echo $notif['notification_id']; ?>)">
                                                    <i class="fas fa-paper-plane"></i> Send
                                                </button>
                                            <?php endif; ?>
                                            <button class="action-btn delete" onclick="deleteNotification(<?php echo $notif['notification_id']; ?>)">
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
                            <a href="?page=<?php echo $page - 1; ?>"><i class="fas fa-chevron-left"></i> Previous</a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-chevron-left"></i> Previous</span>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>">Next <i class="fas fa-chevron-right"></i></a>
                        <?php else: ?>
                            <span class="disabled">Next <i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal-overlay" id="notificationModal">
        <div class="modal">
            <div class="modal-header">
                <h2 id="modalTitle"><i class="fas fa-plus-circle"></i> New Notification</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" action="" id="notificationForm">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="notification_id" id="notificationId" value="0">

                <div class="form-group">
                    <label for="title">Title <span class="required">*</span></label>
                    <input type="text" id="title" name="title" placeholder="Enter notification title" required>
                </div>

                <div class="form-group">
                    <label for="message">Message <span class="required">*</span></label>
                    <textarea id="message" name="message" placeholder="Enter notification message" required></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select id="type" name="type">
                            <option value="general">General</option>
                            <option value="schedule_update">Schedule Update</option>
                            <option value="emergency">Emergency</option>
                            <option value="recycling_tip">Recycling Tip</option>
                            <option value="event">Event</option>
                            <option value="alert">Alert</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="target_area">Target Area</label>
                        <select id="target_area" name="target_area">
                            <option value="">All Areas</option>
                            <?php foreach ($areas as $area): ?>
                                <option value="<?php echo $area['area_id']; ?>">
                                    <?php echo htmlspecialchars($area['area_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div style="font-size: 12px; color: #6c757d; margin-top: 4px;">
                            <i class="fas fa-info-circle"></i> 
                            <?php if (empty($areas)): ?>
                                No areas available. Please add areas first.
                            <?php else: ?>
                                Select a specific area or "All Areas" for all users.
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="scheduled_for">Schedule For</label>
                        <input type="datetime-local" id="scheduled_for" name="scheduled_for">
                    </div>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="draft">Draft</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="sent">Send Immediately</option>
                    </select>
                </div>

                <div style="display: flex; gap: 12px; margin-top: 20px;">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> <span id="submitText">Create Notification</span>
                    </button>
                    <button type="button" class="btn-secondary" onclick="closeModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('notificationModal').classList.add('active');
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus-circle"></i> New Notification';
            document.getElementById('formAction').value = 'create';
            document.getElementById('submitText').textContent = 'Create Notification';
            document.getElementById('notificationForm').reset();
            document.getElementById('notificationId').value = '0';
        }

        function closeModal() {
            document.getElementById('notificationModal').classList.remove('active');
        }

        function editNotification(id) {
            fetch('/api/notifications.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const notif = data.data;
                        document.getElementById('notificationModal').classList.add('active');
                        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Notification';
                        document.getElementById('formAction').value = 'update';
                        document.getElementById('submitText').textContent = 'Update Notification';
                        document.getElementById('notificationId').value = id;
                        document.getElementById('title').value = notif.title || '';
                        document.getElementById('message').value = notif.message || '';
                        document.getElementById('type').value = notif.type || 'general';
                        document.getElementById('priority').value = notif.priority || 'medium';
                        document.getElementById('target_area').value = notif.target_area_id || '';
                        document.getElementById('scheduled_for').value = notif.scheduled_for ? notif.scheduled_for.slice(0, 16) : '';
                        document.getElementById('status').value = notif.status === 'sent' ? 'draft' : (notif.status || 'draft');
                    }
                })
                .catch(error => {
                    alert('Error loading notification data');
                    console.error(error);
                });
        }

        function sendNotification(id) {
            if (confirm('Send this notification now?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="send">
                    <input type="hidden" name="notification_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteNotification(id) {
            if (confirm('Delete this notification?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="notification_id" value="${id}">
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
                document.querySelectorAll('.dropdown').forEach(function(el) {
                    el.classList.remove('active');
                });
            }
        });

        document.getElementById('notificationModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        console.log('📬 Admin Notifications page loaded');
    </script>
</body>
</html>