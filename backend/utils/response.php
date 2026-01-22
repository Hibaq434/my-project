<?php
/**
 * Utility functions for API responses
 */

/**
 * Send a success JSON response
 * @param array $data The data to send
 * @param string $message Optional success message
 * @param int $statusCode HTTP status code (default: 200)
 */
function successResponse($data = [], $message = 'Success', $statusCode = 200) {
    // Clean any previous output
    if (ob_get_level()) {
        ob_clean();
    }
    
    http_response_code($statusCode);
    
    $response = [
        'success' => true,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    exit;
}

/**
 * Send an error JSON response
 * @param string $message Error message
 * @param int $statusCode HTTP status code (default: 400)
 * @param array $errors Additional error details
 */
function errorResponse($message = 'Error', $statusCode = 400, $errors = []) {
    // Clean any previous output
    if (ob_get_level()) {
        ob_clean();
    }
    
    http_response_code($statusCode);
    
    $response = [
        'success' => false,
        'message' => $message,
        'errors' => $errors,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    exit;
}

/**
 * Send a JSON response with custom format
 * @param bool $success Whether the operation was successful
 * @param string $message Response message
 * @param array $data Response data
 * @param int $statusCode HTTP status code
 */
function jsonResponse($success, $message, $data = [], $statusCode = 200) {
    http_response_code($statusCode);
    
    $response = [
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    exit;
}

/**
 * Validate required fields in input data
 * @param array $data Input data to validate
 * @param array $requiredFields Array of required field names
 * @return array Array of missing fields (empty if all present)
 */
function validateRequiredFields($data, $requiredFields) {
    $missing = [];
    
    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $missing[] = $field;
        }
    }
    
    return $missing;
}

?>