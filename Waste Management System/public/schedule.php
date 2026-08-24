<?php
// =============================================
// USER SCHEDULE PAGE - FIXED VERSION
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

// =============================================
// FIX: Get ALL schedule for user's area (including inactive for debugging)
// =============================================
$schedule = $db->fetchAll(
    "SELECT * FROM collection_schedule 
     WHERE area_id = ? AND is_active = 1
     ORDER BY day_of_week, collection_time",
    [$user['area_id']]
);

// =============================================
// DEBUG: Check if schedule exists
// =============================================
$debugInfo = '';
if (empty($schedule)) {
    // Check if there are any schedules at all for this area (including inactive)
    $allSchedule = $db->fetchAll(
        "SELECT * FROM collection_schedule WHERE area_id = ?",
        [$user['area_id']]
    );
    
    if (!empty($allSchedule)) {
        $debugInfo = '⚠️ Found ' . count($allSchedule) . ' schedule entries but they are inactive. Please contact admin.';
    } else {
        $debugInfo = 'ℹ️ No schedule found for your area. Please contact admin to set up collection schedule.';
    }
}

// Get today's schedule
$today = date('w');
$todaySchedule = array_filter($schedule, function($item) use ($today) {
    return $item['day_of_week'] == $today;
});

// Get upcoming schedule (next 7 days)
$upcomingSchedule = $schedule;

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule - WasteAlert Lusaka</title>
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
        .dropdown-menu .logout-link { color: #d32f2f; }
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

        .area-info {
            background: white;
            border-radius: 16px;
            padding: 20px 24px;
            margin-bottom: 24px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .area-info .area-name {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .area-info .area-name i { color: #2e7d32; }
        .area-info .area-badge {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 6px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 13px;
        }

        .debug-info {
            background: #fff3e0;
            border: 1px solid #ffe0b2;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
            color: #e65100;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .debug-info i { font-size: 18px; }

        .schedule-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .schedule-day-card {
            background: white;
            border-radius: 16px;
            padding: 20px 24px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
        }

        .schedule-day-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .schedule-day-card.today {
            border-left: 4px solid #2e7d32;
            background: #f8faf8;
        }

        .schedule-day-card .day-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f0f0f0;
        }

        .schedule-day-card .day-header .day-name {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
        }

        .schedule-day-card .day-header .day-badge {
            font-size: 12px;
            font-weight: 600;
            padding: 4px 14px;
            border-radius: 50px;
        }

        .day-badge.today-badge {
            background: #c8e6c9;
            color: #2e7d32;
        }

        .day-badge.no-collection {
            background: #f5f5f5;
            color: #6c757d;
        }

        .schedule-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 10px 0;
            border-bottom: 1px solid #f5f5f5;
        }

        .schedule-item:last-child { border-bottom: none; }

        .schedule-item .item-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            flex-shrink: 0;
        }

        .schedule-item .item-info { flex: 1; }
        .schedule-item .item-info .item-title {
            font-weight: 600;
            color: #1a1a1a;
            font-size: 15px;
        }

        .schedule-item .item-info .item-time {
            font-size: 13px;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .schedule-item .item-type {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 50px;
            text-transform: uppercase;
        }

        .item-type.general { background: #e8e8e8; color: #6c757d; }
        .item-type.recyclable { background: #c8e6c9; color: #2e7d32; }
        .item-type.organic { background: #ffe0b2; color: #f57c00; }
        .item-type.bulky { background: #bbdefb; color: #1976d2; }
        .item-type.electronic { background: #e1bee7; color: #7b1fa2; }

        .no-schedule {
            text-align: center;
            padding: 20px;
            color: #6c757d;
        }

        .no-schedule i {
            font-size: 32px;
            color: #e0e0e0;
            display: block;
            margin-bottom: 8px;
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

        .refresh-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #2e7d32;
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            margin-top: 12px;
        }

        .refresh-btn:hover {
            background: #1b5e20;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            .schedule-grid { grid-template-columns: 1fr; }
            .area-info { flex-direction: column; align-items: flex-start; }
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
            .schedule-day-card { padding: 16px 18px; }
            .schedule-day-card .day-header .day-name { font-size: 16px; }
            .schedule-item .item-info .item-title { font-size: 14px; }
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
                <a href="schedule.php" class="active"><i class="fas fa-calendar-alt"></i><span>Schedule</span></a>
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
                <h1><i class="fas fa-calendar-alt"></i> Collection Schedule</h1>
                <div class="subtitle">View your area's waste collection schedule</div>
            </div>
        </div>

        <div class="area-info">
            <div class="area-name">
                <i class="fas fa-map-marker-alt"></i>
                <?php echo htmlspecialchars($area['area_name'] ?? 'Area not set'); ?>
            </div>
            <span class="area-badge">
                <i class="fas fa-calendar-check"></i>
                <?php echo count($schedule); ?> collection days
            </span>
        </div>

        <?php if ($debugInfo): ?>
            <div class="debug-info">
                <i class="fas fa-info-circle"></i>
                <?php echo $debugInfo; ?>
                <a href="schedule.php" class="refresh-btn" style="margin-left: auto; padding: 6px 16px; font-size: 12px;">
                    <i class="fas fa-sync"></i> Refresh
                </a>
            </div>
        <?php endif; ?>

        <?php if (empty($schedule)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>No Schedule Available</h3>
                <p>There is no collection schedule set for your area yet. Please check back later.</p>
                <a href="schedule.php" class="refresh-btn">
                    <i class="fas fa-sync"></i> Refresh
                </a>
            </div>
        <?php else: ?>
            <div class="schedule-grid">
                <?php 
                $daysOfWeek = range(0, 6);
                foreach ($daysOfWeek as $day):
                    $daySchedule = array_filter($schedule, function($item) use ($day) {
                        return $item['day_of_week'] == $day;
                    });
                    $isToday = $day == $today;
                ?>
                    <div class="schedule-day-card <?php echo $isToday ? 'today' : ''; ?>">
                        <div class="day-header">
                            <span class="day-name"><?php echo getDayName($day); ?></span>
                            <?php if ($isToday): ?>
                                <span class="day-badge today-badge"><i class="fas fa-clock"></i> Today</span>
                            <?php elseif (empty($daySchedule)): ?>
                                <span class="day-badge no-collection">No Collection</span>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($daySchedule)): ?>
                            <div class="no-schedule">
                                <i class="fas fa-calendar-times"></i>
                                <span>No collection scheduled</span>
                            </div>
                        <?php else: ?>
                            <?php foreach ($daySchedule as $item): ?>
                                <div class="schedule-item">
                                    <div class="item-icon" style="background: <?php echo getWasteTypeColor($item['waste_type']); ?>;">
                                        <i class="fas <?php echo getWasteTypeIcon($item['waste_type']); ?>"></i>
                                    </div>
                                    <div class="item-info">
                                        <div class="item-title"><?php echo getWasteTypeLabel($item['waste_type']); ?></div>
                                        <div class="item-time">
                                            <i class="far fa-clock"></i>
                                            <?php echo date('h:i A', strtotime($item['collection_time'])); ?>
                                            <?php if ($item['route_notes']): ?>
                                                &middot; <?php echo htmlspecialchars($item['route_notes']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <span class="item-type <?php echo $item['waste_type']; ?>">
                                        <?php echo ucfirst($item['waste_type']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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

        // Auto-refresh every 60 seconds
        setInterval(function() {
            location.reload();
        }, 60000);

        console.log('📅 Schedule page loaded');
        console.log('📍 Area:', '<?php echo htmlspecialchars($area['area_name'] ?? 'Not set'); ?>');
        console.log('📊 Schedule entries:', <?php echo count($schedule); ?>);
    </script>
</body>
</html>