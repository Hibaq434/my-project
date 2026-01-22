<?php
/**
 * Update Profile API
 * Handles user profile updates and settings
 */

// Start output buffering to catch any stray output
ob_start();

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in output
ini_set('log_errors', 1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';

// Clean any output that might have been generated
ob_clean();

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
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        errorResponse('Invalid JSON data');
    }
    
    $action = $input['action'] ?? 'update_profile';
    
    switch ($action) {
        case 'update_profile':
            updateProfile($userId, $input);
            break;
            
        case 'change_password':
            changePassword($userId, $input);
            break;
            
        case 'get_profile':
            getProfile($userId);
            break;
            
        default:
            errorResponse('Invalid action specified');
    }
    
} catch (Exception $e) {
    error_log("Update Profile API error: " . $e->getMessage());
    errorResponse('Operation failed', 500);
}

/**
 * Update user profile information
 */
function updateProfile($userId, $input) {
    // Extract and sanitize basic profile fields
    $name = sanitizeInput($input['name'] ?? '');
    $email = sanitizeInput($input['email'] ?? '');
    $location = sanitizeInput($input['location'] ?? '');
    $bio = sanitizeInput($input['bio'] ?? '');
    $ecoLevel = sanitizeInput($input['eco_level'] ?? 'beginner');
    $co2Goal = intval($input['co2_goal'] ?? 50);
    $activityGoal = intval($input['activity_goal'] ?? 5);
    $notificationTime = sanitizeInput($input['notification_time'] ?? '09:00');
    
    // Handle arrays and objects
    $focusAreas = isset($input['focus_areas']) ? $input['focus_areas'] : [];
    $notifications = isset($input['notifications']) ? $input['notifications'] : [];
    $privacy = isset($input['privacy']) ? $input['privacy'] : [];
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (!isValidEmail($email)) {
        $errors[] = 'Invalid email format';
    }
    
    if (!in_array($ecoLevel, ['beginner', 'intermediate', 'advanced', 'expert'])) {
        $errors[] = 'Invalid eco level specified';
    }
    
    if ($co2Goal < 0 || $co2Goal > 1000) {
        $errors[] = 'CO2 goal must be between 0 and 1000 kg';
    }
    
    if ($activityGoal < 1 || $activityGoal > 50) {
        $errors[] = 'Activity goal must be between 1 and 50';
    }
    
    if (!empty($errors)) {
        errorResponse('Validation failed: ' . implode(', ', $errors));
    }
    
    $db = getDB();
    
    // Check if email is already taken by another user
    $checkStmt = $db->prepare("
        SELECT id FROM users 
        WHERE email = ? AND id != ?
    ");
    $checkStmt->execute([$email, $userId]);
    
    if ($checkStmt->fetch()) {
        errorResponse('Email already exists');
    }
    
    // Split name into first and last name
    $nameParts = explode(' ', $name, 2);
    $firstName = $nameParts[0];
    $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
    
    // Prepare JSON data
    $focusAreasJson = json_encode($focusAreas);
    $notificationsJson = json_encode([
        'daily_reminders' => $notifications['daily_reminders'] ?? false,
        'challenge_updates' => $notifications['challenge_updates'] ?? true,
        'community_activity' => $notifications['community_activity'] ?? false,
        'achievement_alerts' => $notifications['achievement_alerts'] ?? true
    ]);
    $privacyJson = json_encode([
        'public_profile' => $privacy['public_profile'] ?? true,
        'show_leaderboard' => $privacy['show_leaderboard'] ?? true,
        'activity_sharing' => $privacy['activity_sharing'] ?? false
    ]);
    
    // Update profile
    $updateStmt = $db->prepare("
        UPDATE users 
        SET first_name = ?, 
            last_name = ?, 
            email = ?, 
            bio = ?,
            location = ?,
            eco_level = ?,
            co2_goal = ?,
            activity_goal = ?,
            focus_areas = ?,
            notification_preferences = ?,
            privacy_settings = ?,
            notification_time = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    
    $success = $updateStmt->execute([
        $firstName, 
        $lastName, 
        $email, 
        $bio,
        $location,
        $ecoLevel,
        $co2Goal,
        $activityGoal,
        $focusAreasJson,
        $notificationsJson,
        $privacyJson,
        $notificationTime,
        $userId
    ]);
    
    if (!$success) {
        errorResponse('Failed to update profile');
    }
    
    // Get updated user data
    $userStmt = $db->prepare("
        SELECT 
            id, 
            username, 
            email, 
            first_name, 
            last_name, 
            bio,
            location,
            eco_level,
            co2_goal,
            activity_goal,
            focus_areas,
            notification_preferences,
            privacy_settings,
            notification_time,
            eco_score, 
            total_habits_completed, 
            streak_days, 
            created_at
        FROM users WHERE id = ?
    ");
    $userStmt->execute([$userId]);
    $userData = $userStmt->fetch();
    
    // Update session data
    $_SESSION['email'] = $email;
    
    successResponse($userData, 'Profile updated successfully');
}

/**
 * Change user password
 */
function changePassword($userId, $input) {
    $currentPassword = $input['current_password'] ?? '';
    $newPassword = $input['new_password'] ?? '';
    $confirmPassword = $input['confirm_password'] ?? '';
    
    // Validation
    if (empty($currentPassword) || empty($newPassword)) {
        errorResponse('Current password and new password are required');
    }
    
    if (strlen($newPassword) < 6) {
        errorResponse('New password must be at least 6 characters long');
    }
    
    if ($newPassword !== $confirmPassword) {
        errorResponse('New passwords do not match');
    }
    
    $db = getDB();
    
    // Verify current password
    $userStmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();
    
    if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
        errorResponse('Current password is incorrect');
    }
    
    // Update password
    $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    
    $updateStmt = $db->prepare("
        UPDATE users 
        SET password_hash = ?, updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    
    $updateStmt->execute([$newPasswordHash, $userId]);
    
    successResponse(null, 'Password changed successfully');
}

/**
 * Get user profile data
 */
function getProfile($userId) {
    $db = getDB();
    
    // Get user profile with additional stats and new fields
    $userStmt = $db->prepare("
        SELECT 
            id, username, email, first_name, last_name, bio, location,
            eco_level, co2_goal, activity_goal, focus_areas,
            notification_preferences, privacy_settings, notification_time,
            avatar_url, eco_score, total_habits_completed, streak_days, created_at,
            (SELECT COUNT(*) FROM user_habits WHERE user_id = ? AND is_active = 1) as active_habits,
            (SELECT COUNT(*) FROM challenge_participants WHERE user_id = ? AND completed = 1) as completed_challenges,
            (SELECT COUNT(DISTINCT completed_date) FROM habit_completions WHERE user_id = ?) as unique_completion_days
        FROM users 
        WHERE id = ?
    ");
    $userStmt->execute([$userId, $userId, $userId, $userId]);
    $profile = $userStmt->fetch();
    
    if (!$profile) {
        errorResponse('Profile not found');
    }
    
    // Parse JSON fields
    if ($profile['focus_areas']) {
        $profile['focus_areas'] = json_decode($profile['focus_areas'], true);
    }
    if ($profile['notification_preferences']) {
        $profile['notification_preferences'] = json_decode($profile['notification_preferences'], true);
    }
    if ($profile['privacy_settings']) {
        $profile['privacy_settings'] = json_decode($profile['privacy_settings'], true);
    }
    
    // Combine first and last name
    $profile['name'] = trim($profile['first_name'] . ' ' . $profile['last_name']);
    
    // Get monthly completion trends (last 6 months)
    $trendsStmt = $db->prepare("
        SELECT 
            DATE_FORMAT(completed_date, '%Y-%m') as month,
            COUNT(*) as completions,
            SUM(eco_points_earned) as points
        FROM habit_completions 
        WHERE user_id = ? 
            AND completed_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(completed_date, '%Y-%m')
        ORDER BY month ASC
    ");
    $trendsStmt->execute([$userId]);
    $monthlyTrends = $trendsStmt->fetchAll();
    
    // Get favorite categories
    $categoriesStmt = $db->prepare("
        SELECT 
            hc.name as category_name,
            hc.color,
            hc.icon,
            COUNT(hcomp.id) as completions
        FROM habit_completions hcomp
        INNER JOIN user_habits uh ON hcomp.habit_id = uh.id
        INNER JOIN habit_categories hc ON uh.category_id = hc.id
        WHERE hcomp.user_id = ?
        GROUP BY hc.id, hc.name, hc.color, hc.icon
        ORDER BY completions DESC
        LIMIT 5
    ");
    $categoriesStmt->execute([$userId]);
    $favoriteCategories = $categoriesStmt->fetchAll();
    
    $profileData = [
        'profile' => $profile,
        'monthly_trends' => $monthlyTrends,
        'favorite_categories' => $favoriteCategories
    ];
    
    successResponse($profileData, 'Profile data retrieved successfully');
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Sanitize input data
 */
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}
?>