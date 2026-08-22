<?php
// =============================================
// NOTIFICATION MODEL
// =============================================

class Notification {
    private $db;
    private $data;
    
    public function __construct($notificationId = null) {
        $this->db = Database::getInstance();
        if ($notificationId) {
            $this->load($notificationId);
        }
    }
    
    public function load($notificationId) {
        $this->data = $this->db->fetch(
            "SELECT * FROM notifications WHERE notification_id = ?",
            [$notificationId]
        );
        return $this;
    }
    
    public function create($data) {
        $notificationData = [
            'title' => $data['title'],
            'message' => $data['message'],
            'type' => $data['type'] ?? 'general',
            'priority' => $data['priority'] ?? 'medium',
            'target_area_id' => $data['target_area_id'] ?? null,
            'target_roles' => isset($data['target_roles']) ? 
                             json_encode($data['target_roles']) : null,
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'created_by' => $data['created_by'],
            'status' => $data['status'] ?? 'draft'
        ];
        
        $notificationId = $this->db->insert('notifications', $notificationData);
        if ($notificationId) {
            $this->data['notification_id'] = $notificationId;
            return $notificationId;
        }
        return false;
    }
    
    public function update($data) {
        if (empty($this->data['notification_id'])) {
            return false;
        }
        
        $result = $this->db->update(
            'notifications',
            $data,
            'notification_id = :notification_id',
            ['notification_id' => $this->data['notification_id']]
        );
        
        if ($result) {
            $this->data = array_merge($this->data, $data);
        }
        
        return $result;
    }
    
    public function delete() {
        if (empty($this->data['notification_id'])) {
            return false;
        }
        
        return $this->db->delete(
            'notifications',
            'notification_id = :notification_id',
            ['notification_id' => $this->data['notification_id']]
        );
    }
    
    public function send() {
        if (empty($this->data['notification_id'])) {
            return false;
        }
        
        return sendNotification($this->data['notification_id']);
    }
    
    public function schedule($scheduledTime) {
        return $this->update([
            'scheduled_for' => $scheduledTime,
            'status' => 'scheduled'
        ]);
    }
    
    public function getDeliveries() {
        if (empty($this->data['notification_id'])) {
            return [];
        }
        
        return $this->db->fetchAll(
            "SELECT nd.*, u.full_name, u.email, u.phone_number 
             FROM notification_delivery nd
             JOIN users u ON nd.user_id = u.user_id
             WHERE nd.notification_id = :notification_id
             ORDER BY nd.created_at DESC",
            ['notification_id' => $this->data['notification_id']]
        );
    }
    
    public function getDeliveryStats() {
        if (empty($this->data['notification_id'])) {
            return null;
        }
        
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                    SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read_count,
                    SUM(CASE WHEN delivery_method = 'sms' THEN 1 ELSE 0 END) as sms_count,
                    SUM(CASE WHEN delivery_method = 'email' THEN 1 ELSE 0 END) as email_count,
                    SUM(CASE WHEN delivery_method = 'in_app' THEN 1 ELSE 0 END) as in_app_count
                FROM notification_delivery
                WHERE notification_id = :notification_id";
        
        return $this->db->fetch($sql, ['notification_id' => $this->data['notification_id']]);
    }
    
    public function getTargetUsers() {
        if (empty($this->data['notification_id'])) {
            return [];
        }
        
        $where = "is_active = 1 AND is_verified = 1";
        $params = [];
        
        if ($this->data['target_area_id']) {
            $where .= " AND area_id = :area_id";
            $params['area_id'] = $this->data['target_area_id'];
        }
        
        if ($this->data['target_roles']) {
            $roles = json_decode($this->data['target_roles'], true);
            if (!empty($roles)) {
                $placeholders = implode(',', array_fill(0, count($roles), '?'));
                $where .= " AND role IN ({$placeholders})";
                $params = array_merge($params, $roles);
            }
        }
        
        return $this->db->fetchAll(
            "SELECT user_id, full_name, email, phone_number, notification_preferences 
             FROM users WHERE {$where}",
            $params
        );
    }
    
    public function toArray() {
        return $this->data;
    }
    
    public function __get($name) {
        return $this->data[$name] ?? null;
    }
}