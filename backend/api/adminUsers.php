<?php
require_once '../utils/session.php';
require_once '../config/db.php';

// Require admin authentication
requireAdmin();

header('Content-Type: application/json');

try {
    $db = getDB();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['user_id'])) {
        $userId = (int)$_GET['user_id'];
        
        // Get user details with additional statistics
        $stmt = $db->prepare("
            SELECT 
                u.*,
                COUNT(DISTINCT uh.id) as total_habits,
                COUNT(DISTINCT hc.id) as total_completions,
                COUNT(DISTINCT cp.id) as challenges_joined,
                COUNT(DISTINCT CASE WHEN cp.completed = 1 THEN cp.id END) as challenges_completed,
                COUNT(DISTINCT cp_posts.id) as community_posts,
                MAX(hc.completed_date) as last_habit_completion,
                (
                    SELECT COUNT(*)
                    FROM habit_completions hc2 
                    WHERE hc2.user_id = u.id 
                    AND hc2.completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                ) as completions_last_7_days,
                (
                    SELECT COUNT(*)
                    FROM habit_completions hc3 
                    WHERE hc3.user_id = u.id 
                    AND hc3.completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                ) as completions_last_30_days,
                (
                    SELECT SUM(eco_points_earned)
                    FROM habit_completions hc4
                    WHERE hc4.user_id = u.id
                ) as total_eco_points_earned,
                (
                    SELECT COUNT(*)
                    FROM post_likes pl 
                    JOIN community_posts cp_liked ON pl.post_id = cp_liked.id
                    WHERE cp_liked.user_id = u.id
                ) as total_likes_received,
                (
                    SELECT COUNT(*)
                    FROM post_comments pc
                    WHERE pc.user_id = u.id
                ) as total_comments_made
            FROM users u
            LEFT JOIN user_habits uh ON u.id = uh.user_id AND uh.is_active = 1
            LEFT JOIN habit_completions hc ON u.id = hc.user_id
            LEFT JOIN challenge_participants cp ON u.id = cp.user_id
            LEFT JOIN community_posts cp_posts ON u.id = cp_posts.user_id AND cp_posts.is_active = 1
            WHERE u.id = ?
            GROUP BY u.id
        ");
        
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            exit;
        }
        
        // Get recent habit completions
        $stmt = $db->prepare("
            SELECT 
                hc.completed_date, 
                hc.eco_points_earned, 
                uh.title, 
                hc.notes,
                hcat.name as category_name,
                hcat.icon as category_icon
            FROM habit_completions hc
            JOIN user_habits uh ON hc.habit_id = uh.id
            JOIN habit_categories hcat ON uh.category_id = hcat.id
            WHERE hc.user_id = ?
            ORDER BY hc.completed_date DESC, hc.created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$userId]);
        $recentCompletions = $stmt->fetchAll();
        
        // Get user's active challenges
        $stmt = $db->prepare("
            SELECT 
                c.title, 
                c.description, 
                cp.progress, 
                cp.joined_at, 
                cp.completed, 
                c.eco_points_reward,
                c.end_date,
                DATEDIFF(c.end_date, CURDATE()) as days_remaining
            FROM challenge_participants cp
            JOIN challenges c ON cp.challenge_id = c.id
            WHERE cp.user_id = ? AND c.is_active = 1
            ORDER BY cp.joined_at DESC
            LIMIT 10
        ");
        $stmt->execute([$userId]);
        $activeChallenges = $stmt->fetchAll();
        
        // Get user's habits breakdown by category
        $stmt = $db->prepare("
            SELECT 
                hcat.name as category_name,
                hcat.icon as category_icon,
                hcat.color as category_color,
                COUNT(uh.id) as habit_count,
                COALESCE(SUM(hc.eco_points_earned), 0) as total_points_from_category
            FROM habit_categories hcat
            LEFT JOIN user_habits uh ON hcat.id = uh.category_id AND uh.user_id = ? AND uh.is_active = 1
            LEFT JOIN habit_completions hc ON uh.id = hc.habit_id
            GROUP BY hcat.id, hcat.name, hcat.icon, hcat.color
            ORDER BY habit_count DESC, total_points_from_category DESC
        ");
        $stmt->execute([$userId]);
        $categoryBreakdown = $stmt->fetchAll();
        
        // Get user's community activity
        $stmt = $db->prepare("
            SELECT 
                cp.title,
                cp.content,
                cp.post_type,
                cp.category,
                cp.likes_count,
                cp.comments_count,
                cp.created_at
            FROM community_posts cp
            WHERE cp.user_id = ? AND cp.is_active = 1
            ORDER BY cp.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$userId]);
        $communityPosts = $stmt->fetchAll();
        
        // Get user achievements (if any earned)
        $stmt = $db->prepare("
            SELECT 
                a.name,
                a.description,
                a.icon,
                a.eco_points_reward,
                ua.earned_at
            FROM user_achievements ua
            JOIN achievements a ON ua.achievement_id = a.id
            WHERE ua.user_id = ?
            ORDER BY ua.earned_at DESC
        ");
        $stmt->execute([$userId]);
        $userAchievements = $stmt->fetchAll();
        
        // Prepare response
        $response = [
            'success' => true,
            'data' => [
                'user' => $user,
                'stats' => [
                    'total_habits' => $stats['total_habits'] ?? 0,
                    'active_habits' => $stats['active_habits'] ?? 0,
                    'habits_completed' => $stats['habits_completed'] ?? 0,
                    'current_streak' => $stats['current_streak'] ?? 0,
                    'longest_streak' => $stats['longest_streak'] ?? 0,
                    'total_eco_points_earned' => $stats['total_eco_points_earned'] ?? 0,
                    'challenges_joined' => $stats['challenges_joined'] ?? 0,
                    'challenges_completed' => $stats['challenges_completed'] ?? 0,
                    'community_posts' => $stats['community_posts'] ?? 0,
                    'total_likes_received' => $stats['total_likes_received'] ?? 0,
                    'total_comments_made' => $stats['total_comments_made'] ?? 0,
                    'achievements_earned' => $stats['achievements_earned'] ?? 0
                ],
                'recent_completions' => $recentCompletions,
                'active_challenges' => $activeChallenges,
                'category_breakdown' => $categoryBreakdown,
                'community_posts' => $communityPosts,
                'achievements' => $userAchievements
            ]
        ];
        
        echo json_encode($response);
        
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid request']);
    }
    
} catch (Exception $e) {
    error_log("Admin user API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
?>