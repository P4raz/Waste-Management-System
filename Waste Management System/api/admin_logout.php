<?php
// =============================================
// ADMIN LOGOUT HANDLER - Redirects to Admin Login
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 86400, '/');
}

// Destroy the session
session_destroy();

// =============================================
// REDIRECT TO ADMIN LOGIN PAGE
// =============================================

// Check if it's an AJAX request
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'message' => 'Logged out successfully',
        'redirect' => '../admin/login.php'
    ]);
    exit;
}

// Redirect to admin login page
header('Location: ../admin/login.php?success=' . urlencode('You have been logged out successfully.'));
exit;
?>