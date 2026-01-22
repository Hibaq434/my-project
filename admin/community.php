<?php
require_once '../backend/utils/session.php';
require_once '../backend/config/db.php';

// Require admin authentication
requireAdmin();

$pageTitle = "Community Management";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $db = getDB();
        
        if ($_POST['action'] === 'toggle_post') {
            $postId = (int)$_POST['post_id'];
            $isActive = (int)$_POST['is_active'];
            
            $stmt = $db->prepare("UPDATE community_posts SET is_active = ? WHERE id = ?");
            $stmt->execute([1 - $isActive, $postId]); // Toggle active status
            
            $message = "Post status updated successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'delete_post') {
            $postId = (int)$_POST['post_id'];
            
            // Delete related comments and likes first
            $stmt = $db->prepare("DELETE FROM post_comments WHERE post_id = ?");
            $stmt->execute([$postId]);
            
            $stmt = $db->prepare("DELETE FROM post_likes WHERE post_id = ?");
            $stmt->execute([$postId]);
            
            // Delete the post
            $stmt = $db->prepare("DELETE FROM community_posts WHERE id = ?");
            $stmt->execute([$postId]);
            
            $message = "Post deleted successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'delete_comment') {
            $commentId = (int)$_POST['comment_id'];
            
            $stmt = $db->prepare("DELETE FROM post_comments WHERE id = ?");
            $stmt->execute([$commentId]);
            
            $message = "Comment deleted successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'create_post') {
            $title = trim($_POST['title']);
            $content = trim($_POST['content']);
            $category = $_POST['category'];
            $isAnnouncement = isset($_POST['is_announcement']) ? 1 : 0;
            
            if (empty($title) || empty($content) || empty($category)) {
                throw new Exception('Title, content, and category are required');
            }
            
            $stmt = $db->prepare("
                INSERT INTO community_posts (user_id, title, content, post_type, category, is_announcement, is_active, status) 
                VALUES (?, ?, ?, ?, ?, ?, 1, 'active')
            ");
            $stmt->execute([getCurrentUserId(), $title, $content, 'admin_post', $category, $isAnnouncement]);
            
            $message = $isAnnouncement ? "Announcement created successfully!" : "Post created successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'update_post') {
            $postId = (int)$_POST['post_id'];
            $title = trim($_POST['title']);
            $content = trim($_POST['content']);
            $category = $_POST['category'];
            
            if (empty($title) || empty($content) || empty($category)) {
                throw new Exception('Title, content, and category are required');
            }
            
            $stmt = $db->prepare("
                UPDATE community_posts 
                SET title = ?, content = ?, category = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$title, $content, $category, $postId]);
            
            $message = "Post updated successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'sync_counts') {
            // Sync all like and comment counts
            $stmt = $db->prepare("
                UPDATE community_posts p 
                SET likes_count = (
                    SELECT COUNT(*) 
                    FROM post_likes pl 
                    WHERE pl.post_id = p.id
                )
            ");
            $stmt->execute();
            
            $stmt = $db->prepare("
                UPDATE community_posts p 
                SET comments_count = (
                    SELECT COUNT(*) 
                    FROM post_comments pc 
                    WHERE pc.post_id = p.id
                )
            ");
            $stmt->execute();
            
            $message = "Engagement counts synchronized successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'toggle_post_status') {
            $postId = (int)$_POST['post_id'];
            
            $stmt = $db->prepare("SELECT is_active FROM community_posts WHERE id = ?");
            $stmt->execute([$postId]);
            $currentStatus = $stmt->fetchColumn();
            
            $newStatus = $currentStatus ? 0 : 1;
            $stmt = $db->prepare("UPDATE community_posts SET is_active = ?, status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $newStatus ? 'active' : 'inactive', $postId]);
            
            $message = "Post status updated successfully!";
            $messageType = "success";
        }
        
    } catch (Exception $e) {
        error_log("Admin community management error: " . $e->getMessage());
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
        
        // Set session messages for feedback
        $_SESSION['error_message'] = $message;
    }
    
    // Set session messages for feedback
    if (isset($message) && $messageType === 'success') {
        $_SESSION['success_message'] = $message;
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    $db = getDB();
    
    $whereConditions = [];
    $params = [];
    
    if (!empty($statusFilter)) {
        if ($statusFilter === 'active') {
            $whereConditions[] = "p.is_active = 1";
        } else {
            $whereConditions[] = "p.is_active = 0";
        }
    }
    
    if (!empty($categoryFilter)) {
        $whereConditions[] = "p.category = ?";
        $params[] = $categoryFilter;
    }
    
    if (!empty($typeFilter)) {
        if ($typeFilter === 'announcements') {
            $whereConditions[] = "p.is_announcement = 1";
        } else {
            $whereConditions[] = "p.is_announcement = 0";
        }
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM community_posts p $whereClause";
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $totalPosts = $stmt->fetch()['total'];
    $totalPages = ceil($totalPosts / $limit);
    
    // Get posts with user details and engagement stats
    $query = "
        SELECT 
            p.*,
            u.username,
            u.first_name,
            u.last_name,
            u.role,
            (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) as like_count,
            (SELECT COUNT(*) FROM post_comments WHERE post_id = p.id) as comment_count,
            p.likes_count as cached_likes,
            p.comments_count as cached_comments
        FROM community_posts p
        JOIN users u ON p.user_id = u.id
        $whereClause
        ORDER BY p.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
    
    // Get community statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_posts,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_posts,
            SUM(CASE WHEN is_announcement = 1 THEN 1 ELSE 0 END) as announcements,
            (SELECT COUNT(*) FROM post_comments) as total_comments,
            (SELECT COUNT(*) FROM post_likes) as total_likes
        FROM community_posts
    ");
    $communityStats = $stmt->fetch();
    
    // Get recent comments for moderation
    $stmt = $db->prepare("
        SELECT 
            c.*,
            u.username,
            u.first_name,
            u.last_name,
            p.title as post_title,
            c.comment as content
        FROM post_comments c
        JOIN users u ON c.user_id = u.id
        JOIN community_posts p ON c.post_id = p.id
        ORDER BY c.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentComments = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error fetching community data: " . $e->getMessage());
    $posts = [];
    $totalPosts = 0;
    $totalPages = 0;
    $communityStats = [];
    $recentComments = [];
}

include 'includes/header.php';
?>

<!-- Modern Floating Alert Container -->
<div id="alertContainer" class="fixed top-4 right-4 z-50 space-y-2"></div>

<div class="space-y-8 animate-fadeIn">
    <!-- Modern Header Section with Gradient -->
    <div class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 rounded-2xl p-8 text-white shadow-2xl">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-8">
            <div class="animate-slideInLeft">
                <h1 class="text-4xl font-bold mb-2">Community Management</h1>
                <p class="text-indigo-100 text-lg">Moderate posts, foster engagement, and build community connections</p>
            </div>
            
            <div class="mt-6 lg:mt-0 flex space-x-3">
                <form method="POST" class="inline-block">
                    <input type="hidden" name="action" value="sync_counts">
                    <button 
                        type="submit" 
                        class="group relative overflow-hidden px-6 py-3 bg-white/10 backdrop-blur-lg text-white font-semibold rounded-xl border border-white/20 hover:bg-white/20 transform hover:-translate-y-1 transition-all duration-300 animate-slideInRight"
                        style="animation-delay: 0.1s;"
                        title="Synchronize likes and comments counts"
                    >
                        <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 transform -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                        <div class="relative flex items-center space-x-2">
                            <i class="fas fa-sync-alt text-lg"></i>
                            <span>Sync Counts</span>
                        </div>
                    </button>
                </form>
                
                <button 
                    onclick="showAnnouncementModal()" 
                    class="group relative overflow-hidden px-8 py-3 bg-white/10 backdrop-blur-lg text-white font-semibold rounded-xl border border-white/20 hover:bg-white/20 transform hover:-translate-y-1 transition-all duration-300 animate-slideInRight"
                    style="animation-delay: 0.2s;"
                >
                    <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 transform -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                    <div class="relative flex items-center space-x-2">
                        <i class="fas fa-bullhorn text-xl"></i>
                        <span>Create Announcement</span>
                    </div>
                </button>
            </div>
        </div>
        
        <!-- Enhanced Stats Cards with Animations -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-6">
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.1s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-blue-300 to-blue-100 bg-clip-text text-transparent">
                    <?php echo number_format($communityStats['total_posts'] ?? 0); ?>
                </div>
                <p class="text-indigo-200 text-sm font-medium">Total Posts</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-blue-400 to-blue-300 rounded-full animate-pulse"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.2s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-green-300 to-green-100 bg-clip-text text-transparent">
                    <?php echo number_format($communityStats['active_posts'] ?? 0); ?>
                </div>
                <p class="text-indigo-200 text-sm font-medium">Active Posts</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-green-400 to-green-300 rounded-full animate-pulse" style="animation-delay: 0.3s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.3s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-purple-300 to-purple-100 bg-clip-text text-transparent">
                    <?php echo number_format($communityStats['announcements'] ?? 0); ?>
                </div>
                <p class="text-indigo-200 text-sm font-medium">Announcements</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-purple-400 to-purple-300 rounded-full animate-pulse" style="animation-delay: 0.6s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.4s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-yellow-300 to-yellow-100 bg-clip-text text-transparent">
                    <?php echo number_format($communityStats['total_comments'] ?? 0); ?>
                </div>
                <p class="text-indigo-200 text-sm font-medium">Comments</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-yellow-400 to-yellow-300 rounded-full animate-pulse" style="animation-delay: 0.9s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.5s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-red-300 to-red-100 bg-clip-text text-transparent">
                    <?php echo number_format($communityStats['total_likes'] ?? 0); ?>
                </div>
                <p class="text-indigo-200 text-sm font-medium">Total Likes</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-red-400 to-red-300 rounded-full animate-pulse" style="animation-delay: 1.2s;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modern Alert Display -->
    <?php if (isset($message)): ?>
    <div id="tempAlert" class="fixed top-6 right-6 z-50 transform translate-x-full opacity-0 transition-all duration-500">
        <div class="bg-white/95 backdrop-blur-lg border-l-4 <?php echo $messageType === 'success' ? 'border-green-500' : 'border-red-500'; ?> rounded-xl p-4 shadow-2xl max-w-md">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center <?php echo $messageType === 'success' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'; ?>">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check' : 'exclamation-triangle'; ?>"></i>
                    </div>
                </div>
                <div class="ml-3 flex-1">
                    <p class="text-gray-800 font-medium"><?php echo htmlspecialchars($message); ?></p>
                </div>
            </div>
        </div>
    </div>
    <script>
        setTimeout(() => {
            const alert = document.getElementById('tempAlert');
            if (alert) {
                alert.classList.remove('translate-x-full', 'opacity-0');
                alert.classList.add('translate-x-0', 'opacity-100');
                
                setTimeout(() => {
                    alert.classList.add('translate-x-full', 'opacity-0');
                    setTimeout(() => alert.remove(), 500);
                }, 4000);
            }
        }, 100);
    </script>
    <?php endif; ?>

    <!-- Modern Filters and Recent Comments Section -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        <!-- Enhanced Filters Panel -->
        <div class="xl:col-span-2 bg-white/80 backdrop-blur-xl rounded-2xl p-6 border border-white/20 shadow-xl animate-slideInUp">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-filter text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Smart Filters</h3>
            </div>
            
            <form method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="group">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Status Filter</label>
                        <div class="relative">
                            <select name="status" class="w-full pl-4 pr-10 py-3 bg-white/70 backdrop-blur-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 group-hover:border-gray-300">
                                <option value="">All Status</option>
                                <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>✅ Active</option>
                                <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>❌ Hidden</option>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="group">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Category Filter</label>
                        <div class="relative">
                            <select name="category" class="w-full pl-4 pr-10 py-3 bg-white/70 backdrop-blur-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 group-hover:border-gray-300">
                                <option value="">All Categories</option>
                                <option value="tips" <?php echo $categoryFilter === 'tips' ? 'selected' : ''; ?>>💡 Tips & Advice</option>
                                <option value="success" <?php echo $categoryFilter === 'success' ? 'selected' : ''; ?>>🏆 Success Stories</option>
                                <option value="challenge" <?php echo $categoryFilter === 'challenge' ? 'selected' : ''; ?>>🎯 Challenges</option>
                                <option value="discussion" <?php echo $categoryFilter === 'discussion' ? 'selected' : ''; ?>>💬 Discussion</option>
                                <option value="question" <?php echo $categoryFilter === 'question' ? 'selected' : ''; ?>>❓ Questions</option>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="group">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Content Type</label>
                        <div class="relative">
                            <select name="type" class="w-full pl-4 pr-10 py-3 bg-white/70 backdrop-blur-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 group-hover:border-gray-300">
                                <option value="">All Types</option>
                                <option value="announcements" <?php echo $typeFilter === 'announcements' ? 'selected' : ''; ?>>📢 Announcements</option>
                                <option value="posts" <?php echo $typeFilter === 'posts' ? 'selected' : ''; ?>>📝 User Posts</option>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="w-full group relative overflow-hidden bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 text-white font-semibold py-3 px-6 rounded-xl transform hover:-translate-y-1 hover:shadow-2xl transition-all duration-300">
                    <div class="absolute inset-0 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    <div class="relative flex items-center justify-center space-x-2">
                        <i class="fas fa-search"></i>
                        <span>Apply Smart Filters</span>
                    </div>
                </button>
            </form>
        </div>
        
        <!-- Enhanced Recent Comments Panel -->
        <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-6 border border-white/20 shadow-xl animate-slideInUp" style="animation-delay: 0.2s;">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-teal-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-comments text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Recent Comments</h3>
            </div>
            
            <div class="space-y-4 max-h-96 overflow-y-auto custom-scrollbar">
                <?php foreach ($recentComments as $index => $comment): ?>
                <div class="group p-4 bg-gradient-to-r from-gray-50 to-white rounded-xl border border-gray-100 hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 animate-fadeInUp" style="animation-delay: <?php echo ($index + 1) * 0.1; ?>s;">
                    <div class="flex justify-between items-start">
                        <div class="flex-1">
                            <div class="flex items-center space-x-2 mb-2">
                                <div class="w-8 h-8 bg-gradient-to-r from-purple-400 to-pink-400 rounded-full flex items-center justify-center text-white text-sm font-bold">
                                    <?php echo strtoupper(substr($comment['first_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?></p>
                                    <p class="text-xs text-gray-500">on "<?php echo htmlspecialchars(substr($comment['post_title'], 0, 25)); ?>..."</p>
                                </div>
                            </div>
                            <p class="text-sm text-gray-700 leading-relaxed"><?php echo htmlspecialchars(substr($comment['content'], 0, 80)); ?>...</p>
                            <div class="mt-2 text-xs text-gray-400">
                                <i class="fas fa-clock mr-1"></i>
                                <?php echo date('M j, g:i A', strtotime($comment['created_at'])); ?>
                            </div>
                        </div>
                        <form method="POST" class="ml-3">
                            <input type="hidden" name="action" value="delete_comment">
                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                            <button 
                                type="submit"
                                onclick="return confirm('Delete this comment?')"
                                class="w-8 h-8 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transform hover:scale-110 transition-all duration-200 opacity-0 group-hover:opacity-100"
                                title="Delete Comment"
                            >
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($recentComments)): ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-comment-slash text-gray-400 text-xl"></i>
                    </div>
                    <p class="text-gray-500 font-medium">No recent comments</p>
                    <p class="text-gray-400 text-sm">Comments will appear here as users engage</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modern Posts List -->
    <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-6 border border-white/20 shadow-xl animate-slideInUp" style="animation-delay: 0.4s;">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-newspaper text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Community Posts</h3>
                <span class="px-3 py-1 bg-indigo-100 text-indigo-800 rounded-full text-sm font-semibold"><?php echo count($posts); ?> posts</span>
            </div>
            <button 
                onclick="openCreatePostModal()" 
                class="group relative overflow-hidden bg-gradient-to-r from-green-500 to-teal-500 text-white font-semibold py-2 px-4 rounded-xl transform hover:-translate-y-1 hover:shadow-lg transition-all duration-300"
            >
                <div class="absolute inset-0 bg-gradient-to-r from-green-600 to-teal-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                <div class="relative flex items-center space-x-2">
                    <i class="fas fa-plus-circle"></i>
                    <span>New Post</span>
                </div>
            </button>
        </div>
        
        <?php if (empty($posts)): ?>
        <div class="text-center py-16">
            <div class="w-24 h-24 bg-gradient-to-r from-blue-100 to-purple-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-newspaper text-blue-400 text-3xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-800 mb-2">No posts found</h3>
            <p class="text-gray-500 mb-6">No community posts match your current filters</p>
            <button 
                onclick="openCreatePostModal()" 
                class="inline-flex items-center space-x-2 bg-gradient-to-r from-blue-500 to-purple-500 text-white font-semibold py-3 px-6 rounded-xl hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300"
            >
                <i class="fas fa-plus-circle"></i>
                <span>Create First Post</span>
            </button>
        </div>
        <?php else: ?>
        
        <div class="space-y-6">
            <?php foreach ($posts as $index => $post): ?>
            <div class="group p-6 bg-gradient-to-r from-white to-gray-50 rounded-2xl border border-gray-100 hover:shadow-xl transform hover:-translate-y-2 transition-all duration-500 animate-fadeInUp" style="animation-delay: <?php echo ($index + 1) * 0.1; ?>s;">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <!-- Modern Post Header -->
                        <div class="flex items-start space-x-4 mb-4">
                            <div class="flex-shrink-0">
                                <div class="w-14 h-14 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-2xl flex items-center justify-center text-white font-bold text-lg shadow-lg">
                                    <?php echo strtoupper(substr($post['first_name'] ?? 'A', 0, 1) . substr($post['last_name'] ?? 'N', 0, 1)); ?>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <h3 class="text-xl font-bold text-gray-900 group-hover:text-indigo-600 transition-colors mb-2">
                                            <?php echo htmlspecialchars($post['title']); ?>
                                            <?php if ($post['is_announcement']): ?>
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-full ml-2 shadow-lg transform -rotate-1">
                                                <i class="fas fa-bullhorn mr-1"></i>
                                                Announcement
                                            </span>
                                            <?php endif; ?>
                                        </h3>
                                        <div class="flex items-center space-x-3 text-sm text-gray-600">
                                            <div class="flex items-center space-x-2">
                                                <span class="font-semibold"><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></span>
                                                <?php if ($post['role'] === 'admin'): ?>
                                                <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-bold">Admin</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="text-gray-400">•</span>
                                            <span class="flex items-center space-x-1">
                                                <i class="fas fa-calendar-alt"></i>
                                                <span><?php echo date('M j, Y g:i A', strtotime($post['created_at'])); ?></span>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Status and Category Badges -->
                                    <div class="flex flex-col items-end space-y-2">
                                        <div class="flex items-center space-x-2">
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full shadow-sm
                                                <?php echo $post['is_active'] ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'; ?>">
                                                <?php if ($post['is_active']): ?>
                                                    <i class="fas fa-check-circle mr-1"></i> Active
                                                <?php else: ?>
                                                    <i class="fas fa-eye-slash mr-1"></i> Hidden
                                                <?php endif; ?>
                                            </span>
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full shadow-sm
                                                <?php 
                                                $categoryColors = [
                                                    'tips' => 'bg-yellow-100 text-yellow-800 border border-yellow-200',
                                                    'success' => 'bg-green-100 text-green-800 border border-green-200',
                                                    'challenge' => 'bg-red-100 text-red-800 border border-red-200',
                                                    'discussion' => 'bg-blue-100 text-blue-800 border border-blue-200',
                                                    'question' => 'bg-purple-100 text-purple-800 border border-purple-200'
                                                ];
                                                echo $categoryColors[$post['category']] ?? 'bg-gray-100 text-gray-800 border border-gray-200';
                                                ?>
                                            ">
                                                <?php 
                                                $categoryIcons = [
                                                    'tips' => 'fa-lightbulb',
                                                    'success' => 'fa-trophy',
                                                    'challenge' => 'fa-target',
                                                    'discussion' => 'fa-comments',
                                                    'question' => 'fa-question-circle'
                                                ];
                                                $icon = $categoryIcons[$post['category']] ?? 'fa-tag';
                                                ?>
                                                <i class="fas <?php echo $icon; ?> mr-1"></i><?php echo ucfirst($post['category']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Post Content -->
                        <div class="mb-6 pl-18">
                            <div class="bg-white/50 rounded-xl p-4 border border-gray-100">
                                <p class="text-gray-700 leading-relaxed"><?php echo nl2br(htmlspecialchars(substr($post['content'], 0, 300))); ?><?php echo strlen($post['content']) > 300 ? '...' : ''; ?></p>
                            </div>
                        </div>
                        
                        <!-- Enhanced Engagement Stats -->
                        <div class="flex items-center justify-between pl-18">
                            <div class="flex items-center space-x-6">
                                <div class="flex items-center space-x-2">
                                    <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-heart text-red-500"></i>
                                    </div>
                                    <span class="text-sm font-semibold text-gray-700"><?php echo $post['like_count']; ?> likes</span>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-comment text-blue-500"></i>
                                    </div>
                                    <span class="text-sm font-semibold text-gray-700"><?php echo $post['comment_count']; ?> comments</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Modern Action Buttons -->
                    <div class="flex flex-col space-y-3 ml-6">
                        <!-- Toggle Status -->
                        <form method="POST">
                            <input type="hidden" name="action" value="toggle_post">
                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                            <input type="hidden" name="is_active" value="<?php echo $post['is_active']; ?>">
                            <button 
                                type="submit"
                                class="w-20 px-3 py-2 text-xs font-semibold rounded-xl transition-all duration-300 transform hover:scale-105 shadow-sm
                                <?php echo $post['is_active'] ? 'bg-red-100 text-red-700 hover:bg-red-200 hover:shadow-lg' : 'bg-green-100 text-green-700 hover:bg-green-200 hover:shadow-lg'; ?>"
                                title="<?php echo $post['is_active'] ? 'Hide Post' : 'Show Post'; ?>"
                            >
                                <?php echo $post['is_active'] ? '👁️‍🗨️ Hide' : '👁️ Show'; ?>
                            </button>
                        </form>
                        
                        <!-- View Details -->
                        <button 
                            onclick="viewPostDetailsComprehensive(<?php echo $post['id']; ?>, '<?php echo addslashes($post['title']); ?>')"
                            class="w-20 px-3 py-2 text-xs font-semibold bg-blue-100 text-blue-700 rounded-xl hover:bg-blue-200 hover:shadow-lg transition-all duration-300 transform hover:scale-105"
                            title="View Full Post Details"
                        >
                            📖 Details
                        </button>
                        
                        <!-- View Likes -->
                        <?php if ($post['like_count'] > 0): ?>
                        <button 
                            onclick="viewPostLikes(<?php echo $post['id']; ?>, '<?php echo addslashes($post['title']); ?>')"
                            class="w-20 px-3 py-2 text-xs font-semibold bg-pink-100 text-pink-700 rounded-xl hover:bg-pink-200 hover:shadow-lg transition-all duration-300 transform hover:scale-105"
                            title="View Likes"
                        >
                            ❤️ Likes
                        </button>
                        <?php endif; ?>
                        
                        <!-- View Comments -->
                        <?php if ($post['comment_count'] > 0): ?>
                        <button 
                            onclick="viewPostComments(<?php echo $post['id']; ?>, '<?php echo addslashes($post['title']); ?>')"
                            class="w-20 px-3 py-2 text-xs font-semibold bg-purple-100 text-purple-700 rounded-xl hover:bg-purple-200 hover:shadow-lg transition-all duration-300 transform hover:scale-105"
                            title="View Comments"
                        >
                            💬 Comments
                        </button>
                        <?php endif; ?>
                        
                        <!-- Edit Post -->
                        <button 
                            onclick="editPost(<?php echo $post['id']; ?>, '<?php echo addslashes($post['title']); ?>', '<?php echo addslashes($post['content']); ?>', '<?php echo $post['category']; ?>')"
                            class="w-20 px-3 py-2 text-xs font-semibold bg-yellow-100 text-yellow-700 rounded-xl hover:bg-yellow-200 hover:shadow-lg transition-all duration-300 transform hover:scale-105"
                            title="Edit Post"
                        >
                            ✏️ Edit
                        </button>
                        
                        <!-- Delete Post -->
                        <form method="POST">
                            <input type="hidden" name="action" value="delete_post">
                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                            <button 
                                type="submit"
                                onclick="return confirm('Are you sure you want to delete this post and all its comments?')"
                                class="w-20 px-3 py-2 text-xs font-semibold bg-red-100 text-red-700 rounded-xl hover:bg-red-200 hover:shadow-lg transition-all duration-300 transform hover:scale-105"
                                title="Delete Post"
                            >
                                🗑️ Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php endif; ?>
    </div>

    <!-- Modern Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-6 border border-white/20 shadow-xl animate-slideInUp" style="animation-delay: 0.6s;">
        <div class="flex flex-col sm:flex-row items-center justify-between space-y-4 sm:space-y-0">
            <div class="text-sm text-gray-700 font-medium">
                <span class="inline-flex items-center space-x-2">
                    <i class="fas fa-info-circle text-blue-500"></i>
                    <span>Showing <span class="font-bold text-indigo-600"><?php echo (($page - 1) * $limit) + 1; ?></span> to <span class="font-bold text-indigo-600"><?php echo min($page * $limit, $totalPosts); ?></span> of <span class="font-bold text-indigo-600"><?php echo $totalPosts; ?></span> posts</span>
                </span>
            </div>
            
            <div class="flex items-center space-x-2">
                <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                   class="group inline-flex items-center space-x-2 px-4 py-2 bg-white/70 border border-gray-200 rounded-xl text-gray-700 hover:bg-indigo-50 hover:border-indigo-300 hover:text-indigo-600 transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg">
                    <i class="fas fa-chevron-left group-hover:-translate-x-1 transition-transform duration-300"></i>
                    <span class="font-medium">Previous</span>
                </a>
                <?php endif; ?>
                
                <div class="flex items-center space-x-1">
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="inline-flex items-center justify-center w-10 h-10 text-sm font-bold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg
                       <?php echo $i === $page ? 'bg-gradient-to-r from-indigo-500 to-purple-500 text-white shadow-lg' : 'bg-white/70 border border-gray-200 text-gray-700 hover:bg-indigo-50 hover:border-indigo-300 hover:text-indigo-600'; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                </div>
                
                <?php if ($page < $totalPages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                   class="group inline-flex items-center space-x-2 px-4 py-2 bg-white/70 border border-gray-200 rounded-xl text-gray-700 hover:bg-indigo-50 hover:border-indigo-300 hover:text-indigo-600 transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg">
                    <span class="font-medium">Next</span>
                    <i class="fas fa-chevron-right group-hover:translate-x-1 transition-transform duration-300"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Create Announcement Modal -->
<div id="announcementModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-2xl w-full p-6">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold">Create Announcement</h3>
                <button onclick="closeAnnouncementModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="create_announcement">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                    <input 
                        type="text" 
                        name="title" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Announcement title"
                    >
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                    <select 
                        name="category" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Select Category</option>
                        <option value="tips">Tips & Advice</option>
                        <option value="success">Success Stories</option>
                        <option value="challenge">Challenges</option>
                        <option value="discussion">Discussion</option>
                        <option value="question">Questions</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Content</label>
                    <textarea 
                        name="content" 
                        rows="6" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Write your announcement..."
                    ></textarea>
                </div>
                
                <div class="flex justify-end space-x-3 pt-4">
                    <button 
                        type="button" 
                        onclick="closeAnnouncementModal()"
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors"
                    >
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                    >
                        <i class="fas fa-bullhorn"></i> Create Announcement
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showAnnouncementModal() {
    document.getElementById('announcementModal').classList.remove('hidden');
}

function closeAnnouncementModal() {
    document.getElementById('announcementModal').classList.add('hidden');
}

function viewPostDetails(postId) {
    // In a real implementation, this would open a modal or redirect to a detailed view
    window.open(`../public/community.php?view=post&id=${postId}`, '_blank');
}
</script>

<!-- Modern Create Post Modal -->
<div id="createPostModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-2xl p-8 m-4 w-full max-w-2xl shadow-2xl transform scale-95 transition-all duration-300" id="createPostContent">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-blue-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-plus-circle text-white text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900">Create Community Post</h3>
            </div>
            <button onclick="closeCreatePostModal()" class="w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-xl flex items-center justify-center transition-colors">
                <i class="fas fa-times text-gray-600"></i>
            </button>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="create_post">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Post Title</label>
                <input 
                    type="text" 
                    name="title" 
                    required
                    class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300"
                    placeholder="Enter an engaging title..."
                >
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Category</label>
                <select 
                    name="category" 
                    required
                    class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300"
                >
                    <option value="">Select Category</option>
                    <option value="tips">💡 Tips & Advice</option>
                    <option value="success">🏆 Success Stories</option>
                    <option value="challenge">🎯 Challenges</option>
                    <option value="discussion">💬 Discussion</option>
                    <option value="question">❓ Questions</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Post Content</label>
                <textarea 
                    name="content" 
                    required
                    rows="6"
                    class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 resize-none"
                    placeholder="Share your thoughts with the community..."
                ></textarea>
            </div>
            
            <div class="flex items-center space-x-3">
                <input 
                    type="checkbox" 
                    name="is_announcement" 
                    value="1" 
                    id="isAnnouncement"
                    class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                >
                <label for="isAnnouncement" class="text-sm font-medium text-gray-700">
                    📢 Make this an official announcement
                </label>
            </div>
            
            <div class="flex justify-end space-x-4 pt-4">
                <button 
                    type="button" 
                    onclick="closeCreatePostModal()"
                    class="px-6 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl font-semibold transition-colors"
                >
                    Cancel
                </button>
                <button 
                    type="submit"
                    class="px-8 py-3 bg-gradient-to-r from-green-500 to-blue-500 text-white font-semibold rounded-xl hover:shadow-lg transform hover:-translate-y-0.5 transition-all duration-300"
                >
                    Create Post
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modern Edit Post Modal -->
<div id="editPostModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-2xl p-8 m-4 w-full max-w-2xl shadow-2xl transform scale-95 transition-all duration-300" id="editPostContent">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-edit text-white text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900">Edit Post</h3>
            </div>
            <button onclick="closeEditPostModal()" class="w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-xl flex items-center justify-center transition-colors">
                <i class="fas fa-times text-gray-600"></i>
            </button>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="update_post">
            <input type="hidden" name="post_id" id="editPostId">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Post Title</label>
                <input 
                    type="text" 
                    name="title" 
                    id="editTitle"
                    required
                    class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300"
                >
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Category</label>
                <select 
                    name="category" 
                    id="editCategory"
                    required
                    class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300"
                >
                    <option value="tips">💡 Tips & Advice</option>
                    <option value="success">🏆 Success Stories</option>
                    <option value="challenge">🎯 Challenges</option>
                    <option value="discussion">💬 Discussion</option>
                    <option value="question">❓ Questions</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Post Content</label>
                <textarea 
                    name="content" 
                    id="editContent"
                    required
                    rows="6"
                    class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 resize-none"
                ></textarea>
            </div>
            
            <div class="flex justify-end space-x-4 pt-4">
                <button 
                    type="button" 
                    onclick="closeEditPostModal()"
                    class="px-6 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl font-semibold transition-colors"
                >
                    Cancel
                </button>
                <button 
                    type="submit"
                    class="px-8 py-3 bg-gradient-to-r from-yellow-500 to-orange-500 text-white font-semibold rounded-xl hover:shadow-lg transform hover:-translate-y-0.5 transition-all duration-300"
                >
                    Update Post
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modern Comments Modal -->
<div id="commentsModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-2xl p-8 m-4 w-full max-w-4xl max-h-[80vh] shadow-2xl transform scale-95 transition-all duration-300" id="commentsContent">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-pink-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-comments text-white text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900" id="commentsTitle">Post Comments</h3>
            </div>
            <button onclick="closeCommentsModal()" class="w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-xl flex items-center justify-center transition-colors">
                <i class="fas fa-times text-gray-600"></i>
            </button>
        </div>
        
        <div id="commentsContainer" class="space-y-4 max-h-96 overflow-y-auto custom-scrollbar">
            <!-- Comments will be loaded here -->
        </div>
    </div>
</div>

<!-- Modern Likes Modal -->
<div id="likesModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-2xl p-8 m-4 w-full max-w-2xl max-h-[80vh] shadow-2xl transform scale-95 transition-all duration-300" id="likesContent">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-pink-500 to-red-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-heart text-white text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900" id="likesTitle">Post Likes</h3>
            </div>
            <button onclick="closeLikesModal()" class="w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-xl flex items-center justify-center transition-colors">
                <i class="fas fa-times text-gray-600"></i>
            </button>
        </div>
        
        <div id="likesContainer" class="space-y-3 max-h-96 overflow-y-auto custom-scrollbar">
            <!-- Likes will be loaded here -->
        </div>
    </div>
</div>

<!-- Comprehensive Post Details Modal -->
<div id="postDetailsModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden p-4">
    <div class="bg-white rounded-2xl w-full max-w-6xl max-h-[95vh] shadow-2xl transform scale-95 transition-all duration-300 flex flex-col" id="postDetailsContent">
        <!-- Fixed Header -->
        <div class="flex items-center justify-between p-6 border-b border-gray-200 flex-shrink-0">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-eye text-white text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900">Post Details</h3>
            </div>
            <button onclick="closePostDetailsModal()" class="w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-xl flex items-center justify-center transition-colors">
                <i class="fas fa-times text-gray-600"></i>
            </button>
        </div>
        
        <!-- Scrollable Content Area -->
        <div class="flex-1 overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 h-full p-6">
                <!-- Main Post Content (Left Column) -->
                <div class="lg:col-span-2 h-full">
                    <div class="h-full overflow-y-auto custom-scrollbar pr-2">
                        <div id="postDetailsContainer" class="space-y-6">
                            <!-- Post content will be loaded here -->
                        </div>
                    </div>
                </div>
                
                <!-- Comments Section (Right Column) -->
                <div class="lg:col-span-1 border-l border-gray-200 pl-6 h-full flex flex-col">
                    <!-- Comments Header -->
                    <div class="flex items-center justify-between mb-4 flex-shrink-0">
                        <h4 class="text-lg font-bold text-gray-900 flex items-center space-x-2">
                            <i class="fas fa-comments text-blue-500"></i>
                            <span>Comments</span>
                            <span id="commentsCount" class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">0</span>
                        </h4>
                        <button 
                            id="toggleCommentsBtn" 
                            onclick="toggleCommentsView()"
                            class="px-3 py-1 bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 transition-all duration-300 text-sm font-semibold"
                            title="Hide/Show Comments"
                        >
                            <i id="toggleCommentsIcon" class="fas fa-eye-slash"></i>
                            <span id="toggleCommentsText">Hide</span>
                        </button>
                    </div>
                    
                    <!-- Comments Container - Scrollable -->
                    <div class="flex-1 overflow-hidden">
                        <div id="postCommentsContainer" class="space-y-4 h-full overflow-y-auto custom-scrollbar pr-2">
                            <!-- Comments will be loaded here -->
                        </div>
                        
                        <div id="noCommentsMessage" class="hidden h-full flex flex-col items-center justify-center text-center">
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-comment-slash text-gray-400 text-xl"></i>
                            </div>
                            <p class="text-gray-500 font-medium">No comments yet</p>
                            <p class="text-gray-400 text-sm">Be the first to comment on this post</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Custom Scrollbar */
.custom-scrollbar {
    scrollbar-width: thin;
    scrollbar-color: #D1D5DB #F9FAFB;
}

.custom-scrollbar::-webkit-scrollbar {
    width: 8px;
}

.custom-scrollbar::-webkit-scrollbar-track {
    background: #F9FAFB;
    border-radius: 4px;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #D1D5DB;
    border-radius: 4px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #9CA3AF;
}

/* Modal specific scrollbar improvements */
.custom-scrollbar::-webkit-scrollbar-corner {
    background: #F9FAFB;
}

/* Better spacing for scrollable content */
.custom-scrollbar.pr-2 {
    padding-right: 0.5rem;
}

/* Ensure proper height calculation for flex containers */
.modal-content-grid {
    height: calc(95vh - 6rem); /* Full modal height minus header */
}

/* Modern Animations */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideInUp {
    from { 
        opacity: 0; 
        transform: translateY(30px); 
    }
    to { 
        opacity: 1; 
        transform: translateY(0); 
    }
}

@keyframes slideInLeft {
    from { 
        opacity: 0; 
        transform: translateX(-30px); 
    }
    to { 
        opacity: 1; 
        transform: translateX(0); 
    }
}

@keyframes slideInRight {
    from { 
        opacity: 0; 
        transform: translateX(30px); 
    }
    to { 
        opacity: 1; 
        transform: translateX(0); 
    }
}

@keyframes fadeInUp {
    from { 
        opacity: 0; 
        transform: translateY(20px); 
    }
    to { 
        opacity: 1; 
        transform: translateY(0); 
    }
}

.animate-fadeIn { animation: fadeIn 0.6s ease-out; }
.animate-slideInUp { animation: slideInUp 0.8s ease-out both; }
.animate-slideInLeft { animation: slideInLeft 0.8s ease-out both; }
.animate-slideInRight { animation: slideInRight 0.8s ease-out both; }
.animate-fadeInUp { animation: fadeInUp 0.6s ease-out both; }

/* Line clamp for text truncation */
.line-clamp-2 {
    overflow: hidden;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    line-clamp: 2;
}

/* Modal animations */
.modal-enter {
    transform: scale(0.9);
    opacity: 0;
}

.modal-enter-active {
    transform: scale(1);
    opacity: 1;
    transition: all 0.3s ease-out;
}

/* Prose styling for post content */
.prose p {
    margin-bottom: 1rem;
}

.prose p:last-child {
    margin-bottom: 0;
}

/* Enhanced hover effects */
.group:hover .group-hover\:opacity-100 {
    opacity: 1;
}

/* Mobile responsive improvements for modals */
@media (max-width: 1024px) {
    #postDetailsModal .grid {
        grid-template-columns: 1fr;
    }
    
    #postDetailsModal .lg\:col-span-2 {
        max-height: 50vh;
    }
    
    #postDetailsModal .lg\:col-span-1 {
        border-left: none;
        border-top: 1px solid #e5e7eb;
        padding-left: 0;
        padding-top: 1.5rem;
        max-height: 40vh;
    }
}

/* Improved spacing and layout for comments */
.comment-item {
    transition: all 0.2s ease;
}

.comment-item:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}
</style>

<script>
// Modern alert system
function showAlert(message, type = 'success') {
    const alertContainer = document.getElementById('alertContainer');
    const alertId = 'alert-' + Date.now();
    
    const alertTypes = {
        success: 'bg-green-500 border-green-400 text-white',
        error: 'bg-red-500 border-red-400 text-white',
        warning: 'bg-yellow-500 border-yellow-400 text-white',
        info: 'bg-blue-500 border-blue-400 text-white'
    };
    
    const alertIcons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    
    const alertHTML = `
        <div id="${alertId}" class="transform translate-x-full transition-all duration-500 ease-out ${alertTypes[type]} border-l-4 rounded-xl shadow-2xl p-4 max-w-md backdrop-blur-lg">
            <div class="flex items-center space-x-3">
                <div class="flex-shrink-0">
                    <i class="fas ${alertIcons[type]} text-xl"></i>
                </div>
                <div class="flex-1">
                    <p class="font-semibold">${message}</p>
                </div>
                <button onclick="dismissAlert('${alertId}')" class="flex-shrink-0 ml-2 text-white/80 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    `;
    
    alertContainer.insertAdjacentHTML('beforeend', alertHTML);
    
    // Animate in
    setTimeout(() => {
        const alert = document.getElementById(alertId);
        if (alert) {
            alert.classList.remove('translate-x-full');
            alert.classList.add('translate-x-0');
        }
    }, 100);
    
    // Auto dismiss
    setTimeout(() => {
        dismissAlert(alertId);
    }, 5000);
}

function dismissAlert(alertId) {
    const alert = document.getElementById(alertId);
    if (alert) {
        alert.classList.add('translate-x-full');
        setTimeout(() => {
            alert.remove();
        }, 500);
    }
}

// Modal functions
function openCreatePostModal() {
    const modal = document.getElementById('createPostModal');
    const content = document.getElementById('createPostContent');
    
    modal.classList.remove('hidden');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        content.classList.remove('modal-enter');
        content.classList.add('modal-enter-active');
    }, 10);
}

function closeCreatePostModal() {
    const modal = document.getElementById('createPostModal');
    const content = document.getElementById('createPostContent');
    
    content.classList.remove('modal-enter-active');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        content.classList.remove('modal-enter');
    }, 300);
}

