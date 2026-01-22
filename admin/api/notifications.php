<?php
require_once __DIR__ . '/../../backend/utils/session.php';
require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/utils/response.php';

header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    errorResponse('Unauthorized access', 403);
}

try {
    $db = getDB();
    $userId = getCurrentUserId();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        
        // Get unread count
        if (isset($_GET['action']) && $_GET['action'] === 'count') {
            $stmt = $db->prepare("
                SELECT COUNT(*) as unread_count 
                FROM notifications 
                WHERE user_id = ? AND is_read = 0
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            
            successResponse(['unread_count' => (int)$result['unread_count']]);
        }
        
        // Get all notifications
        if (isset($_GET['action']) && $_GET['action'] === 'list') {
            $limit = (int)($_GET['limit'] ?? 10);
            $offset = (int)($_GET['offset'] ?? 0);
            
            $stmt = $db->prepare("
                SELECT 
                    id,
                    type,
                    title,
                    message,
                    is_read,
                    action_url,
                    created_at,
                    CASE 
                        WHEN created_at >= NOW() - INTERVAL 1 MINUTE THEN 'just now'
                        WHEN created_at >= NOW() - INTERVAL 1 HOUR THEN CONCAT(TIMESTAMPDIFF(MINUTE, created_at, NOW()), ' min ago')
                        WHEN created_at >= NOW() - INTERVAL 1 DAY THEN CONCAT(TIMESTAMPDIFF(HOUR, created_at, NOW()), 'h ago')
                        WHEN created_at >= NOW() - INTERVAL 7 DAY THEN CONCAT(TIMESTAMPDIFF(DAY, created_at, NOW()), 'd ago')
                        ELSE DATE_FORMAT(created_at, '%b %d')
                    END as time_ago
                FROM notifications 
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$userId, $limit, $offset]);
            $notifications = $stmt->fetchAll();
            
            successResponse($notifications);
        }
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $action = $input['action'] ?? '';
        
        // Mark notification as read
        if ($action === 'mark_read') {
            $notificationId = (int)($input['notification_id'] ?? 0);
            
            if (!$notificationId) {
                errorResponse('Notification ID is required');
            }
            
            $stmt = $db->prepare("
                UPDATE notifications 
                SET is_read = 1 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$notificationId, $userId]);
            
            successResponse(['message' => 'Notification marked as read']);
        }
        
        // Mark all as read
        if ($action === 'mark_all_read') {
            $stmt = $db->prepare("
                UPDATE notifications 
                SET is_read = 1 
                WHERE user_id = ? AND is_read = 0
            ");
            $stmt->execute([$userId]);
            
            successResponse(['message' => 'All notifications marked as read']);
        }
        
        // Delete notification
        if ($action === 'delete') {
            $notificationId = (int)($input['notification_id'] ?? 0);
            
            if (!$notificationId) {
                errorResponse('Notification ID is required');
            }
            
            $stmt = $db->prepare("
                DELETE FROM notifications 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$notificationId, $userId]);
            
            successResponse(['message' => 'Notification deleted']);
        }
        
        // Clear all notifications (delete all read notifications)
        if ($action === 'clear_all') {
            // Delete only read notifications to prevent flooding
            $stmt = $db->prepare("
                DELETE FROM notifications 
                WHERE user_id = ? AND is_read = 1
            ");
            $stmt->execute([$userId]);
            $deletedRead = $stmt->rowCount();
            
            // Get count of remaining unread
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM notifications 
                WHERE user_id = ? AND is_read = 0
            ");
            $stmt->execute([$userId]);
            $remainingUnread = $stmt->fetchColumn();
            
            successResponse([
                'message' => 'All read notifications cleared',
                'deleted_count' => $deletedRead,
                'remaining_unread' => $remainingUnread
            ]);
        }
        
        // Clear all notifications including unread (alternative option)
        if ($action === 'clear_all_including_unread') {
            $stmt = $db->prepare("
                DELETE FROM notifications 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $deletedCount = $stmt->rowCount();
            
            successResponse([
                'message' => 'All notifications cleared',
                'deleted_count' => $deletedCount
            ]);
        }
    }
    
    errorResponse('Invalid request');
    
} catch (Exception $e) {
    error_log("Notifications API error: " . $e->getMessage());
    errorResponse('Internal server error', 500);
}
