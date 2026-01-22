<?php
/**
 * User Registration Handler
 * Handles new user account creation with validation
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

// Rate limiting for registration attempts
if (!checkRateLimit('registration_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 3, 600)) {
    errorResponse('Too many registration attempts. Please try again later.', 429);
}

try {
    // Get and sanitize input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        errorResponse('Invalid JSON data');
    }
    
    $username = sanitizeInput($input['username'] ?? '');
    $email = sanitizeInput($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $confirmPassword = $input['confirmPassword'] ?? '';
    $firstName = sanitizeInput($input['firstName'] ?? '');
    $lastName = sanitizeInput($input['lastName'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($username) || strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters long';
    }
    
    if (!isValidEmail($email)) {
        $errors[] = 'Invalid email format';
    }
    
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match';
    }
    
    if (empty($firstName) || empty($lastName)) {
        $errors[] = 'First name and last name are required';
    }
    
    if (!empty($errors)) {
        errorResponse('Validation failed: ' . implode(', ', $errors));
    }
    
    // Check for existing username or email
    $db = getDB();
    
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->fetch()) {
        errorResponse('Username or email already exists');
    }
    
    // Hash password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user
    $stmt = $db->prepare("
        INSERT INTO users (username, email, password_hash, first_name, last_name) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$username, $email, $passwordHash, $firstName, $lastName]);
    
    $userId = $db->lastInsertId();
    
    // Get user data for response
    $stmt = $db->prepare("SELECT id, username, email, first_name, last_name, eco_score FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userData = $stmt->fetch();
    
    // Send welcome email
    try {
        $mailer = new Mailer();
        $emailSent = $mailer->sendWelcomeEmail($userData);
        
        if (!$emailSent) {
            error_log("Failed to send welcome email to: " . $userData['email']);
        }
    } catch (Exception $mailError) {
        error_log("Welcome email error: " . $mailError->getMessage());
        // Continue with registration even if email fails
    }
    
    // Return success response without logging in
    successResponse([
        'username' => $userData['username'],
        'email' => $userData['email'],
        'redirect' => 'login.php'
    ], 'Registration successful! Please login to continue.');
    
} catch (Exception $e) {
    error_log("Registration error: " . $e->getMessage());
    errorResponse('Registration failed. Please try again.', 500);
}
?>