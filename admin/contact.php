<?php
require_once '../backend/utils/session.php';
require_once '../backend/config/db.php';

// Require admin authentication
requireAdmin();

$pageTitle = "Contact Messages";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $db = getDB();
        
        if ($_POST['action'] === 'update_status') {
            $messageId = (int)$_POST['message_id'];
            $status = $_POST['status'];
            
            if (!in_array($status, ['new', 'read', 'replied', 'resolved'])) {
                throw new Exception('Invalid status specified');
            }
            
            $stmt = $db->prepare("UPDATE contact_submissions SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $messageId]);
            
            $message = "Message status updated successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'add_note') {
            $messageId = (int)$_POST['message_id'];
            $note = trim($_POST['note']);
            
            if (empty($note)) {
                throw new Exception('Note cannot be empty');
            }
            
            $stmt = $db->prepare("UPDATE contact_submissions SET admin_response = ?, status = 'replied', responded_by = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$note, getCurrentUserId(), $messageId]);
            
            $message = "Admin response added successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'delete_message') {
            $messageId = (int)$_POST['message_id'];
            
            $stmt = $db->prepare("DELETE FROM contact_submissions WHERE id = ?");
            $stmt->execute([$messageId]);
            
            $message = "Message deleted successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'mark_all_read') {
            $stmt = $db->prepare("UPDATE contact_submissions SET status = 'read', updated_at = NOW() WHERE status = 'new'");
            $stmt->execute();
            
            $affectedRows = $stmt->rowCount();
            $message = "Marked {$affectedRows} messages as read!";
            $messageType = "success";
        }
        
    } catch (Exception $e) {
        error_log("Admin contact management error: " . $e->getMessage());
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
    
    // Set session messages for feedback
    if (isset($message)) {
        if ($messageType === 'success') {
            $_SESSION['success_message'] = $message;
        } else {
            $_SESSION['error_message'] = $message;
        }
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? '';
$subjectFilter = $_GET['subject'] ?? '';
$sortBy = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query with filters
try {
    $db = getDB();
    
    $whereConditions = [];
    $params = [];
    
    if (!empty($statusFilter)) {
        $whereConditions[] = "status = ?";
        $params[] = $statusFilter;
    }
    
    if (!empty($subjectFilter)) {
        $whereConditions[] = "subject LIKE ?";
        $params[] = "%{$subjectFilter}%";
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM contact_submissions $whereClause";
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $totalMessages = $stmt->fetch()['total'];
    $totalPages = ceil($totalMessages / $limit);
    
    // Get messages with pagination
    $validSorts = ['created_at', 'name', 'email', 'subject', 'status'];
    $sortBy = in_array($sortBy, $validSorts) ? $sortBy : 'created_at';
    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
    
    $query = "
        SELECT cs.*, u.username as responded_by_username, u.first_name, u.last_name
        FROM contact_submissions cs
        LEFT JOIN users u ON cs.responded_by = u.id
        $whereClause 
        ORDER BY $sortBy $order 
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $messages = $stmt->fetchAll();
    
    // Get comprehensive statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_messages,
            SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
            SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read_count,
            SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied_count,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
            AVG(
                CASE 
                    WHEN status = 'resolved' AND updated_at != created_at 
                    THEN TIMESTAMPDIFF(HOUR, created_at, updated_at) 
                    ELSE NULL 
                END
            ) as avg_response_hours
        FROM contact_submissions
    ");
    $messageStats = $stmt->fetch();
    
    // Get recent activity
    $stmt = $db->query("
        SELECT 
            cs.*,
            u.username as responded_by_username,
            u.first_name,
            u.last_name
        FROM contact_submissions cs
        LEFT JOIN users u ON cs.responded_by = u.id
        WHERE cs.updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY cs.updated_at DESC
        LIMIT 10
    ");
    $recentActivity = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error fetching contact messages: " . $e->getMessage());
    $messages = [];
    $totalMessages = 0;
    $totalPages = 0;
    $messageStats = [];
    $recentActivity = [];
}

include 'includes/header.php';
?>

<!-- Modern Floating Alert Container -->
<div id="alertContainer" class="fixed top-4 right-4 z-50 space-y-2"></div>

<div class="space-y-8 animate-fadeIn">
    <!-- Modern Header Section with Gradient -->
    <div class="bg-gradient-to-r from-cyan-500 via-blue-500 to-indigo-600 rounded-2xl p-8 text-white shadow-2xl">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-8">
            <div class="animate-slideInLeft">
                <h1 class="text-4xl font-bold mb-2">Contact Messages</h1>
                <p class="text-cyan-100 text-lg">Manage customer inquiries and support requests</p>
            </div>
            
            <div class="mt-6 lg:mt-0 flex space-x-3">
                <form method="POST" class="inline-block">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button 
                        type="submit" 
                        class="group relative overflow-hidden px-6 py-3 bg-white/10 backdrop-blur-lg text-white font-semibold rounded-xl border border-white/20 hover:bg-white/20 transform hover:-translate-y-1 transition-all duration-300 animate-slideInRight"
                        style="animation-delay: 0.1s;"
                        onclick="return confirm('Mark all new messages as read?')"
                    >
                        <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 transform -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                        <div class="relative flex items-center space-x-2">
                            <i class="fas fa-check-double text-xl"></i>
                            <span>Mark All Read</span>
                        </div>
                    </button>
                </form>
                
                <button 
                    onclick="refreshMessages()" 
                    class="group relative overflow-hidden px-8 py-3 bg-white/10 backdrop-blur-lg text-white font-semibold rounded-xl border border-white/20 hover:bg-white/20 transform hover:-translate-y-1 transition-all duration-300 animate-slideInRight"
                    style="animation-delay: 0.2s;"
                >
                    <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 transform -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                    <div class="relative flex items-center space-x-2">
                        <i class="fas fa-sync-alt text-xl"></i>
                        <span>Refresh</span>
                    </div>
                </button>
            </div>
        </div>
        
        <!-- Enhanced Stats Cards with Animations -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.1s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-blue-300 to-blue-100 bg-clip-text text-transparent">
                    <?php echo number_format($messageStats['total_messages'] ?? 0); ?>
                </div>
                <p class="text-cyan-200 text-sm font-medium">Total Messages</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-blue-400 to-blue-300 rounded-full animate-pulse"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.2s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-red-300 to-red-100 bg-clip-text text-transparent">
                    <?php echo number_format($messageStats['new_count'] ?? 0); ?>
                </div>
                <p class="text-cyan-200 text-sm font-medium">New</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-red-400 to-red-300 rounded-full animate-pulse" style="animation-delay: 0.3s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.3s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-yellow-300 to-yellow-100 bg-clip-text text-transparent">
                    <?php echo number_format($messageStats['read_count'] ?? 0); ?>
                </div>
                <p class="text-cyan-200 text-sm font-medium">Read</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-yellow-400 to-yellow-300 rounded-full animate-pulse" style="animation-delay: 0.6s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.4s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-purple-300 to-purple-100 bg-clip-text text-transparent">
                    <?php echo number_format($messageStats['replied_count'] ?? 0); ?>
                </div>
                <p class="text-cyan-200 text-sm font-medium">Replied</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-purple-400 to-purple-300 rounded-full animate-pulse" style="animation-delay: 0.9s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.5s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-green-300 to-green-100 bg-clip-text text-transparent">
                    <?php echo number_format($messageStats['resolved_count'] ?? 0); ?>
                </div>
                <p class="text-cyan-200 text-sm font-medium">Resolved</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-green-400 to-green-300 rounded-full animate-pulse" style="animation-delay: 1.2s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.6s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-pink-300 to-pink-100 bg-clip-text text-transparent">
                    <?php echo number_format($messageStats['avg_response_hours'] ?? 0); ?>h
                </div>
                <p class="text-cyan-200 text-sm font-medium">Avg Response</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-pink-400 to-pink-300 rounded-full animate-pulse" style="animation-delay: 1.5s;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modern Alert Display -->
    <?php if (isset($_SESSION['success_message']) || isset($_SESSION['error_message'])): ?>
    <div id="tempAlert" class="fixed top-6 right-6 z-50 transform translate-x-full opacity-0 transition-all duration-500">
        <div class="bg-white/95 backdrop-blur-lg border-l-4 <?php echo isset($_SESSION['success_message']) ? 'border-green-500' : 'border-red-500'; ?> rounded-xl p-4 shadow-2xl max-w-md">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center <?php echo isset($_SESSION['success_message']) ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'; ?>">
                        <i class="fas fa-<?php echo isset($_SESSION['success_message']) ? 'check' : 'exclamation-triangle'; ?>"></i>
                    </div>
                </div>
                <div class="ml-3 flex-1">
                    <p class="text-gray-800 font-medium">
                        <?php 
                        echo htmlspecialchars($_SESSION['success_message'] ?? $_SESSION['error_message']); 
                        unset($_SESSION['success_message'], $_SESSION['error_message']);
                        ?>
                    </p>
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

    <!-- Modern Filters and Recent Activity Section -->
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
                            <select name="status" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 appearance-none pr-10">
                                <option value="">All Statuses</option>
                                <option value="new" <?php echo $statusFilter === 'new' ? 'selected' : ''; ?>>🔴 New</option>
                                <option value="read" <?php echo $statusFilter === 'read' ? 'selected' : ''; ?>>👁️ Read</option>
                                <option value="replied" <?php echo $statusFilter === 'replied' ? 'selected' : ''; ?>>💬 Replied</option>
                                <option value="resolved" <?php echo $statusFilter === 'resolved' ? 'selected' : ''; ?>>✅ Resolved</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 group-hover:text-blue-500 transition-colors"></i>
                        </div>
                    </div>
                    
                    <div class="group">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Subject Search</label>
                        <div class="relative">
                            <input 
                                type="text" 
                                name="subject" 
                                value="<?php echo htmlspecialchars($subjectFilter); ?>"
                                class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 pl-10"
                                placeholder="Search by subject..."
                            >
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 group-hover:text-blue-500 transition-colors"></i>
                        </div>
                    </div>
                    
                    <div class="group">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Sort By</label>
                        <div class="relative">
                            <select name="sort" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 appearance-none pr-10">
                                <option value="created_at" <?php echo $sortBy === 'created_at' ? 'selected' : ''; ?>>Date Received</option>
                                <option value="name" <?php echo $sortBy === 'name' ? 'selected' : ''; ?>>Name</option>
                                <option value="subject" <?php echo $sortBy === 'subject' ? 'selected' : ''; ?>>Subject</option>
                                <option value="status" <?php echo $sortBy === 'status' ? 'selected' : ''; ?>>Status</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 group-hover:text-blue-500 transition-colors"></i>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="w-full group relative overflow-hidden bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500 text-white font-semibold py-3 px-6 rounded-xl transform hover:-translate-y-1 hover:shadow-2xl transition-all duration-300">
                    <div class="absolute inset-0 bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    <div class="relative flex items-center justify-center space-x-2">
                        <i class="fas fa-search"></i>
                        <span>Apply Smart Filters</span>
                    </div>
                </button>
            </form>
        </div>
        
        <!-- Enhanced Recent Activity Panel -->
        <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-6 border border-white/20 shadow-xl animate-slideInUp" style="animation-delay: 0.2s;">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-teal-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-clock text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Recent Activity</h3>
            </div>
            
            <div class="space-y-4 max-h-96 overflow-y-auto custom-scrollbar">
                <?php foreach ($recentActivity as $index => $activity): ?>
                <div class="group p-4 bg-gradient-to-r from-gray-50 to-white rounded-xl border border-gray-100 hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 animate-fadeInUp" style="animation-delay: <?php echo ($index + 1) * 0.1; ?>s;">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center space-x-2 mb-2">
                                <?php
                                $statusIcons = [
                                    'new' => ['fas fa-envelope', 'text-red-500'],
                                    'read' => ['fas fa-eye', 'text-blue-500'],
                                    'replied' => ['fas fa-reply', 'text-purple-500'],
                                    'resolved' => ['fas fa-check-circle', 'text-green-500']
                                ];
                                $iconData = $statusIcons[$activity['status']] ?? ['fas fa-envelope', 'text-gray-500'];
                                ?>
                                <div class="w-6 h-6 rounded-full bg-gray-100 flex items-center justify-center">
                                    <i class="<?php echo $iconData[0]; ?> text-xs <?php echo $iconData[1]; ?>"></i>
                                </div>
                                <p class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars($activity['name']); ?></p>
                            </div>
                            <p class="text-gray-600 text-xs line-clamp-2 mb-1"><?php echo htmlspecialchars($activity['subject']); ?></p>
                            <div class="flex items-center justify-between">
                                <span class="text-xs <?php echo $statusIcons[$activity['status']][1] ?? 'text-gray-500'; ?> font-medium">
                                    <?php echo ucfirst($activity['status']); ?>
                                </span>
                                <span class="text-gray-400 text-xs"><?php echo date('M d, H:i', strtotime($activity['updated_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($recentActivity)): ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-clock text-gray-400 text-xl"></i>
                    </div>
                    <p class="text-gray-500 font-medium">No recent activity</p>
                    <p class="text-gray-400 text-sm">Recent message updates will appear here</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modern Messages List -->
    <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-6 border border-white/20 shadow-xl animate-slideInUp" style="animation-delay: 0.4s;">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-envelope text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Contact Messages</h3>
                <span class="px-3 py-1 bg-indigo-100 text-indigo-800 rounded-full text-sm font-semibold"><?php echo count($messages); ?> messages</span>
            </div>
        </div>
        
        <?php if (empty($messages)): ?>
        <div class="text-center py-16">
            <div class="w-24 h-24 bg-gradient-to-r from-blue-100 to-purple-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-envelope-open text-blue-400 text-3xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-800 mb-2">No messages found</h3>
            <p class="text-gray-500 mb-6">No contact messages match your current filters</p>
        </div>
        <?php else: ?>
        
        <div class="space-y-6">
            <?php foreach ($messages as $index => $msg): ?>
            <div class="group message-card bg-gradient-to-r from-white to-gray-50 rounded-2xl border border-gray-100 hover:shadow-2xl transform hover:-translate-y-2 transition-all duration-500 animate-fadeInUp overflow-hidden" style="animation-delay: <?php echo ($index + 1) * 0.1; ?>s;">
                <!-- Priority/Status Indicator -->
                <?php
                $statusColors = [
                    'new' => 'bg-red-500',
                    'read' => 'bg-blue-500',
                    'replied' => 'bg-purple-500',
                    'resolved' => 'bg-green-500'
                ];
                $statusColor = $statusColors[$msg['status']] ?? 'bg-gray-500';
                ?>
                <div class="<?php echo $statusColor; ?> h-1 w-full"></div>
                
                <div class="p-6">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between">
                        <div class="flex-1">
                            <!-- Message Header -->
                            <div class="flex items-start space-x-4 mb-4">
                                <div class="w-14 h-14 bg-gradient-to-r from-blue-400 to-purple-500 rounded-2xl flex items-center justify-center text-white font-bold text-lg shadow-lg">
                                    <?php echo strtoupper(substr($msg['name'], 0, 2)); ?>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <h4 class="font-bold text-lg text-gray-900 group-hover:text-indigo-600 transition-colors">
                                            <?php echo htmlspecialchars($msg['name']); ?>
                                        </h4>
                                        
                                        <!-- Status and Priority Badges -->
                                        <div class="flex items-center space-x-2">
                                            <?php
                                            $statusStyles = [
                                                'new' => 'bg-red-100 text-red-800 border-red-200',
                                                'read' => 'bg-blue-100 text-blue-800 border-blue-200',
                                                'replied' => 'bg-purple-100 text-purple-800 border-purple-200',
                                                'resolved' => 'bg-green-100 text-green-800 border-green-200'
                                            ];
                                            $statusStyle = $statusStyles[$msg['status']] ?? 'bg-gray-100 text-gray-800 border-gray-200';
                                            ?>
                                            <span class="inline-flex items-center px-3 py-1 text-xs font-semibold rounded-full border <?php echo $statusStyle; ?>">
                                                <?php
                                                $statusIcons = [
                                                    'new' => 'fas fa-circle',
                                                    'read' => 'fas fa-eye',
                                                    'replied' => 'fas fa-reply',
                                                    'resolved' => 'fas fa-check-circle'
                                                ];
                                                $statusIcon = $statusIcons[$msg['status']] ?? 'fas fa-envelope';
                                                ?>
                                                <i class="<?php echo $statusIcon; ?> mr-1"></i>
                                                <?php echo ucfirst($msg['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center space-x-4 text-sm text-gray-600 mb-2">
                                        <span class="flex items-center">
                                            <i class="fas fa-envelope mr-2"></i>
                                            <?php echo htmlspecialchars($msg['email']); ?>
                                        </span>
                                        <span class="flex items-center">
                                            <i class="fas fa-calendar mr-2"></i>
                                            <?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?>
                                        </span>
                                    </div>
                                    
                                    <p class="text-lg font-semibold text-gray-800 mb-3">
                                        <?php echo htmlspecialchars($msg['subject']); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Message Content -->
                            <div class="bg-gray-50 rounded-xl p-4 mb-4 border-l-4 border-indigo-500">
                                <p class="text-gray-700 leading-relaxed whitespace-pre-wrap"><?php echo htmlspecialchars($msg['message']); ?></p>
                            </div>
                            
                            <!-- Admin Response -->
                            <?php if (!empty($msg['admin_response'])): ?>
                            <div class="bg-green-50 border-l-4 border-green-500 rounded-xl p-4 mb-4">
                                <div class="flex items-center justify-between mb-2">
                                    <p class="text-sm font-semibold text-green-800 flex items-center">
                                        <i class="fas fa-user-shield mr-2"></i>
                                        Admin Response
                                    </p>
                                    <?php if ($msg['responded_by_username']): ?>
                                    <p class="text-xs text-green-600">
                                        by <?php echo htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']); ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                                <p class="text-green-700 leading-relaxed whitespace-pre-wrap"><?php echo htmlspecialchars($msg['admin_response']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Message Meta -->
                            <div class="flex items-center text-xs text-gray-500 space-x-4 pt-2 border-t border-gray-200">
                                <span class="flex items-center">
                                    <i class="fas fa-clock mr-1"></i>
                                    Received: <?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?>
                                </span>
                                <?php if ($msg['updated_at'] && $msg['updated_at'] !== $msg['created_at']): ?>
                                <span class="flex items-center">
                                    <i class="fas fa-edit mr-1"></i>
                                    Updated: <?php echo date('M j, Y g:i A', strtotime($msg['updated_at'])); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Modern Action Panel -->
                        <div class="flex flex-col space-y-3 mt-6 lg:mt-0 lg:ml-8 lg:w-48">
                            <!-- Status Update Dropdown -->
                            <div class="group">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Update Status</label>
                                <form method="POST" class="relative">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                    <select 
                                        name="status" 
                                        onchange="this.form.submit()"
                                        class="w-full text-sm px-3 py-2 bg-white border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all duration-300 appearance-none pr-8"
                                    >
                                        <option value="new" <?php echo $msg['status'] === 'new' ? 'selected' : ''; ?>>🔴 New</option>
                                        <option value="read" <?php echo $msg['status'] === 'read' ? 'selected' : ''; ?>>👁️ Read</option>
                                        <option value="replied" <?php echo $msg['status'] === 'replied' ? 'selected' : ''; ?>>💬 Replied</option>
                                        <option value="resolved" <?php echo $msg['status'] === 'resolved' ? 'selected' : ''; ?>>✅ Resolved</option>
                                    </select>
                                    <i class="fas fa-chevron-down absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                                </form>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="space-y-2">
                                <button 
                                    onclick="addResponse(<?php echo $msg['id']; ?>)"
                                    class="w-full group relative overflow-hidden bg-gradient-to-r from-blue-500 to-indigo-500 text-white font-semibold py-2 px-3 rounded-xl hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300"
                                    title="Add Admin Response"
                                >
                                    <div class="absolute inset-0 bg-gradient-to-r from-blue-600 to-indigo-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                    <div class="relative flex items-center justify-center space-x-2">
                                        <i class="fas fa-reply text-sm"></i>
                                        <span class="text-sm">Respond</span>
                                    </div>
                                </button>
                                
                                <a 
                                    href="mailto:<?php echo htmlspecialchars($msg['email']); ?>?subject=Re: <?php echo urlencode($msg['subject']); ?>"
                                    class="w-full group relative overflow-hidden bg-gradient-to-r from-green-500 to-emerald-500 text-white font-semibold py-2 px-3 rounded-xl hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 block text-center"
                                    title="Reply via Email"
                                >
                                    <div class="absolute inset-0 bg-gradient-to-r from-green-600 to-emerald-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                    <div class="relative flex items-center justify-center space-x-2">
                                        <i class="fas fa-envelope text-sm"></i>
                                        <span class="text-sm">Email Reply</span>
                                    </div>
                                </a>
                                
                                <button 
                                    onclick="viewFullMessage(<?php echo htmlspecialchars(json_encode($msg)); ?>)"
                                    class="w-full group relative overflow-hidden bg-gradient-to-r from-purple-500 to-pink-500 text-white font-semibold py-2 px-3 rounded-xl hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300"
                                    title="View Full Details"
                                >
                                    <div class="absolute inset-0 bg-gradient-to-r from-purple-600 to-pink-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                    <div class="relative flex items-center justify-center space-x-2">
                                        <i class="fas fa-eye text-sm"></i>
                                        <span class="text-sm">Details</span>
                                    </div>
                                </button>
                                
                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this message?')">
                                    <input type="hidden" name="action" value="delete_message">
                                    <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                    <button 
                                        type="submit"
                                        class="w-full group relative overflow-hidden bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold py-2 px-3 rounded-xl hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300"
                                        title="Delete Message"
                                    >
                                        <div class="absolute inset-0 bg-gradient-to-r from-red-600 to-red-700 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                        <div class="relative flex items-center justify-center space-x-2">
                                            <i class="fas fa-trash text-sm"></i>
                                            <span class="text-sm">Delete</span>
                                        </div>
                                    </button>
                                </form>
                            </div>
                        </div>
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
                    <span>Showing <span class="font-bold text-blue-600"><?php echo (($page - 1) * $limit) + 1; ?></span> to <span class="font-bold text-blue-600"><?php echo min($page * $limit, $totalMessages); ?></span> of <span class="font-bold text-blue-600"><?php echo $totalMessages; ?></span> messages</span>
                </span>
            </div>
            
            <div class="flex items-center space-x-2">
                <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                   class="group inline-flex items-center space-x-2 px-4 py-2 bg-white/70 border border-gray-200 rounded-xl text-gray-700 hover:bg-blue-50 hover:border-blue-300 hover:text-blue-600 transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg">
                    <i class="fas fa-chevron-left text-sm"></i>
                    <span>Previous</span>
                </a>
                <?php endif; ?>
                
                <div class="flex items-center space-x-1">
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="inline-flex items-center justify-center w-10 h-10 text-sm font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg <?php echo $i === $page ? 'bg-blue-500 text-white shadow-lg' : 'bg-white/70 border border-gray-200 text-gray-700 hover:bg-blue-50 hover:border-blue-300 hover:text-blue-600'; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                </div>
                
                <?php if ($page < $totalPages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                   class="group inline-flex items-center space-x-2 px-4 py-2 bg-white/70 border border-gray-200 rounded-xl text-gray-700 hover:bg-blue-50 hover:border-blue-300 hover:text-blue-600 transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg">
                    <span>Next</span>
                    <i class="fas fa-chevron-right text-sm"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modern Add Response Modal -->
<div id="responseModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden p-4">
    <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[95vh] shadow-2xl transform scale-95 transition-all duration-300 overflow-hidden" id="responseModalContent">
        <!-- Fixed Header -->
        <div class="flex items-center justify-between p-6 border-b border-gray-200 bg-gradient-to-r from-blue-500 to-indigo-500 text-white">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-reply text-white text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold">Add Admin Response</h3>
            </div>
            <button onclick="closeResponseModal()" class="w-10 h-10 bg-white/20 hover:bg-white/30 rounded-xl flex items-center justify-center transition-colors">
                <i class="fas fa-times text-white"></i>
            </button>
        </div>
        
        <!-- Scrollable Content -->
        <div class="p-6 overflow-y-auto max-h-[calc(95vh-5rem)]">
            <form method="POST" class="space-y-6" id="responseForm">
                <input type="hidden" name="action" value="add_note">
                <input type="hidden" name="message_id" id="responseMessageId">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Admin Response</label>
                    <textarea 
                        name="note" 
                        rows="8" 
                        required
                        class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 resize-none"
                        placeholder="Write your response to the user's inquiry..."
                    ></textarea>
                    <p class="text-sm text-gray-500 mt-2">This response will be stored internally. Use the email reply button to send directly to the user.</p>
                </div>
                
                <div class="flex justify-end space-x-4 pt-4">
                    <button 
                        type="button" 
                        onclick="closeResponseModal()"
                        class="px-6 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl font-semibold transition-colors"
                    >
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        class="px-8 py-3 bg-gradient-to-r from-blue-500 to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg transform hover:-translate-y-0.5 transition-all duration-300"
                    >
                        Add Response
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modern Message Details Modal -->
<div id="detailsModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden p-4">
    <div class="bg-white rounded-2xl w-full max-w-4xl max-h-[95vh] shadow-2xl transform scale-95 transition-all duration-300 overflow-hidden" id="detailsModalContent">
        <!-- Fixed Header -->
        <div class="flex items-center justify-between p-6 border-b border-gray-200 bg-gradient-to-r from-purple-500 to-pink-500 text-white">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-eye text-white text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold">Message Details</h3>
            </div>
            <button onclick="closeDetailsModal()" class="w-10 h-10 bg-white/20 hover:bg-white/30 rounded-xl flex items-center justify-center transition-colors">
                <i class="fas fa-times text-white"></i>
            </button>
        </div>
        
        <!-- Scrollable Content -->
        <div id="messageDetailsContainer" class="p-6 overflow-y-auto max-h-[calc(95vh-5rem)]">
            <!-- Message details will be loaded here -->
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

/* Message Card Hover Effects */
.message-card {
    transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.message-card:hover {
    transform: translateY(-8px) scale(1.01);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
}

/* Line clamp for text truncation */
.line-clamp-2 {
    overflow: hidden;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    line-clamp: 2;
}

.line-clamp-3 {
    overflow: hidden;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
    line-clamp: 3;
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
function addResponse(messageId) {
    const modal = document.getElementById('responseModal');
    const content = document.getElementById('responseModalContent');
    
    document.getElementById('responseMessageId').value = messageId;
    document.querySelector('#responseForm textarea[name="note"]').value = '';
    
    modal.classList.remove('hidden');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        content.classList.remove('modal-enter');
        content.classList.add('modal-enter-active');
    }, 10);
    
    // Focus on textarea
    setTimeout(() => {
        document.querySelector('#responseForm textarea[name="note"]').focus();
    }, 300);
}

function closeResponseModal() {
    const modal = document.getElementById('responseModal');
    const content = document.getElementById('responseModalContent');
    const form = document.getElementById('responseForm');
    
    content.classList.remove('modal-enter-active');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        content.classList.remove('modal-enter');
        form.reset();
    }, 300);
}

function viewFullMessage(message) {
    const modal = document.getElementById('detailsModal');
    const content = document.getElementById('detailsModalContent');
    const container = document.getElementById('messageDetailsContainer');
    
    // Format timestamp
    const createdDate = new Date(message.created_at);
    const updatedDate = message.updated_at ? new Date(message.updated_at) : null;
    
    // Status styling
    const statusStyles = {
        'new': 'bg-red-100 text-red-800 border-red-200',
        'read': 'bg-blue-100 text-blue-800 border-blue-200',
        'replied': 'bg-purple-100 text-purple-800 border-purple-200',
        'resolved': 'bg-green-100 text-green-800 border-green-200'
    };
    const statusStyle = statusStyles[message.status] || 'bg-gray-100 text-gray-800 border-gray-200';
    
    container.innerHTML = `
        <div class="space-y-6">
            <!-- Contact Information -->
            <div class="bg-gradient-to-r from-gray-50 to-white rounded-2xl p-6 border border-gray-100">
                <h4 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-user text-blue-500 mr-2"></i>
                    Contact Information
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-gradient-to-r from-blue-400 to-purple-500 rounded-xl flex items-center justify-center text-white font-bold text-lg">
                            ${message.name.substring(0, 2).toUpperCase()}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">${message.name}</p>
                            <p class="text-gray-600 text-sm">${message.email}</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end space-x-2">
                        <span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full border ${statusStyle}">
                            ${message.status.charAt(0).toUpperCase() + message.status.slice(1)}
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Message Details -->
            <div class="bg-gradient-to-r from-white to-gray-50 rounded-2xl p-6 border border-gray-100">
                <h4 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-envelope text-indigo-500 mr-2"></i>
                    Message Details
                </h4>
                <div class="space-y-4">
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Subject:</label>
                        <p class="text-lg font-semibold text-gray-900 mt-1">${message.subject}</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Message:</label>
                        <div class="bg-gray-50 rounded-xl p-4 mt-2 border-l-4 border-indigo-500">
                            <p class="text-gray-700 leading-relaxed whitespace-pre-wrap">${message.message}</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Admin Response -->
            ${message.admin_response ? `
            <div class="bg-green-50 rounded-2xl p-6 border border-green-200">
                <h4 class="text-lg font-bold text-green-800 mb-4 flex items-center">
                    <i class="fas fa-user-shield text-green-600 mr-2"></i>
                    Admin Response
                </h4>
                <div class="bg-white rounded-xl p-4 border-l-4 border-green-500">
                    <p class="text-gray-700 leading-relaxed whitespace-pre-wrap">${message.admin_response}</p>
                </div>
                ${message.responded_by_username ? `
                <p class="text-sm text-green-600 mt-3">
                    Response by: ${message.first_name} ${message.last_name} (@${message.responded_by_username})
                </p>
                ` : ''}
            </div>
            ` : ''}
            
            <!-- Timestamps -->
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl p-6 border border-blue-200">
                <h4 class="text-lg font-bold text-blue-800 mb-4 flex items-center">
                    <i class="fas fa-clock text-blue-600 mr-2"></i>
                    Timeline
                </h4>
                <div class="space-y-3">
                    <div class="flex items-center justify-between py-2 border-b border-blue-200">
                        <span class="text-sm font-semibold text-blue-700">Message Received:</span>
                        <span class="text-sm text-blue-600">${createdDate.toLocaleString()}</span>
                    </div>
                    ${updatedDate && updatedDate.getTime() !== createdDate.getTime() ? `
                    <div class="flex items-center justify-between py-2">
                        <span class="text-sm font-semibold text-blue-700">Last Updated:</span>
                        <span class="text-sm text-blue-600">${updatedDate.toLocaleString()}</span>
                    </div>
                    ` : ''}
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="flex flex-wrap gap-3">
                <button 
                    onclick="addResponse(${message.id}); closeDetailsModal();"
                    class="flex items-center space-x-2 px-4 py-2 bg-gradient-to-r from-blue-500 to-indigo-500 text-white font-semibold rounded-xl hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300"
                >
                    <i class="fas fa-reply"></i>
                    <span>Add Response</span>
                </button>
                
                <a 
                    href="mailto:${message.email}?subject=Re: ${encodeURIComponent(message.subject)}&body=Dear ${encodeURIComponent(message.name)},%0D%0A%0D%0AThank you for contacting us.%0D%0A%0D%0ABest regards,%0D%0AEco Tracker Team"
                    class="flex items-center space-x-2 px-4 py-2 bg-gradient-to-r from-green-500 to-emerald-500 text-white font-semibold rounded-xl hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300"
                >
                    <i class="fas fa-envelope"></i>
                    <span>Email Reply</span>
                </a>
            </div>
        </div>
    `;
    
    modal.classList.remove('hidden');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        content.classList.remove('modal-enter');
        content.classList.add('modal-enter-active');
    }, 10);
}

function closeDetailsModal() {
    const modal = document.getElementById('detailsModal');
    const content = document.getElementById('detailsModalContent');
    
    content.classList.remove('modal-enter-active');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        content.classList.remove('modal-enter');
    }, 300);
}

function refreshMessages() {
    showAlert('Refreshing messages...', 'info');
    setTimeout(() => {
        window.location.reload();
    }, 1000);
}

// Close modals when clicking outside
document.addEventListener('click', function(event) {
    const modals = ['responseModal', 'detailsModal', 'liveChatModal'];
    
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (event.target === modal) {
            if (modalId === 'responseModal') closeResponseModal();
            else if (modalId === 'detailsModal') closeDetailsModal();
            else if (modalId === 'liveChatModal') closeLiveChatModal();
        }
    });
});

// Keyboard shortcuts
document.addEventListener('keydown', function(event) {
    // Escape key to close modals
    if (event.key === 'Escape') {
        closeResponseModal();
        closeDetailsModal();
        closeLiveChatModal();
    }
});

// Show success/error messages
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
    
    // Add loading states to forms
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
                
                // Re-enable after 3 seconds to prevent permanent disable
                setTimeout(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = submitBtn.dataset.originalText || 'Submit';
                }, 3000);
            }
        });
    });
});

// Legacy function compatibility
function addNote(messageId) {
    addResponse(messageId);
}

function closeNoteModal() {
    closeResponseModal();
}
</script>

<?php include 'includes/footer.php'; ?>