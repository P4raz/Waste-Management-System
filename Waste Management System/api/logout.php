<?php
// =============================================
// LOGOUT HANDLER - COMPLETE REWRITE
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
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

// Determine where to redirect
$redirectUrl = '../public/index.php';

// Check if the request came from admin area
if (isset($_SERVER['HTTP_REFERER'])) {
    $referer = $_SERVER['HTTP_REFERER'];
    if (strpos($referer, '/admin/') !== false || strpos($referer, 'admin') !== false) {
        $redirectUrl = '../admin/login.php?success=' . urlencode('You have been logged out successfully.');
    }
}

// Check if it's an AJAX request
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'message' => 'Logged out successfully',
        'redirect' => $redirectUrl
    ]);
    exit;
}

// Redirect to appropriate page
header('Location: ' . $redirectUrl);
exit;
?>