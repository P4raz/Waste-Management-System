<?php
// =============================================
// USER MODEL
// =============================================

class User {
    private $db;
    private $data;
    
    public function __construct($userId = null) {
        $this->db = Database::getInstance();
        if ($userId) {
            $this->load($userId);
        }
    }
    
    public function load($userId) {
        $this->data = getUserById($userId);
        return $this;
    }
    
    public function create($data) {
        $this->data = $data;
        $data['password_hash'] = hashPassword($data['password']);
        unset($data['password']);
        
        $userId = $this->db->insert('users', $data);
        if ($userId) {
            $this->data['user_id'] = $userId;
            return $userId;
        }
        return false;
    }
    
    public function update($data) {
        if (empty($this->data['user_id'])) {
            return false;
        }
        
        $result = $this->db->update(
            'users',
            $data,
            'user_id = :user_id',
            ['user_id' => $this->data['user_id']]
        );
        
        if ($result) {
            $this->data = array_merge($this->data, $data);
        }
        
        return $result;
    }
    
    public function delete() {
        if (empty($this->data['user_id'])) {
            return false;
        }
        
        return $this->db->delete(
            'users',
            'user_id = :user_id',
            ['user_id' => $this->data['user_id']]
        );
    }
    
    public function getNotifications($limit = 20, $offset = 0) {
        $userId = $this->data['user_id'];
        
        $sql = "SELECT n.*, nd.read_at 
                FROM notifications n
                JOIN notification_delivery nd ON n.notification_id = nd.notification_id
                WHERE nd.user_id = :user_id 
                AND n.status IN ('sent', 'scheduled')
                AND n.is_active = 1
                AND (n.target_area_id IS NULL OR n.target_area_id = :area_id)
                ORDER BY n.sent_at DESC, n.priority DESC
                LIMIT :limit OFFSET :offset";
        
        return $this->db->fetchAll($sql, [
            'user_id' => $userId,
            'area_id' => $this->data['area_id'],
            'limit' => $limit,
            'offset' => $offset
        ]);
    }
    
    public function markNotificationRead($notificationId) {
        return $this->db->update(
            'notification_delivery',
            ['read_at' => date('Y-m-d H:i:s')],
            'notification_id = :notification_id AND user_id = :user_id',
            [
                'notification_id' => $notificationId,
                'user_id' => $this->data['user_id']
            ]
        );
    }
    
    public function getReports($limit = 20, $offset = 0) {
        $sql = "SELECT * FROM user_reports 
                WHERE user_id = :user_id 
                ORDER BY created_at DESC 
                LIMIT :limit OFFSET :offset";
        
        return $this->db->fetchAll($sql, [
            'user_id' => $this->data['user_id'],
            'limit' => $limit,
            'offset' => $offset
        ]);
    }
    
    public function getAreaSchedule() {
        if (empty($this->data['area_id'])) {
            return [];
        }
        
        return getAreaSchedule($this->data['area_id']);
    }
    
    public function toArray() {
        $data = $this->data;
        unset($data['password_hash']);
        unset($data['verification_token']);
        unset($data['reset_token']);
        unset($data['reset_token_expiry']);
        return $data;
    }
    
    public function __get($name) {
        return $this->data[$name] ?? null;
    }
    
    public function __set($name, $value) {
        $this->data[$name] = $value;
    }
}