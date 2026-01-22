<?php
/**
 * Challenges API
 * Handles challenge data and user participation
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

// Allow GET and POST requests
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'])) {
    errorResponse('Method not allowed', 405);
}

// Require authentication
requireAuth();

try {
    $userId = getCurrentUserId();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'get_challenges';
        if ($action === 'get_users') {
            getUsers($userId);
        } else {
            getChallenges($userId);
        }
    } else {
        handleChallengeAction($userId);
    }
    
} catch (Exception $e) {
    error_log("Challenges API error: " . $e->getMessage());
    errorResponse('Operation failed', 500);
}

/**
 * Get challenges data
 */
function getChallenges($userId) {
    $db = getDB();
    
    // Get active challenges with user participation status
    // Filter based on challenge type:
    // - individual: only creator can see
    // - community: everyone can see
    // - team: only creator and invited members can see
    $challengesStmt = $db->prepare("
        SELECT 
            c.id,
            c.title,
            c.description,
            c.challenge_type as category,
            c.created_by,
            CASE 
                WHEN c.eco_points_reward >= 400 THEN 'gold'
                WHEN c.eco_points_reward >= 200 THEN 'silver'
                ELSE 'bronze'
            END as difficulty,
            c.eco_points_reward as eco_points,
            c.target_value,
            c.unit,
            c.start_date,
            c.end_date,
            c.created_at,
            DATEDIFF(c.end_date, CURDATE()) as days_left,
            COUNT(DISTINCT cp.user_id) as participants,
            (SELECT COUNT(*) FROM challenge_participants cp2 WHERE cp2.challenge_id = c.id AND cp2.user_id = ?) as is_joined,
            COALESCE(cp_user.progress, 0) as progress
        FROM challenges c
        LEFT JOIN challenge_participants cp ON c.id = cp.challenge_id
        LEFT JOIN challenge_participants cp_user ON c.id = cp_user.challenge_id AND cp_user.user_id = ?
        LEFT JOIN challenge_team_members ctm ON c.id = ctm.challenge_id AND ctm.user_id = ?
        WHERE c.is_active = 1 
            AND c.end_date >= CURDATE()
            AND (
                c.challenge_type = 'community'
                OR (c.challenge_type = 'individual' AND c.created_by = ?)
                OR (c.challenge_type = 'team' AND (c.created_by = ? OR ctm.user_id IS NOT NULL))
            )
        GROUP BY c.id, cp_user.progress, c.created_by
        ORDER BY c.created_at DESC
    ");
    $challengesStmt->execute([$userId, $userId, $userId, $userId, $userId]);
    $challenges = $challengesStmt->fetchAll();
    
    // Get user's active challenges
    $myChallengesStmt = $db->prepare("
        SELECT 
            c.id, c.title, c.description, c.eco_points_reward as eco_points, c.end_date,
            DATEDIFF(c.end_date, CURDATE()) as days_left,
            cp.progress as user_progress,
            cp.approval_status,
            CASE WHEN cp.completed = 1 THEN 'completed' ELSE 'active' END as status,
            cp.joined_at
        FROM challenges c
        INNER JOIN challenge_participants cp ON c.id = cp.challenge_id
        WHERE cp.user_id = ? AND c.is_active = 1 AND c.end_date >= CURDATE()
        ORDER BY cp.joined_at DESC
    ");
    $myChallengesStmt->execute([$userId]);
    $myChallenges = $myChallengesStmt->fetchAll();
    
    // Get recent participants for each challenge (for display)
    foreach ($challenges as &$challenge) {
        $participantsStmt = $db->prepare("
            SELECT u.username as name
            FROM challenge_participants cp
            INNER JOIN users u ON cp.user_id = u.id
            WHERE cp.challenge_id = ?
            ORDER BY cp.joined_at DESC
            LIMIT 3
        ");
        $participantsStmt->execute([$challenge['id']]);
        $challenge['recent_participants'] = $participantsStmt->fetchAll();
    }
    
    $data = [
        'challenges' => $challenges,
        'my_challenges' => $myChallenges
    ];
    
    successResponse($data, 'Challenges data retrieved successfully');
}

/**
 * Handle challenge actions (join, create, update progress)
 */
function handleChallengeAction($userId) {
    // Check if this is a file upload (FormData) request
    if (isset($_POST['action']) && $_POST['action'] === 'update_progress') {
        $challengeId = (int)($_POST['challenge_id'] ?? 0);
        $percentage = (int)($_POST['percentage'] ?? 0);
        if ($challengeId <= 0) {
            errorResponse('Invalid challenge ID');
        }
        updateChallengeProgress($userId, $challengeId, $percentage, $_POST, $_FILES);
        return;
    }
    
    // Handle JSON requests
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        errorResponse('Invalid JSON data');
    }
    
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'join':
            $challengeId = (int)($input['challenge_id'] ?? 0);
            if ($challengeId <= 0) {
                errorResponse('Invalid challenge ID');
            }
            joinChallenge($userId, $challengeId);
            break;
            
        case 'create':
            createChallenge($userId, $input);
            break;
            
        case 'update_progress':
            $challengeId = (int)($input['challenge_id'] ?? 0);
            $percentage = (int)($input['percentage'] ?? 0);
            if ($challengeId <= 0) {
                errorResponse('Invalid challenge ID');
            }
            updateChallengeProgress($userId, $challengeId, $percentage, $input);
            break;
            
        default:
            errorResponse('Invalid action specified');
    }
}

/**
 * Join a challenge
 */
function joinChallenge($userId, $challengeId) {
    $db = getDB();
    
    // Check if challenge exists and is active
    $challengeStmt = $db->prepare("
        SELECT c.id, c.title, c.description, c.end_date, c.challenge_type, 
               c.target_value, c.unit, c.eco_points_reward,
               COUNT(DISTINCT cp.user_id) as participant_count
        FROM challenges c
        LEFT JOIN challenge_participants cp ON c.id = cp.challenge_id
        WHERE c.id = ? AND c.is_active = 1 AND c.end_date >= CURDATE()
        GROUP BY c.id
    ");
    $challengeStmt->execute([$challengeId]);
    $challenge = $challengeStmt->fetch();
    
    if (!$challenge) {
        errorResponse('Challenge not found or no longer active');
    }
    
    // Check if already participating
    $checkStmt = $db->prepare("SELECT id FROM challenge_participants WHERE user_id = ? AND challenge_id = ?");
    $checkStmt->execute([$userId, $challengeId]);
    
    if ($checkStmt->fetch()) {
        errorResponse('Already participating in this challenge');
    }
    
    // Join the challenge
    $joinStmt = $db->prepare("
        INSERT INTO challenge_participants (user_id, challenge_id, progress, completed) 
        VALUES (?, ?, 0, 0)
    ");
    $joinStmt->execute([$userId, $challengeId]);
    
    // Send email notification to user
    try {
        // Get user data
        $userStmt = $db->prepare("SELECT id, email, first_name, last_name FROM users WHERE id = ?");
        $userStmt->execute([$userId]);
        $userData = $userStmt->fetch();
        
        if ($userData) {
            $mailer = new Mailer();
            $emailSent = $mailer->sendChallengeJoinedEmail($userData, $challenge);
            
            if (!$emailSent) {
                error_log("Failed to send challenge joined email to: " . $userData['email']);
            }
        }
    } catch (Exception $mailError) {
        error_log("Challenge joined email error: " . $mailError->getMessage());
        // Continue even if email fails
    }
    
    $participationData = [
        'challenge_id' => $challengeId,
        'challenge_title' => $challenge['title'],
        'status' => 'active',
        'joined_at' => date('Y-m-d H:i:s')
    ];
    
    successResponse($participationData, 'Successfully joined the challenge!');
}

/**
 * Create a new challenge
 */
function createChallenge($userId, $input) {
    $title = sanitizeInput($input['title'] ?? '');
    $description = sanitizeInput($input['description'] ?? '');
    $duration = (int)($input['duration'] ?? 30);
    $ecoPoints = (int)($input['eco_points'] ?? 100);
    $difficulty = sanitizeInput($input['difficulty'] ?? 'bronze');
    $category = sanitizeInput($input['category'] ?? 'individual');
    $teamMembers = $input['team_members'] ?? [];
    
    // Validation
    if (empty($title) || empty($description)) {
        errorResponse('Title and description are required');
    }
    
    if ($duration < 1 || $duration > 365) {
        errorResponse('Duration must be between 1 and 365 days');
    }
    
    if ($ecoPoints < 10 || $ecoPoints > 1000) {
        errorResponse('Eco points must be between 10 and 1000');
    }
    
    if (!in_array($difficulty, ['bronze', 'silver', 'gold'])) {
        errorResponse('Invalid difficulty level');
    }
    
    if (!in_array($category, ['individual', 'team', 'community'])) {
        errorResponse('Invalid category');
    }
    
    // Validate team members for team challenges
    if ($category === 'team' && (!is_array($teamMembers) || empty($teamMembers))) {
        errorResponse('Team challenges require at least one team member to be selected');
    }
    
    $db = getDB();
    
    // Calculate end date
    $endDate = date('Y-m-d', strtotime("+{$duration} days"));
    $startDate = date('Y-m-d');
    
    // Map difficulty to target value (for display purposes)
    $targetValue = $difficulty === 'gold' ? 100 : ($difficulty === 'silver' ? 80 : 60);
    
    // Insert new challenge
    $stmt = $db->prepare("
        INSERT INTO challenges (created_by, title, description, challenge_type, target_value, unit, eco_points_reward, start_date, end_date) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$userId, $title, $description, $category, $targetValue, 'percent', $ecoPoints, $startDate, $endDate]);
    
    $challengeId = $db->lastInsertId();
    
    // If team challenge, add team members and send invitation emails
    if ($category === 'team' && !empty($teamMembers)) {
        $teamStmt = $db->prepare("
            INSERT INTO challenge_team_members (challenge_id, user_id, invited_by)
            VALUES (?, ?, ?)
        ");
        
        // Get inviter data for email
        $inviterStmt = $db->prepare("SELECT id, first_name, last_name, email FROM users WHERE id = ?");
        $inviterStmt->execute([$userId]);
        $inviterData = $inviterStmt->fetch();
        
        // Get challenge data for email
        $challengeStmt = $db->prepare("
            SELECT id, title, description, eco_points_reward, start_date, end_date
            FROM challenges 
            WHERE id = ?
        ");
        $challengeStmt->execute([$challengeId]);
        $challengeEmailData = $challengeStmt->fetch();
        
        foreach ($teamMembers as $memberId) {
            $memberId = (int)$memberId;
            if ($memberId > 0 && $memberId !== $userId) {
                try {
                    // Add team member to database
                    $teamStmt->execute([$challengeId, $memberId, $userId]);
                    
                    // Send invitation email
                    try {
                        // Get team member data
                        $memberStmt = $db->prepare("SELECT id, email, first_name, last_name FROM users WHERE id = ?");
                        $memberStmt->execute([$memberId]);
                        $memberData = $memberStmt->fetch();
                        
                        if ($memberData) {
                            $mailer = new Mailer();
                            $emailSent = $mailer->sendTeamChallengeInviteEmail($memberData, $challengeEmailData, $inviterData);
                            
                            if (!$emailSent) {
                                error_log("Failed to send team challenge invite email to: " . $memberData['email']);
                            }
                        }
                    } catch (Exception $mailError) {
                        error_log("Team challenge invite email error: " . $mailError->getMessage());
                        // Continue even if email fails
                    }
                    
                } catch (Exception $e) {
                    // Log error but continue - member might already be added
                    error_log("Error adding team member {$memberId}: " . $e->getMessage());
                }
            }
        }
    }
    
    // Get the created challenge data
    $challengeStmt = $db->prepare("
        SELECT id, title, description, challenge_type, target_value, unit, eco_points_reward, start_date, end_date, created_at
        FROM challenges 
        WHERE id = ?
    ");
    $challengeStmt->execute([$challengeId]);
    $challengeData = $challengeStmt->fetch();
    
    successResponse($challengeData, 'Challenge created successfully!');
}

/**
 * Update challenge progress
 */
function updateChallengeProgress($userId, $challengeId, $percentage, $input, $files = []) {
    $notes = sanitizeInput($input['notes'] ?? '');
    $proofType = sanitizeInput($input['proof_type'] ?? '');
    
    if ($percentage < 0 || $percentage > 100) {
        errorResponse('Progress percentage must be between 0 and 100');
    }
    
    // Validate proof upload
    if (!$proofType || !isset($files['proof_file']) || $files['proof_file']['error'] !== UPLOAD_ERR_OK) {
        errorResponse('Proof upload is required. Please upload a photo or video.');
    }
    
    if (!in_array($proofType, ['image', 'video'])) {
        errorResponse('Invalid proof type. Must be image or video.');
    }
    
    $db = getDB();
    
    // Check if user is participating
    $participationStmt = $db->prepare("
        SELECT cp.id, cp.progress, cp.completed, cp.approval_status, c.eco_points_reward, c.title
        FROM challenge_participants cp
        INNER JOIN challenges c ON cp.challenge_id = c.id
        WHERE cp.user_id = ? AND cp.challenge_id = ? AND c.is_active = 1
    ");
    $participationStmt->execute([$userId, $challengeId]);
    $participation = $participationStmt->fetch();
    
    if (!$participation) {
        errorResponse('Not participating in this challenge');
    }
    
    // Check if there's already a pending approval
    if ($participation['approval_status'] === 'pending') {
        errorResponse('You have a pending progress update awaiting admin approval. Please wait for approval before submitting a new update.');
    }
    
    if ($participation['completed'] && $participation['approval_status'] === 'approved') {
        errorResponse('Challenge already completed and approved');
    }
    
    // Handle file upload
    $proofFile = $files['proof_file'];
    $uploadDir = __DIR__ . '/../../public/uploads/challenge_proofs/';
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Validate file size
    $maxSize = $proofType === 'image' ? 10 * 1024 * 1024 : 50 * 1024 * 1024; // 10MB for images, 50MB for videos
    if ($proofFile['size'] > $maxSize) {
        errorResponse('File too large. Maximum ' . ($proofType === 'image' ? '10MB' : '50MB') . ' allowed.');
    }
    
    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $proofFile['tmp_name']);
    finfo_close($finfo);
    
    $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $allowedVideoTypes = ['video/mp4', 'video/quicktime', 'video/x-msvideo', 'video/mpeg'];
    
    if ($proofType === 'image' && !in_array($mimeType, $allowedImageTypes)) {
        errorResponse('Invalid image format. Allowed: JPG, PNG, GIF, WEBP');
    }
    
    if ($proofType === 'video' && !in_array($mimeType, $allowedVideoTypes)) {
        errorResponse('Invalid video format. Allowed: MP4, MOV, AVI, MPEG');
    }
    
    // Generate unique filename
    $extension = pathinfo($proofFile['name'], PATHINFO_EXTENSION);
    $filename = 'proof_' . $userId . '_' . $challengeId . '_' . time() . '.' . $extension;
    $uploadPath = $uploadDir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($proofFile['tmp_name'], $uploadPath)) {
        errorResponse('Failed to upload proof file');
    }
    
    // Store relative path for database
    $proofUrl = 'uploads/challenge_proofs/' . $filename;
    
    // Update progress with proof and set to pending approval
    $isCompleted = $percentage >= 100 ? 1 : 0;
    $completedAt = $isCompleted ? date('Y-m-d H:i:s') : null;
    
    $updateStmt = $db->prepare("
        UPDATE challenge_participants 
        SET progress = ?, 
            completed = ?,
            completed_at = ?,
            proof_type = ?,
            proof_url = ?,
            approval_status = 'pending',
            admin_notes = ?
        WHERE user_id = ? AND challenge_id = ?
    ");
    
    $updateStmt->execute([
        $percentage, 
        $isCompleted, 
        $completedAt, 
        $proofType, 
        $proofUrl, 
        $notes,
        $userId, 
        $challengeId
    ]);
    
    // Note: Points will be awarded only after admin approval
    $message = $isCompleted 
        ? "Progress submitted for admin review! Points will be awarded after approval." 
        : "Progress updated successfully!";
    
    $progressData = [
        'challenge_id' => $challengeId,
        'challenge_title' => $participation['title'],
        'progress' => $percentage,
        'completed' => $isCompleted,
        'approval_status' => 'pending',
        'eco_points_pending' => $isCompleted ? $participation['eco_points_reward'] : 0
    ];
    
    successResponse($progressData, $message);
}

/**
 * Get all users for team member selection
 */
function getUsers($userId) {
    $db = getDB();
    
    // Get all active users with role='user' (exclude admins and current user)
    $stmt = $db->prepare("
        SELECT id, username, CONCAT(first_name, ' ', last_name) as full_name, email
        FROM users 
        WHERE id != ? AND role = 'user'
        ORDER BY first_name, last_name
    ");
    $stmt->execute([$userId]);
    $users = $stmt->fetchAll();
    
    successResponse(['users' => $users], 'Users retrieved successfully');
}
?>