<?php
// =============================================
// RECYCLING TIPS PAGE
// =============================================

require_once __DIR__ . '/../includes/config.php';
auth()->requireAuth();

$user = auth()->getCurrentUser();
$db = db();

// Get user's area for personalization
$area = $db->fetch(
    "SELECT area_name FROM areas WHERE area_id = ?",
    [$user['area_id']]
);

// Define recycling tips
$tips = [
    [
        'id' => 1,
        'category' => 'waste_separation',
        'icon' => 'fa-trash-alt',
        'title' => 'Separate Your Waste',
        'description' => 'Always separate your waste into different categories: general waste, recyclables, organic waste, and hazardous materials. This makes recycling easier and more effective.',
        'steps' => [
            'Use different bins for different types of waste',
            'Label your bins clearly',
            'Rinse recyclables before disposing',
            'Remove lids and caps from bottles'
        ],
        'image' => '♻️',
        'benefits' => [
            'Reduces landfill waste',
            'Makes recycling more efficient',
            'Protects the environment'
        ]
    ],
    [
        'id' => 2,
        'category' => 'plastic_reduction',
        'icon' => 'fa-recycle',
        'title' => 'Reduce Plastic Usage',
        'description' => 'Plastic waste is one of the biggest environmental challenges. By reducing your plastic consumption, you can make a significant impact on the environment.',
        'steps' => [
            'Carry reusable shopping bags',
            'Use a reusable water bottle',
            'Avoid single-use plastics',
            'Choose products with minimal packaging'
        ],
        'image' => '🛍️',
        'benefits' => [
            'Less plastic in oceans and landfills',
            'Saves marine life',
            'Reduces your carbon footprint'
        ]
    ],
    [
        'id' => 3,
        'category' => 'composting',
        'icon' => 'fa-leaf',
        'title' => 'Start Composting',
        'description' => 'Composting turns your organic waste into nutrient-rich soil for your garden. It\'s one of the best ways to reduce waste and create something useful.',
        'steps' => [
            'Collect food scraps and yard waste',
            'Create a compost bin or pile',
            'Add water and turn regularly',
            'Wait 2-3 months for finished compost'
        ],
        'image' => '🌱',
        'benefits' => [
            'Reduces organic waste in landfills',
            'Creates free fertilizer for your garden',
            'Improves soil quality'
        ]
    ],
    [
        'id' => 4,
        'category' => 'e_waste',
        'icon' => 'fa-laptop',
        'title' => 'Proper E-Waste Disposal',
        'description' => 'Electronic waste contains hazardous materials that can harm the environment if not disposed of properly. Always recycle your electronics through proper channels.',
        'steps' => [
            'Find certified e-waste recyclers',
            'Remove personal data before disposal',
            'Donate working electronics',
            'Check for manufacturer take-back programs'
        ],
        'image' => '💻',
        'benefits' => [
            'Prevents toxic materials from entering the environment',
            'Recovers valuable materials',
            'Reduces mining for new materials'
        ]
    ],
    [
        'id' => 5,
        'category' => 'glass',
        'icon' => 'fa-wine-bottle',
        'title' => 'Glass Recycling',
        'description' => 'Glass is 100% recyclable and can be recycled endlessly without losing quality. Recycling glass saves energy and reduces the need for raw materials.',
        'steps' => [
            'Separate glass by color (clear, brown, green)',
            'Remove lids and labels',
            'Rinse before recycling',
            'Take to designated recycling centers'
        ],
        'image' => '🍶',
        'benefits' => [
            'Saves energy in glass production',
            'Reduces landfill waste',
            'Conserves natural resources'
        ]
    ],
    [
        'id' => 6,
        'category' => 'paper',
        'icon' => 'fa-file-alt',
        'title' => 'Paper Recycling',
        'description' => 'Paper recycling saves trees, water, and energy. By recycling paper, you can help preserve forests and reduce the impact of paper production on the environment.',
        'steps' => [
            'Separate paper types (newspaper, cardboard, office paper)',
            'Remove plastic windows from envelopes',
            'Flatten cardboard boxes',
            'Keep paper clean and dry'
        ],
        'image' => '📄',
        'benefits' => [
            'Saves trees and forests',
            'Uses less energy than virgin paper production',
            'Reduces water pollution'
        ]
    ],
    [
        'id' => 7,
        'category' => 'clothing',
        'icon' => 'fa-tshirt',
        'title' => 'Clothing and Textile Recycling',
        'description' => 'The fashion industry produces significant waste. By recycling and donating clothing, you can help reduce textile waste and support sustainable fashion.',
        'steps' => [
            'Donate gently used clothing to charities',
            'Repair instead of replace when possible',
            'Buy second-hand when you can',
            'Look for textile recycling programs'
        ],
        'image' => '👕',
        'benefits' => [
            'Reduces textile waste in landfills',
            'Supports circular economy',
            'Saves resources used in clothing production'
        ]
    ],
    [
        'id' => 8,
        'category' => 'community',
        'icon' => 'fa-users',
        'title' => 'Community Recycling Initiatives',
        'description' => 'Join or start community recycling programs in your area. Working together, we can make a bigger impact on waste reduction and environmental protection.',
        'steps' => [
            'Join local clean-up events',
            'Organize community recycling drives',
            'Educate neighbours about recycling',
            'Support local recycling businesses'
        ],
        'image' => '🤝',
        'benefits' => [
            'Strengthens community bonds',
            'Creates local jobs in recycling',
            'Makes cities cleaner and greener'
        ]
    ]
];

