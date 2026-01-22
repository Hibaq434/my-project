<?php
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/response.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    errorResponse('Admin access required', 403);
}

$db = getDB();

try {
    $db = getDB();
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'get_all';
        
        if ($action === 'get_all') {
            // Get all challenges with participant statistics
            $stmt = $db->prepare("
                SELECT 
                    c.*,
                    COUNT(DISTINCT cp.user_id) as participant_count,
                    COUNT(CASE WHEN cp.completed = 1 THEN 1 END) as completion_count
                FROM challenges c
                LEFT JOIN challenge_participants cp ON c.id = cp.challenge_id
                GROUP BY c.id
                ORDER BY c.created_at DESC
            ");
            $stmt->execute();
            $challenges = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            successResponse($challenges, 'Challenges loaded successfully');
            
        } elseif ($action === 'get_details' && isset($_GET['challenge_id'])) {
            $challengeId = (int)$_GET['challenge_id'];
            
            // Get challenge details
            $stmt = $db->prepare("
                SELECT c.*, 
                       COUNT(DISTINCT cp.user_id) as participant_count,
                       COUNT(CASE WHEN cp.completed = 1 THEN 1 END) as completion_count
                FROM challenges c
                LEFT JOIN challenge_participants cp ON c.id = cp.challenge_id
                WHERE c.id = ?
                GROUP BY c.id
            ");
            $stmt->execute([$challengeId]);
            $challenge = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$challenge) {
                errorResponse('Challenge not found', 404);
                return;
            }
            
            // Get participants
            $stmt = $db->prepare("
                SELECT 
                    cp.*,
                    u.first_name,
                    u.last_name,
                    u.email
                FROM challenge_participants cp
                JOIN users u ON cp.user_id = u.id
                WHERE cp.challenge_id = ?
                ORDER BY cp.joined_at DESC
            ");
            $stmt->execute([$challengeId]);
            $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get recent activity
            $stmt = $db->prepare("
                SELECT 
                    cp.progress,
                    cp.completed,
                    cp.completed_at,
                    cp.joined_at,
                    u.first_name,
                    u.last_name
                FROM challenge_participants cp
                JOIN users u ON cp.user_id = u.id
                WHERE cp.challenge_id = ?
                ORDER BY COALESCE(cp.completed_at, cp.joined_at) DESC
                LIMIT 10
            ");
            $stmt->execute([$challengeId]);
            $recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $result = [
                'challenge' => $challenge,
                'participants' => $participants,
                'recent_activity' => $recentActivity
            ];
            
            successResponse($result, 'Challenge details loaded successfully');
            
        } else {
            errorResponse('Invalid action', 400);
        }
        
    } elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        
        if ($action === 'create') {
            // Validate required fields
            $requiredFields = ['title', 'description', 'start_date', 'end_date', 'challenge_type', 'target_value', 'eco_points_reward'];
            foreach ($requiredFields as $field) {
                if (empty($input[$field])) {
                    errorResponse("Field '$field' is required", 400);
                    return;
                }
            }
            
            $title = trim($input['title']);
            $description = trim($input['description']);
            $startDate = $input['start_date'];
            $endDate = $input['end_date'];
            $challengeType = $input['challenge_type'];
            $targetValue = (int)$input['target_value'];
            $unit = $input['unit'] ?? 'completions';
            $ecoPointsReward = (int)$input['eco_points_reward'];
            $isActive = isset($input['is_active']) ? (int)$input['is_active'] : 1;
            $createdBy = $_SESSION['user_id'];
            
            // Validate dates
            if (strtotime($startDate) >= strtotime($endDate)) {
                errorResponse('End date must be after start date', 400);
                return;
            }
            
            // Validate eco points range
            if ($ecoPointsReward < 1 || $ecoPointsReward > 1000) {
                errorResponse('Eco points must be between 1 and 1000', 400);
                return;
            }
            
            // Insert challenge
            $stmt = $db->prepare("
                INSERT INTO challenges (
                    title, description, start_date, end_date, challenge_type, 
                    target_value, unit, eco_points_reward, is_active, created_by, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $title, $description, $startDate, $endDate, $challengeType,
                $targetValue, $unit, $ecoPointsReward, $isActive, $createdBy
            ]);
            
            $challengeId = $db->lastInsertId();
            
            successResponse(['challenge_id' => $challengeId], 'Challenge created successfully');
            
        } elseif ($action === 'toggle_status') {
            if (empty($input['challenge_id'])) {
                errorResponse('Challenge ID is required', 400);
                return;
            }
            
            $challengeId = (int)$input['challenge_id'];
            $isActive = isset($input['is_active']) ? (int)$input['is_active'] : 0;
            
            $stmt = $db->prepare("UPDATE challenges SET is_active = ? WHERE id = ?");
            $stmt->execute([$isActive, $challengeId]);
            
            if ($stmt->rowCount() === 0) {
                errorResponse('Challenge not found', 404);
                return;
            }
            
            successResponse(null, 'Challenge status updated successfully');
            
        } elseif ($action === 'delete') {
            if (empty($input['challenge_id'])) {
                errorResponse('Challenge ID is required', 400);
                return;
            }
            
            $challengeId = (int)$input['challenge_id'];
            
            // Check if challenge has participants
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM challenge_participants WHERE challenge_id = ?");
            $stmt->execute([$challengeId]);
            $participantCount = $stmt->fetch()['count'];
            
            if ($participantCount > 0) {
                errorResponse('Cannot delete challenge with participants. Deactivate instead.', 400);
                return;
            }
            
            // Delete challenge
            $stmt = $db->prepare("DELETE FROM challenges WHERE id = ?");
            $stmt->execute([$challengeId]);
            
            if ($stmt->rowCount() === 0) {
                errorResponse('Challenge not found', 404);
                return;
            }
            
            successResponse(null, 'Challenge deleted successfully');
            
        } elseif ($action === 'update') {
            if (empty($input['challenge_id'])) {
                errorResponse('Challenge ID is required', 400);
                return;
            }
            
            $challengeId = (int)$input['challenge_id'];
            
            // Build update query dynamically based on provided fields
            $updateFields = [];
            $params = [];
            
            $allowedFields = [
                'title', 'description', 'start_date', 'end_date', 
                'challenge_type', 'target_value', 'unit', 'eco_points_reward', 
                'is_active'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    $updateFields[] = "$field = ?";
                    $params[] = $input[$field];
                }
            }
            
            if (empty($updateFields)) {
                errorResponse('No fields to update', 400);
                return;
            }
            
            $params[] = $challengeId;
            $sql = "UPDATE challenges SET " . implode(', ', $updateFields) . " WHERE id = ?";
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            
            if ($stmt->rowCount() === 0) {
                errorResponse('Challenge not found or no changes made', 404);
                return;
            }
            
            successResponse(null, 'Challenge updated successfully');
            
        } else {
            errorResponse('Invalid action', 400);
        }
        
    } else {
        errorResponse('Method not allowed', 405);
    }
    
} catch (PDOException $e) {
    error_log("Database error in adminChallenges.php: " . $e->getMessage());
    errorResponse('Database error occurred', 500);
    
} catch (Exception $e) {
    error_log("Error in adminChallenges.php: " . $e->getMessage());
    errorResponse('An error occurred: ' . $e->getMessage(), 500);
}
?>