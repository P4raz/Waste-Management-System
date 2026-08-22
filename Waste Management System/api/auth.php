<?php
// =============================================
// AUTHENTICATION API - UPDATED LOGOUT
// =============================================

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the correct path
$rootPath = realpath(__DIR__ . '/../');
require_once $rootPath . '/includes/config.php';

// Handle CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get the request body
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// Get action from request
$action = isset($_GET['action']) ? $_GET['action'] : 
          (isset($input['action']) ? $input['action'] : '');

error_log("=== Auth API Called ===");
error_log("Action: " . $action);
error_log("Input: " . print_r($input, true));

// Route based on action
switch ($action) {
    case 'register':
        handleRegister($input);
        break;
    case 'login':
        handleLogin($input);
        break;
    case 'logout':
        handleLogout();
        break;
    default:
        errorResponse('Invalid action. Available: register, login, logout', 400);
}

function handleRegister($input) {
    error_log("=== Starting Registration ===");
    
    // Validate required fields
    $required = ['full_name', 'email', 'phone_number', 'password', 'password_confirmation', 'area_id'];
    $missing = [];
    
    foreach ($required as $field) {
        if (!isset($input[$field]) || empty(trim($input[$field]))) {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        errorResponse('Missing required fields: ' . implode(', ', $missing), 422);
        return;
    }
    
    // Sanitize inputs
    $fullName = trim($input['full_name']);
    $email = strtolower(trim($input['email']));
    $phone = trim($input['phone_number']);
    $password = $input['password'];
    $passwordConfirm = $input['password_confirmation'];
    $areaId = (int)$input['area_id'];
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        errorResponse('Please enter a valid email address', 422);
        return;
    }
    
    // Validate phone
    $phoneClean = preg_replace('/\s/', '', $phone);
    if (!preg_match('/^(\+260|0)[0-9]{9}$/', $phoneClean)) {
        errorResponse('Please enter a valid Zambian phone number (e.g., +260970000001 or 0970000001)', 422);
        return;
    }
    
    // Validate password
    if (strlen($password) < 8) {
        errorResponse('Password must be at least 8 characters long', 422);
        return;
    }
    if (!preg_match('/[A-Z]/', $password)) {
        errorResponse('Password must contain at least one uppercase letter', 422);
        return;
    }
    if (!preg_match('/[a-z]/', $password)) {
        errorResponse('Password must contain at least one lowercase letter', 422);
        return;
    }
    if (!preg_match('/[0-9]/', $password)) {
        errorResponse('Password must contain at least one number', 422);
        return;
    }
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        errorResponse('Password must contain at least one special character', 422);
        return;
    }
    
    // Check password confirmation
    if ($password !== $passwordConfirm) {
        errorResponse('Passwords do not match', 422);
        return;
    }
    
    $db = db();
    
    // Check if database is connected
    if (!$db->isConnected()) {
        errorResponse('Database connection error. Please try again later.', 500);
        return;
    }
    
    // Check if email already exists
    try {
        $existing = $db->fetch("SELECT user_id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            errorResponse('This email address is already registered', 422);
            return;
        }
    } catch (Exception $e) {
        errorResponse('Database error: ' . $e->getMessage(), 500);
        return;
    }
    
    // Check if phone already exists
    try {
        $existing = $db->fetch("SELECT user_id FROM users WHERE phone_number = ?", [$phone]);
        if ($existing) {
            errorResponse('This phone number is already registered', 422);
            return;
        }
    } catch (Exception $e) {
        errorResponse('Database error: ' . $e->getMessage(), 500);
        return;
    }
    
    // Validate area
    try {
        $area = $db->fetch("SELECT area_id FROM areas WHERE area_id = ? AND is_active = 1", [$areaId]);
        if (!$area) {
            errorResponse('Please select a valid area', 422);
            return;
        }
    } catch (Exception $e) {
        errorResponse('Database error: ' . $e->getMessage(), 500);
        return;
    }
    
    // Hash password
    $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $verificationToken = bin2hex(random_bytes(32));
    
    // Prepare user data
    $userData = [
        'full_name' => $fullName,
        'email' => $email,
        'phone_number' => $phone,
        'password_hash' => $passwordHash,
        'area_id' => $areaId,
        'role' => 'user',
        'is_verified' => 1,
        'is_active' => 1,
        'verification_token' => $verificationToken
    ];
    
    // Insert user
    try {
        $userId = $db->insert('users', $userData);
        
        if ($userId) {
            successResponse(
                ['user_id' => $userId, 'email' => $email],
                'Registration successful! Please check your email to verify your account.'
            );
        } else {
            errorResponse('Failed to create account. Please try again.', 500);
        }
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        errorResponse('Database error: ' . $e->getMessage(), 500);
    }
}

function handleLogin($input) {
    $email = isset($input['email']) ? strtolower(trim($input['email'])) : '';
    $password = isset($input['password']) ? $input['password'] : '';
    
    if (empty($email) || empty($password)) {
        errorResponse('Email and password are required', 422);
        return;
    }
    
    $db = db();
    
    try {
        $user = $db->fetch("SELECT * FROM users WHERE email = ? AND is_active = 1", [$email]);
        
        if (!$user) {
            errorResponse('Invalid email or password', 401);
            return;
        }
        
        if (!password_verify($password, $user['password_hash'])) {
            errorResponse('Invalid email or password', 401);
            return;
        }
        
        if (!$user['is_verified']) {
            errorResponse('Please verify your email address before logging in', 403);
            return;
        }
        
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['login_time'] = time();
        
        $db->update(
            'users',
            ['last_login' => date('Y-m-d H:i:s')],
            'user_id = :user_id',
            ['user_id' => $user['user_id']]
        );
        
        unset($user['password_hash']);
        unset($user['verification_token']);
        unset($user['reset_token']);
        unset($user['reset_token_expiry']);
        
        successResponse($user, 'Login successful');
        
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        errorResponse('Login failed. Please try again.', 500);
    }
}

function handleLogout() {
    // Clear session data
    $_SESSION = array();
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
    
    // Return success response
    successResponse(null, 'Logged out successfully');
}

// =============================================
// RESPONSE FUNCTIONS
// =============================================

function successResponse($data, $message = 'Success') {
    $response = [
        'status' => 'success',
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    http_response_code(200);
    echo json_encode($response);
    exit;
}

function errorResponse($message, $statusCode = 400) {
    $response = [
        'status' => 'error',
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    http_response_code($statusCode);
    echo json_encode($response);
    exit;
}
?>