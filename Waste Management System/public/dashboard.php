<?php
// =============================================
// USER DASHBOARD - COMPLETE REWRITE (FIXED)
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

// Get unread notification count
$unreadCount = $db->fetch(
    "SELECT COUNT(DISTINCT n.notification_id) as count
     FROM notifications n
     LEFT JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
         AND nd.user_id = :user_id
     WHERE n.is_active = 1 
     AND n.status = 'sent'
     AND (n.target_area_id IS NULL OR n.target_area_id = :area_id)
     AND nd.read_at IS NULL",
    [
        'user_id' => $user['user_id'],
        'area_id' => $user['area_id']
    ]
);

// Get recent notifications
$recentNotifications = $db->fetchAll(
    "SELECT n.*, 
            CASE WHEN nd.read_at IS NOT NULL THEN 1 ELSE 0 END as is_read
     FROM notifications n
     LEFT JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
         AND nd.user_id = :user_id
     WHERE n.is_active = 1 
     AND n.status = 'sent'
     AND (n.target_area_id IS NULL OR n.target_area_id = :area_id)
     ORDER BY n.priority DESC, n.sent_at DESC
     LIMIT 5",
    [
        'user_id' => $user['user_id'],
        'area_id' => $user['area_id']
    ]
);

// Get report count
$reportCount = $db->fetch(
    "SELECT COUNT(*) as count FROM user_reports WHERE user_id = ?",
    [$user['user_id']]
);

// Get schedule count
$scheduleCount = $db->fetch(
    "SELECT COUNT(*) as count FROM collection_schedule WHERE area_id = ? AND is_active = 1",
    [$user['area_id']]
);

// Get today's schedule
$today = date('w'); // 0=Sunday, 1=Monday, etc.
$todaySchedule = $db->fetchAll(
    "SELECT * FROM collection_schedule 
     WHERE area_id = ? AND day_of_week = ? AND is_active = 1
     ORDER BY collection_time",
    [$user['area_id'], $today]
);

// Get upcoming schedule (next 7 days)
$upcomingSchedule = $db->fetchAll(
    "SELECT * FROM collection_schedule 
     WHERE area_id = ? AND is_active = 1
     ORDER BY day_of_week, collection_time
     LIMIT 7",
    [$user['area_id']]
);

function getNotificationIcon($type) {
    $icons = [
        'schedule_update' => 'fa-calendar-alt',
        'emergency' => 'fa-exclamation-triangle',
        'general' => 'fa-bullhorn',
        'recycling_tip' => 'fa-recycle',
        'event' => 'fa-calendar-check',
        'alert' => 'fa-bell'
    ];
    return $icons[$type] ?? 'fa-bell';
}

function getPriorityColor($priority) {
    $colors = [
        'urgent' => '#d32f2f',
        'high' => '#f57c00',
        'medium' => '#1976d2',
        'low' => '#6c757d'
    ];
    return $colors[$priority] ?? '#6c757d';
}

function getPriorityBadge($priority) {
    $badges = [
        'urgent' => '<span class="badge badge-urgent"><i class="fas fa-exclamation-circle"></i> Urgent</span>',
        'high' => '<span class="badge badge-high"><i class="fas fa-arrow-up"></i> High</span>',
        'medium' => '<span class="badge badge-medium"><i class="fas fa-minus"></i> Medium</span>',
        'low' => '<span class="badge badge-low"><i class="fas fa-arrow-down"></i> Low</span>'
    ];
    return $badges[$priority] ?? '';
}

function getDayName($day) {
    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    return $days[$day] ?? '';
}

function getShortDayName($day) {
    $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    return $days[$day] ?? '';
}

function getWasteTypeIcon($type) {
    $icons = [
        'general' => 'fa-trash',
        'recyclable' => 'fa-recycle',
        'organic' => 'fa-leaf',
        'bulky' => 'fa-couch',
        'electronic' => 'fa-laptop'
    ];
    return $icons[$type] ?? 'fa-trash';
}

function getWasteTypeColor($type) {
    $colors = [
        'general' => '#6c757d',
        'recyclable' => '#2e7d32',
        'organic' => '#f57c00',
        'bulky' => '#1976d2',
        'electronic' => '#7b1fa2'
    ];
    return $colors[$type] ?? '#6c757d';
}

function getWasteTypeLabel($type) {
    $labels = [
        'general' => 'General Waste',
        'recyclable' => 'Recyclables',
        'organic' => 'Organic Waste',
        'bulky' => 'Bulky Items',
        'electronic' => 'E-Waste'
    ];
    return $labels[$type] ?? ucfirst($type);
}

