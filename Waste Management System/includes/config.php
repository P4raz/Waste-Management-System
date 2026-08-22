<?php
// =============================================
// CONFIGURATION FILE - FIXED LOAD ORDER
// =============================================

// Error Reporting (Turn off in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Timezone
date_default_timezone_set('Africa/Lusaka');

// =============================================
// DATABASE CONFIGURATION
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Your MySQL password
define('DB_NAME', 'waste-management-lusaka');
define('DB_CHARSET', 'utf8mb4');

// =============================================
// APPLICATION CONFIGURATION
// =============================================
define('APP_NAME', 'Lusaka Waste Management System');
define('APP_URL', 'http://localhost/waste-management-system');
define('APP_ENV', 'development');

// =============================================
// SECURITY CONFIGURATION
// =============================================
define('SECRET_KEY', 'your-secret-key-here-change-in-production');
define('JWT_SECRET', 'your-jwt-secret-here-change-in-production');
define('SESSION_NAME', 'waste_mgmt_session');
define('SESSION_TIMEOUT', 3600);
define('BCRYPT_ROUNDS', 12);

// =============================================
// UPLOAD CONFIGURATION
// =============================================
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// =============================================
// SMS CONFIGURATION
// =============================================
define('SMS_API_KEY', 'your-africas-talking-api-key');
define('SMS_USERNAME', 'your-username');
define('SMS_SENDER_ID', 'WasteAlert');

// =============================================
// EMAIL CONFIGURATION
// =============================================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM', 'no-reply@wastemanagement.lusaka');
define('SMTP_FROM_NAME', 'Lusaka Waste Management');

// =============================================
// LOGGING CONFIGURATION
// =============================================
define('LOG_DIR', __DIR__ . '/../logs/');

// =============================================
// CORS CONFIGURATION
// =============================================
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// =============================================
// LOAD FILES IN THE CORRECT ORDER
// =============================================

// 1. First load database (no dependencies)
require_once __DIR__ . '/database.php';

// 2. Then load response functions (needed by auth)
require_once __DIR__ . '/response.php';

// 3. Then load helper functions
require_once __DIR__ . '/functions.php';

// 4. Then load validation
require_once __DIR__ . '/validation.php';

// 5. Finally load auth (which uses response and functions)
require_once __DIR__ . '/auth.php';

// Create directories if they don't exist
if (!is_dir(LOG_DIR)) {
    mkdir(LOG_DIR, 0777, true);
}
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// Log that config was loaded
error_log("Config loaded successfully. Database: " . DB_NAME);