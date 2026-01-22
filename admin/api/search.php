<?php
require_once __DIR__ . '/../../backend/utils/session.php';
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/utils/response.php';

header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    errorResponse('Unauthorized access', 403);
}

try {
    $db = getDB();
    $query = trim($_GET['q'] ?? '');
    
    if (empty($query)) {
        successResponse([
            'users' => [],
            'habits' => [],
            'challenges' => [],
            'posts' => []
        ]);
    }
    
    $searchTerm = "%{$query}%";
    
    // Search users
    $stmt = $db->prepare("
        SELECT 
            id,
            CONCAT(first_name, ' ', last_name) as name,
            username,
            email,
            'user' as result_type
        FROM users 
        WHERE (first_name LIKE ? OR last_name LIKE ? OR username LIKE ? OR email LIKE ?)
        AND is_active = 1
        LIMIT 5
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $users = $stmt->fetchAll();
    
    // Search user habits
    $stmt = $db->prepare("
        SELECT 
            h.id,
            h.title,
            hc.name as category,
            CONCAT(u.first_name, ' ', u.last_name) as user_name,
            'habit' as result_type
        FROM user_habits h
        JOIN users u ON h.user_id = u.id
        LEFT JOIN habit_categories hc ON h.category_id = hc.id
        WHERE h.title LIKE ? OR h.description LIKE ?
        LIMIT 5
    ");
    $stmt->execute([$searchTerm, $searchTerm]);
    $habits = $stmt->fetchAll();
    
    // Search challenges
    $stmt = $db->prepare("
        SELECT 
            id,
            title,
            challenge_type as category,
            'challenge' as result_type
        FROM challenges 
        WHERE title LIKE ? OR description LIKE ?
        LIMIT 5
    ");
    $stmt->execute([$searchTerm, $searchTerm]);
    $challenges = $stmt->fetchAll();
    
    // Search community posts
    $stmt = $db->prepare("
        SELECT 
            p.id,
            p.title,
            p.category,
            CONCAT(u.first_name, ' ', u.last_name) as author,
            'post' as result_type
        FROM community_posts p
        JOIN users u ON p.user_id = u.id
        WHERE (p.title LIKE ? OR p.content LIKE ?)
        AND p.is_active = 1
        LIMIT 5
    ");
    $stmt->execute([$searchTerm, $searchTerm]);
    $posts = $stmt->fetchAll();
    
    successResponse([
        'users' => $users,
        'habits' => $habits,
        'challenges' => $challenges,
        'posts' => $posts,
        'total' => count($users) + count($habits) + count($challenges) + count($posts)
    ]);
    
} catch (Exception $e) {
    error_log("Search API error: " . $e->getMessage());
    errorResponse('Internal server error', 500);
}
