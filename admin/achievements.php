<?php
require_once '../backend/utils/session.php';
require_once '../backend/config/db.php';

// Require admin authentication
requireAdmin();

$pageTitle = "Achievements Management";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $db = getDB();
        
        if ($_POST['action'] === 'create_achievement') {
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $icon = $_POST['icon'];
            $criteriaType = $_POST['criteria_type'];
            $criteriaValue = (int)$_POST['criteria_value'];
            $ecoPointsReward = (int)$_POST['eco_points_reward'];
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($name) || empty($description) || empty($criteriaType) || $criteriaValue <= 0) {
                throw new Exception('Name, description, criteria type, and criteria value are required');
            }
            
            $stmt = $db->prepare("
                INSERT INTO achievements (name, description, icon, criteria_type, criteria_value, eco_points_reward, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $icon, $criteriaType, $criteriaValue, $ecoPointsReward, $isActive]);
            
            $message = "Achievement created successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'update_achievement') {
            $achievementId = (int)$_POST['achievement_id'];
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $icon = $_POST['icon'];
            $criteriaType = $_POST['criteria_type'];
            $criteriaValue = (int)$_POST['criteria_value'];
            $ecoPointsReward = (int)$_POST['eco_points_reward'];
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($name) || empty($description) || empty($criteriaType) || $criteriaValue <= 0) {
                throw new Exception('Name, description, criteria type, and criteria value are required');
            }
            
            $stmt = $db->prepare("
                UPDATE achievements 
                SET name = ?, description = ?, icon = ?, criteria_type = ?, criteria_value = ?, eco_points_reward = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $icon, $criteriaType, $criteriaValue, $ecoPointsReward, $isActive, $achievementId]);
            
            $message = "Achievement updated successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'delete_achievement') {
            $achievementId = (int)$_POST['achievement_id'];
            
            // Check if achievement has been earned by users
            $stmt = $db->prepare("SELECT COUNT(*) as earned_count FROM user_achievements WHERE achievement_id = ?");
            $stmt->execute([$achievementId]);
            $earnedCount = $stmt->fetch()['earned_count'];
            
            if ($earnedCount > 0) {
                // Don't delete, just deactivate
                $stmt = $db->prepare("UPDATE achievements SET is_active = 0 WHERE id = ?");
                $stmt->execute([$achievementId]);
                $message = "Achievement deactivated (cannot delete as it has been earned by users)";
                $messageType = "warning";
            } else {
                // Safe to delete
                $stmt = $db->prepare("DELETE FROM achievements WHERE id = ?");
                $stmt->execute([$achievementId]);
                $message = "Achievement deleted successfully!";
                $messageType = "success";
            }
            
        } elseif ($_POST['action'] === 'toggle_status') {
            $achievementId = (int)$_POST['achievement_id'];
            
            $stmt = $db->prepare("SELECT is_active FROM achievements WHERE id = ?");
            $stmt->execute([$achievementId]);
            $currentStatus = $stmt->fetchColumn();
            
            $newStatus = $currentStatus ? 0 : 1;
            $stmt = $db->prepare("UPDATE achievements SET is_active = ? WHERE id = ?");
            $stmt->execute([$newStatus, $achievementId]);
            
            $message = "Achievement status updated successfully!";
            $messageType = "success";
        }
        
    } catch (Exception $e) {
        error_log("Admin achievements error: " . $e->getMessage());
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
$typeFilter = $_GET['type'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

try {
    $db = getDB();
    
    $whereConditions = [];
    $params = [];
    
    if (!empty($statusFilter)) {
        if ($statusFilter === 'active') {
            $whereConditions[] = "a.is_active = 1";
        } else {
            $whereConditions[] = "a.is_active = 0";
        }
    }
    
    if (!empty($typeFilter)) {
        $whereConditions[] = "a.criteria_type = ?";
        $params[] = $typeFilter;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM achievements a $whereClause";
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $totalAchievements = $stmt->fetch()['total'];
    $totalPages = ceil($totalAchievements / $limit);
    
    // Get achievements with earned count
    $query = "
        SELECT 
            a.*,
            COUNT(ua.id) as earned_count,
            (SELECT COUNT(DISTINCT user_id) FROM user_achievements WHERE achievement_id = a.id) as unique_earners
        FROM achievements a
        LEFT JOIN user_achievements ua ON a.id = ua.achievement_id
        $whereClause
        GROUP BY a.id
        ORDER BY a.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $achievements = $stmt->fetchAll();
    
    // Get achievement statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_achievements,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_achievements,
            (SELECT COUNT(*) FROM user_achievements) as total_earned,
            (SELECT COUNT(DISTINCT user_id) FROM user_achievements) as users_with_achievements,
            (SELECT AVG(eco_points_reward) FROM achievements WHERE is_active = 1) as avg_reward_points
        FROM achievements
    ");
    $achievementStats = $stmt->fetch();
    
    // Get recent achievement earners
    $stmt = $db->prepare("
        SELECT 
            ua.*,
            u.username,
            u.first_name,
            u.last_name,
            a.name as achievement_name,
            a.icon,
            a.eco_points_reward
        FROM user_achievements ua
        JOIN users u ON ua.user_id = u.id
        JOIN achievements a ON ua.achievement_id = a.id
        ORDER BY ua.earned_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentEarners = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error fetching achievements data: " . $e->getMessage());
    $achievements = [];
    $totalAchievements = 0;
    $totalPages = 0;
    $achievementStats = [];
    $recentEarners = [];
}

include 'includes/header.php';
?>

<!-- Modern Floating Alert Container -->
<div id="alertContainer" class="fixed top-4 right-4 z-50 space-y-2"></div>

<div class="space-y-8 animate-fadeIn">
    <!-- Modern Header Section with Gradient -->
    <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-red-500 rounded-2xl p-8 text-white shadow-2xl">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-8">
            <div class="animate-slideInLeft">
                <h1 class="text-4xl font-bold mb-2">Achievement Management</h1>
                <p class="text-orange-100 text-lg">Create, manage, and track user achievements and rewards</p>
            </div>
            
            <div class="mt-6 lg:mt-0 flex space-x-3">
                <button 
                    onclick="openCreateModal()" 
                    class="group relative overflow-hidden px-8 py-3 bg-white/10 backdrop-blur-lg text-white font-semibold rounded-xl border border-white/20 hover:bg-white/20 transform hover:-translate-y-1 transition-all duration-300 animate-slideInRight"
                    style="animation-delay: 0.2s;"
                >
                    <div class="absolute inset-0 bg-gradient-to-r from-white/0 via-white/10 to-white/0 transform -skew-x-12 -translate-x-full group-hover:translate-x-full transition-transform duration-700"></div>
                    <div class="relative flex items-center space-x-2">
                        <i class="fas fa-plus-circle text-xl"></i>
                        <span>Create Achievement</span>
                    </div>
                </button>
            </div>
        </div>
        
        <!-- Enhanced Stats Cards with Animations -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-6">
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.1s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-yellow-300 to-yellow-100 bg-clip-text text-transparent">
                    <?php echo number_format($achievementStats['total_achievements'] ?? 0); ?>
                </div>
                <p class="text-orange-200 text-sm font-medium">Total Achievements</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-yellow-400 to-yellow-300 rounded-full animate-pulse"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.2s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-green-300 to-green-100 bg-clip-text text-transparent">
                    <?php echo number_format($achievementStats['active_achievements'] ?? 0); ?>
                </div>
                <p class="text-orange-200 text-sm font-medium">Active</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-green-400 to-green-300 rounded-full animate-pulse" style="animation-delay: 0.3s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.3s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-blue-300 to-blue-100 bg-clip-text text-transparent">
                    <?php echo number_format($achievementStats['total_earned'] ?? 0); ?>
                </div>
                <p class="text-orange-200 text-sm font-medium">Times Earned</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-blue-400 to-blue-300 rounded-full animate-pulse" style="animation-delay: 0.6s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.4s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-purple-300 to-purple-100 bg-clip-text text-transparent">
                    <?php echo number_format($achievementStats['users_with_achievements'] ?? 0); ?>
                </div>
                <p class="text-orange-200 text-sm font-medium">Active Users</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-purple-400 to-purple-300 rounded-full animate-pulse" style="animation-delay: 0.9s;"></div>
                </div>
            </div>
            
            <div class="bg-white/10 backdrop-blur-lg rounded-xl p-4 text-center transform hover:scale-105 transition-all duration-300 animate-fadeInUp" style="animation-delay: 0.5s;">
                <div class="text-3xl font-bold mb-1 bg-gradient-to-r from-pink-300 to-pink-100 bg-clip-text text-transparent">
                    <?php echo number_format($achievementStats['avg_reward_points'] ?? 0); ?>
                </div>
                <p class="text-orange-200 text-sm font-medium">Avg Reward</p>
                <div class="mt-2 h-1 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-pink-400 to-pink-300 rounded-full animate-pulse" style="animation-delay: 1.2s;"></div>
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

    <!-- Modern Filters and Recent Earners Section -->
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
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="group">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Status Filter</label>
                        <div class="relative">
                            <select name="status" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-300 appearance-none pr-10">
                                <option value="">All Statuses</option>
                                <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 group-hover:text-orange-500 transition-colors"></i>
                        </div>
                    </div>
                    
                    <div class="group">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Criteria Type</label>
                        <div class="relative">
                            <select name="type" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-300 appearance-none pr-10">
                                <option value="">All Types</option>
                                <option value="habits_completed" <?php echo $typeFilter === 'habits_completed' ? 'selected' : ''; ?>>Habits Completed</option>
                                <option value="streak_days" <?php echo $typeFilter === 'streak_days' ? 'selected' : ''; ?>>Streak Days</option>
                                <option value="eco_score" <?php echo $typeFilter === 'eco_score' ? 'selected' : ''; ?>>Eco Score</option>
                                <option value="posts_created" <?php echo $typeFilter === 'posts_created' ? 'selected' : ''; ?>>Posts Created</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 group-hover:text-orange-500 transition-colors"></i>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="w-full group relative overflow-hidden bg-gradient-to-r from-orange-500 via-red-500 to-pink-500 text-white font-semibold py-3 px-6 rounded-xl transform hover:-translate-y-1 hover:shadow-2xl transition-all duration-300">
                    <div class="absolute inset-0 bg-gradient-to-r from-orange-600 via-red-600 to-pink-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    <div class="relative flex items-center justify-center space-x-2">
                        <i class="fas fa-search"></i>
                        <span>Apply Smart Filters</span>
                    </div>
                </button>
            </form>
        </div>
        
        <!-- Enhanced Recent Earners Panel -->
        <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-6 border border-white/20 shadow-xl animate-slideInUp" style="animation-delay: 0.2s;">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-trophy text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Recent Earners</h3>
            </div>
            
            <div class="space-y-4 max-h-96 overflow-y-auto custom-scrollbar">
                <?php foreach ($recentEarners as $index => $earner): ?>
                <div class="group p-4 bg-gradient-to-r from-gray-50 to-white rounded-xl border border-gray-100 hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 animate-fadeInUp" style="animation-delay: <?php echo ($index + 1) * 0.1; ?>s;">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-r from-yellow-400 to-orange-400 rounded-full flex items-center justify-center">
                            <i class="<?php echo $earner['icon']; ?> text-white text-sm"></i>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars($earner['first_name'] . ' ' . $earner['last_name']); ?></p>
                            <p class="text-gray-600 text-xs"><?php echo htmlspecialchars($earner['achievement_name']); ?></p>
                            <p class="text-orange-600 text-xs font-medium">+<?php echo $earner['eco_points_reward']; ?> points</p>
                        </div>
                        <span class="text-gray-400 text-xs"><?php echo date('M d', strtotime($earner['earned_at'])); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($recentEarners)): ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-medal text-gray-400 text-xl"></i>
                    </div>
                    <p class="text-gray-500 font-medium">No recent achievements</p>
                    <p class="text-gray-400 text-sm">Achievement earners will appear here</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modern Achievements Grid -->
    <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-6 border border-white/20 shadow-xl animate-slideInUp" style="animation-delay: 0.4s;">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-medal text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Achievements</h3>
                <span class="px-3 py-1 bg-orange-100 text-orange-800 rounded-full text-sm font-semibold"><?php echo count($achievements); ?> items</span>
            </div>
        </div>
        
        <?php if (empty($achievements)): ?>
        <div class="text-center py-16">
            <div class="w-24 h-24 bg-gradient-to-r from-yellow-100 to-orange-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-medal text-yellow-500 text-3xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-800 mb-2">No achievements found</h3>
            <p class="text-gray-500 mb-6">No achievements match your current filters</p>
            <button 
                onclick="openCreateModal()" 
                class="inline-flex items-center space-x-2 bg-gradient-to-r from-orange-500 to-red-500 text-white font-semibold py-3 px-6 rounded-xl hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300"
            >
                <i class="fas fa-plus-circle"></i>
                <span>Create First Achievement</span>
            </button>
        </div>
        <?php else: ?>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php foreach ($achievements as $index => $achievement): ?>
            <div class="group achievement-card bg-gradient-to-br from-white to-gray-50 rounded-2xl p-6 border border-gray-100 hover:shadow-2xl transform hover:-translate-y-3 transition-all duration-500 animate-fadeInUp" style="animation-delay: <?php echo ($index + 1) * 0.1; ?>s;">
                <!-- Achievement Status Badge -->
                <div class="flex justify-between items-start mb-4">
                    <div class="w-14 h-14 bg-gradient-to-r from-yellow-400 to-orange-400 rounded-2xl flex items-center justify-center text-white text-2xl shadow-lg transform group-hover:scale-110 transition-transform duration-300">
                        <i class="<?php echo htmlspecialchars($achievement['icon']); ?>"></i>
                    </div>
                    <div class="flex flex-col items-end space-y-2">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $achievement['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'; ?>">
                            <?php echo $achievement['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                </div>
                
                <!-- Achievement Content -->
                <div class="space-y-3 mb-6">
                    <h4 class="font-bold text-lg text-gray-900 group-hover:text-orange-600 transition-colors line-clamp-2">
                        <?php echo htmlspecialchars($achievement['name']); ?>
                    </h4>
                    <p class="text-gray-600 text-sm leading-relaxed line-clamp-3">
                        <?php echo htmlspecialchars($achievement['description']); ?>
                    </p>
                </div>
                
                <!-- Achievement Details -->
                <div class="flex flex-wrap gap-2 mb-6 mt-auto">
                    <div class="flex items-center space-x-1.5 px-2.5 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-bold border border-indigo-100 shadow-sm">
                        <i class="fas fa-bullseye text-[10px]"></i>
                        <span>
                            <?php 
                            $criteriaLabels = [
                                'habits_completed' => 'Habits',
                                'streak_days' => 'Days',
                                'eco_score' => 'Points',
                                'posts_created' => 'Posts'
                            ];
                            echo $achievement['criteria_value'] . ' ' . ($criteriaLabels[$achievement['criteria_type']] ?? ucfirst($achievement['criteria_type'])); 
                            ?>
                        </span>
                    </div>
                    <div class="flex items-center space-x-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-bold border border-emerald-100 shadow-sm">
                        <i class="fas fa-coins text-amber-500 text-[10px]"></i>
                        <span><?php echo $achievement['eco_points_reward']; ?> XP</span>
                    </div>
                    <div class="flex items-center space-x-1.5 px-2.5 py-1 bg-slate-50 text-slate-700 rounded-lg text-xs font-bold border border-slate-100 shadow-sm">
                        <i class="fas fa-users text-[10px]"></i>
                        <span><?php echo $achievement['unique_earners']; ?> earned</span>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex items-center space-x-2 pt-4 border-t border-gray-100/50">
                    <button 
                        onclick="editAchievement(<?php echo htmlspecialchars(json_encode($achievement)); ?>)"
                        class="flex-1 flex items-center justify-center space-x-1.5 bg-blue-50 text-blue-600 font-bold py-2.5 px-3 rounded-xl hover:bg-blue-600 hover:text-white transform hover:-translate-y-1 transition-all duration-300 shadow-sm"
                        title="Edit Achievement"
                    >
                        <i class="fas fa-edit text-xs"></i>
                        <span class="text-xs uppercase tracking-wider">Edit</span>
                    </button>
                    
                    <form method="POST" class="flex-1">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="achievement_id" value="<?php echo $achievement['id']; ?>">
                        <button 
                            type="submit"
                            class="w-full flex items-center justify-center space-x-1.5 <?php echo $achievement['is_active'] ? 'bg-amber-50 text-amber-600 hover:bg-amber-600' : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-600'; ?> hover:text-white font-bold py-2.5 px-3 rounded-xl transform hover:-translate-y-1 transition-all duration-300 shadow-sm"
                        >
                            <i class="fas fa-<?php echo $achievement['is_active'] ? 'pause' : 'play'; ?> text-xs"></i>
                            <span class="text-xs uppercase tracking-wider"><?php echo $achievement['is_active'] ? 'Disable' : 'Enable'; ?></span>
                        </button>
                    </form>
                    
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this achievement?')" class="flex-1">
                        <input type="hidden" name="action" value="delete_achievement">
                        <input type="hidden" name="achievement_id" value="<?php echo $achievement['id']; ?>">
                        <button 
                            type="submit"
                            class="w-full flex items-center justify-center space-x-1.5 bg-rose-50 text-rose-600 font-bold py-2.5 px-3 rounded-xl hover:bg-rose-600 hover:text-white transform hover:-translate-y-1 transition-all duration-300 shadow-sm"
                            title="Delete Achievement"
                        >
                            <i class="fas fa-trash text-xs"></i>
                            <span class="text-xs uppercase tracking-wider">Delete</span>
                        </button>
                    </form>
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
                    <i class="fas fa-info-circle text-orange-500"></i>
                    <span>Showing <span class="font-bold text-orange-600"><?php echo (($page - 1) * $limit) + 1; ?></span> to <span class="font-bold text-orange-600"><?php echo min($page * $limit, $totalAchievements); ?></span> of <span class="font-bold text-orange-600"><?php echo $totalAchievements; ?></span> achievements</span>
                </span>
            </div>
            
            <div class="flex items-center space-x-2">
                <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                   class="group inline-flex items-center space-x-2 px-4 py-2 bg-white/70 border border-gray-200 rounded-xl text-gray-700 hover:bg-orange-50 hover:border-orange-300 hover:text-orange-600 transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg">
                    <i class="fas fa-chevron-left text-sm"></i>
                    <span>Previous</span>
                </a>
                <?php endif; ?>
                
                <div class="flex items-center space-x-1">
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="inline-flex items-center justify-center w-10 h-10 text-sm font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg <?php echo $i === $page ? 'bg-orange-500 text-white shadow-lg' : 'bg-white/70 border border-gray-200 text-gray-700 hover:bg-orange-50 hover:border-orange-300 hover:text-orange-600'; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                </div>
                
                <?php if ($page < $totalPages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                   class="group inline-flex items-center space-x-2 px-4 py-2 bg-white/70 border border-gray-200 rounded-xl text-gray-700 hover:bg-orange-50 hover:border-orange-300 hover:text-orange-600 transition-all duration-300 transform hover:-translate-y-0.5 hover:shadow-lg">
                    <span>Next</span>
                    <i class="fas fa-chevron-right text-sm"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modern Create/Edit Achievement Modal -->
<div id="achievementModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden p-4">
    <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[95vh] shadow-2xl transform scale-95 transition-all duration-300 overflow-hidden" id="achievementModalContent">
        <!-- Fixed Header -->
        <div class="flex items-center justify-between p-6 border-b border-gray-200 bg-gradient-to-r from-orange-500 to-red-500 text-white">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                    <i id="modalIcon" class="fas fa-plus-circle text-white text-xl"></i>
                </div>
                <h3 id="modalTitle" class="text-2xl font-bold">Create Achievement</h3>
            </div>
            <button onclick="closeAchievementModal()" class="w-10 h-10 bg-white/20 hover:bg-white/30 rounded-xl flex items-center justify-center transition-colors">
                <i class="fas fa-times text-white"></i>
            </button>
        </div>
        
        <!-- Scrollable Content -->
        <div class="p-6 overflow-y-auto max-h-[calc(95vh-5rem)]">
            <form method="POST" class="space-y-6" id="achievementForm">
                <input type="hidden" name="action" id="formAction" value="create_achievement">
                <input type="hidden" name="achievement_id" id="achievementId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Achievement Name</label>
                        <input 
                            type="text" 
                            name="name" 
                            id="achievementName"
                            required
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-300"
                            placeholder="e.g., Eco Warrior, Habit Master..."
                        >
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Description</label>
                        <textarea 
                            name="description" 
                            id="achievementDescription"
                            required
                            rows="3"
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-300 resize-none"
                            placeholder="Describe what users need to do to earn this achievement..."
                        ></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Icon</label>
                        <select 
                            name="icon" 
                            id="achievementIcon"
                            required
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-300"
                        >
                            <option value="">Select Icon</option>
                            <option value="fas fa-trophy">🏆 Trophy</option>
                            <option value="fas fa-medal">🏅 Medal</option>
                            <option value="fas fa-star">⭐ Star</option>
                            <option value="fas fa-crown">👑 Crown</option>
                            <option value="fas fa-gem">💎 Gem</option>
                            <option value="fas fa-fire">🔥 Fire</option>
                            <option value="fas fa-leaf">🍃 Leaf</option>
                            <option value="fas fa-heart">❤️ Heart</option>
                            <option value="fas fa-bolt">⚡ Bolt</option>
                            <option value="fas fa-shield-alt">🛡️ Shield</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Criteria Type</label>
                        <select 
                            name="criteria_type" 
                            id="criteriaType"
                            required
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-300"
                        >
                            <option value="">Select Criteria</option>
                            <option value="habits_completed">Habits Completed</option>
                            <option value="streak_days">Consecutive Days Streak</option>
                            <option value="eco_score">Eco Score Reached</option>
                            <option value="posts_created">Community Posts Created</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Target Value</label>
                        <input 
                            type="number" 
                            name="criteria_value" 
                            id="criteriaValue"
                            required
                            min="1"
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-300"
                            placeholder="e.g., 50, 100, 1000..."
                        >
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Eco Points Reward</label>
                        <input 
                            type="number" 
                            name="eco_points_reward" 
                            id="ecoPointsReward"
                            required
                            min="1"
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-300"
                            placeholder="e.g., 50, 100, 200..."
                        >
                    </div>
                </div>
                
                <div class="flex items-center space-x-3">
                    <input 
                        type="checkbox" 
                        name="is_active" 
                        value="1" 
                        id="isActive"
                        class="w-4 h-4 text-orange-600 border-gray-300 rounded focus:ring-orange-500"
                        checked
                    >
                    <label for="isActive" class="text-sm font-medium text-gray-700">
                        ✅ Active (users can earn this achievement)
                    </label>
                </div>
                
                <div class="flex justify-end space-x-4 pt-4">
                    <button 
                        type="button" 
                        onclick="closeAchievementModal()"
                        class="px-6 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl font-semibold transition-colors"
                    >
                        Cancel
                    </button>
                    <button 
                        type="submit"
                        class="px-8 py-3 bg-gradient-to-r from-orange-500 to-red-500 text-white font-semibold rounded-xl hover:shadow-lg transform hover:-translate-y-0.5 transition-all duration-300"
                        id="submitBtn"
                    >
                        Create Achievement
                    </button>
                </div>
            </form>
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

/* Achievement Card Hover Effects */
.achievement-card {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    flex-direction: column;
}

.achievement-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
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

/* Enhanced button effects */
.btn-shimmer {
    position: relative;
    overflow: hidden;
}

.btn-shimmer::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.btn-shimmer:hover::before {
    left: 100%;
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
function openCreateModal() {
    const modal = document.getElementById('achievementModal');
    const content = document.getElementById('achievementModalContent');
    const form = document.getElementById('achievementForm');
    const title = document.getElementById('modalTitle');
    const icon = document.getElementById('modalIcon');
    const submitBtn = document.getElementById('submitBtn');
    
    // Reset form for create mode
    form.reset();
    document.getElementById('formAction').value = 'create_achievement';
    document.getElementById('achievementId').value = '';
    document.getElementById('isActive').checked = true;
    
    title.textContent = 'Create Achievement';
    icon.className = 'fas fa-plus-circle text-white text-xl';
    submitBtn.textContent = 'Create Achievement';
    
    modal.classList.remove('hidden');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        content.classList.remove('modal-enter');
        content.classList.add('modal-enter-active');
    }, 10);
}

function editAchievement(achievement) {
    const modal = document.getElementById('achievementModal');
    const content = document.getElementById('achievementModalContent');
    const title = document.getElementById('modalTitle');
    const icon = document.getElementById('modalIcon');
    const submitBtn = document.getElementById('submitBtn');
    
    // Fill form with achievement data
    document.getElementById('formAction').value = 'update_achievement';
    document.getElementById('achievementId').value = achievement.id;
    document.getElementById('achievementName').value = achievement.name;
    document.getElementById('achievementDescription').value = achievement.description;
    document.getElementById('achievementIcon').value = achievement.icon;
    document.getElementById('criteriaType').value = achievement.criteria_type;
    document.getElementById('criteriaValue').value = achievement.criteria_value;
    document.getElementById('ecoPointsReward').value = achievement.eco_points_reward;
    document.getElementById('isActive').checked = achievement.is_active == 1;
    
    title.textContent = 'Edit Achievement';
    icon.className = 'fas fa-edit text-white text-xl';
    submitBtn.textContent = 'Update Achievement';
    
    modal.classList.remove('hidden');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        content.classList.remove('modal-enter');
        content.classList.add('modal-enter-active');
    }, 10);
}

function closeAchievementModal() {
    const modal = document.getElementById('achievementModal');
    const content = document.getElementById('achievementModalContent');
    
    content.classList.remove('modal-enter-active');
    content.classList.add('modal-enter');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        content.classList.remove('modal-enter');
    }, 300);
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('achievementModal');
    if (event.target === modal) {
        closeAchievementModal();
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
});
</script>

<?php include 'includes/footer.php'; ?>