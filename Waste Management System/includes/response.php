<?php
// =============================================
// RESPONSE FUNCTIONS
// =============================================

// Check if functions already exist before declaring them
if (!function_exists('successResponse')) {
    function successResponse($data, $message = 'Success') {
        $response = [
            'status' => 'success',
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}

if (!function_exists('errorResponse')) {
    function errorResponse($message, $statusCode = 400, $errors = null) {
        $response = [
            'status' => 'error',
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        if ($errors) {
            $response['errors'] = $errors;
        }
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}

if (!function_exists('jsonResponse')) {
    function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}

if (!function_exists('validationError')) {
    function validationError($errors, $message = 'Validation failed') {
        errorResponse($message, 422, $errors);
    }
}

if (!function_exists('notFound')) {
    function notFound($message = 'Resource not found') {
        errorResponse($message, 404);
    }
}

if (!function_exists('unauthorized')) {
    function unauthorized($message = 'Unauthorized access') {
        errorResponse($message, 401);
    }
}

if (!function_exists('forbidden')) {
    function forbidden($message = 'Access forbidden') {
        errorResponse($message, 403);
    }
}