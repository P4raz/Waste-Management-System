<?php
// =============================================
// USER NOTIFICATIONS PAGE - COMPLETE FIX
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAuth();

$user = auth()->getCurrentUser();
$db = db();

// Get user's area
$area = $db->fetch(
    "SELECT area_id, area_name FROM areas WHERE area_id = ?",
    [$user['area_id']]
);
$areaName = ($area && isset($area['area_name'])) ? $area['area_name'] : 'Not set';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get filter parameters
$filterPriority = isset($_GET['priority']) ? $_GET['priority'] : '';
$filterType = isset($_GET['type']) ? $_GET['type'] : '';
$filterStatus = isset($_GET['status']) ? $_GET['status'] : '';
$filterSearch = isset($_GET['search']) ? $_GET['search'] : '';

// =============================================
// FIXED: Get notifications from delivery table
// =============================================

// First, check if there are any notifications for this user's area
$areaId = isset($user['area_id']) ? $user['area_id'] : null;

// Check if there are any sent notifications
$sentNotifications = $db->fetch(
    "SELECT COUNT(*) as count FROM notifications 
     WHERE status = 'sent' AND is_active = 1 
     AND (target_area_id IS NULL OR target_area_id = ?)",
    [$areaId]
);

$hasSentNotifications = ($sentNotifications && isset($sentNotifications['count']) && $sentNotifications['count'] > 0);