// Get categories for filter
$categories = array_unique(array_column($tips, 'category'));

// Get current filter
$filter = isset($_GET['category']) ? $_GET['category'] : '';

// Filter tips if category selected
$filteredTips = $tips;
if ($filter && $filter !== 'all') {
    $filteredTips = array_filter($tips, function($tip) use ($filter) {
        return $tip['category'] === $filter;
    });
}

function getCategoryLabel($category) {
    $labels = [
        'waste_separation' => 'Waste Separation',
        'plastic_reduction' => 'Plastic Reduction',
        'composting' => 'Composting',
        'e_waste' => 'E-Waste',
        'glass' => 'Glass Recycling',
        'paper' => 'Paper Recycling',
        'clothing' => 'Textile Recycling',
        'community' => 'Community Initiatives'
    ];
    return $labels[$category] ?? ucfirst(str_replace('_', ' ', $category));
}

function getCategoryIcon($category) {
    $icons = [
        'waste_separation' => 'fa-trash-alt',
        'plastic_reduction' => 'fa-recycle',
        'composting' => 'fa-leaf',
        'e_waste' => 'fa-laptop',
        'glass' => 'fa-wine-bottle',
        'paper' => 'fa-file-alt',
        'clothing' => 'fa-tshirt',
        'community' => 'fa-users'
    ];
    return $icons[$category] ?? 'fa-star';
}

