<?php
/**
 * Session Management Utilities
 * Handles user sessions and authentication state
 */

// Start session with secure settings
function startSecureSession() {
    if (session_status() == PHP_SESSION_NONE) {
        // Set secure session parameters
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS in production
        
        session_start();
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    startSecureSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    startSecureSession();
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 */
function getCurrentUser() {
    startSecureSession();
    if (!isLoggedIn()) {
        return null;
    }
    
    require_once __DIR__ . '/../config/db.php';
    
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, email, first_name, last_name, role, eco_score, total_habits_completed, streak_days FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("Error fetching current user: " . $e->getMessage());
        return null;
    }
}

/**
 * Login user and create session
 */
function loginUser($userId, $userData) {
    startSecureSession();
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $userData['username'];
    $_SESSION['email'] = $userData['email'];
    $_SESSION['role'] = $userData['role'] ?? 'user';
    $_SESSION['login_time'] = time();
    
    return true;
}

/**
 * Check if current user is admin
 */
function isAdmin() {
    startSecureSession();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Get current user role
 */
function getCurrentUserRole() {
    startSecureSession();
    return $_SESSION['role'] ?? 'user';
}

/**
 * Require admin authentication
 */
function requireAdmin() {
    if (!isLoggedIn()) {
        if (isAjaxRequest()) {
            if (function_exists('errorResponse')) {
                errorResponse('Authentication required', 401);
            } else {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Authentication required']);
                exit;
            }
        } else {
            header('Location: ../public/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
    }
    
    if (!isAdmin()) {
        if (isAjaxRequest()) {
            if (function_exists('errorResponse')) {
                errorResponse('Admin access required', 403);
            } else {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Admin access required']);
                exit;
            }
        } else {
            header('Location: ../public/dashboard.php?error=access_denied');
            exit;
        }
    }
}

/**
 * Logout user and destroy session
 */
function logoutUser() {
    startSecureSession();
    
    // Clear all session variables
    $_SESSION = [];
    
    // Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
    
    return true;
}

/**
 * Require authentication for protected pages
 */
function requireAuth() {
    if (!isLoggedIn()) {
        if (isAjaxRequest()) {
            if (function_exists('errorResponse')) {
                errorResponse('Authentication required', 401);
            } else {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Authentication required']);
                exit;
            }
        } else {
            header('Location: ../public/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
    }
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    startSecureSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    startSecureSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Rate limiting helper
 */
function checkRateLimit($key, $maxAttempts = 5, $timeWindow = 300) {
    startSecureSession();
    
    $attempts = $_SESSION['rate_limit'][$key] ?? [];
    $now = time();
    
    // Remove old attempts outside time window
    $attempts = array_filter($attempts, function($timestamp) use ($now, $timeWindow) {
        return ($now - $timestamp) < $timeWindow;
    });
    
    if (count($attempts) >= $maxAttempts) {
        return false;
    }
    
    // Add current attempt
    $attempts[] = $now;
    $_SESSION['rate_limit'][$key] = $attempts;
    
    return true;
}
?>