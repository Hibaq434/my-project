<?php
/**
 * Avatar Upload API
 * Handles profile picture upload, update, and removal
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';

// Set content type for JSON response
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

// Require authentication
requireAuth();

try {
    $userId = getCurrentUserId();
    
    // Check if it's a file upload or JSON action
    if (isset($_FILES['avatar'])) {
        // File upload
        handleAvatarUpload($userId);
    } else {
        // JSON action
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            errorResponse('Invalid request data');
        }
        
        $action = $input['action'] ?? '';
        
        switch ($action) {
            case 'remove_avatar':
                removeAvatar($userId);
                break;
                
            default:
                errorResponse('Invalid action specified');
        }
    }
    
} catch (Exception $e) {
    error_log("Avatar Upload API error: " . $e->getMessage());
    errorResponse('Operation failed', 500);
}

/**
 * Handle avatar file upload
 */
function handleAvatarUpload($userId) {
    $uploadFile = $_FILES['avatar'];
    
    // Validate upload
    if ($uploadFile['error'] !== UPLOAD_ERR_OK) {
        errorResponse('File upload failed');
    }
    
    // Check file size (5MB max)
    if ($uploadFile['size'] > 5 * 1024 * 1024) {
        errorResponse('File size too large. Maximum 5MB allowed.');
    }
    
    // Check file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = mime_content_type($uploadFile['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        errorResponse('Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.');
    }
    
    // Create uploads directory if it doesn't exist
    $uploadDir = __DIR__ . '/../../public/assets/uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($uploadFile['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($uploadFile['tmp_name'], $filepath)) {
        errorResponse('Failed to save uploaded file');
    }
    
    // Generate web-accessible URL
    $avatarUrl = '/echo/public/assets/uploads/avatars/' . $filename;
    
    // Update database
    $db = getDB();
    
    // Get current avatar to delete old file
    $currentStmt = $db->prepare("SELECT avatar_url FROM users WHERE id = ?");
    $currentStmt->execute([$userId]);
    $currentAvatar = $currentStmt->fetchColumn();
    
    // Update user's avatar URL
    $updateStmt = $db->prepare("
        UPDATE users 
        SET avatar_url = ?, updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    
    $success = $updateStmt->execute([$avatarUrl, $userId]);
    
    if (!$success) {
        // Delete uploaded file if database update fails
        unlink($filepath);
        errorResponse('Failed to update profile');
    }
    
    // Delete old avatar file if it exists and is different
    if ($currentAvatar && $currentAvatar !== $avatarUrl) {
        $oldFilePath = __DIR__ . '/../../public' . parse_url($currentAvatar, PHP_URL_PATH);
        if (file_exists($oldFilePath)) {
            unlink($oldFilePath);
        }
    }
    
    successResponse(['avatar_url' => $avatarUrl], 'Avatar uploaded successfully');
}

/**
 * Remove user avatar
 */
function removeAvatar($userId) {
    $db = getDB();
    
    // Get current avatar URL
    $currentStmt = $db->prepare("SELECT avatar_url FROM users WHERE id = ?");
    $currentStmt->execute([$userId]);
    $currentAvatar = $currentStmt->fetchColumn();
    
    // Update database to remove avatar
    $updateStmt = $db->prepare("
        UPDATE users 
        SET avatar_url = NULL, updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    
    $success = $updateStmt->execute([$userId]);
    
    if (!$success) {
        errorResponse('Failed to remove avatar');
    }
    
    // Delete avatar file if it exists
    if ($currentAvatar) {
        $filePath = __DIR__ . '/../../public' . parse_url($currentAvatar, PHP_URL_PATH);
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
    
    successResponse(null, 'Avatar removed successfully');
}
?>