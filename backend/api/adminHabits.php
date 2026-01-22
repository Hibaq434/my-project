<?php
require_once '../utils/session.php';
require_once '../config/db.php';

// Require admin authentication
requireAdmin();

// Set content type to JSON
header('Content-Type: application/json');

try {
    if (!isset($_GET['habit_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Habit ID is required']);
        exit;
    }

    $habitId = (int)$_GET['habit_id'];
    $db = getDB();

    // Get habit details with user and category information
    $stmt = $db->prepare("
        SELECT 
            uh.*,
            u.first_name,
            u.last_name,
            u.username,
            u.email,
            u.eco_score,
            u.total_habits_completed,
            u.streak_days,
            hc.name as category_name,
            hc.icon as category_icon,
            hc.color as category_color,
            hc.description as category_description
        FROM user_habits uh
        JOIN users u ON uh.user_id = u.id
        JOIN habit_categories hc ON uh.category_id = hc.id
        WHERE uh.id = ?
    ");
    $stmt->execute([$habitId]);
    $habit = $stmt->fetch();

    if (!$habit) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Habit not found']);
        exit;
    }

    // Get recent completions (last 10)
    $stmt = $db->prepare("
        SELECT 
            completed_date,
            notes,
            eco_points_earned,
            created_at
        FROM habit_completions 
        WHERE habit_id = ? 
        ORDER BY completed_date DESC 
        LIMIT 10
    ");
    $stmt->execute([$habitId]);
    $recentCompletions = $stmt->fetchAll();

    // Get completion statistics
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_completions,
            SUM(eco_points_earned) as total_points_earned,
            MIN(completed_date) as first_completion,
            MAX(completed_date) as last_completion,
            COUNT(CASE WHEN completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as completions_last_7_days,
            COUNT(CASE WHEN completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as completions_last_30_days
        FROM habit_completions 
        WHERE habit_id = ?
    ");
    $stmt->execute([$habitId]);
    $stats = $stmt->fetch();

    // Get completion streak information
    $stmt = $db->prepare("
        SELECT completed_date 
        FROM habit_completions 
        WHERE habit_id = ? 
        ORDER BY completed_date DESC
    ");
    $stmt->execute([$habitId]);
    $allCompletions = $stmt->fetchAll();

    // Calculate current streak
    $currentStreak = 0;
    if (!empty($allCompletions)) {
        $today = new DateTime();
        $yesterday = new DateTime();
        $yesterday->sub(new DateInterval('P1D'));
        
        foreach ($allCompletions as $completion) {
            $completionDate = new DateTime($completion['completed_date']);
            $daysDiff = $today->diff($completionDate)->days;
            
            if ($daysDiff == $currentStreak) {
                $currentStreak++;
            } elseif ($daysDiff == $currentStreak + 1 && $currentStreak == 0) {
                // Yesterday's completion counts for streak
                $currentStreak = 1;
            } else {
                break;
            }
        }
    }

    // Get monthly completion data for chart (last 12 months)
    $stmt = $db->prepare("
        SELECT 
            DATE_FORMAT(completed_date, '%Y-%m') as month,
            COUNT(*) as completions,
            SUM(eco_points_earned) as points_earned
        FROM habit_completions 
        WHERE habit_id = ? AND completed_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(completed_date, '%Y-%m')
        ORDER BY month DESC
    ");
    $stmt->execute([$habitId]);
    $monthlyData = $stmt->fetchAll();

    // Calculate completion rate (if daily habit)
    $completionRate = 0;
    if ($habit['target_frequency'] === 'daily' && $stats['first_completion']) {
        $firstDate = new DateTime($stats['first_completion']);
        $lastDate = $stats['last_completion'] ? new DateTime($stats['last_completion']) : new DateTime();
        $daysBetween = $firstDate->diff($lastDate)->days + 1;
        $completionRate = $daysBetween > 0 ? round(($stats['total_completions'] / $daysBetween) * 100, 1) : 0;
    }

    $response = [
        'success' => true,
        'data' => [
            'habit' => $habit,
            'recent_completions' => $recentCompletions,
            'statistics' => array_merge($stats, [
                'current_streak' => $currentStreak,
                'completion_rate' => $completionRate
            ]),
            'monthly_data' => $monthlyData
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    error_log("Admin habit details error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
?>