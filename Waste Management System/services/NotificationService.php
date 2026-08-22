<?php
// =============================================
// NOTIFICATION SERVICE
// =============================================

class NotificationService {
    private $db;
    private $smsService;
    private $emailService;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->smsService = new SMSService();
        $this->emailService = new EmailService();
    }
    
    public function sendSMS($phone, $message) {
        return $this->smsService->send($phone, $message);
    }
    
    public function sendEmail($email, $subject, $message) {
        return $this->emailService->send($email, $subject, $message);
    }
    
    public function logDelivery($notificationId, $userId, $method) {
        // Check if already exists
        $existing = $this->db->fetch(
            "SELECT delivery_id FROM notification_delivery 
             WHERE notification_id = ? AND user_id = ? AND delivery_method = ?",
            [$notificationId, $userId, $method]
        );
        
        if ($existing) {
            return $this->db->update(
                'notification_delivery',
                ['updated_at' => date('Y-m-d H:i:s')],
                'delivery_id = :delivery_id',
                ['delivery_id' => $existing['delivery_id']]
            );
        }
        
        return $this->db->insert('notification_delivery', [
            'notification_id' => $notificationId,
            'user_id' => $userId,
            'delivery_method' => $method,
            'status' => 'pending'
        ]);
    }
    
    public function markAsSent($deliveryId) {
        return $this->db->update(
            'notification_delivery',
            ['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s')],
            'delivery_id = :delivery_id',
            ['delivery_id' => $deliveryId]
        );
    }
    
    public function markAsFailed($deliveryId, $error) {
        return $this->db->update(
            'notification_delivery',
            [
                'status' => 'failed',
                'error_message' => $error,
                'retry_count' => $this->db->fetch(
                    "SELECT retry_count FROM notification_delivery WHERE delivery_id = ?",
                    [$deliveryId]
                )['retry_count'] + 1
            ],
            'delivery_id = :delivery_id',
            ['delivery_id' => $deliveryId]
        );
    }
    
    public function markAsRead($notificationId, $userId) {
        return $this->db->update(
            'notification_delivery',
            ['status' => 'read', 'read_at' => date('Y-m-d H:i:s')],
            'notification_id = :notification_id AND user_id = :user_id',
            [
                'notification_id' => $notificationId,
                'user_id' => $userId
            ]
        );
    }
    
    public function processScheduledNotifications() {
        $notifications = $this->db->fetchAll(
            "SELECT * FROM notifications 
             WHERE status = 'scheduled' 
             AND scheduled_for <= NOW() 
             AND is_active = 1"
        );
        
        $results = [];
        foreach ($notifications as $notification) {
            $notificationObj = new Notification($notification['notification_id']);
            $result = $notificationObj->send();
            $results[] = [
                'notification_id' => $notification['notification_id'],
                'success' => $result
            ];
        }
        
        return $results;
    }
    
    public function getPendingDeliveries() {
        return $this->db->fetchAll(
            "SELECT nd.*, n.title, n.message, u.phone_number, u.email 
             FROM notification_delivery nd
             JOIN notifications n ON nd.notification_id = n.notification_id
             JOIN users u ON nd.user_id = u.user_id
             WHERE nd.status = 'pending' 
             AND nd.retry_count < 3
             ORDER BY nd.created_at ASC
             LIMIT 100"
        );
    }
    
    public function retryFailedDeliveries() {
        $pending = $this->getPendingDeliveries();
        $results = [];
        
        foreach ($pending as $delivery) {
            if ($delivery['delivery_method'] === 'sms') {
                $result = $this->sendSMS($delivery['phone_number'], $delivery['message']);
            } elseif ($delivery['delivery_method'] === 'email') {
                $result = $this->sendEmail($delivery['email'], $delivery['title'], $delivery['message']);
            }
            
            if ($result['success']) {
                $this->markAsSent($delivery['delivery_id']);
            } else {
                $this->markAsFailed($delivery['delivery_id'], $result['error'] ?? 'Unknown error');
            }
            
            $results[] = [
                'delivery_id' => $delivery['delivery_id'],
                'success' => $result['success'] ?? false
            ];
        }
        
        return $results;
    }
}