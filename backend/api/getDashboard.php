<?php
/**
 * Dashboard Data API
 * Provides comprehensive dashboard statistics and data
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

// Check authentication
if (!isLoggedIn()) {
    errorResponse('Authentication required', 401);
}

try {
    $userId = getCurrentUserId();
    $db = getDB();
    
    // Get user basic stats
    $userStmt = $db->prepare("
        SELECT username, first_name, last_name, eco_score, total_habits_completed, streak_days
        FROM users 
        WHERE id = ?
    ");
    $userStmt->execute([$userId]);
    $userStats = $userStmt->fetch();
    
    // Get current streak calculation (simplified)
    $streakStmt = $db->prepare("
        SELECT COUNT(DISTINCT completed_date) as current_streak
        FROM habit_completions 
        WHERE user_id = ? 
            AND completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            AND completed_date <= CURDATE()
    ");
    $streakStmt->execute([$userId]);
    $currentStreak = $streakStmt->fetch()['current_streak'] ?? 0;
    
    // Get habits completion for this week
    $weeklyHabitsStmt = $db->prepare("
        SELECT 
            h.title,
            h.eco_points,
            COUNT(hc.id) as completions_this_week,
            CASE h.target_frequency 
                WHEN 'daily' THEN 7
                WHEN 'weekly' THEN 1 
                ELSE 3 
            END as target_completions
        FROM user_habits h
        LEFT JOIN habit_completions hc ON h.id = hc.habit_id 
            AND hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            AND hc.user_id = ?
        WHERE h.user_id = ? AND h.is_active = 1
        GROUP BY h.id, h.title, h.eco_points, h.target_frequency
        ORDER BY h.title
    ");
    $weeklyHabitsStmt->execute([$userId, $userId]);
    $weeklyHabits = $weeklyHabitsStmt->fetchAll();
    
    // Get eco points earned this month
    $monthlyPointsStmt = $db->prepare("
        SELECT COALESCE(SUM(eco_points_earned), 0) as monthly_points
        FROM habit_completions 
        WHERE user_id = ? AND completed_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    ");
    $monthlyPointsStmt->execute([$userId]);
    $monthlyPoints = $monthlyPointsStmt->fetch()['monthly_points'];
    
    // Get habit completion trends (last 30 days with better data structure)
    $trendsStmt = $db->prepare("
        SELECT 
            completed_date,
            COUNT(*) as completions,
            SUM(eco_points_earned) as points_earned
        FROM habit_completions 
        WHERE user_id = ? 
            AND completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            AND completed_date <= CURDATE()
        GROUP BY completed_date
        ORDER BY completed_date ASC
    ");
    $trendsStmt->execute([$userId]);
    $trends = $trendsStmt->fetchAll();
    
    // Get today's habit completions specifically
    $todayStmt = $db->prepare("
        SELECT COUNT(*) as today_completions
        FROM habit_completions 
        WHERE user_id = ? AND completed_date = CURDATE()
    ");
    $todayStmt->execute([$userId]);
    $todayCompletions = $todayStmt->fetch()['today_completions'] ?? 0;
    
    // Get active challenges
    $challengesStmt = $db->prepare("
        SELECT 
            c.id,
            c.title,
            c.description,
            c.target_value,
            c.unit,
            c.eco_points_reward,
            c.end_date,
            cp.progress,
            cp.completed,
            DATEDIFF(c.end_date, CURDATE()) as days_remaining
        FROM challenges c
        INNER JOIN challenge_participants cp ON c.id = cp.challenge_id
        WHERE cp.user_id = ? 
            AND c.is_active = 1 
            AND c.end_date >= CURDATE()
            AND cp.completed = 0
        ORDER BY c.end_date ASC
        LIMIT 3
    ");
    $challengesStmt->execute([$userId]);
    $activeChallenges = $challengesStmt->fetchAll();
    
    // Get recent achievements/completions
    $recentStmt = $db->prepare("
        SELECT 
            h.title as habit_title,
            hc.completed_date,
            hc.eco_points_earned,
            hc.notes
        FROM habit_completions hc
        INNER JOIN user_habits h ON hc.habit_id = h.id
        WHERE hc.user_id = ?
        ORDER BY hc.completed_date DESC, hc.created_at DESC
        LIMIT 5
    ");
    $recentStmt->execute([$userId]);
    $recentCompletions = $recentStmt->fetchAll();
    
    // Get category breakdown
    $categoryStmt = $db->prepare("
        SELECT 
            hcat.name as category_name,
            hcat.color,
            COUNT(hc.id) as completions,
            SUM(hc.eco_points_earned) as total_points
        FROM habit_completions hc
        INNER JOIN user_habits h ON hc.habit_id = h.id
        INNER JOIN habit_categories hcat ON h.category_id = hcat.id
        WHERE hc.user_id = ? 
            AND hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY hcat.id, hcat.name, hcat.color
        ORDER BY total_points DESC
    ");
    $categoryStmt->execute([$userId]);
    $categoryBreakdown = $categoryStmt->fetchAll();
    
    // Prepare response data
    $dashboardData = [
        'user' => $userStats,
        'stats' => [
            'current_streak' => $currentStreak,
            'monthly_points' => (int)$monthlyPoints,
            'total_habits' => count($weeklyHabits),
            'completed_this_week' => array_sum(array_column($weeklyHabits, 'completions_this_week')),
            'completed_today' => (int)$todayCompletions
        ],
        'weekly_habits' => $weeklyHabits,
        'trends' => $trends,
        'active_challenges' => $activeChallenges,
        'recent_completions' => $recentCompletions,
        'category_breakdown' => $categoryBreakdown
    ];
    
    successResponse($dashboardData, 'Dashboard data retrieved successfully');
    
} catch (Exception $e) {
    error_log("Dashboard API error: " . $e->getMessage());
    errorResponse('Failed to retrieve dashboard data', 500);
}
?>