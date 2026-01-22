<?php
/**
 * Forgot Password Handler
 * Sends password reset email to user
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../../mails/Mailer.php';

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

// Rate limiting for password reset attempts
if (!checkRateLimit('forgot_password_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 3, 600)) {
    errorResponse('Too many password reset attempts. Please try again later.', 429);
}

try {
    // Get and sanitize input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        errorResponse('Invalid JSON data');
    }
    
    $email = sanitizeInput($input['email'] ?? '');
    
    // Validation
    if (!isValidEmail($email)) {
        errorResponse('Invalid email format');
    }
    
    // Check if user exists
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, first_name, last_name FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    // For security, always return success even if email doesn't exist
    // This prevents email enumeration attacks
    if (!$user) {
        // Log the attempt
        error_log("Password reset attempted for non-existent email: " . $email);
        successResponse([], 'If an account exists with this email, you will receive password reset instructions.');
        exit;
    }
    
    // Generate reset token
    $resetToken = bin2hex(random_bytes(32));
    
    // Store reset token in database (using DB time to avoid PHP/DB timezone mismatch)
    $stmt = $db->prepare("
        UPDATE users 
        SET reset_token = ?, 
            reset_token_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) 
        WHERE id = ?
    ");
    $stmt->execute([$resetToken, $user['id']]);
    
    // Send password reset email
    try {
        $mailer = new Mailer();
        $emailSent = $mailer->sendPasswordResetEmail($user, $resetToken);
        
        if (!$emailSent) {
            error_log("Failed to send password reset email to: " . $user['email']);
            errorResponse('Failed to send reset email. Please try again later.', 500);
        }
    } catch (Exception $mailError) {
        error_log("Password reset email error: " . $mailError->getMessage());
        errorResponse('Failed to send reset email. Please try again later.', 500);
    }
    
    successResponse([], 'Password reset instructions have been sent to your email address. Please check your inbox.');
    
} catch (Exception $e) {
    error_log("Forgot password error: " . $e->getMessage());
    errorResponse('An error occurred. Please try again later.', 500);
}
?>
