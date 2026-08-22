<?php
// =============================================
// AUTHENTICATION HANDLER - FIXED
// =============================================

// Make sure response functions are loaded
if (!function_exists('errorResponse')) {
    require_once __DIR__ . '/response.php';
}

class Auth {
    private $db;
    private $sessionTimeout;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->sessionTimeout = SESSION_TIMEOUT;
        $this->initSession();
    }
    
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
        }
    }
    
    public function login($email, $password) {
        // Validate input
        if (!validateEmail($email)) {
            return ['error' => 'Invalid email format'];
        }
        
        // Get user
        $user = $this->db->fetch(
            "SELECT * FROM users WHERE email = ? AND is_active = 1",
            [$email]
        );
        
        if (!$user) {
            $this->logFailedAttempt($email);
            return ['error' => 'Invalid credentials'];
        }
        
        // Verify password
        if (!verifyPassword($password, $user['password_hash'])) {
            $this->logFailedAttempt($email);
            return ['error' => 'Invalid credentials'];
        }
        
        // Check if user is verified
        if (!$user['is_verified']) {
            return ['error' => 'Please verify your email address first'];
        }
        
        // Create session
        $this->createUserSession($user);
        
        // Update last login
        updateUserLastLogin($user['user_id']);
        
        // Log activity
        logActivity($user['user_id'], 'login', 'user', $user['user_id']);
        
        return ['success' => true, 'user' => $this->sanitizeUserData($user)];
    }
    
    public function register($data) {
        // Validate required fields
        $required = ['full_name', 'email', 'phone_number', 'password', 'confirm_password'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['error' => "{$field} is required"];
            }
        }
        
        // Validate email
        if (!validateEmail($data['email'])) {
            return ['error' => 'Invalid email address'];
        }
        
        // Validate phone
        if (!validatePhone($data['phone_number'])) {
            return ['error' => 'Invalid phone number. Use format: +260XXXXXXXXX'];
        }
        
        // Validate password
        if (!validatePassword($data['password'])) {
            return ['error' => 'Password must be at least 8 characters with uppercase, lowercase, and number'];
        }
        
        // Check password match
        if ($data['password'] !== $data['confirm_password']) {
            return ['error' => 'Passwords do not match'];
        }
        
        // Check email exists
        if (getUserByEmail($data['email'])) {
            return ['error' => 'Email already registered'];
        }
        
        // Check phone exists
        if (getUserByPhone($data['phone_number'])) {
            return ['error' => 'Phone number already registered'];
        }
        
        // Validate area if provided
        if (!empty($data['area_id'])) {
            if (!validateAreaId($data['area_id'])) {
                return ['error' => 'Invalid area selected'];
            }
        }
        
        // Create user
        $userData = [
            'full_name' => sanitizeInput($data['full_name']),
            'email' => sanitizeInput($data['email']),
            'phone_number' => sanitizeInput($data['phone_number']),
            'password_hash' => hashPassword($data['password']),
            'area_id' => !empty($data['area_id']) ? $data['area_id'] : null,
            'notification_preferences' => json_encode([
                'sms' => true,
                'email' => true,
                'in_app' => true
            ]),
            'verification_token' => generateToken(),
            'is_verified' => false,
            'role' => 'user'
        ];
        
        $userId = $this->db->insert('users', $userData);
        
        if ($userId) {
            // Send verification email
            $this->sendVerificationEmail($userData['email'], $userData['verification_token']);
            
            // Log registration
            logActivity($userId, 'register', 'user', $userId);
            
            return [
                'success' => true, 
                'message' => 'Registration successful. Please check your email for verification.',
                'user_id' => $userId
            ];
        }
        
        return ['error' => 'Registration failed. Please try again.'];
    }
    
    public function verifyEmail($token) {
        $user = $this->db->fetch(
            "SELECT user_id FROM users WHERE verification_token = ?",
            [$token]
        );
        
        if (!$user) {
            return ['error' => 'Invalid verification token'];
        }
        
        $this->db->update(
            'users',
            ['is_verified' => 1, 'verification_token' => null],
            'user_id = :user_id',
            ['user_id' => $user['user_id']]
        );
        
        logActivity($user['user_id'], 'verify_email', 'user', $user['user_id']);
        
        return ['success' => true, 'message' => 'Email verified successfully'];
    }
    
    public function logout() {
        $userId = $this->getCurrentUserId();
        if ($userId) {
            logActivity($userId, 'logout', 'user', $userId);
        }
        
        $_SESSION = array();
        session_destroy();
        
        return ['success' => true];
    }
    
    public function getCurrentUser() {
        if (isset($_SESSION['user_id'])) {
            return getUserById($_SESSION['user_id']);
        }
        return null;
    }
    
    public function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
    }
    
    public function isAdmin() {
        $user = $this->getCurrentUser();
        return $user && in_array($user['role'], ['admin', 'super_admin']);
    }
    
    public function isSuperAdmin() {
        $user = $this->getCurrentUser();
        return $user && $user['role'] === 'super_admin';
    }
    
    public function requireAuth() {
        if (!$this->isAuthenticated()) {
            if ($this->isAjaxRequest()) {
                // Use the response function if available
                if (function_exists('errorResponse')) {
                    errorResponse('Unauthorized', 401);
                } else {
                    http_response_code(401);
                    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
                    exit;
                }
            } else {
                header('Location: /login.php');
                exit;
            }
        }
    }
    
    public function requireAdmin() {
        $this->requireAuth();
        if (!$this->isAdmin()) {
            if ($this->isAjaxRequest()) {
                if (function_exists('errorResponse')) {
                    errorResponse('Forbidden', 403);
                } else {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'Forbidden']);
                    exit;
                }
            } else {
                header('Location: /dashboard.php');
                exit;
            }
        }
    }
    
    private function createUserSession($user) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_area'] = $user['area_id'];
        $_SESSION['login_time'] = time();
    }
    
    private function sanitizeUserData($user) {
        unset($user['password_hash']);
        unset($user['verification_token']);
        unset($user['reset_token']);
        unset($user['reset_token_expiry']);
        return $user;
    }
    
    private function logFailedAttempt($email) {
        $this->db->insert('system_logs', [
            'user_id' => null,
            'action' => 'login_failed',
            'entity_type' => 'user',
            'details' => json_encode(['email' => $email]),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }
    
    private function sendVerificationEmail($email, $token) {
        // Implement email sending logic
        $verificationLink = APP_URL . "/verify.php?token=" . $token;
        $subject = "Verify Your Email - Lusaka Waste Management";
        $message = "Click the link below to verify your email:\n\n" . $verificationLink;
        
        // Use EmailService to send
        if (class_exists('EmailService')) {
            $emailService = new EmailService();
            $emailService->send($email, $subject, $message);
        }
    }
    
    private function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
}

// Global auth instance
if (!function_exists('auth')) {
    function auth() {
        static $auth = null;
        if ($auth === null) {
            $auth = new Auth();
        }
        return $auth;
    }
}