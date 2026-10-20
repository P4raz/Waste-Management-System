<?php
// =============================================
// ADMIN LOGOUT HANDLER - Redirects to Admin Login
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 0);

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

// Redirect to admin login page with success message
header('Location: ../admin/login.php?success=' . urlencode('You have been logged out successfully.'));
exit;
?>