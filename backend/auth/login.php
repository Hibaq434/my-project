<?php
/**
 * User Login Handler
 * Authenticates users and creates sessions
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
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

// Rate limiting for login attempts
$clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!checkRateLimit('login_' . $clientIP, 5, 300)) {
    errorResponse('Too many login attempts. Please try again in 5 minutes.', 429);
}

try {
    // Get and sanitize input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Fallback to POST data if JSON is not available
    if (!$input) {
        $input = $_POST;
    }
    
    if (!$input) {
        errorResponse('No login data provided');
    }
    
    $login = sanitizeInput($input['login'] ?? '');
    $password = $input['password'] ?? '';
    
    // Validation
    if (empty($login) || empty($password)) {
        errorResponse('Login and password are required');
    }
    
    // Check if login is email or username
    $db = getDB();
    
    if (isValidEmail($login)) {
        $stmt = $db->prepare("SELECT id, username, email, password_hash, first_name, last_name, role, eco_score, total_habits_completed, streak_days FROM users WHERE email = ?");
    } else {
        $stmt = $db->prepare("SELECT id, username, email, password_hash, first_name, last_name, role, eco_score, total_habits_completed, streak_days FROM users WHERE username = ?");
    }
    
    $stmt->execute([$login]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        errorResponse('Invalid login credentials');
    }
    
    // Remove password hash from user data
    unset($user['password_hash']);
    
    // Update last login time
    $updateStmt = $db->prepare("UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $updateStmt->execute([$user['id']]);
    
    // Create session
    loginUser($user['id'], $user);
    
    // Add redirect URL based on user role
    $user['redirect_url'] = ($user['role'] === 'admin') ? '../admin/index.php' : '../public/dashboard.php';
    
    successResponse($user, 'Login successful! Welcome back!');
    
} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    errorResponse('Login failed. Please try again.', 500);
}
?>