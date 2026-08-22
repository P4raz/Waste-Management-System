<?php
// =============================================
// REPORT PAGE - Report Issues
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

// Get user's previous reports
$userReports = $db->fetchAll(
    "SELECT * FROM user_reports 
     WHERE user_id = ? 
     ORDER BY created_at DESC 
     LIMIT 10",
    [$user['user_id']]
);

function getReportStatusBadge($status) {
    $badges = [
        'pending' => '<span class="status-badge pending"><i class="fas fa-clock"></i> Pending</span>',
        'in_progress' => '<span class="status-badge in-progress"><i class="fas fa-spinner"></i> In Progress</span>',
        'resolved' => '<span class="status-badge resolved"><i class="fas fa-check-circle"></i> Resolved</span>',
        'rejected' => '<span class="status-badge rejected"><i class="fas fa-times-circle"></i> Rejected</span>'
    ];
    return $badges[$status] ?? '<span class="status-badge pending">' . ucfirst($status) . '</span>';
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
    return $icons[$type] ?? 'fa-flag';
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
    return $labels[$type] ?? ucfirst(str_replace('_', ' ', $type));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Issue - WasteAlert Lusaka</title>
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

        .report-grid {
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

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i { color: #2e7d32; }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 14px;
            color: #1a1a1a;
        }

        .form-group label .required { color: #d32f2f; }

        .form-group select,
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: #f8faf8;
        }

        .form-group select:focus,
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2e7d32;
            background: white;
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.08);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-group .helper-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: #2e7d32;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3);
        }

        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-submit .spinner { display: none; animation: spin 1s linear infinite; }
        .btn-submit.loading .spinner { display: inline-block; }
        .btn-submit.loading .btn-text { display: none; }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 16px;
            display: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert.show { display: flex; }
        .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; }
        .alert-info { background: #e3f2fd; color: #0d47a1; border: 1px solid #90caf9; }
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

        .report-item {
            padding: 14px 16px;
            border-radius: 10px;
            background: #f8faf8;
            margin-bottom: 10px;
            border-left: 4px solid #e8e8e8;
        }

        .report-item:last-child { margin-bottom: 0; }

        .report-item .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            flex-wrap: wrap;
        }

        .report-item .report-title {
            font-weight: 600;
            color: #1a1a1a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .report-item .report-title i { color: #2e7d32; }

        .report-item .report-message {
            font-size: 14px;
            color: #4a4a4a;
            margin: 4px 0 8px;
        }

        .report-item .report-meta {
            font-size: 12px;
            color: #6c757d;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .status-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 3px 12px;
            border-radius: 50px;
        }

        .status-badge.pending { background: #fff3e0; color: #f57c00; }
        .status-badge.in-progress { background: #e3f2fd; color: #1976d2; }
        .status-badge.resolved { background: #e8f5e9; color: #2e7d32; }
        .status-badge.rejected { background: #ffebee; color: #d32f2f; }

        .empty-reports {
            text-align: center;
            padding: 30px 20px;
            color: #6c757d;
        }

        .empty-reports i {
            font-size: 48px;
            color: #e0e0e0;
            display: block;
            margin-bottom: 12px;
        }

        @media (max-width: 1024px) {
            .report-grid { grid-template-columns: 1fr; }
        }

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
                        <a href="#"><i class="fas fa-question-circle"></i> Help</a>
                        <hr>
                        <a href="/api/auth.php?action=logout" class="logout-link" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="page-container">
        <div class="page-header">
            <div class="page-header-left">
                <h1><i class="fas fa-flag"></i> Report an Issue</h1>
                <div class="subtitle">Help us keep Lusaka clean by reporting waste management issues</div>
            </div>
        </div>

        <div class="report-grid">
            <div>
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-pen"></i> Submit a Report
                    </div>

                    <div id="alertMessage" class="alert"></div>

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
                            <input type="text" id="location" name="location" placeholder="Specific location (e.g., street name, landmark)">
                            <div class="helper-text">
                                <i class="fas fa-map-pin"></i> 
                                <span id="locationStatus">Click to use your current location</span>
                                <button type="button" id="getLocationBtn" class="btn-location">Get Location</button>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit" id="submitBtn">
                            <span class="spinner"><i class="fas fa-spinner"></i></span>
                            <span class="btn-text"><i class="fas fa-paper-plane"></i> Submit Report</span>
                        </button>
                    </form>
                </div>
            </div>

            <div>
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-history"></i> Your Reports
                    </div>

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
                                    <span><i class="far fa-clock"></i> <?php echo formatDate($report['created_at'], 'M d, Y h:i A'); ?></span>
                                    <?php if ($report['resolved_at']): ?>
                                        <span><i class="fas fa-check"></i> Resolved <?php echo formatDate($report['resolved_at'], 'M d, Y'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('reportForm');
            const submitBtn = document.getElementById('submitBtn');
            const alertMessage = document.getElementById('alertMessage');

            function showAlert(message, type = 'info') {
                alertMessage.className = `alert alert-${type} show`;
                alertMessage.innerHTML = `
                    <span class="alert-icon"><i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i></span>
                    <span>${message}</span>
                    <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                `;
                if (type === 'success') {
                    setTimeout(() => { alertMessage.classList.remove('show'); }, 5000);
                }
            }

            // Get location
            document.getElementById('getLocationBtn')?.addEventListener('click', function() {
                const statusEl = document.getElementById('locationStatus');
                const locationInput = document.getElementById('location');
                
                if (!navigator.geolocation) {
                    statusEl.textContent = 'Geolocation is not supported by your browser';
                    return;
                }

                statusEl.textContent = 'Getting location...';
                statusEl.style.color = '#f57c00';

                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        locationInput.value = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
                        statusEl.textContent = 'Location captured successfully!';
                        statusEl.style.color = '#2e7d32';
                    },
                    function(error) {
                        statusEl.textContent = 'Unable to get location: ' + error.message;
                        statusEl.style.color = '#d32f2f';
                    }
                );
            });

            // Form submission
            form.addEventListener('submit', async function(e) {
                e.preventDefault();

                const formData = new FormData(form);
                const data = {};
                formData.forEach((value, key) => {
                    data[key] = value;
                });

                // Validate
                if (!data.report_type || !data.title || !data.description) {
                    showAlert('Please fill in all required fields.', 'error');
                    return;
                }

                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
                alertMessage.classList.remove('show');

                try {
                    const response = await fetch('/api/reports.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(data)
                    });

                    const result = await response.json();

                    if (result.status === 'success') {
                        showAlert('Report submitted successfully! We will review it shortly.', 'success');
                        form.reset();
                        setTimeout(() => location.reload(), 2000);
                    } else {
                        showAlert(result.message || 'Failed to submit report. Please try again.', 'error');
                    }
                } catch (error) {
                    showAlert('An error occurred. Please try again.', 'error');
                } finally {
                    submitBtn.classList.remove('loading');
                    submitBtn.disabled = false;
                }
            });
        });

        document.getElementById('logoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '/api/auth.php?action=logout';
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

        console.log('📝 Report page loaded');
    </script>
</body>
</html>