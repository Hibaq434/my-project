<?php
/**
 * Reset Password Handler
 * Updates user password in database using reset token
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/response.php';

// Set CORS headers for local development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

try {
    // Get and sanitize input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        errorResponse('Invalid JSON data');
    }
    
    $token = $input['token'] ?? '';
    $password = $input['password'] ?? '';
    
    // Validation
    if (empty($token)) {
        errorResponse('Missing reset token');
    }
    
    if (strlen($password) < 8) {
        errorResponse('Password must be at least 8 characters long');
    }
    
    $db = getDB();
    
    // Check if token exists and is not expired
    // We use UTC for comparison if possible, or relative to NOW() in DB
    $stmt = $db->prepare("
        SELECT id, email 
        FROM users 
        WHERE reset_token = ? 
        AND reset_token_expiry > NOW()
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        errorResponse('Invalid or expired reset token. Please request a new link.');
    }
    
    // Hash new password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Update password and clear reset token
    $stmt = $db->prepare("
        UPDATE users 
        SET password_hash = ?, 
            reset_token = NULL, 
            reset_token_expiry = NULL,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    $stmt->execute([$passwordHash, $user['id']]);
    
    successResponse([], 'Password has been reset successfully! You can now login with your new password.');
    
} catch (Exception $e) {
    error_log("Reset password error: " . $e->getMessage());
    errorResponse('An error occurred. Please try again later.', 500);
}
?>
