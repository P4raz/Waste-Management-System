<?php
// =============================================
// NOTIFICATIONS API ENDPOINTS
// =============================================

require_once __DIR__ . '/../includes/config.php';

handleCORS();
auth()->requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$notificationId = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        if ($notificationId) {
            getNotification($notificationId);
        } else {
            getUserNotifications();
        }
        break;
        
    case 'POST':
        if (auth()->isAdmin()) {
            createNotification();
        } else {
            errorResponse('Permission denied', 403);
        }
        break;
        
    case 'PUT':
        if (auth()->isAdmin() && $notificationId) {
            updateNotification($notificationId);
        } else {
            errorResponse('Permission denied', 403);
        }
        break;
        
    case 'DELETE':
        if (auth()->isAdmin() && $notificationId) {
            deleteNotification($notificationId);
        } else {
            errorResponse('Permission denied', 403);
        }
        break;
        
    default:
        errorResponse('Method not allowed', 405);
}

// =============================================
// HANDLER FUNCTIONS
// =============================================

function getUserNotifications() {
    $user = auth()->getCurrentUser();
    $limit = $_GET['limit'] ?? 20;
    $offset = $_GET['offset'] ?? 0;
    
    $db = db();
    
    // Get notifications for user's area
    $sql = "SELECT DISTINCT n.*, 
                   CASE WHEN nd.read_at IS NOT NULL THEN 1 ELSE 0 END as is_read
            FROM notifications n
            LEFT JOIN notification_delivery nd ON n.notification_id = nd.notification_id 
                AND nd.user_id = :user_id
            WHERE n.is_active = 1 
            AND n.status = 'sent'
            AND (n.target_area_id IS NULL OR n.target_area_id = :area_id)
            ORDER BY n.priority DESC, n.sent_at DESC
            LIMIT :limit OFFSET :offset";
    
    $notifications = $db->fetchAll($sql, [
        'user_id' => $user['user_id'],
        'area_id' => $user['area_id'],
        'limit' => $limit,
        'offset' => $offset
    ]);
    
    // Get unread count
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
    
    successResponse([
        'notifications' => $notifications,
        'unread_count' => $unreadCount['count'],
        'pagination' => [
            'limit' => $limit,
            'offset' => $offset,
            'total' => count($notifications)
        ]
    ]);
}

function getNotification($notificationId) {
    $db = db();
    $notification = $db->fetch(
        "SELECT * FROM notifications WHERE notification_id = ?",
        [$notificationId]
    );
    
    if (!$notification) {
        errorResponse('Notification not found', 404);
        return;
    }
    
    // Mark as read
    $user = auth()->getCurrentUser();
    $notificationService = new NotificationService();
    $notificationService->markAsRead($notificationId, $user['user_id']);
    
    successResponse($notification);
}

function createNotification() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['title']) || !isset($input['message'])) {
        errorResponse('Title and message are required', 422);
        return;
    }
    
    $user = auth()->getCurrentUser();
    $notificationService = new NotificationService();
    
    $notificationData = [
        'title' => sanitizeInput($input['title']),
        'message' => sanitizeInput($input['message']),
        'type' => $input['type'] ?? 'general',
        'priority' => $input['priority'] ?? 'medium',
        'target_area_id' => $input['target_area_id'] ?? null,
        'target_roles' => $input['target_roles'] ?? null,
        'scheduled_for' => $input['scheduled_for'] ?? null,
        'expires_at' => $input['expires_at'] ?? null,
        'created_by' => $user['user_id'],
        'status' => $input['scheduled_for'] ? 'scheduled' : 'draft'
    ];
    
    $notification = new Notification();
    $notificationId = $notification->create($notificationData);
    
    if (!$notificationId) {
        errorResponse('Failed to create notification', 500);
        return;
    }
    
    // If not scheduled, send immediately
    if (!$input['scheduled_for']) {
        $notification->send();
    }
    
    successResponse(
        ['notification_id' => $notificationId],
        'Notification created successfully'
    );
}

function updateNotification($notificationId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $notification = new Notification($notificationId);
    if (!$notification->toArray()) {
        errorResponse('Notification not found', 404);
        return;
    }
    
    // Don't allow updating sent notifications
    if ($notification->status === 'sent') {
        errorResponse('Cannot update sent notification', 400);
        return;
    }
    
    $result = $notification->update($input);
    
    if ($result) {
        successResponse(['notification_id' => $notificationId], 'Notification updated');
    } else {
        errorResponse('Failed to update notification', 500);
    }
}

function deleteNotification($notificationId) {
    $notification = new Notification($notificationId);
    if (!$notification->toArray()) {
        errorResponse('Notification not found', 404);
        return;
    }
    
    if ($notification->status === 'sent') {
        // Soft delete - just deactivate
        $notification->update(['is_active' => 0]);
        successResponse(null, 'Notification deactivated');
    } else {
        $result = $notification->delete();
        if ($result) {
            successResponse(null, 'Notification deleted');
        } else {
            errorResponse('Failed to delete notification', 500);
        }
    }
}