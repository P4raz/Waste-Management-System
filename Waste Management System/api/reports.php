<?php
// =============================================
// REPORTS API - COMPLETE REWRITE
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 0);

$basePath = realpath(__DIR__ . '/../');
require_once $basePath . '/includes/config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !$_SESSION['user_id']) {
    $response = [
        'status' => 'error',
        'message' => 'Please login first',
        'timestamp' => date('Y-m-d H:i:s')
    ];
    http_response_code(401);
    echo json_encode($response);
    exit;
}

$db = db();
$userId = $_SESSION['user_id'];

// Get user info
$user = $db->fetch("SELECT * FROM users WHERE user_id = ?", [$userId]);
if (!$user) {
    $response = [
        'status' => 'error',
        'message' => 'User not found',
        'timestamp' => date('Y-m-d H:i:s')
    ];
    http_response_code(404);
    echo json_encode($response);
    exit;
}

// Handle POST request (Create Report)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $response = [
            'status' => 'error',
            'message' => 'Invalid request data',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(400);
        echo json_encode($response);
        exit;
    }
    
    $reportType = isset($input['report_type']) ? trim($input['report_type']) : '';
    $title = isset($input['title']) ? trim($input['title']) : '';
    $description = isset($input['description']) ? trim($input['description']) : '';
    
    if (empty($reportType)) {
        $response = [
            'status' => 'error',
            'message' => 'Report type is required',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(422);
        echo json_encode($response);
        exit;
    }
    
    if (empty($title)) {
        $response = [
            'status' => 'error',
            'message' => 'Title is required',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(422);
        echo json_encode($response);
        exit;
    }
    
    if (empty($description)) {
        $response = [
            'status' => 'error',
            'message' => 'Description is required',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(422);
        echo json_encode($response);
        exit;
    }
    
    $validTypes = ['missed_collection', 'illegal_dumping', 'overflowing_bins', 'service_complaint', 'suggestion', 'other'];
    if (!in_array($reportType, $validTypes)) {
        $response = [
            'status' => 'error',
            'message' => 'Invalid report type',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(422);
        echo json_encode($response);
        exit;
    }
    
    $reportData = [
        'user_id' => $userId,
        'area_id' => isset($user['area_id']) ? $user['area_id'] : null,
        'report_type' => $reportType,
        'title' => $title,
        'description' => $description,
        'status' => 'pending',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    if (!empty($input['location'])) {
        $location = $input['location'];
        if (preg_match('/Lat:\s*([\d.-]+),\s*Lng:\s*([\d.-]+)/', $location, $matches)) {
            $reportData['latitude'] = (float)$matches[1];
            $reportData['longitude'] = (float)$matches[2];
        }
    }
    
    try {
        // Check if table exists
        $tableCheck = $db->fetch("SHOW TABLES LIKE 'user_reports'");
        if (!$tableCheck) {
            $db->query("
                CREATE TABLE IF NOT EXISTS user_reports (
                    report_id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    area_id INT,
                    report_type ENUM('missed_collection', 'illegal_dumping', 'overflowing_bins', 'service_complaint', 'suggestion', 'other') NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    description TEXT NOT NULL,
                    latitude DECIMAL(10, 8) NULL,
                    longitude DECIMAL(11, 8) NULL,
                    photo_path VARCHAR(500) NULL,
                    status ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
                    admin_notes TEXT NULL,
                    resolved_by INT NULL,
                    resolved_at TIMESTAMP NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                    FOREIGN KEY (area_id) REFERENCES areas(area_id) ON DELETE SET NULL,
                    FOREIGN KEY (resolved_by) REFERENCES users(user_id) ON DELETE SET NULL,
                    INDEX idx_status (status),
                    INDEX idx_user (user_id),
                    INDEX idx_area (area_id),
                    INDEX idx_type (report_type)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
        
        $reportId = $db->insert('user_reports', $reportData);
        
        if ($reportId) {
            $response = [
                'status' => 'success',
                'message' => 'Report submitted successfully! We will review it shortly.',
                'data' => ['report_id' => $reportId],
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(200);
            echo json_encode($response);
            exit;
        } else {
            $response = [
                'status' => 'error',
                'message' => 'Failed to submit report. Please try again.',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(500);
            echo json_encode($response);
            exit;
        }
    } catch (Exception $e) {
        $response = [
            'status' => 'error',
            'message' => 'Database error: ' . $e->getMessage(),
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(500);
        echo json_encode($response);
        exit;
    }
}

// Handle GET request (Fetch Reports)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $reportId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($reportId) {
        $report = $db->fetch(
            "SELECT r.*, u.full_name as user_name, u.email as user_email,
                    a.area_name, res.full_name as resolver_name
             FROM user_reports r
             JOIN users u ON r.user_id = u.user_id
             LEFT JOIN areas a ON r.area_id = a.area_id
             LEFT JOIN users res ON r.resolved_by = res.user_id
             WHERE r.report_id = ?",
            [$reportId]
        );
        
        if ($report) {
            $response = [
                'status' => 'success',
                'data' => $report,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(200);
            echo json_encode($response);
            exit;
        } else {
            $response = [
                'status' => 'error',
                'message' => 'Report not found',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(404);
            echo json_encode($response);
            exit;
        }
    } else {
        $reports = $db->fetchAll(
            "SELECT * FROM user_reports 
             WHERE user_id = ? 
             ORDER BY created_at DESC",
            [$userId]
        );
        
        $response = [
            'status' => 'success',
            'data' => $reports,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(200);
        echo json_encode($response);
        exit;
    }
}

// Handle unsupported methods
$response = [
    'status' => 'error',
    'message' => 'Method not allowed',
    'timestamp' => date('Y-m-d H:i:s')
];
http_response_code(405);
echo json_encode($response);
exit;
?>