// If there are sent notifications, make sure this user has delivery records
if ($hasSentNotifications) {
    // Get all sent notifications for this user's area
    $allNotifs = $db->fetchAll(
        "SELECT notification_id FROM notifications 
         WHERE status = 'sent' AND is_active = 1 
         AND (target_area_id IS NULL OR target_area_id = ?)",
        [$areaId]
    );
    
    foreach ($allNotifs as $notif) {
        // Check if delivery exists for this user
        $exists = $db->fetch(
            "SELECT delivery_id FROM notification_delivery 
             WHERE notification_id = ? AND user_id = ? AND delivery_method = 'in_app'",
            [$notif['notification_id'], $user['user_id']]
        );
        
        if (!$exists) {
            // Create delivery record
            $db->insert('notification_delivery', [
                'notification_id' => $notif['notification_id'],
                'user_id' => $user['user_id'],
                'delivery_method' => 'in_app',
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
}

// Build the WHERE clause
$whereConditions = [
    "n.is_active = 1",
    "n.status = 'sent'",
    "(n.target_area_id IS NULL OR n.target_area_id = :area_id)",
    "nd.user_id = :user_id",
    "nd.delivery_method = 'in_app'"
];
$params = [
    'user_id' => $user['user_id'],
    'area_id' => $areaId
];

if ($filterPriority) {
    $whereConditions[] = "n.priority = :priority";
    $params['priority'] = $filterPriority;
}

if ($filterType) {
    $whereConditions[] = "n.type = :type";
    $params['type'] = $filterType;
}

if ($filterStatus === 'unread') {
    $whereConditions[] = "nd.read_at IS NULL";
} elseif ($filterStatus === 'read') {
    $whereConditions[] = "nd.read_at IS NOT NULL";
}

if ($filterSearch) {
    $whereConditions[] = "(n.title LIKE :search OR n.message LIKE :search)";
    $params['search'] = '%' . $filterSearch . '%';
}

$whereClause = implode(' AND ', $whereConditions);

// Get total count
$countSql = "SELECT COUNT(DISTINCT n.notification_id) as count
             FROM notifications n
             INNER JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
                 AND nd.user_id = :user_id
                 AND nd.delivery_method = 'in_app'
             WHERE {$whereClause}";
$totalCountResult = $db->fetch($countSql, $params);
$totalCount = ($totalCountResult && isset($totalCountResult['count'])) ? (int)$totalCountResult['count'] : 0;
$totalPages = $totalCount > 0 ? ceil($totalCount / $limit) : 1;

// Get notifications with delivery status
$params['limit'] = $limit;
$params['offset'] = $offset;

$sql = "SELECT n.*, 
               nd.read_at,
               nd.status as delivery_status,
               CASE WHEN nd.read_at IS NOT NULL THEN 1 ELSE 0 END as is_read
        FROM notifications n
        INNER JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
            AND nd.user_id = :user_id
            AND nd.delivery_method = 'in_app'
        WHERE {$whereClause}
        ORDER BY 
            CASE n.priority 
                WHEN 'urgent' THEN 1 
                WHEN 'high' THEN 2 
                WHEN 'medium' THEN 3 
                WHEN 'low' THEN 4 
            END,
            n.sent_at DESC
        LIMIT :limit OFFSET :offset";

$notifications = $db->fetchAll($sql, $params);

// If still no notifications, try LEFT JOIN as fallback
if (empty($notifications) && $hasSentNotifications) {
    $sqlFallback = "SELECT n.*, 
                           nd.read_at,
                           nd.status as delivery_status,
                           CASE WHEN nd.read_at IS NOT NULL THEN 1 ELSE 0 END as is_read
                    FROM notifications n
                    LEFT JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
                        AND nd.user_id = :user_id
                        AND nd.delivery_method = 'in_app'
                    WHERE n.is_active = 1 
                    AND n.status = 'sent'
                    AND (n.target_area_id IS NULL OR n.target_area_id = :area_id)
                    ORDER BY 
                        CASE n.priority 
                            WHEN 'urgent' THEN 1 
                            WHEN 'high' THEN 2 
                            WHEN 'medium' THEN 3 
                            WHEN 'low' THEN 4 
                        END,
                        n.sent_at DESC
                    LIMIT :limit OFFSET :offset";
    
    $notifications = $db->fetchAll($sqlFallback, [
        'user_id' => $user['user_id'],
        'area_id' => $areaId,
        'limit' => $limit,
        'offset' => $offset
    ]);
}

// Get unread count for badge
$unreadResult = $db->fetch(
    "SELECT COUNT(DISTINCT n.notification_id) as count
     FROM notifications n
     INNER JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
         AND nd.user_id = :user_id
         AND nd.delivery_method = 'in_app'
     WHERE n.is_active = 1 
     AND n.status = 'sent'
     AND (n.target_area_id IS NULL OR n.target_area_id = :area_id)
     AND nd.read_at IS NULL",
    [
        'user_id' => $user['user_id'],
        'area_id' => $areaId
    ]
);
$unreadCount = ($unreadResult && isset($unreadResult['count'])) ? (int)$unreadResult['count'] : 0;

// =============================================
// HELPER FUNCTIONS
// =============================================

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

function getNotificationIconColor($type) {
    $colors = [
        'schedule_update' => '#1976d2',
        'emergency' => '#d32f2f',
        'general' => '#2e7d32',
        'recycling_tip' => '#f57c00',
        'event' => '#7b1fa2',
        'alert' => '#f57c00'
    ];
    return isset($colors[$type]) ? $colors[$type] : '#6c757d';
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

function getTypeLabel($type) {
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

function formatDate($date, $format = 'F d, Y h:i A') {
    if (empty($date)) return '';
    $timestamp = is_numeric($date) ? (int)$date : strtotime($date);
    if ($timestamp === false || $timestamp === -1) return '';
    return date($format, $timestamp);
}

function safeSubstr($string, $length = 120) {
    if (empty($string)) return '';
    $string = htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    if (strlen($string) > $length) {
        return substr($string, 0, $length) . '...';
    }
    return $string;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - WasteAlert Lusaka</title>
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

        .navbar-menu a .badge {
            background: #d32f2f;
            color: white;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 50px;
            margin-left: 2px;
            font-weight: 700;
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

        .filter-bar select,
        .filter-bar input[type="text"] {
            padding: 8px 14px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            background: #f8faf8;
            transition: all 0.3s ease;
            min-width: 140px;
        }

        .filter-bar select:focus,
        .filter-bar input[type="text"]:focus {
            outline: none;
            border-color: #2e7d32;
            background: white;
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08);
        }

        .filter-bar select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236c757d' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 36px;
        }

        .filter-bar .search-wrapper {
            position: relative;
            flex: 1;
            min-width: 200px;
        }

        .filter-bar .search-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 14px;
        }

        .filter-bar .search-wrapper input {
            width: 100%;
            padding-left: 40px;
            min-width: 0;
        }

        .filter-bar .filter-clear {
            color: #6c757d;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            padding: 8px 14px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .filter-bar .filter-clear:hover {
            background: #f0f0f0;
            color: #1a1a1a;
        }

        .notifications-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .notification-item {
            background: white;
            border-radius: 16px;
            padding: 24px 28px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
            border-left: 5px solid transparent;
            cursor: pointer;
            position: relative;
        }

        .notification-item:hover {
            transform: translateX(4px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .notification-item.unread {
            background: #f8faf8;
            border-left-color: #2e7d32;
        }

        .notification-item.urgent {
            border-left-color: #d32f2f;
        }

        .notification-item.high {
            border-left-color: #f57c00;
        }

        .notification-item .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
            gap: 12px;
        }

        .notification-item .notif-left {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            flex: 1;
        }

        .notification-item .notif-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 20px;
            color: white;
        }

        .notification-item .notif-content {
            flex: 1;
        }

        .notification-item .notif-title {
            font-size: 17px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 4px;
        }

        .notification-item .notif-message {
            font-size: 15px;
            color: #4a4a4a;
            line-height: 1.6;
            margin-bottom: 12px;
        }

        .notification-item .notif-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: center;
            font-size: 13px;
            color: #6c757d;
        }

        .notification-item .notif-meta i {
            margin-right: 4px;
            font-size: 13px;
        }

        .notification-item .notif-meta .meta-separator {
            opacity: 0.3;
        }

        .notification-item .notif-badges {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            flex-shrink: 0;
        }

        .notification-item .badge {
            font-size: 10px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 50px;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge.badge-new {
            background: #c8e6c9;
            color: #2e7d32;
        }

        .badge.badge-read {
            background: #e8e8e8;
            color: #6c757d;
        }

        .badge.badge-urgent {
            background: #ffcdd2;
            color: #d32f2f;
        }

        .badge.badge-high {
            background: #ffe0b2;
            color: #f57c00;
        }

        .badge.badge-medium {
            background: #bbdefb;
            color: #1976d2;
        }

        .badge.badge-low {
            background: #e8e8e8;
            color: #6c757d;
        }

        .notification-item .notif-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #f0f0f0;
        }

        .notification-item .notif-actions button {
            background: none;
            border: none;
            font-size: 13px;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            padding: 6px 14px;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .notification-item .notif-actions .btn-mark-read {
            color: #2e7d32;
            background: rgba(46, 125, 50, 0.08);
        }

        .notification-item .notif-actions .btn-mark-read:hover {
            background: #2e7d32;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 16px;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .empty-state i {
            font-size: 72px;
            color: #e0e0e0;
            margin-bottom: 20px;
            display: block;
        }

        .empty-state h3 {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 16px;
            color: #6c757d;
            max-width: 400px;
            margin: 0 auto;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span {
            padding: 10px 18px;
            border-radius: 10px;
            border: 2px solid #e8e8e8;
            text-decoration: none;
            color: #1a1a1a;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            min-width: 44px;
            text-align: center;
        }

        .pagination a:hover {
            border-color: #2e7d32;
            background: #e8f5e9;
        }

        .pagination .active {
            background: #2e7d32;
            color: white;
            border-color: #2e7d32;
        }

        .pagination .disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .pagination .pagination-info {
            display: flex;
            align-items: center;
            font-size: 13px;
            color: #6c757d;
            padding: 0 12px;
        }

        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #1a1a1a;
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.4s ease;
            z-index: 2000;
            max-width: 400px;
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .toast-success {
            background: #2e7d32;
        }

        .toast-error {
            background: #d32f2f;
        }

        .toast i {
            margin-right: 10px;
        }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .notification-item { padding: 18px 20px; }
            .notification-item .notif-left { flex-direction: column; gap: 12px; }
            .notification-item .notif-icon { width: 40px; height: 40px; font-size: 16px; }
            .notification-item .notif-title { font-size: 15px; }
            .notification-item .notif-message { font-size: 14px; }
            .notification-item .notif-header { flex-direction: column; }
            .notification-item .notif-badges { width: 100%; }
            .filter-bar { flex-direction: column; align-items: stretch; }
            .filter-bar .search-wrapper { min-width: 0; }
            .filter-bar select, .filter-bar input[type="text"] { min-width: 0; flex: 1; }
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
            .filter-bar { padding: 16px; }
            .notification-item { padding: 14px 16px; border-radius: 12px; }
            .notification-item .notif-title { font-size: 14px; }
            .notification-item .notif-message { font-size: 13px; }
            .notification-item .notif-meta { font-size: 12px; gap: 10px; }
            .notification-item .badge { font-size: 9px; padding: 2px 10px; }
            .empty-state i { font-size: 48px; }
            .empty-state h3 { font-size: 18px; }
            .pagination a, .pagination span { padding: 6px 12px; font-size: 12px; min-width: 34px; }
            .pagination .pagination-info { font-size: 12px; width: 100%; justify-content: center; }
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
                <a href="notifications.php" class="active"><i class="fas fa-bell"></i><span>Alerts</span>
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge"><?php echo $unreadCount; ?></span>
                    <?php endif; ?>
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
                        <a href="#"><i class="fas fa-question-circle"></i> Help</a>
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
                    Notifications
                </h1>
                <div class="subtitle">Stay updated with waste management in <?php echo htmlspecialchars($areaName); ?></div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form class="filter-bar" method="GET" action="" id="filterForm">
            <div class="filter-group">
                <label for="filterPriority">
                    <i class="fas fa-flag"></i>
                </label>
                <select id="filterPriority" name="priority" onchange="this.form.submit()">
                    <option value="">All Priorities</option>
                    <option value="urgent" <?php echo $filterPriority === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                    <option value="high" <?php echo $filterPriority === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="medium" <?php echo $filterPriority === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="low" <?php echo $filterPriority === 'low' ? 'selected' : ''; ?>>Low</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="filterType">
                    <i class="fas fa-tag"></i>
                </label>
                <select id="filterType" name="type" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="schedule_update" <?php echo $filterType === 'schedule_update' ? 'selected' : ''; ?>>Schedule Updates</option>
                    <option value="emergency" <?php echo $filterType === 'emergency' ? 'selected' : ''; ?>>Emergency</option>
                    <option value="general" <?php echo $filterType === 'general' ? 'selected' : ''; ?>>General</option>
                    <option value="recycling_tip" <?php echo $filterType === 'recycling_tip' ? 'selected' : ''; ?>>Recycling Tips</option>
                    <option value="event" <?php echo $filterType === 'event' ? 'selected' : ''; ?>>Events</option>
                    <option value="alert" <?php echo $filterType === 'alert' ? 'selected' : ''; ?>>Alerts</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="filterStatus">
                    <i class="fas fa-circle"></i>
                </label>
                <select id="filterStatus" name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="unread" <?php echo $filterStatus === 'unread' ? 'selected' : ''; ?>>Unread</option>
                    <option value="read" <?php echo $filterStatus === 'read' ? 'selected' : ''; ?>>Read</option>
                </select>
            </div>

            <div class="search-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" id="filterSearch" name="search" 
                       placeholder="Search notifications..." 
                       value="<?php echo htmlspecialchars($filterSearch); ?>"
                       onkeyup="if(event.keyCode===13) this.form.submit()">
            </div>

            <?php if ($filterPriority || $filterType || $filterStatus || $filterSearch): ?>
                <a href="notifications.php" class="filter-clear">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>

        <!-- Notifications List -->
        <div class="notifications-container">

            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No notifications found</h3>
                    <p>
                        <?php if ($filterPriority || $filterType || $filterStatus || $filterSearch): ?>
                            Try adjusting your filters to see more results.
                        <?php else: ?>
                            You're all caught up! Check back later for updates.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <!-- FIXED: Removed the extra ']' after unread -->
                    <div class="notification-item 
                                <?php echo isset($notification['is_read']) && $notification['is_read'] ? 'read' : 'unread'; ?> 
                                <?php echo isset($notification['priority']) ? $notification['priority'] : ''; ?>"
                         data-id="<?php echo isset($notification['notification_id']) ? $notification['notification_id'] : 0; ?>">
                        
                        <div class="notif-header">
                            <div class="notif-left">
                                <div class="notif-icon" style="background: <?php echo getNotificationIconColor(isset($notification['type']) ? $notification['type'] : ''); ?>;">
                                    <i class="fas <?php echo getNotificationIcon(isset($notification['type']) ? $notification['type'] : ''); ?>"></i>
                                </div>
                                <div class="notif-content">
                                    <div class="notif-title">
                                        <?php echo htmlspecialchars(isset($notification['title']) ? $notification['title'] : ''); ?>
                                    </div>
                                    <div class="notif-message">
                                        <?php echo nl2br(htmlspecialchars(isset($notification['message']) ? $notification['message'] : '')); ?>
                                    </div>
                                    <div class="notif-meta">
                                        <span>
                                            <i class="far fa-clock"></i>
                                            <?php echo formatDate(isset($notification['sent_at']) ? $notification['sent_at'] : (isset($notification['created_at']) ? $notification['created_at'] : '')); ?>
                                        </span>
                                        <span class="meta-separator">•</span>
                                        <span>
                                            <i class="fas fa-tag"></i>
                                            <?php echo getTypeLabel(isset($notification['type']) ? $notification['type'] : ''); ?>
                                        </span>
                                        <?php if (isset($notification['read_at']) && $notification['read_at']): ?>
                                            <span class="meta-separator">•</span>
                                            <span>
                                                <i class="far fa-eye"></i>
                                                Read <?php echo formatDate($notification['read_at'], 'M d, Y h:i A'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="notif-badges">
                                <?php if (!isset($notification['is_read']) || !$notification['is_read']): ?>
                                    <span class="badge badge-new">
                                        <i class="fas fa-circle" style="font-size: 6px;"></i>
                                        New
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-read">
                                        <i class="fas fa-check"></i>
                                        Read
                                    </span>
                                <?php endif; ?>
                                <?php echo getPriorityBadge(isset($notification['priority']) ? $notification['priority'] : ''); ?>
                            </div>
                        </div>
                        
                        <?php if (!isset($notification['is_read']) || !$notification['is_read']): ?>
                            <div class="notif-actions">
                                <button class="btn-mark-read" onclick="markAsRead(<?php echo isset($notification['notification_id']) ? $notification['notification_id'] : 0; ?>, this)">
                                    <i class="fas fa-check"></i>
                                    Mark as Read
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo $filterPriority ? '&priority=' . urlencode($filterPriority) : ''; ?><?php echo $filterType ? '&type=' . urlencode($filterType) : ''; ?><?php echo $filterStatus ? '&status=' . urlencode($filterStatus) : ''; ?><?php echo $filterSearch ? '&search=' . urlencode($filterSearch) : ''; ?>">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php else: ?>
                    <span class="disabled"><i class="fas fa-chevron-left"></i> Previous</span>
                <?php endif; ?>
                
                <?php 
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                
                if ($startPage > 1): ?>
                    <a href="?page=1<?php echo $filterPriority ? '&priority=' . urlencode($filterPriority) : ''; ?><?php echo $filterType ? '&type=' . urlencode($filterType) : ''; ?><?php echo $filterStatus ? '&status=' . urlencode($filterStatus) : ''; ?><?php echo $filterSearch ? '&search=' . urlencode($filterSearch) : ''; ?>">1</a>
                    <?php if ($startPage > 2): ?>
                        <span>…</span>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?><?php echo $filterPriority ? '&priority=' . urlencode($filterPriority) : ''; ?><?php echo $filterType ? '&type=' . urlencode($filterType) : ''; ?><?php echo $filterStatus ? '&status=' . urlencode($filterStatus) : ''; ?><?php echo $filterSearch ? '&search=' . urlencode($filterSearch) : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($endPage < $totalPages): ?>
                    <?php if ($endPage < $totalPages - 1): ?>
                        <span>…</span>
                    <?php endif; ?>
                    <a href="?page=<?php echo $totalPages; ?><?php echo $filterPriority ? '&priority=' . urlencode($filterPriority) : ''; ?><?php echo $filterType ? '&type=' . urlencode($filterType) : ''; ?><?php echo $filterStatus ? '&status=' . urlencode($filterStatus) : ''; ?><?php echo $filterSearch ? '&search=' . urlencode($filterSearch) : ''; ?>">
                        <?php echo $totalPages; ?>
                    </a>
                <?php endif; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php echo $filterPriority ? '&priority=' . urlencode($filterPriority) : ''; ?><?php echo $filterType ? '&type=' . urlencode($filterType) : ''; ?><?php echo $filterStatus ? '&status=' . urlencode($filterStatus) : ''; ?><?php echo $filterSearch ? '&search=' . urlencode($filterSearch) : ''; ?>">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="disabled">Next <i class="fas fa-chevron-right"></i></span>
                <?php endif; ?>
                
                <span class="pagination-info">
                    Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                    (<?php echo $totalCount; ?> total)
                </span>
            </div>
        <?php endif; ?>

    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">Success!</span>
    </div>

    <script>
        function showToast(message, type) {
            type = type || 'success';
            var toast = document.getElementById('toast');
            var toastMessage = document.getElementById('toastMessage');
            
            toast.className = 'toast';
            if (type === 'success') {
                toast.classList.add('toast-success');
                toast.querySelector('i').className = 'fas fa-check-circle';
            } else if (type === 'error') {
                toast.classList.add('toast-error');
                toast.querySelector('i').className = 'fas fa-exclamation-circle';
            }
            
            toastMessage.textContent = message;
            toast.classList.add('show');
            
            setTimeout(function() {
                toast.classList.remove('show');
            }, 3000);
        }

        function markAsRead(notificationId, button) {
            fetch('/api/notifications.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'mark_read',
                    notification_id: notificationId
                })
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                if (data.status === 'success') {
                    var item = document.querySelector('.notification-item[data-id="' + notificationId + '"]');
                    if (item) {
                        item.classList.remove('unread');
                        item.classList.add('read');
                        
                        var badges = item.querySelector('.notif-badges');
                        var newBadge = badges.querySelector('.badge-new');
                        if (newBadge) {
                            newBadge.outerHTML = '<span class="badge badge-read"><i class="fas fa-check"></i> Read</span>';
                        }
                        
                        var actions = item.querySelector('.notif-actions');
                        if (actions) {
                            actions.remove();
                        }
                        
                        updateUnreadCount();
                    }
                    showToast('Notification marked as read', 'success');
                } else {
                    showToast(data.message || 'Failed to mark as read', 'error');
                }
            })
            .catch(function(error) {
                console.error('Error:', error);
                showToast('An error occurred', 'error');
            });
        }

        function updateUnreadCount() {
            var unreadItems = document.querySelectorAll('.notification-item.unread');
            var badge = document.querySelector('.navbar-menu a .badge');
            
            if (badge) {
                if (unreadItems.length > 0) {
                    badge.textContent = unreadItems.length;
                    badge.style.display = '';
                } else {
                    badge.style.display = 'none';
                }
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
            var dropdown = this.closest('.dropdown');
            dropdown.classList.toggle('active');
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown').forEach(function(el) {
                    el.classList.remove('active');
                });
            }
        });

        document.querySelectorAll('#filterPriority, #filterType, #filterStatus').forEach(function(select) {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });

        document.getElementById('filterSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.form.submit();
            }
        });

        console.log('📬 Notifications page loaded');
        console.log('📊 Total notifications:', <?php echo $totalCount; ?>);
        console.log('📄 Current page:', <?php echo $page; ?>);
        console.log('📑 Total pages:', <?php echo $totalPages; ?>);
        console.log('📬 Unread count:', <?php echo $unreadCount; ?>);
        console.log('📍 Area:', '<?php echo htmlspecialchars($areaName); ?>');
    </script>

</body>
</html>