function editPost(postId, title, content, category) {
    const modal = document.getElementById('editPostModal');
    const modalContent = document.getElementById('editPostContent');
    
    document.getElementById('editPostId').value = postId;
    document.getElementById('editTitle').value = title;
    document.getElementById('editContent').value = content;
    document.getElementById('editCategory').value = category;
    
    modal.classList.remove('hidden');
    modalContent.classList.add('modal-enter');
    
    setTimeout(() => {
        modalContent.classList.remove('modal-enter');
        modalContent.classList.add('modal-enter-active');
    }, 10);
}

function closeEditPostModal() {
    const modal = document.getElementById('editPostModal');
    const content = document.getElementById('editPostContent');
    
    content.classList.remove('modal-enter-active');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        content.classList.remove('modal-enter');
    }, 300);
}

async function viewComments(postId, postTitle) {
    const modal = document.getElementById('commentsModal');
    const modalContent = document.getElementById('commentsContent');
    const container = document.getElementById('commentsContainer');
    const title = document.getElementById('commentsTitle');
    
    title.textContent = `Comments for "${postTitle}"`;
    container.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-blue-500"></i><p class="mt-2 text-gray-600">Loading comments...</p></div>';
    
    modal.classList.remove('hidden');
    modalContent.classList.add('modal-enter');
    
    setTimeout(() => {
        modalContent.classList.remove('modal-enter');
        modalContent.classList.add('modal-enter-active');
    }, 10);
    
    // Load comments via API
    try {
        const response = await fetch(`../backend/api/community.php?action=get_comments&post_id=${postId}`);
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(comment => `
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                    <div class="flex items-start justify-between">
                        <div class="flex items-start space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center text-white font-bold">
                                ${comment.first_name.charAt(0)}${comment.last_name.charAt(0)}
                            </div>
                            <div>
                                <div class="flex items-center space-x-2 mb-1">
                                    <span class="font-semibold text-gray-900">${comment.first_name} ${comment.last_name}</span>
                                    <span class="text-xs text-gray-500">@${comment.username}</span>
                                </div>
                                <p class="text-gray-700 mb-2">${comment.content}</p>
                                <span class="text-xs text-gray-500">${new Date(comment.created_at).toLocaleString()}</span>
                            </div>
                        </div>
                        <form method="POST" class="ml-3">
                            <input type="hidden" name="action" value="delete_comment">
                            <input type="hidden" name="comment_id" value="${comment.id}">
                            <button 
                                type="submit"
                                onclick="return confirm('Delete this comment?')"
                                class="w-8 h-8 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transform hover:scale-110 transition-all duration-200"
                                title="Delete Comment"
                            >
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = `
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-comment-slash text-gray-400 text-xl"></i>
                    </div>
                    <p class="text-gray-500 font-medium">No comments yet</p>
                    <p class="text-gray-400 text-sm">Be the first to comment on this post</p>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading comments:', error);
        container.innerHTML = `
            <div class="text-center py-8">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                </div>
                <p class="text-red-600 font-medium">Error loading comments</p>
                <p class="text-gray-500 text-sm">Please try again later</p>
            </div>
        `;
    }
}

async function viewPostComments(postId, postTitle) {
    await viewComments(postId, postTitle);
}

async function viewPostLikes(postId, postTitle) {
    const modal = document.getElementById('likesModal');
    const modalContent = document.getElementById('likesContent');
    const container = document.getElementById('likesContainer');
    const title = document.getElementById('likesTitle');
    
    title.textContent = `Likes for "${postTitle}"`;
    container.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-pink-500"></i><p class="mt-2 text-gray-600">Loading likes...</p></div>';
    
    modal.classList.remove('hidden');
    modalContent.classList.add('modal-enter');
    
    setTimeout(() => {
        modalContent.classList.remove('modal-enter');
        modalContent.classList.add('modal-enter-active');
    }, 10);
    
    // Load likes via API
    try {
        const response = await fetch(`../backend/api/community.php?action=get_post_likes&post_id=${postId}`);
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(like => `
                <div class="flex items-center justify-between p-3 bg-gradient-to-r from-pink-50 to-red-50 rounded-xl border border-pink-100">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-r from-pink-500 to-red-500 rounded-full flex items-center justify-center text-white font-bold">
                            ${like.first_name.charAt(0)}${like.last_name.charAt(0)}
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="font-semibold text-gray-900">${like.first_name} ${like.last_name}</span>
                                <span class="text-xs text-gray-500">@${like.username}</span>
                            </div>
                            <span class="text-xs text-gray-500">${new Date(like.created_at).toLocaleString()}</span>
                        </div>
                    </div>
                    <div class="text-red-500">
                        <i class="fas fa-heart"></i>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = `
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-heart-broken text-gray-400 text-xl"></i>
                    </div>
                    <p class="text-gray-500 font-medium">No likes yet</p>
                    <p class="text-gray-400 text-sm">Be the first to like this post</p>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading likes:', error);
        container.innerHTML = `
            <div class="text-center py-8">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                </div>
                <p class="text-red-600 font-medium">Error loading likes</p>
                <p class="text-gray-500 text-sm">Please try again later</p>
            </div>
        `;
    }
}

function closeCommentsModal() {
    const modal = document.getElementById('commentsModal');
    const content = document.getElementById('commentsContent');
    
    content.classList.remove('modal-enter-active');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        content.classList.remove('modal-enter');
    }, 300);
}

