<?php
// Profile API endpoint - Fixed version without last_login
require_once '../utils/session.php';
require_once '../config/db.php';
require_once '../utils/response.php';

// Require authentication
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

try {
    $userId = getCurrentUserId();
    $db = getDB();
    
    // Get user basic information - FIXED: removed last_login column
    $stmt = $db->prepare("
        SELECT 
            id, username, email, first_name, last_name, avatar_url,
            eco_score, total_habits_completed, streak_days,
            created_at, role
        FROM users 
        WHERE id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Get user habits count and completion stats
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_habits,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_habits
        FROM user_habits 
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $habitStats = $stmt->fetch();
    
    // Get user habit progress (recent habits with completion rates)
    $stmt = $db->prepare("
        SELECT 
            uh.id, uh.title, uh.description, uh.category_id, uh.target_frequency,
            cat.name as category_name, cat.icon,
            COUNT(comp.id) as completions_this_month,
            CASE 
                WHEN uh.target_frequency = 'daily' THEN 30
                WHEN uh.target_frequency = 'weekly' THEN 4
                ELSE 1
            END as target_this_month,
            COALESCE(
                ROUND((COUNT(comp.id) / CASE 
                    WHEN uh.target_frequency = 'daily' THEN 30
                    WHEN uh.target_frequency = 'weekly' THEN 4
                    ELSE 1
                END) * 100), 
                0
            ) as completion_rate,
            MAX(comp.completed_date) as last_completed,
            (
                SELECT COUNT(*)
                FROM habit_completions hc2
                WHERE hc2.habit_id = uh.id 
                AND hc2.user_id = ?
                AND hc2.completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ) as recent_streak
        FROM user_habits uh
        LEFT JOIN habit_categories cat ON uh.category_id = cat.id
        LEFT JOIN habit_completions comp ON uh.id = comp.habit_id 
            AND comp.user_id = ?
            AND MONTH(comp.completed_date) = MONTH(CURDATE()) 
            AND YEAR(comp.completed_date) = YEAR(CURDATE())
        WHERE uh.user_id = ? AND uh.is_active = 1
        GROUP BY uh.id, uh.title, uh.description, uh.category_id, uh.target_frequency, cat.name, cat.icon
        ORDER BY completion_rate DESC, uh.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$userId, $userId, $userId]);
    $habits = $stmt->fetchAll();
    
    // Process habits to add icon and streak info
    foreach ($habits as &$habit) {
        $habit['icon'] = $habit['icon'] ?: '🌱';
        $habit['streak_days'] = $habit['recent_streak'] ?: 0;
    }
    
    // Get challenges completed
    $stmt = $db->prepare("
        SELECT COUNT(*) as completed_challenges
        FROM challenge_participants cp
        WHERE cp.user_id = ? AND cp.completed = 1
    ");
    $stmt->execute([$userId]);
    $challengeStats = $stmt->fetch();
    
    // Get recent activity
    $stmt = $db->prepare("
        SELECT 
            'habit' as type,
            CONCAT('Completed \"', uh.title, '\"') as description,
            hc.eco_points_earned as points,
            hc.created_at,
            hc.completed_date
        FROM habit_completions hc
        JOIN user_habits uh ON hc.habit_id = uh.id
        WHERE hc.user_id = ?
        
        UNION ALL
        
        SELECT 
            'challenge' as type,
            CONCAT('Joined challenge \"', c.title, '\"') as description,
            0 as points,
            cp.joined_at as created_at,
            cp.joined_at as completed_date
        FROM challenge_participants cp
        JOIN challenges c ON cp.challenge_id = c.id
        WHERE cp.user_id = ?
        
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$userId, $userId]);
    $recentActivity = $stmt->fetchAll();
    
    // Format activity dates
    foreach ($recentActivity as &$activity) {
        $activity['created_at'] = date('M j, g:i A', strtotime($activity['created_at']));
    }
    
    // Calculate some additional stats
    $carbonSaved = round($user['eco_score'] * 0.1, 1); // Rough calculation
    $waterSaved = round($user['total_habits_completed'] * 2.5, 1);
    $wasteDiverted = round($user['total_habits_completed'] * 0.8, 1);
    
    // Calculate weekly and monthly points
    $stmt = $db->prepare("
        SELECT 
            SUM(CASE WHEN hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN hc.eco_points_earned ELSE 0 END) as weekly_points,
            SUM(CASE WHEN MONTH(hc.completed_date) = MONTH(CURDATE()) AND YEAR(hc.completed_date) = YEAR(CURDATE()) THEN hc.eco_points_earned ELSE 0 END) as monthly_points
        FROM habit_completions hc
        WHERE hc.user_id = ?
    ");
    $stmt->execute([$userId]);
    $pointStats = $stmt->fetch();
    
    // Get user rank (simplified)
    $stmt = $db->prepare("
        SELECT COUNT(*) + 1 as rank
        FROM users 
        WHERE eco_score > ? AND role != 'admin'
    ");
    $stmt->execute([$user['eco_score']]);
    $rankData = $stmt->fetch();
    
    // Determine user level based on eco score
    $level = 'Beginner';
    if ($user['eco_score'] >= 1000) $level = 'Master';
    elseif ($user['eco_score'] >= 500) $level = 'Expert';
    elseif ($user['eco_score'] >= 200) $level = 'Advanced';
    elseif ($user['eco_score'] >= 50) $level = 'Intermediate';
    
    // Mock achievements data
    $achievements = [
        ['id' => 1, 'name' => 'First Steps', 'description' => 'Complete your first habit', 'icon' => '👶', 'unlocked' => count($habits) > 0, 'date_unlocked' => $user['created_at']],
        ['id' => 2, 'name' => 'Habit Hero', 'description' => 'Complete 10 habits', 'icon' => '🦸', 'unlocked' => $user['total_habits_completed'] >= 10, 'date_unlocked' => null],
        ['id' => 3, 'name' => 'Streak Master', 'description' => 'Maintain a 7-day streak', 'icon' => '🔥', 'unlocked' => $user['streak_days'] >= 7, 'date_unlocked' => null],
        ['id' => 4, 'name' => 'Eco Warrior', 'description' => 'Reach 100 eco points', 'icon' => '🌟', 'unlocked' => $user['eco_score'] >= 100, 'date_unlocked' => null],
        ['id' => 5, 'name' => 'Green Champion', 'description' => 'Complete 50 habits', 'icon' => '🏆', 'unlocked' => $user['total_habits_completed'] >= 50, 'date_unlocked' => null],
        ['id' => 6, 'name' => 'Nature Lover', 'description' => 'Join for 30 days', 'icon' => '💚', 'unlocked' => strtotime($user['created_at']) <= strtotime('-30 days'), 'date_unlocked' => null],
        ['id' => 7, 'name' => 'Community Builder', 'description' => 'Share 5 posts', 'icon' => '🤝', 'unlocked' => false, 'date_unlocked' => null],
        ['id' => 8, 'name' => 'Challenge Conqueror', 'description' => 'Complete 3 challenges', 'icon' => '⚔️', 'unlocked' => $challengeStats['completed_challenges'] >= 3, 'date_unlocked' => null]
    ];
    
    // Mock journey timeline data
    $journey = [];
    if ($user['total_habits_completed'] > 0) {
        $journey[] = [
            'title' => 'First Habit Completed',
            'description' => 'You completed your very first eco-friendly habit!',
            'icon' => '🎯',
            'date' => date('M j, Y', strtotime($user['created_at'] . ' +1 day')),
            'points' => 10
        ];
    }
    
    if ($user['streak_days'] >= 7) {
        $journey[] = [
            'title' => 'Week Streak Achieved',
            'description' => 'Maintained a consistent habit streak for a full week.',
            'icon' => '🔥',
            'date' => date('M j, Y', strtotime('-' . ($user['streak_days'] - 7) . ' days')),
            'points' => 25
        ];
    }
    
    if ($challengeStats['completed_challenges'] > 0) {
        $journey[] = [
            'title' => 'Challenge Completed',
            'description' => 'Successfully completed your first community challenge.',
            'icon' => '🏆',
            'date' => date('M j, Y', strtotime('-14 days')),
            'points' => 50
        ];
    }
    
    // Prepare response data
    $profileData = [
        'name' => trim($user['first_name'] . ' ' . $user['last_name']) ?: $user['username'],
        'username' => $user['username'],
        'email' => $user['email'],
        'avatar_url' => $user['avatar_url'], // Profile picture URL
        'member_since' => date('Y', strtotime($user['created_at'])),
        'streak_days' => $user['streak_days'],
        'eco_points' => $user['eco_score'],
        'total_habits' => $habitStats['active_habits'] ?: 0,
        'challenges_completed' => $challengeStats['completed_challenges'] ?: 0,
        'carbon_saved' => $carbonSaved,
        'community_rank' => $rankData['rank'] ?: 1,
        'weekly_points' => $pointStats['weekly_points'] ?: 0,
        'monthly_points' => $pointStats['monthly_points'] ?: 0,
        'best_streak' => $user['streak_days'], // Could be calculated differently
        'level' => $level,
        'habits' => $habits,
        'achievements' => $achievements,
        'recent_activity' => $recentActivity,
        'journey' => array_reverse($journey), // Most recent first
        'impact' => [
            'reduction_percentage' => min(round(($user['eco_score'] / 500) * 100), 100),
            'water_saved' => $waterSaved,
            'waste_diverted' => $wasteDiverted
        ]
    ];
    
    successResponse($profileData, 'Profile data retrieved successfully');
    
} catch (Exception $e) {
    error_log("Profile API error: " . $e->getMessage());
    errorResponse('Failed to retrieve profile data: ' . $e->getMessage(), 500);
}
?>