<?php
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/response.php';

// Allow CORS for AJAX requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $db = getDB();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        
        if (isset($_GET['action']) && $_GET['action'] === 'get_posts') {
            // Get all community posts for public view
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = (int)($_GET['limit'] ?? 10);
            $offset = ($page - 1) * $limit;
            $category = $_GET['category'] ?? '';
            
            $whereConditions = ['p.is_active = 1'];
            $params = [];
            
            if (!empty($category)) {
                $whereConditions[] = 'p.category = ?';
                $params[] = $category;
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            $query = "
                SELECT 
                    p.id,
                    p.title,
                    p.content,
                    p.category,
                    p.is_announcement,
                    p.likes_count,
                    p.comments_count,
                    p.view_count,
                    p.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) as author,
                    u.first_name,
                    u.last_name,
                    u.username,
                    u.role" . 
                    (isLoggedIn() ? ",
                    CASE WHEN pl.id IS NOT NULL THEN 1 ELSE 0 END as user_liked" : "") . "
                FROM community_posts p
                JOIN users u ON p.user_id = u.id" .
                (isLoggedIn() ? " LEFT JOIN post_likes pl ON p.id = pl.post_id AND pl.user_id = " . getCurrentUserId() : "") . "
                WHERE $whereClause
                ORDER BY p.is_announcement DESC, p.created_at DESC
                LIMIT ? OFFSET ?
            ";
            
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $posts = $stmt->fetchAll();
            
            // Get total count for pagination
            $countQuery = "SELECT COUNT(*) as total FROM community_posts p JOIN users u ON p.user_id = u.id WHERE $whereClause";
            $stmt = $db->prepare($countQuery);
            $stmt->execute(array_slice($params, 0, -2)); // Remove limit and offset
            $total = $stmt->fetchColumn();
            
            // Get community statistics
            $statsQuery = "
                SELECT 
                    COUNT(*) as total_posts,
                    SUM(CASE WHEN is_announcement = 1 THEN 1 ELSE 0 END) as total_announcements,
                    SUM(likes_count) as total_likes,
                    SUM(comments_count) as total_comments
                FROM community_posts p
                WHERE p.is_active = 1
            ";
            $stmt = $db->prepare($statsQuery);
            $stmt->execute();
            $stats = $stmt->fetch();
            
            successResponse([
                'posts' => $posts,
                'stats' => $stats,
                'pagination' => [
                    'current_page' => $page,
                    'total_posts' => $total,
                    'total_pages' => ceil($total / $limit),
                    'posts_per_page' => $limit
                ]
            ]);
        }
        
        if (isset($_GET['action']) && $_GET['action'] === 'get_comments') {
            $postId = (int)($_GET['post_id'] ?? 0);
            
            if (!$postId) {
                errorResponse('Post ID is required');
            }
            
            $query = "
                SELECT 
                    c.id,
                    c.comment as content,
                    c.created_at,
                    c.user_id,
                    u.first_name,
                    u.last_name,
                    u.username
                FROM post_comments c
                JOIN users u ON c.user_id = u.id
                WHERE c.post_id = ?
                ORDER BY c.created_at ASC
            ";
            
            $stmt = $db->prepare($query);
            $stmt->execute([$postId]);
            $comments = $stmt->fetchAll();
            
            // Include current user ID for frontend to determine ownership
            $response = [
                'comments' => $comments,
                'current_user_id' => isLoggedIn() ? getCurrentUserId() : null
            ];
            
            successResponse($response);
        }
        
        if (isset($_GET['action']) && $_GET['action'] === 'get_post_likes') {
            $postId = (int)($_GET['post_id'] ?? 0);
            
            if (!$postId) {
                errorResponse('Post ID is required');
            }
            
            $query = "
                SELECT 
                    l.id,
                    l.created_at,
                    u.first_name,
                    u.last_name,
                    u.username
                FROM post_likes l
                JOIN users u ON l.user_id = u.id
                WHERE l.post_id = ?
                ORDER BY l.created_at DESC
            ";
            
            $stmt = $db->prepare($query);
            $stmt->execute([$postId]);
            $likes = $stmt->fetchAll();
            
            successResponse($likes);
        }
        
        if (isset($_GET['action']) && $_GET['action'] === 'get_post_details') {
            $postId = (int)($_GET['post_id'] ?? 0);
            
            if (!$postId) {
                errorResponse('Post ID is required');
            }
            
            $query = "
                SELECT 
                    p.*,
                    u.username,
                    u.first_name,
                    u.last_name,
                    u.role,
                    (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) as like_count,
                    (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) as comment_count
                FROM community_posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.id = ?
            ";
            
            $stmt = $db->prepare($query);
            $stmt->execute([$postId]);
            $post = $stmt->fetch();
            
            if (!$post) {
                errorResponse('Post not found');
            }
            
            successResponse($post);
        }
        
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $action = $input['action'] ?? '';
        
        // Require authentication for POST actions except certain public ones
        if ($action !== 'get_posts' && $action !== 'get_comments') {
            if (!isLoggedIn()) {
                errorResponse('Authentication required. Please log in to continue.', 401);
            }
        }
        
        $userId = isLoggedIn() ? getCurrentUserId() : null;
        
        if ($action === 'create_post' || $action === 'share_story') {
            $title = trim($input['title'] ?? '');
            $content = trim($input['content'] ?? '');
            $category = $input['category'] ?? 'general';
            
            if (empty($title) || empty($content)) {
                errorResponse('Title and content are required');
            }
            
            $stmt = $db->prepare("
                INSERT INTO community_posts (user_id, title, content, post_type, category, is_active, status) 
                VALUES (?, ?, ?, 'user_post', ?, 1, 'active')
            ");
            $stmt->execute([$userId, $title, $content, $category]);
            
            successResponse(['post_id' => $db->lastInsertId()], 'Post created successfully!');
        }
        
        if ($action === 'like_post') {
            $postId = (int)($input['post_id'] ?? 0);
            
            if (!$postId) {
                errorResponse('Post ID is required');
            }
            
            // Check if post exists
            $stmt = $db->prepare("SELECT id FROM community_posts WHERE id = ? AND is_active = 1");
            $stmt->execute([$postId]);
            if (!$stmt->fetch()) {
                errorResponse('Post not found');
            }
            
            // Check if already liked
            $stmt = $db->prepare("SELECT id FROM post_likes WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$userId, $postId]);
            
            if ($stmt->fetch()) {
                // Unlike
                $stmt = $db->prepare("DELETE FROM post_likes WHERE user_id = ? AND post_id = ?");
                $stmt->execute([$userId, $postId]);
                
                $stmt = $db->prepare("UPDATE community_posts SET likes_count = GREATEST(0, likes_count - 1) WHERE id = ?");
                $stmt->execute([$postId]);
                
                // Get updated likes count
                $stmt = $db->prepare("SELECT likes_count FROM community_posts WHERE id = ?");
                $stmt->execute([$postId]);
                $likesCount = $stmt->fetchColumn();
                
                successResponse(['liked' => false, 'likes_count' => $likesCount], 'Post unliked');
            } else {
                // Like
                $stmt = $db->prepare("INSERT INTO post_likes (user_id, post_id) VALUES (?, ?)");
                $stmt->execute([$userId, $postId]);
                
                $stmt = $db->prepare("UPDATE community_posts SET likes_count = likes_count + 1 WHERE id = ?");
                $stmt->execute([$postId]);
                
                // Get updated likes count
                $stmt = $db->prepare("SELECT likes_count FROM community_posts WHERE id = ?");
                $stmt->execute([$postId]);
                $likesCount = $stmt->fetchColumn();
                
                successResponse(['liked' => true, 'likes_count' => $likesCount], 'Post liked');
            }
        }
        
        if ($action === 'add_comment') {
            $postId = (int)($input['post_id'] ?? 0);
            $content = trim($input['content'] ?? '');
            
            if (!$postId || empty($content)) {
                errorResponse('Post ID and content are required');
            }
            
            // Check if post exists and is active
            $stmt = $db->prepare("SELECT id FROM community_posts WHERE id = ? AND is_active = 1");
            $stmt->execute([$postId]);
            if (!$stmt->fetch()) {
                errorResponse('Post not found');
            }
            
            // Add the comment
            $stmt = $db->prepare("
                INSERT INTO post_comments (post_id, user_id, comment) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$postId, $userId, $content]);
            
            // Update comment count
            $stmt = $db->prepare("UPDATE community_posts SET comments_count = comments_count + 1 WHERE id = ?");
            $stmt->execute([$postId]);
            
            successResponse(['comment_id' => $db->lastInsertId()], 'Comment added successfully!');
        }
        
        if ($action === 'track_view') {
            $postId = (int)($input['post_id'] ?? 0);
            
            if (!$postId) {
                errorResponse('Post ID is required');
            }
            
            // Check if post exists
            $stmt = $db->prepare("SELECT id FROM community_posts WHERE id = ? AND is_active = 1");
            $stmt->execute([$postId]);
            if (!$stmt->fetch()) {
                errorResponse('Post not found');
            }
            
            // Track the view using stored procedure
            $stmt = $db->prepare("CALL sp_track_post_view(?, ?)");
            $stmt->execute([$postId, $userId]);
            
            // Get updated view count
            $stmt = $db->prepare("SELECT view_count FROM community_posts WHERE id = ?");
            $stmt->execute([$postId]);
            $viewCount = $stmt->fetchColumn();
            
            successResponse(['view_count' => $viewCount], 'View tracked');
        }
        
        if ($action === 'delete_comment') {
            $commentId = (int)($input['comment_id'] ?? 0);
            
            if (!$commentId) {
                errorResponse('Comment ID is required');
            }
            
            // Check if comment exists and belongs to the current user
            $stmt = $db->prepare("SELECT post_id, user_id FROM post_comments WHERE id = ?");
            $stmt->execute([$commentId]);
            $comment = $stmt->fetch();
            
            if (!$comment) {
                errorResponse('Comment not found');
            }
            
            // Only allow user to delete their own comment
            if ($comment['user_id'] != $userId) {
                errorResponse('You can only delete your own comments', 403);
            }
            
            $postId = $comment['post_id'];
            
            // Delete the comment
            $stmt = $db->prepare("DELETE FROM post_comments WHERE id = ?");
            $stmt->execute([$commentId]);
            
            // Update comment count
            $stmt = $db->prepare("UPDATE community_posts SET comments_count = GREATEST(0, comments_count - 1) WHERE id = ?");
            $stmt->execute([$postId]);
            
            // Get updated comment count
            $stmt = $db->prepare("SELECT comments_count FROM community_posts WHERE id = ?");
            $stmt->execute([$postId]);
            $commentsCount = $stmt->fetchColumn();
            
            successResponse(['comments_count' => $commentsCount], 'Comment deleted successfully');
        }
        
    }
    
    errorResponse('Invalid request');
    
} catch (Exception $e) {
    error_log("Community API error: " . $e->getMessage());
    errorResponse('Internal server error', 500);
}
?>