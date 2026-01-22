<?php
/**
 * Leaderboard API
 * Handles leaderboard data for challenges and overall eco scores
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';

// Set content type for JSON response
header('Content-Type: application/json');

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

// Require authentication
requireAuth();

try {
    $userId = getCurrentUserId();
    getLeaderboardData($userId);
    
} catch (Exception $e) {
    error_log("Leaderboard API error: " . $e->getMessage());
    errorResponse('Operation failed', 500);
}

/**
 * Get leaderboard data
 */
function getLeaderboardData($userId) {
    $db = getDB();
    $filter = $_GET['filter'] ?? 'all';
    
    // Base query for leaderboard
    $baseQuery = "
        SELECT 
            u.id, u.username, u.first_name, u.last_name, u.eco_score,
            COUNT(DISTINCT cp.challenge_id) as challenges_completed,
            SUM(CASE WHEN cp.completed = 1 THEN c.eco_points_reward ELSE 0 END) as challenge_points,
            (u.eco_score + COALESCE(SUM(CASE WHEN cp.completed = 1 THEN c.eco_points_reward ELSE 0 END), 0)) as total_points
        FROM users u
        LEFT JOIN challenge_participants cp ON u.id = cp.user_id AND cp.completed = 1
        LEFT JOIN challenges c ON cp.challenge_id = c.id
    ";
    
    // Add date filter if needed
    $whereClause = " WHERE u.role = 'user' ";
    $params = [];
    
    switch ($filter) {
        case 'weekly':
            $whereClause .= " AND (cp.completed_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK) OR cp.completed_at IS NULL) ";
            break;
        case 'monthly':
            $whereClause .= " AND (cp.completed_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH) OR cp.completed_at IS NULL) ";
            break;
        // 'all' - no additional filter
    }
    
    $groupByClause = " GROUP BY u.id, u.username, u.first_name, u.last_name, u.eco_score ";
    $orderByClause = " ORDER BY total_points DESC, challenges_completed DESC, u.eco_score DESC ";
    $limitClause = " LIMIT 20 ";
    
    $query = $baseQuery . $whereClause . $groupByClause . $orderByClause . $limitClause;
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $leaderboard = $stmt->fetchAll();
    
    // Get current user's rank
    $userRankQuery = "
        SELECT rank_position FROM (
            SELECT 
                u.id,
                ROW_NUMBER() OVER (ORDER BY 
                    (u.eco_score + COALESCE(SUM(CASE WHEN cp.completed = 1 THEN c.eco_points_reward ELSE 0 END), 0)) DESC,
                    COUNT(DISTINCT cp.challenge_id) DESC,
                    u.eco_score DESC
                ) as rank_position
            FROM users u
            LEFT JOIN challenge_participants cp ON u.id = cp.user_id AND cp.completed = 1
            LEFT JOIN challenges c ON cp.challenge_id = c.id
            {$whereClause}
            {$groupByClause}
        ) ranked_users
        WHERE id = ?
    ";
    
    $userRankStmt = $db->prepare($userRankQuery);
    $userRankStmt->execute(array_merge($params, [$userId]));
    $userRank = $userRankStmt->fetch();
    
    // Format names for display
    foreach ($leaderboard as &$user) {
        $user['name'] = trim($user['first_name'] . ' ' . $user['last_name']);
        if (empty($user['name'])) {
            $user['name'] = $user['username'];
        }
        // Remove sensitive data
        unset($user['first_name'], $user['last_name']);
    }
    
    $data = [
        'leaderboard' => $leaderboard,
        'user_rank' => $userRank['rank_position'] ?? null,
        'filter' => $filter,
        'total_users' => count($leaderboard)
    ];
    
    successResponse($data, 'Leaderboard retrieved successfully');
}
?>