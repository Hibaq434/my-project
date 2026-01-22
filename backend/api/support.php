<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';

// Set JSON header
header('Content-Type: application/json');

try {
    $db = getDB();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';
        
        if ($action === 'get_user_messages') {
            // Require user authentication
            if (!isLoggedIn()) {
                errorResponse('Authentication required', 401);
                exit;
            }
            
            $userId = getCurrentUserId();
            $userEmail = $_SESSION['email'] ?? null;
            
            // If email not in session, fetch it from database
            if (!$userEmail) {
                $stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $userEmail = $stmt->fetchColumn();
            }
            
            if (!$userEmail) {
                // If we still don't have an email, we can't find messages
                successResponse([], 'No email associated with account');
                exit;
            }
            
            // Get all messages for the current user by email
            // Use LOWER and TRIM for maximum compatibility
            $stmt = $db->prepare("
                SELECT 
                    cs.id,
                    cs.subject,
                    cs.message,
                    cs.status,
                    cs.admin_response,
                    cs.created_at,
                    cs.updated_at,
                    u.first_name as admin_first_name,
                    u.last_name as admin_last_name
                FROM contact_submissions cs
                LEFT JOIN users u ON cs.responded_by = u.id
                WHERE LOWER(TRIM(cs.email)) = LOWER(TRIM(?))
                ORDER BY cs.created_at DESC
            ");
            
            $stmt->execute([$userEmail]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Log for debugging if empty (visible in PHP error log)
            if (empty($messages)) {
                error_log("No messages found in contact_submissions for email: " . $userEmail);
            }
            
            successResponse($messages, 'Messages retrieved successfully');
            
        } elseif ($action === 'get_unread_count') {
            // Get count of messages with new admin responses
            if (!isLoggedIn()) {
                errorResponse('Authentication required', 401);
                exit;
            }
            
            $userId = getCurrentUserId();
            $userEmail = $_SESSION['email'] ?? null;
            
            if (!$userEmail) {
                $stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $userEmail = $stmt->fetchColumn();
            }
            
            $stmt = $db->prepare("
                SELECT COUNT(*) as count
                FROM contact_submissions cs
                WHERE TRIM(cs.email) = TRIM(?)
                AND cs.status IN ('replied')
                AND (cs.user_last_viewed IS NULL OR cs.updated_at > cs.user_last_viewed)
            ");
            
            $stmt->execute([$userEmail]);
            $result = $stmt->fetch();
            
            successResponse(['count' => (int)$result['count']], 'Unread count retrieved');
            
        } else {
            errorResponse('Invalid action specified', 400);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        
        switch ($action) {
            case 'get_chat_messages':
                try {
                    if (!isset($input['message_id'])) {
                        throw new Exception('Message ID is required');
                    }
                    
                    $messageId = intval($input['message_id']);
                    
                    // Get chat messages for this conversation
                    $stmt = $db->prepare("
                        SELECT 
                            cm.*,
                            CASE 
                                WHEN cm.sender_type = 'admin' THEN CONCAT(u.first_name, ' ', u.last_name)
                                WHEN cm.sender_type = 'user' THEN cs.name
                                ELSE 'System'
                            END as sender_name
                        FROM chat_messages cm
                        LEFT JOIN contact_submissions cs ON cm.submission_id = cs.id
                        LEFT JOIN users u ON cm.sender_id = u.id AND cm.sender_type = 'admin'
                        WHERE cm.submission_id = ?
                        ORDER BY cm.created_at ASC
                    ");
                    
                    $stmt->execute([$messageId]);
                    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Format messages for display
                    foreach ($messages as &$message) {
                        $message['sent_at'] = $message['created_at']; // Alias for consistency
                    }
                    
                    successResponse([
                        'messages' => $messages,
                        'total' => count($messages)
                    ], 'Chat messages retrieved successfully');
                    
                } catch (Exception $e) {
                    error_log("Error getting chat messages: " . $e->getMessage());
                    errorResponse('Failed to get chat messages', 500);
                }
                break;

            case 'send_chat_message':
                try {
                    $messageId = intval($input['message_id'] ?? 0);
                    $senderType = $input['sender_type'] ?? 'user';
                    $message = trim($input['message'] ?? '');
                    
                    if (empty($message)) {
                        errorResponse('Message cannot be empty', 400);
                        exit;
                    }
                    
                    if (!$messageId) {
                        errorResponse('Message ID is required', 400);
                        exit;
                    }
                    
                    // Verify the message exists
                    $stmt = $db->prepare("SELECT id FROM contact_submissions WHERE id = ?");
                    $stmt->execute([$messageId]);
                    if (!$stmt->fetch()) {
                        errorResponse('Message not found', 404);
                        exit;
                    }
                    
                    if ($senderType === 'admin') {
                        // Admin sending message - check admin auth
                        if (!isAdmin()) {
                            errorResponse('Admin authentication required', 403);
                            exit;
                        }
                        
                        $adminId = getCurrentUserId();
                        
                        // Insert chat message
                        $stmt = $db->prepare("
                            INSERT INTO chat_messages (submission_id, sender_type, sender_id, message, created_at)
                            VALUES (?, ?, ?, ?, NOW())
                        ");
                        $stmt->execute([$messageId, $senderType, $adminId, $message]);
                        
                        // Update contact submission status to replied
                        $stmt = $db->prepare("
                            UPDATE contact_submissions 
                            SET status = 'replied', updated_at = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([$messageId]);
                        
                    } else {
                        // User sending message
                        if (!isLoggedIn()) {
                            errorResponse('Authentication required', 401);
                            exit;
                        }
                        
                        $userId = getCurrentUserId();
                        
                        // Insert chat message
                        $stmt = $db->prepare("
                            INSERT INTO chat_messages (submission_id, sender_type, sender_id, message, created_at)
                            VALUES (?, ?, ?, ?, NOW())
                        ");
                        $stmt->execute([$messageId, $senderType, $userId, $message]);
                        
                        // Update contact submission status back to read (user replied)
                        $stmt = $db->prepare("
                            UPDATE contact_submissions 
                            SET status = 'read', updated_at = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([$messageId]);
                    }
                    
                    successResponse([
                        'message_id' => $messageId,
                        'chat_message_id' => $db->lastInsertId()
                    ], 'Chat message sent successfully');
                    
                } catch (Exception $e) {
                    error_log("Error sending chat message: " . $e->getMessage());
                    errorResponse('Failed to send chat message', 500);
                }
                break;

            case 'mark_resolved':
                // Allow users to mark their own messages as resolved
                if (!isLoggedIn()) {
                    errorResponse('Authentication required', 401);
                    exit;
                }
                
                $userId = getCurrentUserId();
                $messageId = (int)($input['message_id'] ?? 0);
                
                if (!$messageId) {
                    errorResponse('Message ID is required', 400);
                    exit;
                }
                
                // Verify the message belongs to the current user
                $stmt = $db->prepare("
                    SELECT id FROM contact_submissions cs
                    WHERE cs.id = ? 
                    AND cs.email = (SELECT email FROM users WHERE id = ?)
                ");
                
                $stmt->execute([$messageId, $userId]);
                $message = $stmt->fetch();
                
                if (!$message) {
                    errorResponse('Message not found or access denied', 404);
                    exit;
                }
                
                // Update message status
                $stmt = $db->prepare("
                    UPDATE contact_submissions 
                    SET status = 'resolved', updated_at = NOW()
                    WHERE id = ?
                ");
                
                $stmt->execute([$messageId]);
                
                successResponse(['message_id' => $messageId], 'Message marked as resolved');
                break;

            case 'mark_as_viewed':
                // Mark messages as viewed by user
                if (!isLoggedIn()) {
                    errorResponse('Authentication required', 401);
                    exit;
                }
                
                $userId = getCurrentUserId();
                $userEmail = $_SESSION['email'] ?? null;
                
                if (!$userEmail) {
                    $stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
                    $stmt->execute([$userId]);
                    $userEmail = $stmt->fetchColumn();
                }
                
                $stmt = $db->prepare("
                    UPDATE contact_submissions 
                    SET user_last_viewed = NOW()
                    WHERE TRIM(email) = TRIM(?)
                    AND status = 'replied'
                ");
                
                $stmt->execute([$userEmail]);
                
                successResponse([], 'Messages marked as viewed');
                break;

            default:
                errorResponse('Invalid action specified', 400);
                break;
        }
        
    } else {
        errorResponse('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    error_log("Support API error: " . $e->getMessage());
    errorResponse('An error occurred while processing your request', 500);
}
?>