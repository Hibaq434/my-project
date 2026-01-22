    <?php
/**
 * Add Habit API
 * Handles creation of new habits and habit completions
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../../mails/Mailer.php';

// Set content type for JSON response
header('Content-Type: application/json');

// Require authentication
requireAuth();

try {
    $userId = getCurrentUserId();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Handle GET request for retrieving habits
        $action = $_GET['action'] ?? 'get_habits';
        if ($action === 'get_habits') {
            getHabitsWithStats($userId);
        } elseif ($action === 'get_stats_data') {
            getStatsData($userId);
        } else {
            errorResponse('Invalid action specified');
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Check if this is a FormData request (multipart/form-data or with proof_type)
        if (isset($_POST['proof_type']) || isset($_FILES['proof_image'])) {
            // Handle proof submission (multipart form data or FormData with proof)
            $action = $_POST['action'] ?? '';
            
            if ($action === 'complete_habit') {
                completeHabitWithProof($userId, $_POST, $_FILES);
            } else {
                errorResponse('Invalid action specified');
            }
        } else {
            // Handle JSON requests
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                errorResponse('Invalid JSON data');
            }
            
            $action = $input['action'] ?? '';
            
            switch ($action) {
                case 'create_habit':
                    createHabit($userId, $input);
                    break;
                    
                case 'complete_habit':
                    completeHabit($userId, $input);
                    break;
                    
                case 'delete_habit':
                    deleteHabit($userId, $input);
                    break;
                    
                default:
                    errorResponse('Invalid action specified');
            }
        }
    } else {
        errorResponse('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    error_log("Add Habit API error: " . $e->getMessage());
    errorResponse('Operation failed', 500);
}

/**
 * Get user habits with completion status and stats
 */
