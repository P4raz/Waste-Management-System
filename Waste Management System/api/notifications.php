<?php
// =============================================
// NOTIFICATIONS API - COMPLETE REWRITE
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

$basePath = realpath(__DIR__ . '/../');
require_once $basePath . '/includes/config.php';

// Handle CORS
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

// Handle GET request (Fetch notifications)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $notificationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($notificationId) {
        // Get single notification with delivery status
        $notification = $db->fetch(
            "SELECT n.*, 
                    nd.read_at,
                    nd.status as delivery_status,
                    CASE WHEN nd.read_at IS NOT NULL THEN 1 ELSE 0 END as is_read
             FROM notifications n
             LEFT JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
                 AND nd.user_id = ?
                 AND nd.delivery_method = 'in_app'
             WHERE n.notification_id = ? AND n.is_active = 1",
            [$userId, $notificationId]
        );
        
        if ($notification) {
            $response = [
                'status' => 'success',
                'data' => $notification,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(200);
            echo json_encode($response);
            exit;
        } else {
            $response = [
                'status' => 'error',
                'message' => 'Notification not found',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(404);
            echo json_encode($response);
            exit;
        }
    } else {
        // Get all notifications for user
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        
        $notifications = $db->fetchAll(
            "SELECT n.*, 
                    nd.read_at,
                    nd.status as delivery_status,
                    CASE WHEN nd.read_at IS NOT NULL THEN 1 ELSE 0 END as is_read
             FROM notifications n
             LEFT JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
                 AND nd.user_id = ?
                 AND nd.delivery_method = 'in_app'
             WHERE n.is_active = 1 
             AND n.status = 'sent'
             AND (n.target_area_id IS NULL OR n.target_area_id = ?)
             ORDER BY n.priority DESC, n.sent_at DESC
             LIMIT ? OFFSET ?",
            [$userId, $user['area_id'], $limit, $offset]
        );
        
        // Get unread count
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
            [$userId, $user['area_id']]
        );
        
        $response = [
            'status' => 'success',
            'data' => [
                'notifications' => $notifications,
                'unread_count' => $unreadResult ? $unreadResult['count'] : 0,
                'total' => count($notifications)
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(200);
        echo json_encode($response);
        exit;
    }
}

// Handle POST request (Mark as read)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = isset($input['action']) ? $input['action'] : '';
    
    if ($action === 'mark_read') {
        $notificationId = isset($input['notification_id']) ? (int)$input['notification_id'] : 0;
        
        if (!$notificationId) {
            $response = [
                'status' => 'error',
                'message' => 'Notification ID is required',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(422);
            echo json_encode($response);
            exit;
        }
        
        // Check if delivery record exists
        $delivery = $db->fetch(
            "SELECT delivery_id FROM notification_delivery 
             WHERE notification_id = ? AND user_id = ? AND delivery_method = 'in_app'",
            [$notificationId, $userId]
        );
        
        if ($delivery) {
            // Update existing record
            $result = $db->update(
                'notification_delivery',
                ['read_at' => date('Y-m-d H:i:s'), 'status' => 'read'],
                'delivery_id = :id',
                ['id' => $delivery['delivery_id']]
            );
        } else {
            // Create new record
            $result = $db->insert('notification_delivery', [
                'notification_id' => $notificationId,
                'user_id' => $userId,
                'delivery_method' => 'in_app',
                'read_at' => date('Y-m-d H:i:s'),
                'status' => 'read',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        if ($result) {
            $response = [
                'status' => 'success',
                'message' => 'Notification marked as read',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(200);
            echo json_encode($response);
            exit;
        } else {
            $response = [
                'status' => 'error',
                'message' => 'Failed to mark as read',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            http_response_code(500);
            echo json_encode($response);
            exit;
        }
    }
    
    if ($action === 'mark_all_read') {
        // Get all unread notifications for user
        $notifications = $db->fetchAll(
            "SELECT n.notification_id 
             FROM notifications n
             LEFT JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
                 AND nd.user_id = ?
                 AND nd.delivery_method = 'in_app'
             WHERE n.is_active = 1 
             AND n.status = 'sent'
             AND (n.target_area_id IS NULL OR n.target_area_id = ?)
             AND nd.read_at IS NULL",
            [$userId, $user['area_id']]
        );
        
        $count = 0;
        foreach ($notifications as $notif) {
            // Check if delivery exists
            $delivery = $db->fetch(
                "SELECT delivery_id FROM notification_delivery 
                 WHERE notification_id = ? AND user_id = ? AND delivery_method = 'in_app'",
                [$notif['notification_id'], $userId]
            );
            
            if ($delivery) {
                $result = $db->update(
                    'notification_delivery',
                    ['read_at' => date('Y-m-d H:i:s'), 'status' => 'read'],
                    'delivery_id = :id',
                    ['id' => $delivery['delivery_id']]
                );
            } else {
                $result = $db->insert('notification_delivery', [
                    'notification_id' => $notif['notification_id'],
                    'user_id' => $userId,
                    'delivery_method' => 'in_app',
                    'read_at' => date('Y-m-d H:i:s'),
                    'status' => 'read',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
            
            if ($result) $count++;
        }
        
        $response = [
            'status' => 'success',
            'message' => 'All notifications marked as read',
            'data' => ['count' => $count],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(200);
        echo json_encode($response);
        exit;
    }
    
    $response = [
        'status' => 'error',
        'message' => 'Invalid action',
        'timestamp' => date('Y-m-d H:i:s')
    ];
    http_response_code(400);
    echo json_encode($response);
    exit;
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