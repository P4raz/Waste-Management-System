<?php
// =============================================
// HELPER FUNCTIONS
// =============================================

// Check if functions already exist before declaring them
if (!function_exists('sanitizeInput')) {
    function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map('sanitizeInput', $input);
        }
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verifyCSRFToken')) {
    function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && 
               hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('hashPassword')) {
    function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}

if (!function_exists('verifyPassword')) {
    function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}

if (!function_exists('generateToken')) {
    function generateToken() {
        return bin2hex(random_bytes(32));
    }
}

if (!function_exists('validateEmail')) {
    function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('validatePhone')) {
    function validatePhone($phone) {
        return preg_match('/^\+260[0-9]{9}$/', $phone) || 
               preg_match('/^09[0-9]{8}$/', $phone);
    }
}

if (!function_exists('validatePassword')) {
    function validatePassword($password) {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*(),.?":{}|<>]).{8,}$/', $password);
    }
}

if (!function_exists('validateAreaId')) {
    function validateAreaId($areaId) {
        $db = db();
        $result = $db->fetch(
            "SELECT area_id FROM areas WHERE area_id = ? AND is_active = 1",
            [$areaId]
        );
        return $result !== false;
    }
}

if (!function_exists('getAllAreas')) {
    function getAllAreas($activeOnly = true) {
        $db = db();
        $sql = "SELECT * FROM areas";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY area_name";
        return $db->fetchAll($sql);
    }
}

if (!function_exists('getAreaById')) {
    function getAreaById($areaId) {
        $db = db();
        return $db->fetch(
            "SELECT * FROM areas WHERE area_id = ?",
            [$areaId]
        );
    }
}

if (!function_exists('getUserById')) {
    function getUserById($userId) {
        $db = db();
        return $db->fetch(
            "SELECT u.*, a.area_name 
             FROM users u 
             LEFT JOIN areas a ON u.area_id = a.area_id 
             WHERE u.user_id = ?",
            [$userId]
        );
    }
}

if (!function_exists('getUserByEmail')) {
    function getUserByEmail($email) {
        $db = db();
        return $db->fetch(
            "SELECT * FROM users WHERE email = ?",
            [$email]
        );
    }
}

if (!function_exists('getUserByPhone')) {
    function getUserByPhone($phone) {
        $db = db();
        return $db->fetch(
            "SELECT * FROM users WHERE phone_number = ?",
            [$phone]
        );
    }
}

if (!function_exists('updateUserLastLogin')) {
    function updateUserLastLogin($userId) {
        $db = db();
        return $db->update(
            'users',
            ['last_login' => date('Y-m-d H:i:s')],
            'user_id = :user_id',
            ['user_id' => $userId]
        );
    }
}

if (!function_exists('getAreaSchedule')) {
    function getAreaSchedule($areaId) {
        $db = db();
        return $db->fetchAll(
            "SELECT * FROM collection_schedule 
             WHERE area_id = ? AND is_active = 1 
             ORDER BY day_of_week, collection_time",
            [$areaId]
        );
    }
}

if (!function_exists('logActivity')) {
    function logActivity($userId, $action, $entityType, $entityId = null, $details = null) {
        $db = db();
        $logData = [
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details ? json_encode($details) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ];
        return $db->insert('system_logs', $logData);
    }
}

if (!function_exists('formatDate')) {
    function formatDate($date, $format = 'Y-m-d H:i:s') {
        if (!$date) return '';
        $timestamp = is_numeric($date) ? $date : strtotime($date);
        return date($format, $timestamp);
    }
}

// =============================================
// NOTE: successResponse() and errorResponse() 
// are defined in response.php
// Do NOT define them here!
// =============================================
?>