function getHabitsWithStats($userId) {
    $db = getDB();
    
    // Get user stats
    $userStmt = $db->prepare("SELECT eco_score, streak_days FROM users WHERE id = ?");
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();
    
    // Ensure user exists
    if (!$user) {
        errorResponse('User not found');
    }
    
    // Get habits completed today
    $todayStmt = $db->prepare("
        SELECT COUNT(*) as completed_today 
        FROM habit_completions 
        WHERE user_id = ? AND completed_date = CURDATE()
    ");
    $todayStmt->execute([$userId]);
    $todayCount = $todayStmt->fetch()['completed_today'];
    
    // Calculate carbon saved based on eco_score (1 eco point = 0.1 kg CO2)
    $carbonSaved = round(($user['eco_score'] ?? 0) * 0.1, 2);
    
    // Get user habits with completion info
    $habitsStmt = $db->prepare("
        SELECT 
            h.id, h.title, h.description, h.target_frequency, h.eco_points, h.created_at,
            h.category_id, h.approval_status, h.approved_at, h.rejection_reason,
            c.name as category_name, c.color as category_color, c.icon as category_icon,
            (SELECT COUNT(*) FROM habit_completions hc WHERE hc.habit_id = h.id AND hc.completed_date = CURDATE()) as completed_today,
            (SELECT COUNT(*) FROM habit_completions hc WHERE hc.habit_id = h.id AND hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) as completed_this_week,
            (SELECT MAX(hc.completed_date) FROM habit_completions hc WHERE hc.habit_id = h.id) as last_completed,
            CASE 
                WHEN h.target_frequency = 'daily' THEN 
                    ROUND((SELECT COUNT(*) FROM habit_completions hc WHERE hc.habit_id = h.id AND hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) / 7 * 100)
                WHEN h.target_frequency = 'weekly' THEN 
                    ROUND((SELECT COUNT(*) FROM habit_completions hc WHERE hc.habit_id = h.id AND hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) * 100)
                ELSE 50
            END as weekly_progress
        FROM user_habits h
        INNER JOIN habit_categories c ON h.category_id = c.id
        WHERE h.user_id = ? AND h.is_active = 1
        ORDER BY h.approval_status DESC, c.name, h.title
    ");
    $habitsStmt->execute([$userId]);
    $habits = $habitsStmt->fetchAll();
    
    // Calculate current streak
    $streakStmt = $db->prepare("
        SELECT COUNT(*) as streak_days
        FROM (
            SELECT completed_date
            FROM habit_completions
            WHERE user_id = ? AND completed_date <= CURDATE()
            GROUP BY completed_date
            ORDER BY completed_date DESC
        ) daily_completions
        WHERE completed_date >= (
            SELECT CASE 
                WHEN COUNT(*) = 0 THEN CURDATE()
                WHEN COUNT(*) = 1 THEN completed_date
                ELSE (
                    SELECT MIN(date_gap.completed_date)
                    FROM (
                        SELECT completed_date, 
                               LAG(completed_date) OVER (ORDER BY completed_date DESC) as prev_date
                        FROM (
                            SELECT completed_date
                            FROM habit_completions
                            WHERE user_id = ? AND completed_date <= CURDATE()
                            GROUP BY completed_date
                            ORDER BY completed_date DESC
                        ) sub
                    ) date_gap
                    WHERE DATEDIFF(prev_date, completed_date) > 1
                    LIMIT 1
                )
            END
            FROM (
                SELECT completed_date
                FROM habit_completions
                WHERE user_id = ? AND completed_date <= CURDATE()
                GROUP BY completed_date
                ORDER BY completed_date DESC
            ) streak_calc
        )
    ");
    $streakStmt->execute([$userId, $userId, $userId]);
    $currentStreak = $streakStmt->fetch()['streak_days'];
    
    $stats = [
        'eco_points' => (int)($user['eco_score'] ?? 0),
        'streak_days' => (int)($currentStreak ?? 0),
        'completed_today' => (int)$todayCount,
        'carbon_saved' => (float)round($carbonSaved, 1)
    ];
    
    $data = [
        'habits' => $habits,
        'stats' => $stats
    ];
    
    successResponse($data, 'Habits retrieved successfully');
}

/**
 * Get statistical data for charts and analytics
 */
function getStatsData($userId) {
    $db = getDB();
    
    // Get weekly progress data (last 7 days)
    $weeklyStmt = $db->prepare("
        SELECT 
            DATE(completed_date) as date,
            COUNT(*) as completions,
            SUM(eco_points_earned) as points
        FROM habit_completions 
        WHERE user_id = ? 
        AND completed_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(completed_date)
        ORDER BY completed_date ASC
    ");
    $weeklyStmt->execute([$userId]);
    $weeklyData = $weeklyStmt->fetchAll();
    
    // Fill in missing days with 0 values
    $weeklyChart = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $dayName = date('D', strtotime("-$i days"));
        
        $found = false;
        foreach ($weeklyData as $day) {
            if ($day['date'] === $date) {
                $weeklyChart[] = [
                    'date' => $date,
                    'day' => $dayName,
                    'completions' => (int)$day['completions'],
                    'points' => (int)$day['points']
                ];
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $weeklyChart[] = [
                'date' => $date,
                'day' => $dayName,
                'completions' => 0,
                'points' => 0
            ];
        }
    }
    
    // Get category distribution
    $categoryStmt = $db->prepare("
        SELECT 
            c.name as category,
            c.color,
            c.icon,
            COUNT(DISTINCT h.id) as habit_count,
            COALESCE(SUM(CASE WHEN hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END), 0) as completions_last_30_days,
            COALESCE(SUM(hc.eco_points_earned), 0) as total_points
        FROM habit_categories c
        LEFT JOIN user_habits h ON c.id = h.category_id AND h.user_id = ? AND h.is_active = 1
        LEFT JOIN habit_completions hc ON h.id = hc.habit_id
        GROUP BY c.id, c.name, c.color, c.icon
        HAVING habit_count > 0
        ORDER BY completions_last_30_days DESC
    ");
    $categoryStmt->execute([$userId]);
    $categoryData = $categoryStmt->fetchAll();
    
    // Get monthly trends (last 30 days grouped by week)
    $monthlyStmt = $db->prepare("
        SELECT 
            WEEK(completed_date) as week_num,
            CONCAT('Week ', WEEK(completed_date) - WEEK(CURDATE()) + 4) as week_label,
            COUNT(*) as completions,
            SUM(eco_points_earned) as points
        FROM habit_completions 
        WHERE user_id = ? 
        AND completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY WEEK(completed_date)
        ORDER BY week_num DESC
        LIMIT 4
    ");
    $monthlyStmt->execute([$userId]);
    $monthlyData = array_reverse($monthlyStmt->fetchAll());
    
    // Get habit performance (top performing habits)
    $performanceStmt = $db->prepare("
        SELECT 
            h.title,
            h.eco_points,
            c.name as category,
            COUNT(hc.id) as total_completions,
            COUNT(CASE WHEN hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as week_completions,
            MAX(hc.completed_date) as last_completed,
            DATEDIFF(CURDATE(), MAX(hc.completed_date)) as days_since_last
        FROM user_habits h
        INNER JOIN habit_categories c ON h.category_id = c.id
        LEFT JOIN habit_completions hc ON h.id = hc.habit_id
        WHERE h.user_id = ? AND h.is_active = 1
        GROUP BY h.id, h.title, h.eco_points, c.name
        ORDER BY total_completions DESC, week_completions DESC
        LIMIT 10
    ");
    $performanceStmt->execute([$userId]);
    $performanceData = $performanceStmt->fetchAll();
    
    // Get overall stats
    $overallStmt = $db->prepare("
        SELECT 
            COUNT(DISTINCT h.id) as total_habits,
            COUNT(hc.id) as total_completions,
            COALESCE(SUM(hc.eco_points_earned), 0) as total_points_earned,
            COUNT(CASE WHEN hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as completions_this_week,
            COUNT(CASE WHEN hc.completed_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as completions_this_month
        FROM user_habits h
        LEFT JOIN habit_completions hc ON h.id = hc.habit_id
        WHERE h.user_id = ? AND h.is_active = 1
    ");
    $overallStmt->execute([$userId]);
    $overallStats = $overallStmt->fetch();
    
    $statsData = [
        'weekly_chart' => $weeklyChart,
        'category_distribution' => $categoryData,
        'monthly_trends' => $monthlyData,
        'habit_performance' => $performanceData,
        'overall_stats' => $overallStats
    ];
    
    successResponse($statsData, 'Stats data retrieved successfully');
}

/**
 * Create a new habit
 */
function createHabit($userId, $input) {
    $title = sanitizeInput($input['title'] ?? '');
    $description = sanitizeInput($input['description'] ?? '');
    $categoryId = (int)($input['category_id'] ?? 1);
    $targetFrequency = sanitizeInput($input['target_frequency'] ?? 'daily');
    $ecoPoints = (int)($input['eco_points'] ?? 10);
    
    // Validation
    if (empty($title)) {
        errorResponse('Habit title is required');
    }
    
    if (!in_array($targetFrequency, ['daily', 'weekly', 'monthly'])) {
        errorResponse('Invalid target frequency');
    }
    
    if ($ecoPoints < 1 || $ecoPoints > 100) {
        errorResponse('Eco points must be between 1 and 100');
    }
    
    $db = getDB();
    
    // Check if category exists
    $categoryStmt = $db->prepare("SELECT id FROM habit_categories WHERE id = ?");
    $categoryStmt->execute([$categoryId]);
    if (!$categoryStmt->fetch()) {
        errorResponse('Invalid category selected');
    }
    
    // Insert new habit with pending approval status
    $stmt = $db->prepare("
        INSERT INTO user_habits (user_id, category_id, title, description, target_frequency, eco_points, approval_status) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([$userId, $categoryId, $title, $description, $targetFrequency, $ecoPoints]);
    
    $habitId = $db->lastInsertId();
    
    // Get the created habit with category info
    $habitStmt = $db->prepare("
        SELECT 
            h.id, h.title, h.description, h.target_frequency, h.eco_points, h.created_at, h.approval_status,
            c.name as category_name, c.color as category_color, c.icon as category_icon
        FROM user_habits h
        INNER JOIN habit_categories c ON h.category_id = c.id
        WHERE h.id = ?
    ");
    $habitStmt->execute([$habitId]);
    $habit = $habitStmt->fetch();
    
    // Send email notification to user
    try {
        // Get user data
        $userStmt = $db->prepare("SELECT id, email, first_name, last_name FROM users WHERE id = ?");
        $userStmt->execute([$userId]);
        $userData = $userStmt->fetch();
        
        if ($userData) {
            $mailer = new Mailer();
            $emailSent = $mailer->sendHabitCreatedEmail($userData, $habit);
            
            if (!$emailSent) {
                error_log("Failed to send habit created email to: " . $userData['email']);
            }
        }
    } catch (Exception $mailError) {
        error_log("Habit created email error: " . $mailError->getMessage());
        // Continue even if email fails
    }
    
    successResponse($habit, 'Habit created and awaiting admin approval!');
}

/**
 * Mark a habit as completed
 */
function completeHabit($userId, $input) {
    $habitId = (int)($input['habit_id'] ?? 0);
    $completedDate = $input['completed_date'] ?? date('Y-m-d');
    $notes = sanitizeInput($input['notes'] ?? '');
    
    if ($habitId <= 0) {
        errorResponse('Invalid habit ID');
    }
    
    // Validate date format
    if (!DateTime::createFromFormat('Y-m-d', $completedDate)) {
        errorResponse('Invalid date format');
    }
    
    $db = getDB();
    
    // Check if habit belongs to user and is approved
    $habitStmt = $db->prepare("SELECT id, eco_points, approval_status FROM user_habits WHERE id = ? AND user_id = ? AND is_active = 1");
    $habitStmt->execute([$habitId, $userId]);
    $habit = $habitStmt->fetch();
    
    if (!$habit) {
        errorResponse('Habit not found or not accessible');
    }
    
    // Check if habit is approved
    if ($habit['approval_status'] !== 'approved') {
        errorResponse('This habit is awaiting admin approval and cannot be completed yet');
    }
    
    // Check if already completed for this date
    $checkStmt = $db->prepare("SELECT id FROM habit_completions WHERE user_id = ? AND habit_id = ? AND completed_date = ?");
    $checkStmt->execute([$userId, $habitId, $completedDate]);
    
    if ($checkStmt->fetch()) {
        errorResponse('Habit already completed for this date');
    }
    
    // Insert completion
    $insertStmt = $db->prepare("
        INSERT INTO habit_completions (user_id, habit_id, completed_date, notes, eco_points_earned) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $insertStmt->execute([$userId, $habitId, $completedDate, $notes, $habit['eco_points']]);
    
    // Update user stats
    $updateStmt = $db->prepare("
        UPDATE users SET 
            eco_score = eco_score + ?,
            total_habits_completed = total_habits_completed + 1,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    $updateStmt->execute([$habit['eco_points'], $userId]);
    
    // Update streak (check if user completed any habit yesterday)
    updateUserStreak($db, $userId);
    
    // Get updated user stats
    $userStatsStmt = $db->prepare("SELECT eco_score, streak_days, total_habits_completed FROM users WHERE id = ?");
    $userStatsStmt->execute([$userId]);
    $updatedUserStats = $userStatsStmt->fetch();
    
    // Count habits completed today
    $todayCountStmt = $db->prepare("SELECT COUNT(*) as count FROM habit_completions WHERE user_id = ? AND completed_date = CURDATE()");
    $todayCountStmt->execute([$userId]);
    $completedToday = $todayCountStmt->fetch()['count'];
    
    // Calculate total carbon saved (estimate: 1 eco point = 0.1 kg CO2)
    $carbonSaved = round($updatedUserStats['eco_score'] * 0.1, 2);
    
    $completionData = [
        'completion_id' => $db->lastInsertId(),
        'habit_id' => $habitId,
        'completed_date' => $completedDate,
        'eco_points_earned' => $habit['eco_points'],
        'notes' => $notes,
        'updated_stats' => [
            'eco_points' => (int)$updatedUserStats['eco_score'],
            'streak_days' => (int)$updatedUserStats['streak_days'],
            'completed_today' => (int)$completedToday,
            'total_habits_completed' => (int)$updatedUserStats['total_habits_completed'],
            'carbon_saved' => $carbonSaved
        ]
    ];
    
    successResponse($completionData, 'Habit completed successfully! +' . $habit['eco_points'] . ' eco points');
}

/**
 * Mark a habit as completed with proof (text and/or image)
 */
function completeHabitWithProof($userId, $postData, $files) {
    $habitId = (int)($postData['habit_id'] ?? 0);
    $completedDate = $postData['completed_date'] ?? date('Y-m-d');
    $proofType = $postData['proof_type'] ?? 'text';
    $proofText = sanitizeInput($postData['proof_text'] ?? '');
    
    if ($habitId <= 0) {
        errorResponse('Invalid habit ID');
    }
    
    // Validate date format
    if (!DateTime::createFromFormat('Y-m-d', $completedDate)) {
        errorResponse('Invalid date format');
    }
    
    // Validate proof type
    if (!in_array($proofType, ['text', 'image', 'both'])) {
        errorResponse('Invalid proof type');
    }
    
    // Validate proof content
    if (($proofType === 'text' || $proofType === 'both') && empty($proofText)) {
        errorResponse('Text proof is required');
    }
    
    if (($proofType === 'image' || $proofType === 'both') && 
        (empty($files['proof_image']) || empty($files['proof_image']['name']) || $files['proof_image']['error'] === UPLOAD_ERR_NO_FILE)) {
        errorResponse('Image proof is required');
    }
    
    $db = getDB();
    
    // Check if habit belongs to user and is approved
    $habitStmt = $db->prepare("SELECT id, eco_points, approval_status FROM user_habits WHERE id = ? AND user_id = ? AND is_active = 1");
    $habitStmt->execute([$habitId, $userId]);
    $habit = $habitStmt->fetch();
    
    if (!$habit) {
        errorResponse('Habit not found or not accessible');
    }
    
    // Check if habit is approved
    if ($habit['approval_status'] !== 'approved') {
        errorResponse('This habit is awaiting admin approval and cannot be completed yet');
    }
    
    // Check if already completed for this date
    $checkStmt = $db->prepare("SELECT id FROM habit_completions WHERE user_id = ? AND habit_id = ? AND completed_date = ?");
    $checkStmt->execute([$userId, $habitId, $completedDate]);
    
    if ($checkStmt->fetch()) {
        errorResponse('Habit already completed for this date');
    }
    
    // Handle image upload if provided
    $proofImagePath = null;
    if (!empty($files['proof_image']['name']) && ($proofType === 'image' || $proofType === 'both')) {
        $uploadResult = uploadProofImage($files['proof_image'], $userId);
        if ($uploadResult['success']) {
            $proofImagePath = $uploadResult['path'];
        } else {
            errorResponse($uploadResult['error'] ?? 'Failed to upload image');
        }
    }
    
    // Insert completion with proof
    $insertStmt = $db->prepare("
        INSERT INTO habit_completions (user_id, habit_id, completed_date, notes, proof_type, proof_text, proof_image, eco_points_earned) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $notes = 'Completed with proof';
    $insertStmt->execute([$userId, $habitId, $completedDate, $notes, $proofType, $proofText, $proofImagePath, $habit['eco_points']]);
    
    // Update user stats
    $updateStmt = $db->prepare("
        UPDATE users SET 
            eco_score = eco_score + ?,
            total_habits_completed = total_habits_completed + 1,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    $updateStmt->execute([$habit['eco_points'], $userId]);
    
    // Update streak (check if user completed any habit yesterday)
    updateUserStreak($db, $userId);
    
    // Get updated user stats
    $userStatsStmt = $db->prepare("SELECT eco_score, streak_days, total_habits_completed FROM users WHERE id = ?");
    $userStatsStmt->execute([$userId]);
    $updatedUserStats = $userStatsStmt->fetch();
    
    // Count habits completed today
    $todayCountStmt = $db->prepare("SELECT COUNT(*) as count FROM habit_completions WHERE user_id = ? AND completed_date = CURDATE()");
    $todayCountStmt->execute([$userId]);
    $completedToday = $todayCountStmt->fetch()['count'];
    
    // Calculate total carbon saved (estimate: 1 eco point = 0.1 kg CO2)
    $carbonSaved = round($updatedUserStats['eco_score'] * 0.1, 2);
    
    $completionData = [
        'completion_id' => $db->lastInsertId(),
        'habit_id' => $habitId,
        'completed_date' => $completedDate,
        'eco_points_earned' => $habit['eco_points'],
        'proof_type' => $proofType,
        'proof_text' => $proofText,
        'proof_image' => $proofImagePath,
        'updated_stats' => [
            'eco_points' => (int)$updatedUserStats['eco_score'],
            'streak_days' => (int)$updatedUserStats['streak_days'],
            'completed_today' => (int)$completedToday,
            'total_habits_completed' => (int)$updatedUserStats['total_habits_completed'],
            'carbon_saved' => $carbonSaved
        ]
    ];
    
    successResponse($completionData, 'Habit completed successfully with proof! +' . $habit['eco_points'] . ' eco points');
}

/**
 * Upload proof image
 */
function uploadProofImage($file, $userId) {
    // Validate file
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File too large. Maximum size is 5MB.'];
    }
    
    // Create upload directory if it doesn't exist
    $uploadDir = __DIR__ . '/../../public/assets/uploads/proof/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'proof_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $uploadPath = $uploadDir . $filename;
    $relativePath = 'assets/uploads/proof/' . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'path' => $relativePath];
    } else {
        return ['success' => false, 'error' => 'Failed to save uploaded file.'];
    }
}

/**
 * Delete a habit
 */
function deleteHabit($userId, $input) {
    $habitId = (int)($input['habit_id'] ?? 0);
    
    if ($habitId <= 0) {
        errorResponse('Invalid habit ID');
    }
    
    $db = getDB();
    
    // Check if habit exists and belongs to user
    $checkStmt = $db->prepare("
        SELECT id, title, approval_status 
        FROM user_habits 
        WHERE id = ? AND user_id = ?
    ");
    $checkStmt->execute([$habitId, $userId]);
    $habit = $checkStmt->fetch();
    
    if (!$habit) {
        errorResponse('Habit not found or you do not have permission to delete it');
    }
    
    // Only allow deletion of rejected habits
    if ($habit['approval_status'] !== 'rejected') {
        errorResponse('Only rejected habits can be deleted');
    }
    
    // Delete the habit (this will cascade delete related completions due to foreign key)
    $deleteStmt = $db->prepare("DELETE FROM user_habits WHERE id = ? AND user_id = ?");
    $deleteStmt->execute([$habitId, $userId]);
    
    successResponse([
        'habit_id' => $habitId,
        'deleted' => true
    ], 'Habit deleted successfully');
}

/**
 * Update user streak based on consecutive days of habit completion
 */
function updateUserStreak($db, $userId) {
    // Get all unique completion dates in descending order
    $datesStmt = $db->prepare("
        SELECT DISTINCT completed_date 
        FROM habit_completions 
        WHERE user_id = ? 
        ORDER BY completed_date DESC
    ");
    $datesStmt->execute([$userId]);
    $completionDates = $datesStmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($completionDates)) {
        // No completions, set streak to 0
        $updateStreakStmt = $db->prepare("UPDATE users SET streak_days = 0 WHERE id = ?");
        $updateStreakStmt->execute([$userId]);
        return;
    }
    
    $streak = 0;
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    // Check if most recent completion is today or yesterday
    $mostRecentDate = $completionDates[0];
    
    if ($mostRecentDate !== $today && $mostRecentDate !== $yesterday) {
        // Streak is broken - most recent completion is neither today nor yesterday
        $updateStreakStmt = $db->prepare("UPDATE users SET streak_days = 0 WHERE id = ?");
        $updateStreakStmt->execute([$userId]);
        return;
    }
    
    // Count consecutive days
    $expectedDate = new DateTime($mostRecentDate);
    foreach ($completionDates as $dateStr) {
        $currentDate = new DateTime($dateStr);
        
        if ($currentDate->format('Y-m-d') === $expectedDate->format('Y-m-d')) {
            $streak++;
            // Move to previous day
            $expectedDate->modify('-1 day');
        } else {
            // Gap found, stop counting
            break;
        }
    }
    
    // Update streak in database
    $updateStreakStmt = $db->prepare("UPDATE users SET streak_days = ? WHERE id = ?");
    $updateStreakStmt->execute([$streak, $userId]);
}
?>