function closeLikesModal() {
    const modal = document.getElementById('likesModal');
    const content = document.getElementById('likesContent');
    
    content.classList.remove('modal-enter-active');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        content.classList.remove('modal-enter');
    }, 300);
}

function closePostDetailsModal() {
    const modal = document.getElementById('postDetailsModal');
    const content = document.getElementById('postDetailsContent');
    
    content.classList.remove('modal-enter-active');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        content.classList.remove('modal-enter');
    }, 300);
}

// Comprehensive Post Details View
async function viewPostDetailsComprehensive(postId, postTitle) {
    const modal = document.getElementById('postDetailsModal');
    const modalContent = document.getElementById('postDetailsContent');
    const container = document.getElementById('postDetailsContainer');
    const commentsContainer = document.getElementById('postCommentsContainer');
    const commentsCount = document.getElementById('commentsCount');
    const noCommentsMessage = document.getElementById('noCommentsMessage');
    
    // Show loading state
    container.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-blue-500"></i><p class="mt-2 text-gray-600">Loading post details...</p></div>';
    commentsContainer.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-lg text-blue-500"></i></div>';
    
    modal.classList.remove('hidden');
    modalContent.classList.add('modal-enter');
    
    setTimeout(() => {
        modalContent.classList.remove('modal-enter');
        modalContent.classList.add('modal-enter-active');
    }, 10);
    
    try {
        // Load post details
        const postResponse = await fetch(`../backend/api/community.php?action=get_post_details&post_id=${postId}`);
        const postResult = await postResponse.json();
        
        if (postResult.success) {
            const post = postResult.data;
            
            container.innerHTML = `
                <div class="bg-gradient-to-r from-white to-gray-50 rounded-2xl p-6 border border-gray-100 shadow-sm">
                    <!-- Post Header -->
                    <div class="flex items-start space-x-4 mb-6">
                        <div class="w-16 h-16 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-2xl flex items-center justify-center text-white font-bold text-xl shadow-lg">
                            ${post.first_name.charAt(0)}${post.last_name.charAt(0)}
                        </div>
                        <div class="flex-1">
                            <div class="flex items-start justify-between mb-2">
                                <h2 class="text-2xl font-bold text-gray-900 leading-tight">
                                    ${post.title}
                                    ${post.is_announcement == 1 ? '<span class="inline-flex items-center px-3 py-1 text-xs font-bold bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-full ml-2 shadow-lg"><i class="fas fa-bullhorn mr-1"></i>Announcement</span>' : ''}
                                </h2>
                                <div class="flex space-x-2">
                                    <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full shadow-sm ${post.is_active ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'}">
                                        ${post.is_active ? '<i class="fas fa-check-circle mr-1"></i>Active' : '<i class="fas fa-eye-slash mr-1"></i>Hidden'}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4 text-sm text-gray-600 mb-4">
                                <div class="flex items-center space-x-2">
                                    <span class="font-semibold">${post.first_name} ${post.last_name}</span>
                                    ${post.role === 'admin' ? '<span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-bold">Admin</span>' : ''}
                                </div>
                                <span class="text-gray-400">•</span>
                                <span class="flex items-center space-x-1">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span>${new Date(post.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</span>
                                </span>
                            </div>
                            <div class="flex items-center space-x-2 mb-4">
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full shadow-sm bg-blue-100 text-blue-800 border border-blue-200">
                                    <i class="fas fa-tag mr-1"></i>${post.category.charAt(0).toUpperCase() + post.category.slice(1)}
                                </span>
                                <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full shadow-sm bg-gray-100 text-gray-800 border border-gray-200">
                                    <i class="fas fa-file-alt mr-1"></i>${post.post_type}
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Post Content -->
                    <div class="mb-6">
                        <div class="bg-white/70 rounded-xl p-6 border border-gray-100">
                            <h4 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Content</h4>
                            <div class="prose prose-gray max-w-none">
                                <p class="text-gray-700 leading-relaxed whitespace-pre-wrap">${post.content}</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Engagement Stats -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div class="bg-gradient-to-r from-red-50 to-pink-50 rounded-xl p-4 border border-red-100">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-heart text-red-500"></i>
                                </div>
                                <div>
                                    <div class="text-2xl font-bold text-red-600">${post.like_count || 0}</div>
                                    <div class="text-sm text-red-700 font-medium">Likes</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-4 border border-blue-100">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-comment text-blue-500"></i>
                                </div>
                                <div>
                                    <div class="text-2xl font-bold text-blue-600">${post.comment_count || 0}</div>
                                    <div class="text-sm text-blue-700 font-medium">Comments</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Post Metadata -->
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3 uppercase tracking-wide">Metadata</h4>
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="font-medium text-gray-600">Post ID:</span>
                                <span class="text-gray-900">#${post.id}</span>
                            </div>
                            <div>
                                <span class="font-medium text-gray-600">Status:</span>
                                <span class="text-gray-900">${post.status}</span>
                            </div>
                            <div>
                                <span class="font-medium text-gray-600">Created:</span>
                                <span class="text-gray-900">${new Date(post.created_at).toLocaleDateString()}</span>
                            </div>
                            <div>
                                <span class="font-medium text-gray-600">Updated:</span>
                                <span class="text-gray-900">${new Date(post.updated_at).toLocaleDateString()}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        } else {
            container.innerHTML = `
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                    </div>
                    <p class="text-red-600 font-medium">Error loading post details</p>
                    <p class="text-gray-500 text-sm">Please try again later</p>
                </div>
            `;
        }
        
        // Load comments
        const commentsResponse = await fetch(`../backend/api/community.php?action=get_comments&post_id=${postId}`);
        const commentsResult = await commentsResponse.json();
        
        if (commentsResult.success && commentsResult.data.length > 0) {
            commentsCount.textContent = commentsResult.data.length;
            noCommentsMessage.classList.add('hidden');
            commentsContainer.classList.remove('hidden');
            
            commentsContainer.innerHTML = commentsResult.data.map(comment => `
                <div class="group p-4 bg-gray-50 rounded-xl border border-gray-100 hover:shadow-sm transition-all duration-200">
                    <div class="flex items-start justify-between">
                        <div class="flex items-start space-x-3 flex-1">
                            <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center text-white font-bold text-sm">
                                ${comment.first_name.charAt(0)}${comment.last_name.charAt(0)}
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-2">
                                    <span class="font-semibold text-gray-900 text-sm">${comment.first_name} ${comment.last_name}</span>
                                    <span class="text-xs text-gray-500">@${comment.username}</span>
                                    <span class="text-xs text-gray-400">•</span>
                                    <span class="text-xs text-gray-500">${new Date(comment.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</span>
                                </div>
                                <p class="text-gray-700 text-sm leading-relaxed">${comment.content}</p>
                            </div>
                        </div>
                        <form method="POST" class="ml-3" onsubmit="return confirm('Delete this comment?')">
                            <input type="hidden" name="action" value="delete_comment">
                            <input type="hidden" name="comment_id" value="${comment.id}">
                            <button 
                                type="submit"
                                class="w-7 h-7 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transform hover:scale-110 transition-all duration-200 opacity-0 group-hover:opacity-100"
                                title="Delete Comment"
                            >
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
            `).join('');
        } else {
            commentsCount.textContent = '0';
            noCommentsMessage.classList.remove('hidden');
            commentsContainer.classList.add('hidden');
        }
        
    } catch (error) {
        console.error('Error loading post details:', error);
        container.innerHTML = `
            <div class="text-center py-8">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                </div>
                <p class="text-red-600 font-medium">Error loading post details</p>
                <p class="text-gray-500 text-sm">Please try again later</p>
            </div>
        `;
    }
}

// Toggle Comments Visibility
let commentsVisible = true;
function toggleCommentsView() {
    const commentsContainer = document.getElementById('postCommentsContainer');
    const noCommentsMessage = document.getElementById('noCommentsMessage');
    const toggleBtn = document.getElementById('toggleCommentsBtn');
    const toggleIcon = document.getElementById('toggleCommentsIcon');
    const toggleText = document.getElementById('toggleCommentsText');
    const commentsParent = commentsContainer.parentElement;
    
    if (commentsVisible) {
        // Hide comments
        commentsContainer.style.display = 'none';
        noCommentsMessage.style.display = 'none';
        toggleIcon.className = 'fas fa-eye';
        toggleText.textContent = 'Show';
        toggleBtn.classList.remove('bg-gray-100', 'text-gray-600');
        toggleBtn.classList.add('bg-blue-100', 'text-blue-600');
        
        // Show a placeholder message when hidden
        if (!document.getElementById('commentsHiddenMessage')) {
            const hiddenMessage = document.createElement('div');
            hiddenMessage.id = 'commentsHiddenMessage';
            hiddenMessage.className = 'flex-1 flex items-center justify-center text-center';
            hiddenMessage.innerHTML = `
                <div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-eye-slash text-blue-500"></i>
                    </div>
                    <p class="text-gray-500 font-medium">Comments are hidden</p>
                    <p class="text-gray-400 text-sm">Click "Show" to view comments</p>
                </div>
            `;
            commentsParent.appendChild(hiddenMessage);
        }
        
        commentsVisible = false;
    } else {
        // Show comments
        commentsContainer.style.display = 'block';
        const hiddenMessage = document.getElementById('commentsHiddenMessage');
        if (hiddenMessage) {
            hiddenMessage.remove();
        }
        
        if (commentsContainer.children.length === 0) {
            noCommentsMessage.style.display = 'flex';
        }
        toggleIcon.className = 'fas fa-eye-slash';
        toggleText.textContent = 'Hide';
        toggleBtn.classList.remove('bg-blue-100', 'text-blue-600');
        toggleBtn.classList.add('bg-gray-100', 'text-gray-600');
        commentsVisible = true;
    }
}

function viewPostDetails(postId) {
    // This would typically open a detailed view or navigate to the post
    showAlert('Post details functionality would be implemented here', 'info');
}

function showAnnouncementModal() {
    // Open the create post modal with announcement pre-selected
    openCreatePostModal();
    document.getElementById('isAnnouncement').checked = true;
    showAlert('Creating an official announcement', 'info');
}

// Close modals when clicking outside
document.addEventListener('click', function(event) {
    const modals = ['createPostModal', 'editPostModal', 'commentsModal', 'likesModal', 'postDetailsModal'];
    
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (event.target === modal) {
            if (modalId === 'createPostModal') closeCreatePostModal();
            else if (modalId === 'editPostModal') closeEditPostModal();
            else if (modalId === 'commentsModal') closeCommentsModal();
            else if (modalId === 'likesModal') closeLikesModal();
            else if (modalId === 'postDetailsModal') closePostDetailsModal();
        }
    });
});

// Show success/error messages based on URL parameters or session
document.addEventListener('DOMContentLoaded', function() {
    // Check for success/error messages
    <?php if (isset($_SESSION['success_message'])): ?>
        showAlert('<?php echo addslashes($_SESSION['success_message']); ?>', 'success');
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        showAlert('<?php echo addslashes($_SESSION['error_message']); ?>', 'error');
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});
</script>

<?php include 'includes/footer.php'; ?>

<?php include 'includes/footer.php'; ?>