// Get time of day greeting
function getGreeting() {
    $hour = date('H');
    if ($hour < 12) return 'Good Morning';
    if ($hour < 17) return 'Good Afternoon';
    return 'Good Evening';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - WasteAlert Lusaka</title>
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* =============================================
           RESET & BASE
           ============================================= */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f0f2f5;
            color: #1a1a1a;
            padding-top: 80px;
            min-height: 100vh;
        }

        /* =============================================
           NAVIGATION
           ============================================= */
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

        .navbar-brand .brand-text span {
            color: #2e7d32;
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
        .dropdown.active .dropdown-menu {
            display: block;
        }

        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 20px;
            color: #4a4a4a;
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 0;
            font-size: 14px;
        }

        .dropdown-menu a:hover {
            background: #f8faf8;
            color: #2e7d32;
        }

        .dropdown-menu a i {
            width: 20px;
            text-align: center;
        }

        .dropdown-menu hr {
            border: none;
            border-top: 1px solid #e8e8e8;
            margin: 4px 0;
        }

        .dropdown-menu .logout-link {
            color: #d32f2f;
        }

        .dropdown-menu .logout-link:hover {
            background: #ffebee;
            color: #d32f2f;
        }

        /* =============================================
           DASHBOARD LAYOUT
           ============================================= */
        .dashboard-container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 24px 20px 40px;
        }

        /* =============================================
           WELCOME SECTION
           ============================================= */
        .welcome-section {
            background: linear-gradient(135deg, #1b5e20 0%, #2e7d32 50%, #388e3c 100%);
            border-radius: 20px;
            padding: 40px 48px;
            color: white;
            margin-bottom: 32px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(46, 125, 50, 0.25);
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.04);
            border-radius: 50%;
        }

        .welcome-section::after {
            content: '';
            position: absolute;
            bottom: -40%;
            left: 10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 50%;
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-content .greeting {
            font-size: 14px;
            opacity: 0.85;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .welcome-content h1 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 4px;
            letter-spacing: -0.5px;
        }

        .welcome-content p {
            opacity: 0.9;
            font-size: 16px;
            margin-bottom: 12px;
        }

        .welcome-content .area-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.15);
            padding: 8px 18px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 500;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .welcome-content .area-badge i {
            font-size: 14px;
            opacity: 0.8;
        }

        /* =============================================
           STATS CARDS
           ============================================= */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 24px 28px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 18px;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }

        .stat-card .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .stat-card .stat-icon.green { 
            background: rgba(46, 125, 50, 0.1); 
            color: #2e7d32; 
        }
        .stat-card .stat-icon.blue { 
            background: rgba(25, 118, 210, 0.1); 
            color: #1976d2; 
        }
        .stat-card .stat-icon.orange { 
            background: rgba(245, 124, 0, 0.1); 
            color: #f57c00; 
        }
        .stat-card .stat-icon.purple { 
            background: rgba(123, 31, 162, 0.1); 
            color: #7b1fa2; 
        }

        .stat-card .stat-info {
            flex: 1;
        }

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

        /* =============================================
           MAIN CONTENT GRID
           ============================================= */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }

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
            margin-bottom: 20px;
        }

        .card-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header h3 i {
            color: #2e7d32;
            font-size: 20px;
        }

        .card-header .view-all {
            color: #2e7d32;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
        }

        .card-header .view-all:hover {
            gap: 10px;
            color: #1b5e20;
        }

        /* =============================================
           NOTIFICATIONS
           ============================================= */
        .notification-item {
            padding: 16px 18px;
            border-radius: 12px;
            background: #f8faf8;
            margin-bottom: 12px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            cursor: pointer;
        }

        .notification-item:hover {
            background: #f0f4f0;
            transform: translateX(4px);
        }

        .notification-item.unread {
            background: #e8f5e9;
            border-left-color: #2e7d32;
        }

        .notification-item.urgent {
            border-left-color: #d32f2f;
            background: #fff5f5;
        }

        .notification-item.high {
            border-left-color: #f57c00;
        }

        .notification-item .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 4px;
            gap: 12px;
        }

        .notification-item .notif-title {
            font-weight: 600;
            color: #1a1a1a;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .notification-item .notif-title i {
            color: #2e7d32;
            font-size: 14px;
        }

        .notification-item .notif-badges {
            display: flex;
            gap: 6px;
            flex-shrink: 0;
        }

        .notification-item .badge {
            font-size: 10px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 50px;
            text-transform: uppercase;
        }

        .badge.badge-new {
            background: #c8e6c9;
            color: #2e7d32;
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

        .notification-item .notif-message {
            font-size: 14px;
            color: #4a4a4a;
            margin: 4px 0 8px;
            line-height: 1.5;
        }

        .notification-item .notif-meta {
            font-size: 12px;
            color: #6c757d;
            display: flex;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
        }

        .notification-item .notif-meta i {
            margin-right: 4px;
            font-size: 12px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 48px;
            color: #e0e0e0;
            margin-bottom: 12px;
            display: block;
        }

        .empty-state p {
            font-size: 15px;
        }

        .empty-state small {
            color: #9e9e9e;
            font-size: 13px;
        }

        /* =============================================
           SCHEDULE
           ============================================= */
        .schedule-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .schedule-item:last-child {
            border-bottom: none;
        }

        .schedule-item .schedule-day-badge {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f0f4f0;
            flex-shrink: 0;
            font-weight: 700;
            font-size: 12px;
            color: #2e7d32;
        }

        .schedule-item .schedule-day-badge .day-number {
            font-size: 16px;
        }

        .schedule-item .schedule-day-badge .day-name {
            font-size: 9px;
            text-transform: uppercase;
            opacity: 0.7;
        }

        .schedule-item .schedule-info {
            flex: 1;
        }

        .schedule-item .schedule-info .schedule-title {
            font-weight: 600;
            color: #1a1a1a;
            font-size: 15px;
        }

        .schedule-item .schedule-info .schedule-time {
            font-size: 13px;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .schedule-item .schedule-type {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 50px;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .schedule-type.type-general { background: #e8e8e8; color: #6c757d; }
        .schedule-type.type-recyclable { background: #c8e6c9; color: #2e7d32; }
        .schedule-type.type-organic { background: #ffe0b2; color: #f57c00; }
        .schedule-type.type-bulky { background: #bbdefb; color: #1976d2; }
        .schedule-type.type-electronic { background: #e1bee7; color: #7b1fa2; }

        .schedule-item .schedule-status {
            font-size: 12px;
            font-weight: 500;
            padding: 4px 12px;
            border-radius: 50px;
            flex-shrink: 0;
        }

        .schedule-status.status-today {
            background: #c8e6c9;
            color: #2e7d32;
        }

        .schedule-status.status-upcoming {
            background: #e3f2fd;
            color: #1976d2;
        }

        /* =============================================
           QUICK ACTIONS
           ============================================= */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 18px 12px;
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
            font-size: 24px;
            color: #2e7d32;
        }

        .quick-action-btn span {
            font-size: 12px;
            font-weight: 500;
            text-align: center;
        }

        /* =============================================
           SIDEBAR CARDS
           ============================================= */
        .sidebar-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
            margin-bottom: 24px;
        }

        .sidebar-card .card-title {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-card .card-title i {
            color: #2e7d32;
        }

        .tip-item {
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }

        .tip-item:last-child {
            border-bottom: none;
        }

        .tip-item .tip-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(46, 125, 50, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2e7d32;
            flex-shrink: 0;
            font-size: 16px;
        }

        .tip-item .tip-content {
            flex: 1;
        }

        .tip-item .tip-content .tip-title {
            font-weight: 600;
            font-size: 14px;
            color: #1a1a1a;
        }

        .tip-item .tip-content .tip-desc {
            font-size: 13px;
            color: #6c757d;
            line-height: 1.4;
        }

        /* =============================================
           RESPONSIVE
           ============================================= */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 0 20px;
                height: 70px;
            }
            
            body {
                padding-top: 70px;
            }

            .navbar-menu a {
                padding: 6px 12px;
                font-size: 13px;
            }
            
            .navbar-menu a span {
                display: none;
            }

            .navbar-brand .brand-text {
                font-size: 18px;
            }

            .welcome-section {
                padding: 28px 24px;
            }

            .welcome-content h1 {
                font-size: 24px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .stat-card {
                padding: 18px 20px;
            }

            .stat-card .stat-icon {
                width: 44px;
                height: 44px;
                font-size: 20px;
            }

            .stat-card .stat-info .stat-number {
                font-size: 22px;
            }

            .quick-actions {
                grid-template-columns: repeat(3, 1fr);
            }

            .card {
                padding: 18px;
            }

            .dropdown-menu {
                right: -20px;
            }
        }

        @media (max-width: 480px) {
            .navbar {
                padding: 0 12px;
                height: 60px;
            }
            
            body {
                padding-top: 60px;
            }

            .navbar-brand .brand-icon {
                width: 34px;
                height: 34px;
                font-size: 16px;
            }

            .navbar-brand .brand-text {
                font-size: 16px;
            }

            .navbar-menu a {
                padding: 4px 8px;
                font-size: 12px;
            }

            .navbar-menu a .badge {
                font-size: 9px;
                padding: 1px 6px;
            }

            .dropdown-toggle {
                padding: 4px 8px;
                font-size: 12px;
            }

            .dropdown-toggle .avatar {
                width: 28px;
                height: 28px;
                font-size: 12px;
            }

            .welcome-section {
                padding: 20px 16px;
                border-radius: 14px;
            }

            .welcome-content h1 {
                font-size: 20px;
            }

            .welcome-content p {
                font-size: 14px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 14px 16px;
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }

            .stat-card .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }

            .stat-card .stat-info .stat-number {
                font-size: 20px;
            }

            .stat-card .stat-info .stat-label {
                font-size: 12px;
            }

            .content-grid {
                gap: 16px;
            }

            .card {
                padding: 14px;
                border-radius: 12px;
            }

            .card-header h3 {
                font-size: 16px;
            }

            .notification-item {
                padding: 12px 14px;
            }

            .notification-item .notif-title {
                font-size: 14px;
            }

            .quick-actions {
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
            }

            .quick-action-btn {
                padding: 12px 8px;
            }

            .quick-action-btn i {
                font-size: 20px;
            }

            .quick-action-btn span {
                font-size: 11px;
            }

            .sidebar-card {
                padding: 16px;
            }

            .dashboard-container {
                padding: 16px 12px;
            }

            .dropdown-menu {
                right: -30px;
                min-width: 180px;
            }
        }

        /* =============================================
           SCROLLBAR STYLING
           ============================================= */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f0f0f0;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: #c8e6c9;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #a5d6a7;
        }
    </style>
</head>
<body>

    <!-- =============================================
    NAVIGATION
    ============================================= -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="brand-icon">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <span class="brand-text">Waste<span>Alert</span></span>
            </a>

            <div class="navbar-menu">
                <a href="dashboard.php" class="active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="notifications.php">
                    <i class="fas fa-bell"></i>
                    <span>Alerts</span>
                    <?php if ($unreadCount['count'] > 0): ?>
                        <span class="badge"><?php echo $unreadCount['count']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="schedule.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Schedule</span>
                </a>
                <a href="report.php">
                    <i class="fas fa-flag"></i>
                    <span>Report</span>
                </a>

                <div class="dropdown">
                    <button class="dropdown-toggle">
                        <div class="avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                        <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>
                        <i class="fas fa-chevron-down" style="font-size: 12px; opacity: 0.6;"></i>
                    </button>
                    <div class="dropdown-menu">
                        <a href="profile.php">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="settings.php">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <a href="#">
                            <i class="fas fa-question-circle"></i> Help
                        </a>
                        <hr>
                        <a href="/api/auth.php?action=logout" class="logout-link" id="logoutBtn">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- =============================================
    DASHBOARD CONTENT
    ============================================= -->
    <div class="dashboard-container">

        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-content">
                <div class="greeting">
                    <i class="fas fa-sun" style="margin-right: 6px;"></i>
                    <?php echo getGreeting(); ?>
                </div>
                <h1>
                    <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?> 👋
                </h1>
                <p>Stay updated with waste management in your area</p>
                <div class="area-badge">
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo htmlspecialchars($area['area_name'] ?? 'Area not set'); ?>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $unreadCount['count']; ?></div>
                    <div class="stat-label">Unread Notifications</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-flag"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $reportCount['count']; ?></div>
                    <div class="stat-label">Reports Submitted</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number"><?php echo $scheduleCount['count']; ?></div>
                    <div class="stat-label">Collection Days</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas <?php echo $unreadCount['count'] > 0 ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number">
                        <?php echo $unreadCount['count'] > 0 ? 'Action' : 'All Clear'; ?>
                    </div>
                    <div class="stat-label">
                        <?php echo $unreadCount['count'] > 0 ? $unreadCount['count'] . ' updates waiting' : 'No pending alerts'; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="content-grid">

            <!-- Left Column -->
            <div>

                <!-- Recent Notifications -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-bell"></i>
                            Recent Updates
                        </h3>
                        <a href="notifications.php" class="view-all">
                            View All <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <?php if (empty($recentNotifications)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No notifications yet</p>
                            <small>Check back later for updates</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentNotifications as $notification): ?>
                            <div class="notification-item 
                                        <?php echo $notification['is_read'] ? '' : 'unread'; ?> 
                                        <?php echo $notification['priority']; ?>">
                                <div class="notif-header">
                                    <div class="notif-title">
                                        <i class="fas <?php echo getNotificationIcon($notification['type']); ?>"></i>
                                        <?php echo htmlspecialchars($notification['title']); ?>
                                    </div>
                                    <div class="notif-badges">
                                        <?php if (!$notification['is_read']): ?>
                                            <span class="badge badge-new">
                                                <i class="fas fa-circle" style="font-size: 6px; margin-right: 4px;"></i>
                                                New
                                            </span>
                                        <?php endif; ?>
                                        <?php echo getPriorityBadge($notification['priority']); ?>
                                    </div>
                                </div>
                                <div class="notif-message">
                                    <?php echo htmlspecialchars(substr($notification['message'], 0, 120)); ?>
                                    <?php if (strlen($notification['message']) > 120): ?>...<?php endif; ?>
                                </div>
                                <div class="notif-meta">
                                    <span>
                                        <i class="far fa-clock"></i>
                                        <?php echo formatDate($notification['sent_at'] ?? $notification['created_at'], 'M d, Y H:i'); ?>
                                    </span>
                                    <span>
                                        <i class="fas fa-tag"></i>
                                        <?php echo ucfirst(str_replace('_', ' ', $notification['type'])); ?>
                                    </span>
                                    <?php if ($notification['priority'] === 'urgent'): ?>
                                        <span style="color: #d32f2f;">
                                            <i class="fas fa-exclamation-circle"></i>
                                            Action Required
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Upcoming Schedule -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-calendar-alt"></i>
                            Upcoming Schedule
                        </h3>
                        <a href="schedule.php" class="view-all">
                            Full Schedule <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <?php if (empty($upcomingSchedule)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <p>No schedule available</p>
                            <small>Check back later for updates</small>
                        </div>
                    <?php else: ?>
                        <?php 
                        $todayNum = date('w');
                        $todayName = getDayName($todayNum);
                        $displayed = 0;
                        foreach ($upcomingSchedule as $schedule):
                            if ($displayed >= 4) break;
                            $isToday = $schedule['day_of_week'] == $todayNum;
                            $displayed++;
                        ?>
                            <div class="schedule-item">
                                <div class="schedule-day-badge" style="<?php echo $isToday ? 'background: #c8e6c9;' : ''; ?>">
                                    <span class="day-number"><?php echo getShortDayName($schedule['day_of_week']); ?></span>
                                    <span class="day-name"><?php echo $isToday ? 'Today' : ''; ?></span>
                                </div>
                                <div class="schedule-info">
                                    <div class="schedule-title">
                                        <?php echo getWasteTypeLabel($schedule['waste_type']); ?>
                                        <?php if ($isToday): ?>
                                            <span style="color: #2e7d32; font-size: 12px; font-weight: 600;">
                                                <i class="fas fa-clock"></i> Today
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="schedule-time">
                                        <i class="far fa-clock"></i>
                                        <?php echo date('h:i A', strtotime($schedule['collection_time'])); ?>
                                        <?php if ($schedule['route_notes']): ?>
                                            &middot; <?php echo htmlspecialchars($schedule['route_notes']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="schedule-type type-<?php echo $schedule['waste_type']; ?>">
                                    <i class="fas <?php echo getWasteTypeIcon($schedule['waste_type']); ?>"></i>
                                    <?php echo ucfirst($schedule['waste_type']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>

            <!-- Right Column -->
            <div>

                <!-- Today's Schedule -->
                <div class="sidebar-card">
                    <div class="card-title">
                        <i class="fas fa-calendar-day"></i>
                        Today's Schedule
                    </div>

                    <?php if (empty($todaySchedule)): ?>
                        <div class="empty-state" style="padding: 20px;">
                            <i class="fas fa-calendar-times" style="font-size: 32px;"></i>
                            <p style="font-size: 14px;">No collection today</p>
                            <small>Check your full schedule for details</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($todaySchedule as $schedule): ?>
                            <div class="schedule-item">
                                <div class="schedule-day-badge" style="background: #c8e6c9;">
                                    <span class="day-number"><?php echo getShortDayName($schedule['day_of_week']); ?></span>
                                    <span class="day-name">Today</span>
                                </div>
                                <div class="schedule-info">
                                    <div class="schedule-title">
                                        <?php echo getWasteTypeLabel($schedule['waste_type']); ?>
                                    </div>
                                    <div class="schedule-time">
                                        <i class="far fa-clock"></i>
                                        <?php echo date('h:i A', strtotime($schedule['collection_time'])); ?>
                                    </div>
                                </div>
                                <span class="schedule-status status-today">
                                    <i class="fas fa-check-circle"></i> Today
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="sidebar-card">
                    <div class="card-title">
                        <i class="fas fa-bolt"></i>
                        Quick Actions
                    </div>
                    <div class="quick-actions">
                        <a href="report.php" class="quick-action-btn">
                            <i class="fas fa-flag"></i>
                            <span>Report Issue</span>
                        </a>
                        <a href="notifications.php" class="quick-action-btn">
                            <i class="fas fa-bell"></i>
                            <span>View Alerts</span>
                        </a>
                        <a href="schedule.php" class="quick-action-btn">
                            <i class="fas fa-calendar"></i>
                            <span>Schedule</span>
                        </a>
                        <a href="profile.php" class="quick-action-btn">
                            <i class="fas fa-user"></i>
                            <span>Profile</span>
                        </a>
                        <a href="recycling-tips.php" class="quick-action-btn">
                            <i class="fas fa-recycle"></i>
                            <span>Recycling Tips</span>
                        </a>
                        <a href="#" class="quick-action-btn" onclick="alert('Emergency contacts coming soon!')">
                            <i class="fas fa-phone"></i>
                            <span>Emergency</span>
                        </a>
                    </div>
                </div>

                <!-- Recycling Tips -->
                <div class="sidebar-card">
                    <div class="card-title">
                        <i class="fas fa-lightbulb"></i>
                        Recycling Tips
                    </div>
                    <div class="tip-item">
                        <div class="tip-icon">
                            <i class="fas fa-trash"></i>
                        </div>
                        <div class="tip-content">
                            <div class="tip-title">Separate Your Waste</div>
                            <div class="tip-desc">Separate recyclables from general waste for easier processing</div>
                        </div>
                    </div>
                    <div class="tip-item">
                        <div class="tip-icon">
                            <i class="fas fa-recycle"></i>
                        </div>
                        <div class="tip-content">
                            <div class="tip-title">Reduce Plastic Use</div>
                            <div class="tip-desc">Carry reusable bags and containers to reduce plastic waste</div>
                        </div>
                    </div>
                    <div class="tip-item">
                        <div class="tip-icon">
                            <i class="fas fa-leaf"></i>
                        </div>
                        <div class="tip-content">
                            <div class="tip-title">Compost Organic Waste</div>
                            <div class="tip-desc">Turn your kitchen waste into nutrient-rich compost for gardening</div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <!-- =============================================
    SCRIPTS
    ============================================= -->
    <script>
        // Auto-refresh notifications every 60 seconds
        let refreshInterval = setInterval(() => {
            location.reload();
        }, 60000);

        // Logout handler
        document.getElementById('logoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '/api/auth.php?action=logout';
            }
        });

        // Dropdown toggle for mobile
        document.querySelector('.dropdown-toggle')?.addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdown = this.closest('.dropdown');
            dropdown.classList.toggle('active');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown').forEach(el => {
                    el.classList.remove('active');
                });
            }
        });

        // Mark notification as read when clicked
        document.querySelectorAll('.notification-item.unread').forEach(item => {
            item.addEventListener('click', function() {
                const id = this.dataset.id || this.getAttribute('data-id');
                if (id) {
                    fetch('/api/notifications.php', {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            action: 'mark_read',
                            notification_id: id
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            this.classList.remove('unread');
                            const badge = this.querySelector('.badge-new');
                            if (badge) badge.remove();
                        }
                    })
                    .catch(error => console.error('Error:', error));
                }
            });
        });

        console.log('🔄 Dashboard loaded successfully');
        console.log('👤 User:', '<?php echo htmlspecialchars($user['full_name']); ?>');
        console.log('📍 Area:', '<?php echo htmlspecialchars($area['area_name'] ?? 'Not set'); ?>');
        console.log('📊 Unread:', <?php echo $unreadCount['count']; ?>);
    </script>

</body>
</html>