<?php
// =============================================
// AUTHENTICATION API - COMPLETE FIX WITH DEBUGGING
// =============================================

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Turn off display errors to avoid breaking JSON
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/auth_errors.log');

// Create logs directory if it doesn't exist
if (!is_dir(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0777, true);
}

// Get the correct path
$rootPath = realpath(__DIR__ . '/../');
require_once $rootPath . '/includes/config.php';

// =============================================
// CORS HEADERS
// =============================================
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// =============================================
// GET ACTION FROM REQUEST
// =============================================
$action = isset($_GET['action']) ? $_GET['action'] : '';

// If action not in URL, try to get from request body
if (empty($action)) {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = isset($input['action']) ? $input['action'] : '';
}

// If still no action, try POST
if (empty($action)) {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
}

// Log the request for debugging
error_log("=== Auth API Called ===");
error_log("Action: " . $action);
error_log("Method: " . $_SERVER['REQUEST_METHOD']);
error_log("GET params: " . print_r($_GET, true));

// =============================================
// ROUTE BASED ON ACTION
// =============================================
switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'register':
        handleRegister();
        break;
    case 'logout':
        handleLogout();
        break;
    case 'verify':
        handleVerify();
        break;
    default:
        // If no action specified, try to detect from request method
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Try to handle as login
            handleLogin();
        } else {
            errorResponse('Invalid action. Available: register, login, logout, verify', 400);
        }
}

// =============================================
// HANDLER FUNCTIONS
// =============================================

function handleLogin() {
    error_log("=== Login Handler Called ===");
    
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    // If no JSON, try POST data
    if (!$input) {
        $input = $_POST;
    }
    
    error_log("Login input: " . print_r($input, true));
    
    $email = isset($input['email']) ? trim($input['email']) : '';
    $password = isset($input['password']) ? $input['password'] : '';
    
    if (empty($email) || empty($password)) {
        errorResponse('Email and password are required', 422);
        return;
    }
    
    $db = db();
    
    // Check if database is connected
    if (!$db->isConnected()) {
        error_log("Database connection failed!");
        errorResponse('Database connection error. Please try again later.', 500);
        return;
    }
    
    error_log("Database connected. Looking for user: " . $email);
    
    // =============================================
    // FIXED SQL QUERY - Correctly selecting from users table
    // =============================================
    $sql = "SELECT * FROM users WHERE email = ? AND is_active = 1";
    error_log("SQL: " . $sql);
    error_log("Params: " . $email);
    
    $user = $db->fetch($sql, [$email]);
    
    if (!$user) {
        error_log("User not found: " . $email);
        errorResponse('Invalid email or password', 401);
        return;
    }
    
    error_log("User found: " . $user['email']);
    error_log("User ID: " . $user['user_id']);
    error_log("User Role: " . $user['role']);
    error_log("User Active: " . $user['is_active']);
    error_log("User Verified: " . $user['is_verified']);
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        error_log("Password verification failed for: " . $email);
        errorResponse('Invalid email or password', 401);
        return;
    }
    
    error_log("Password verified for: " . $email);
    
    // Check if user is verified
    if (!$user['is_verified']) {
        error_log("User not verified: " . $email);
        errorResponse('Please verify your email address before logging in', 403);
        return;
    }
    
    // Start session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['login_time'] = time();
    
    error_log("Session created for user: " . $user['user_id']);
    error_log("Session data: " . print_r($_SESSION, true));
    
    // Update last login
    $db->update(
        'users',
        ['last_login' => date('Y-m-d H:i:s')],
        'user_id = :user_id',
        ['user_id' => $user['user_id']]
    );
    
    // Log activity
    logActivity($user['user_id'], 'login', 'user', $user['user_id']);
    
    // Remove sensitive data
    unset($user['password_hash']);
    unset($user['verification_token']);
    unset($user['reset_token']);
    unset($user['reset_token_expiry']);
    
    successResponse($user, 'Login successful');
}

function handleRegister() {
    error_log("=== Register Handler Called ===");
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    error_log("Register input: " . print_r($input, true));
    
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
    
    $fullName = trim($input['full_name']);
    $email = strtolower(trim($input['email']));
    $phone = trim($input['phone_number']);
    $password = $input['password'];
    $passwordConfirm = $input['password_confirmation'];
    $areaId = (int)$input['area_id'];
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        errorResponse('Invalid email address', 422);
        return;
    }
    
    // Validate phone
    $phoneClean = preg_replace('/\s/', '', $phone);
    if (!preg_match('/^(\+260|0)[0-9]{9}$/', $phoneClean)) {
        errorResponse('Invalid phone number. Use format: +260970000001 or 0970000001', 422);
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
    
    // Check if email already exists
    $existing = $db->fetch("SELECT user_id FROM users WHERE email = ?", [$email]);
    if ($existing) {
        errorResponse('This email address is already registered', 422);
        return;
    }
    
    // Check if phone already exists
    $existing = $db->fetch("SELECT user_id FROM users WHERE phone_number = ?", [$phone]);
    if ($existing) {
        errorResponse('This phone number is already registered', 422);
        return;
    }
    
    // Validate area
    $area = $db->fetch("SELECT area_id FROM areas WHERE area_id = ? AND is_active = 1", [$areaId]);
    if (!$area) {
        errorResponse('Please select a valid area', 422);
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
        'is_verified' => 1, // Auto-verify for testing
        'is_active' => 1,
        'verification_token' => $verificationToken
    ];
    
    // Insert user
    try {
        $userId = $db->insert('users', $userData);
        
        if ($userId) {
            successResponse(
                ['user_id' => $userId, 'email' => $email],
                'Registration successful!'
            );
        } else {
            errorResponse('Failed to create account. Please try again.', 500);
        }
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        errorResponse('Database error: ' . $e->getMessage(), 500);
    }
}

function handleLogout() {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    successResponse(null, 'Logged out successfully');
}

function handleVerify() {
    $input = json_decode(file_get_contents('php://input'), true);
    $token = isset($input['token']) ? trim($input['token']) : '';
    
    if (empty($token)) {
        errorResponse('Verification token is required', 422);
        return;
    }
    
    $db = db();
    $user = $db->fetch(
        "SELECT user_id FROM users WHERE verification_token = ?",
        [$token]
    );
    
    if (!$user) {
        errorResponse('Invalid verification token', 400);
        return;
    }
    
    $db->update(
        'users',
        ['is_verified' => 1, 'verification_token' => null],
        'user_id = :user_id',
        ['user_id' => $user['user_id']]
    );
    
    successResponse(null, 'Email verified successfully');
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
    
    // Make sure no output before this
    if (ob_get_level()) ob_clean();
    
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

function errorResponse($message, $statusCode = 400, $errors = null) {
    $response = [
        'status' => 'error',
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($errors) {
        $response['errors'] = $errors;
    }
    
    // Make sure no output before this
    if (ob_get_level()) ob_clean();
    
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>