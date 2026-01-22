<?php
/**
 * User Logout Handler
 * Destroys user session and logs them out
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';

try {
    // Check if user is logged in
    if (!isLoggedIn()) {
        // If not logged in and it's a direct access, redirect to login
        if (!isAjaxRequest()) {
            header('Location: ../../public/login.php?message=already_logged_out');
            exit;
        }
        errorResponse('No active session found');
    }
    
    // Log out the user
    logoutUser();
    
    // Check if this is an AJAX request
    if (isAjaxRequest()) {
        // Set content type for JSON response
        header('Content-Type: application/json');
        successResponse(null, 'Logout successful');
    } else {
        // Direct access - redirect to login page
        header('Location: ../../public/login.php?message=logout_success');
        exit;
    }
    
} catch (Exception $e) {
    error_log("Logout error: " . $e->getMessage());
    
    if (isAjaxRequest()) {
        header('Content-Type: application/json');
        errorResponse('Logout failed', 500);
    } else {
        // Redirect to login with error
        header('Location: ../../public/login.php?error=logout_failed');
        exit;
    }
}
?>