function getCategoryColor($category) {
    $colors = [
        'waste_separation' => '#2e7d32',
        'plastic_reduction' => '#1976d2',
        'composting' => '#f57c00',
        'e_waste' => '#7b1fa2',
        'glass' => '#00838f',
        'paper' => '#c62828',
        'clothing' => '#4caf50',
        'community' => '#6c757d'
    ];
    return $colors[$category] ?? '#2e7d32';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recycling Tips - WasteAlert Lusaka</title>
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

        /* =============================================
           NAVIGATION - Consistent across all pages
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

        /* =============================================
           PAGE CONTAINER
           ============================================= */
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

        /* =============================================
           FILTER BAR
           ============================================= */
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

        .filter-bar .filter-label {
            font-size: 13px;
            font-weight: 600;
            color: #6c757d;
            margin-right: 4px;
        }

        .filter-bar .filter-btn {
            padding: 8px 18px;
            border-radius: 50px;
            border: 2px solid #e8e8e8;
            background: white;
            font-size: 13px;
            font-weight: 500;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #4a4a4a;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .filter-bar .filter-btn:hover {
            border-color: #2e7d32;
            background: #f8faf8;
        }

        .filter-bar .filter-btn.active {
            background: #2e7d32;
            color: white;
            border-color: #2e7d32;
        }

        .filter-bar .filter-btn i { font-size: 12px; }

        /* =============================================
           TIPS GRID
           ============================================= */
        .tips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 24px;
        }

        .tip-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
        }

        .tip-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }

        .tip-card .tip-header {
            padding: 20px 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            border-bottom: 1px solid #f0f0f0;
        }

        .tip-card .tip-header .tip-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
            flex-shrink: 0;
        }

        .tip-card .tip-header .tip-title-group {
            flex: 1;
        }

        .tip-card .tip-header .tip-title-group h3 {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
        }

        .tip-card .tip-header .tip-title-group .tip-category {
            font-size: 12px;
            color: #6c757d;
            font-weight: 500;
        }

        .tip-card .tip-header .tip-emojis {
            font-size: 32px;
            flex-shrink: 0;
        }

        .tip-card .tip-body {
            padding: 20px 24px 24px;
        }

        .tip-card .tip-body .tip-description {
            font-size: 15px;
            color: #4a4a4a;
            line-height: 1.6;
            margin-bottom: 16px;
        }

        .tip-card .tip-body .tip-section {
            margin-bottom: 14px;
        }

        .tip-card .tip-body .tip-section:last-child {
            margin-bottom: 0;
        }

        .tip-card .tip-body .tip-section-title {
            font-size: 13px;
            font-weight: 700;
            color: #2e7d32;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .tip-card .tip-body .tip-section-title i {
            font-size: 14px;
        }

        .tip-card .tip-body .tip-list {
            list-style: none;
            padding: 0;
        }

        .tip-card .tip-body .tip-list li {
            padding: 4px 0 4px 24px;
            position: relative;
            font-size: 14px;
            color: #4a4a4a;
            line-height: 1.5;
        }

        .tip-card .tip-body .tip-list li::before {
            content: '•';
            position: absolute;
            left: 4px;
            color: #2e7d32;
            font-weight: 700;
        }

        .tip-card .tip-body .tip-benefits {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 4px;
        }

        .tip-card .tip-body .tip-benefit {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
            background: #e8f5e9;
            color: #2e7d32;
        }

        /* =============================================
           EMPTY STATE
           ============================================= */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 16px;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .empty-state i {
            font-size: 64px;
            color: #e0e0e0;
            margin-bottom: 16px;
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

        /* =============================================
           QUOTE SECTION
           ============================================= */
        .quote-section {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            border-radius: 16px;
            padding: 40px 48px;
            color: white;
            margin-top: 32px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .quote-section::before {
            content: '"';
            position: absolute;
            top: -20px;
            left: 20px;
            font-size: 120px;
            opacity: 0.1;
            font-family: Georgia, serif;
        }

        .quote-section::after {
            content: '"';
            position: absolute;
            bottom: -60px;
            right: 20px;
            font-size: 120px;
            opacity: 0.1;
            font-family: Georgia, serif;
        }

        .quote-section blockquote {
            font-size: 24px;
            font-weight: 600;
            line-height: 1.6;
            position: relative;
            z-index: 1;
        }

        .quote-section .quote-author {
            font-size: 16px;
            font-weight: 400;
            opacity: 0.8;
            margin-top: 8px;
        }

        /* =============================================
           RESPONSIVE
           ============================================= */
        @media (max-width: 1024px) {
            .tips-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            body { padding-top: 70px; }
            .navbar-menu a { padding: 6px 12px; font-size: 13px; }
            .navbar-menu a span { display: none; }
            .navbar-brand .brand-text { font-size: 18px; }
            
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header-left h1 { font-size: 24px; }
            
            .filter-bar {
                padding: 16px;
                gap: 8px;
            }
            
            .filter-bar .filter-btn {
                padding: 6px 14px;
                font-size: 12px;
            }
            
            .tips-grid {
                grid-template-columns: 1fr;
            }
            
            .tip-card .tip-header {
                flex-wrap: wrap;
            }
            
            .quote-section {
                padding: 30px 24px;
            }
            
            .quote-section blockquote {
                font-size: 20px;
            }
            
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
            
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
                padding: 14px;
            }
            
            .filter-bar .filter-btn {
                text-align: center;
                justify-content: center;
            }
            
            .tip-card .tip-header .tip-emojis { font-size: 28px; }
            .tip-card .tip-body .tip-description { font-size: 14px; }
            
            .quote-section blockquote { font-size: 18px; }
            
            .dropdown-menu { right: -30px; min-width: 180px; }
        }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f0f0f0; border-radius: 4px; }
        ::-webkit-scrollbar-thumb { background: #c8e6c9; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #a5d6a7; }
    </style>
</head>
<body>

    <!-- =============================================
    NAVIGATION
    ============================================= -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="dashboard.php" class="navbar-brand">
                <div class="brand-icon"><i class="fas fa-trash-alt"></i></div>
                <span class="brand-text">Waste<span>Alert</span></span>
            </a>
            <div class="navbar-menu">
                <a href="dashboard.php"><i class="fas fa-home"></i><span>Dashboard</span></a>
                <a href="notifications.php"><i class="fas fa-bell"></i><span>Alerts</span></a>
                <a href="schedule.php"><i class="fas fa-calendar-alt"></i><span>Schedule</span></a>
                <a href="report.php"><i class="fas fa-flag"></i><span>Report</span></a>
                <a href="recycling-tips.php" class="active"><i class="fas fa-recycle"></i><span>Tips</span></a>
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
                        <a href="../api/logout.php" class="logout-link" id="logoutBtn">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- =============================================
    PAGE CONTENT
    ============================================= -->
    <div class="page-container">

        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <h1>
                    <i class="fas fa-recycle"></i>
                    Recycling Tips
                </h1>
                <div class="subtitle">
                    Learn how to reduce, reuse, and recycle in <?php echo htmlspecialchars($area['area_name'] ?? 'Lusaka'); ?>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <span class="filter-label"><i class="fas fa-filter"></i> Filter:</span>
            <a href="recycling-tips.php" class="filter-btn <?php echo !$filter || $filter === 'all' ? 'active' : ''; ?>">
                <i class="fas fa-th-list"></i> All Tips
            </a>
            <?php foreach ($categories as $category): ?>
                <a href="recycling-tips.php?category=<?php echo $category; ?>" 
                   class="filter-btn <?php echo $filter === $category ? 'active' : ''; ?>">
                    <i class="fas <?php echo getCategoryIcon($category); ?>"></i>
                    <?php echo getCategoryLabel($category); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Tips Grid -->
        <?php if (empty($filteredTips)): ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h3>No tips found for this category</h3>
                <p>Try selecting a different category or view all tips.</p>
                <a href="recycling-tips.php" style="display: inline-block; margin-top: 16px; padding: 10px 24px; background: #2e7d32; color: white; border-radius: 10px; text-decoration: none; font-weight: 600;">
                    <i class="fas fa-arrow-left"></i> View All Tips
                </a>
            </div>
        <?php else: ?>
            <div class="tips-grid">
                <?php foreach ($filteredTips as $tip): ?>
                    <div class="tip-card">
                        <div class="tip-header">
                            <div class="tip-icon" style="background: <?php echo getCategoryColor($tip['category']); ?>;">
                                <i class="fas <?php echo $tip['icon']; ?>"></i>
                            </div>
                            <div class="tip-title-group">
                                <h3><?php echo htmlspecialchars($tip['title']); ?></h3>
                                <span class="tip-category">
                                    <i class="fas <?php echo getCategoryIcon($tip['category']); ?>" style="font-size: 11px;"></i>
                                    <?php echo getCategoryLabel($tip['category']); ?>
                                </span>
                            </div>
                            <div class="tip-emojis"><?php echo $tip['image']; ?></div>
                        </div>
                        <div class="tip-body">
                            <div class="tip-description">
                                <?php echo htmlspecialchars($tip['description']); ?>
                            </div>

                            <?php if (!empty($tip['steps'])): ?>
                                <div class="tip-section">
                                    <div class="tip-section-title">
                                        <i class="fas fa-list"></i> Steps to Follow
                                    </div>
                                    <ul class="tip-list">
                                        <?php foreach ($tip['steps'] as $step): ?>
                                            <li><?php echo htmlspecialchars($step); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($tip['benefits'])): ?>
                                <div class="tip-section">
                                    <div class="tip-section-title">
                                        <i class="fas fa-star"></i> Benefits
                                    </div>
                                    <div class="tip-benefits">
                                        <?php foreach ($tip['benefits'] as $benefit): ?>
                                            <span class="tip-benefit">
                                                <i class="fas fa-check" style="font-size: 10px;"></i>
                                                <?php echo htmlspecialchars($benefit); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Quote Section -->
        <div class="quote-section">
            <blockquote>
                "The greatest threat to our planet is the belief that someone else will save it."
            </blockquote>
            <div class="quote-author">— Robert Swan</div>
        </div>

    </div>

    <!-- =============================================
    SCRIPTS
    ============================================= -->
    <script>
        // Logout handler
        document.getElementById('logoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../api/logout.php';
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

        console.log('♻️ Recycling Tips page loaded');
        console.log('📊 Total tips:', <?php echo count($filteredTips); ?>);
        console.log('🔍 Filter:', '<?php echo $filter ?: 'all'; ?>');
    </script>

</body>
</html>