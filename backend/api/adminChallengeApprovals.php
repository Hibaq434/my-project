<?php
/**
 * Admin Challenge Approvals API
 * Handles admin approval/rejection of challenge proof submissions
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';

// Set content type for JSON response
header('Content-Type: application/json');

// Require authentication and admin role
requireAuth();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    errorResponse('Admin access required', 403);
}

try {
    $adminId = getCurrentUserId();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'get_pending';
        
        if ($action === 'get_pending') {
            getPendingApprovals();
        } else {
            errorResponse('Invalid action specified');
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            errorResponse('Invalid JSON data');
        }
        
        $action = $input['action'] ?? '';
        
        if ($action === 'approve' || $action === 'reject') {
            handleApproval($adminId, $input, $action);
        } else {
            errorResponse('Invalid action specified');
        }
    } else {
        errorResponse('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    error_log("Admin Challenge Approvals API error: " . $e->getMessage());
    errorResponse('Operation failed', 500);
}

/**
 * Get pending challenge proof submissions
 */
function getPendingApprovals() {
    $db = getDB();
    
    $stmt = $db->prepare("
        SELECT 
            cp.id,
            cp.user_id,
            cp.challenge_id,
            cp.progress,
            cp.completed,
            cp.proof_type,
            cp.proof_url,
            cp.admin_notes as notes,
            cp.completed_at,
            cp.approval_status,
            cp.joined_at,
            u.username,
            u.email,
            CONCAT(u.first_name, ' ', u.last_name) as user_name,
            c.title as challenge_title,
            c.description as challenge_description,
            c.eco_points_reward,
            c.challenge_type
        FROM challenge_participants cp
        INNER JOIN users u ON cp.user_id = u.id
        INNER JOIN challenges c ON cp.challenge_id = c.id
        WHERE cp.approval_status = 'pending'
        ORDER BY 
            CASE WHEN cp.completed_at IS NOT NULL THEN cp.completed_at ELSE cp.joined_at END DESC
    ");
    
    $stmt->execute();
    $pending = $stmt->fetchAll();
    
    successResponse($pending, 'Pending approvals retrieved successfully');
}

/**
 * Handle approval or rejection
 */
function handleApproval($adminId, $input, $action) {
    $participantId = (int)($input['participant_id'] ?? $input['participation_id'] ?? 0);
    $rejectionReason = sanitizeInput($input['reason'] ?? '');
    
    if ($participantId <= 0) {
        errorResponse('Invalid participant ID');
    }
    
    if ($action === 'reject' && empty($rejectionReason)) {
        errorResponse('Rejection reason is required');
    }
    
    $db = getDB();
    
    // Get participant and challenge info
    $infoStmt = $db->prepare("
        SELECT cp.*, c.eco_points_reward, c.title as challenge_title,
               u.id as user_id, u.email, u.first_name, u.last_name
        FROM challenge_participants cp
        INNER JOIN challenges c ON cp.challenge_id = c.id
        INNER JOIN users u ON cp.user_id = u.id
        WHERE cp.id = ?
    ");
    $infoStmt->execute([$participantId]);
    $participant = $infoStmt->fetch();
    
    if (!$participant) {
        errorResponse('Participant record not found');
    }
    
    if ($participant['approval_status'] !== 'pending') {
        errorResponse('This submission has already been reviewed');
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        if ($action === 'approve') {
            // Update approval status
            $updateStmt = $db->prepare("
                UPDATE challenge_participants 
                SET approval_status = 'approved',
                    approved_by = ?,
                    approved_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([$adminId, $participantId]);
            
            // Award eco points to user
            $pointsStmt = $db->prepare("
                UPDATE users 
                SET eco_score = eco_score + ?,
                    total_habits_completed = total_habits_completed + 1
                WHERE id = ?
            ");
            $pointsStmt->execute([$participant['eco_points_reward'], $participant['user_id']]);
            
            $message = 'Challenge approved! User has been awarded ' . $participant['eco_points_reward'] . ' eco points.';
            
        } else {
            // Reject submission
            $updateStmt = $db->prepare("
                UPDATE challenge_participants 
                SET approval_status = 'rejected',
                    approved_by = ?,
                    approved_at = NOW(),
                    admin_notes = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$adminId, $rejectionReason, $participantId]);
            
            $message = 'Challenge submission rejected.';
        }
        
        $db->commit();
        
        $responseData = [
            'participant_id' => $participantId,
            'status' => $action === 'approve' ? 'approved' : 'rejected',
            'eco_points_awarded' => $action === 'approve' ? $participant['eco_points_reward'] : 0
        ];
        
        successResponse($responseData, $message);
        
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Approval transaction error: " . $e->getMessage());
        errorResponse('Failed to process approval');
    }
}
?>
