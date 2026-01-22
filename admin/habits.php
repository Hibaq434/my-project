<?php
require_once '../backend/utils/session.php';
require_once '../backend/config/db.php';

// Require admin authentication
requireAdmin();

$pageTitle = "Habit Management";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $db = getDB();
        $adminId = getCurrentUserId();
        
        if ($_POST['action'] === 'approve_habit') {
            $habitId = (int)$_POST['habit_id'];
            
            $stmt = $db->prepare("
                UPDATE user_habits 
                SET approval_status = 'approved', 
                    approved_by = ?, 
                    approved_at = NOW() 
                WHERE id = ?
            ");
            $result = $stmt->execute([$adminId, $habitId]);
            
            if ($result) {
                $message = "Habit approved successfully!";
                $messageType = "success";
            } else {
                $message = "Failed to approve habit.";
                $messageType = "error";
            }
            
        } elseif ($_POST['action'] === 'reject_habit') {
            $habitId = (int)$_POST['habit_id'];
            $rejectionReason = sanitizeInput($_POST['rejection_reason'] ?? 'No reason provided');
            
            $stmt = $db->prepare("
                UPDATE user_habits 
                SET approval_status = 'rejected', 
                    rejection_reason = ?,
                    approved_by = ?
                WHERE id = ?
            ");
            $result = $stmt->execute([$rejectionReason, $adminId, $habitId]);
            
            if ($result) {
                $message = "Habit rejected successfully!";
                $messageType = "success";
            } else {
                $message = "Failed to reject habit.";
                $messageType = "error";
            }
            
        } elseif ($_POST['action'] === 'create_category') {
            $name = sanitizeInput($_POST['name']);
            $description = sanitizeInput($_POST['description']);
            $icon = sanitizeInput($_POST['icon']);
            $color = sanitizeInput($_POST['color']);
            
            $stmt = $db->prepare("INSERT INTO habit_categories (name, description, icon, color) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$name, $description, $icon, $color]);
            
            if ($result) {
                $message = "Habit category '{$name}' created successfully!";
                $messageType = "success";
            } else {
                $message = "Failed to create habit category.";
                $messageType = "error";
            }
            
        } elseif ($_POST['action'] === 'update_category') {
            $categoryId = (int)$_POST['category_id'];
            $name = sanitizeInput($_POST['name']);
            $description = sanitizeInput($_POST['description']);
            $icon = sanitizeInput($_POST['icon']);
            $color = sanitizeInput($_POST['color']);
            
            $stmt = $db->prepare("UPDATE habit_categories SET name = ?, description = ?, icon = ?, color = ? WHERE id = ?");
            $result = $stmt->execute([$name, $description, $icon, $color, $categoryId]);
            
            if ($result) {
                $message = "Habit category '{$name}' updated successfully!";
                $messageType = "success";
            } else {
                $message = "Failed to update habit category.";
                $messageType = "error";
            }
            
        } elseif ($_POST['action'] === 'delete_category') {
            $categoryId = (int)$_POST['category_id'];
            
            // Check if category has habits
            $stmt = $db->prepare("SELECT COUNT(*) as habit_count FROM user_habits WHERE category_id = ?");
            $stmt->execute([$categoryId]);
            $result = $stmt->fetch();
            
            if ($result['habit_count'] > 0) {
                $message = "Cannot delete category. It contains {$result['habit_count']} habit(s). Please move or delete the habits first.";
                $messageType = "error";
            } else {
                $stmt = $db->prepare("DELETE FROM habit_categories WHERE id = ?");
                $deleteResult = $stmt->execute([$categoryId]);
                
                if ($deleteResult) {
                    $message = "Habit category deleted successfully!";
                    $messageType = "success";
                } else {
                    $message = "Failed to delete habit category.";
                    $messageType = "error";
                }
            }
            
        } elseif ($_POST['action'] === 'delete_habit') {
            $habitId = (int)$_POST['habit_id'];
            
            // Get habit details for message
            $stmt = $db->prepare("SELECT title FROM user_habits WHERE id = ?");
            $stmt->execute([$habitId]);
            $habit = $stmt->fetch();
            
            if ($habit) {
                $stmt = $db->prepare("DELETE FROM user_habits WHERE id = ?");
                $result = $stmt->execute([$habitId]);
                
                if ($result) {
                    $message = "Habit '{$habit['title']}' deleted successfully!";
                    $messageType = "success";
                } else {
                    $message = "Failed to delete habit.";
                    $messageType = "error";
                }
            } else {
                $message = "Habit not found.";
                $messageType = "error";
            }
        }
        
    } catch (Exception $e) {
        error_log("Admin habit management error: " . $e->getMessage());
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$userFilter = $_GET['user'] ?? '';
$sortBy = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

try {
    $db = getDB();
    
    // Get habit categories
    $stmt = $db->query("SELECT * FROM habit_categories ORDER BY name");
    $categories = $stmt->fetchAll();
    
    // Get pending habits for approval
    $pendingStmt = $db->query("
        SELECT 
            uh.*,
            u.first_name,
            u.last_name,
            u.username,
            u.email,
            hc.name as category_name,
            hc.icon as category_icon,
            hc.color as category_color
        FROM user_habits uh
        JOIN users u ON uh.user_id = u.id
        JOIN habit_categories hc ON uh.category_id = hc.id
        WHERE uh.approval_status = 'pending'
        ORDER BY uh.created_at DESC
    ");
    $pendingHabits = $pendingStmt->fetchAll();
    
    // Get habit statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_habits,
            COUNT(DISTINCT user_id) as active_users,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_habits,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_habits,
            SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) as pending_approval,
            SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved_habits,
            SUM(CASE WHEN approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected_habits,
            AVG(eco_points) as avg_eco_points,
            (SELECT COUNT(*) FROM habit_completions WHERE DATE(created_at) = CURDATE()) as today_completions
        FROM user_habits
    ");
    $habitStats = $stmt->fetch();
    
    // Build habits query with filters
    $whereConditions = ['1=1'];
    $params = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(uh.title LIKE ? OR uh.description LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)";
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    if (!empty($categoryFilter)) {
        $whereConditions[] = "uh.category_id = ?";
        $params[] = $categoryFilter;
    }
    
    if (!empty($userFilter)) {
        $whereConditions[] = "uh.user_id = ?";
        $params[] = $userFilter;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Get total count
    $countQuery = "
        SELECT COUNT(*) as total 
        FROM user_habits uh 
        JOIN users u ON uh.user_id = u.id 
        JOIN habit_categories hc ON uh.category_id = hc.id 
        WHERE {$whereClause}
    ";
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $totalHabits = $stmt->fetch()['total'];
    $totalPages = ceil($totalHabits / $limit);
    
    // Get habits with pagination
    $validSorts = ['title', 'user_name', 'category_name', 'eco_points', 'created_at', 'completion_count'];
    $sortBy = in_array($sortBy, $validSorts) ? $sortBy : 'created_at';
    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
    
    $sortColumn = match($sortBy) {
        'title' => 'uh.title',
        'user_name' => 'CONCAT(u.first_name, " ", u.last_name)',
        'category_name' => 'hc.name',
        'eco_points' => 'uh.eco_points',
        'created_at' => 'uh.created_at',
        'completion_count' => 'completion_count',
        default => 'uh.created_at'
    };
    
    $query = "
        SELECT 
            uh.*,
            u.first_name,
            u.last_name,
            u.username,
            hc.name as category_name,
            hc.icon as category_icon,
            hc.color as category_color,
            COUNT(hc_count.id) as completion_count,
            COALESCE(recent.last_completed, 'Never') as last_completed
        FROM user_habits uh
        JOIN users u ON uh.user_id = u.id
        JOIN habit_categories hc ON uh.category_id = hc.id
        LEFT JOIN habit_completions hc_count ON uh.id = hc_count.habit_id
        LEFT JOIN (
            SELECT habit_id, MAX(completed_date) as last_completed
            FROM habit_completions 
            GROUP BY habit_id
        ) recent ON uh.id = recent.habit_id
        WHERE {$whereClause}
        GROUP BY uh.id
        ORDER BY {$sortColumn} {$order}
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $habits = $stmt->fetchAll();
    
    // Get users for filter
    $stmt = $db->query("SELECT id, first_name, last_name FROM users ORDER BY first_name, last_name");
    $users = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error fetching habit data: " . $e->getMessage());
    $habits = [];
    $categories = [];
    $users = [];
    $habitStats = [];
    $totalHabits = 0;
    $totalPages = 0;
}

include 'includes/header.php';
?>

<style>
    /* Custom animations for smooth interactions */
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    @keyframes fadeInUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    @keyframes modalIn {
        from { transform: scale(0.9) translateY(-20px); opacity: 0; }
        to { transform: scale(1) translateY(0); opacity: 1; }
    }
    
    @keyframes modalOut {
        from { transform: scale(1) translateY(0); opacity: 1; }
        to { transform: scale(0.9) translateY(-20px); opacity: 0; }
    }
    
    .animate-slide-in-right { animation: slideInRight 0.3s ease-out; }
    .animate-slide-out-right { animation: slideOutRight 0.3s ease-in; }
    .animate-fade-in-up { animation: fadeInUp 0.4s ease-out; }
    .animate-modal-in { animation: modalIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
    .animate-modal-out { animation: modalOut 0.3s ease-in; }
    
    .category-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .category-card:hover {
        transform: translateY(-4px) scale(1.02);
    }
    
    .habit-row {
        transition: all 0.2s ease;
    }
    
    .habit-row:hover {
        transform: translateX(4px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
</style>

<div class="space-y-6">
    <!-- Header with Stats -->
    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                    <i class="fas fa-seedling mr-3 text-green-600"></i>
                    Habit Management
                </h1>
                <p class="text-gray-600 mt-1">Manage habit categories and monitor user habits</p>
            </div>
            
            <button onclick="showCategoryModal()" 
                    class="mt-4 lg:mt-0 px-6 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white font-semibold rounded-xl hover:from-green-600 hover:to-emerald-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                <i class="fas fa-plus mr-2"></i>
                Add Category
            </button>
        </div>
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 mb-6">
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 p-4 rounded-xl border border-blue-200 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300">
                <div class="text-2xl font-bold text-blue-600"><?php echo number_format($habitStats['total_habits'] ?? 0); ?></div>
                <div class="text-sm text-blue-700 flex items-center justify-center mt-1">
                    <i class="fas fa-seedling mr-1"></i>Total Habits
                </div>
            </div>
            <div class="bg-gradient-to-br from-green-50 to-green-100 p-4 rounded-xl border border-green-200 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300">
                <div class="text-2xl font-bold text-green-600"><?php echo number_format($habitStats['active_habits'] ?? 0); ?></div>
                <div class="text-sm text-green-700 flex items-center justify-center mt-1">
                    <i class="fas fa-check-circle mr-1"></i>Active
                </div>
            </div>
            <div class="bg-gradient-to-br from-orange-50 to-orange-100 p-4 rounded-xl border border-orange-200 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300">
                <div class="text-2xl font-bold text-orange-600"><?php echo number_format($habitStats['pending_approval'] ?? 0); ?></div>
                <div class="text-sm text-orange-700 flex items-center justify-center mt-1">
                    <i class="fas fa-clock mr-1"></i>Pending
                </div>
            </div>
            <div class="bg-gradient-to-br from-gray-50 to-gray-100 p-4 rounded-xl border border-gray-200 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300">
                <div class="text-2xl font-bold text-gray-600"><?php echo number_format($habitStats['inactive_habits'] ?? 0); ?></div>
                <div class="text-sm text-gray-700 flex items-center justify-center mt-1">
                    <i class="fas fa-pause-circle mr-1"></i>Inactive
                </div>
            </div>
            <div class="bg-gradient-to-br from-purple-50 to-purple-100 p-4 rounded-xl border border-purple-200 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300">
                <div class="text-2xl font-bold text-purple-600"><?php echo number_format($habitStats['active_users'] ?? 0); ?></div>
                <div class="text-sm text-purple-700 flex items-center justify-center mt-1">
                    <i class="fas fa-users mr-1"></i>Active Users
                </div>
            </div>
            <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 p-4 rounded-xl border border-yellow-200 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300">
                <div class="text-2xl font-bold text-yellow-600"><?php echo number_format($habitStats['avg_eco_points'] ?? 0, 1); ?></div>
                <div class="text-sm text-yellow-700 flex items-center justify-center mt-1">
                    <i class="fas fa-leaf mr-1"></i>Avg Points
                </div>
            </div>
            <div class="bg-gradient-to-br from-indigo-50 to-indigo-100 p-4 rounded-xl border border-indigo-200 text-center hover:shadow-lg hover:-translate-y-1 transition-all duration-300">
                <div class="text-2xl font-bold text-indigo-600"><?php echo number_format($habitStats['today_completions'] ?? 0); ?></div>
                <div class="text-sm text-indigo-700 flex items-center justify-center mt-1">
                    <i class="fas fa-calendar-day mr-1"></i>Today
                </div>
            </div>
        </div>
        
        <?php if (isset($message)): ?>
        <div class="p-4 mb-4 rounded-xl border-l-4 shadow-lg transition-all duration-300 animate-slide-in-right
            <?php 
            switch($messageType) {
                case 'success':
                    echo 'bg-gradient-to-r from-emerald-50 to-green-50 border-emerald-500 text-emerald-800';
                    break;
                case 'error':
                    echo 'bg-gradient-to-r from-red-50 to-rose-50 border-red-500 text-red-800';
                    break;
                case 'info':
                    echo 'bg-gradient-to-r from-blue-50 to-indigo-50 border-blue-500 text-blue-800';
                    break;
                default:
                    echo 'bg-gradient-to-r from-gray-50 to-slate-50 border-gray-500 text-gray-800';
            }
            ?>" id="alertMessage">
            <div class="flex items-start">
                <div class="flex-shrink-0 mr-3 pt-0.5">
                    <?php 
                    switch($messageType) {
                        case 'success':
                            echo '<i class="fas fa-check-circle text-emerald-600"></i>';
                            break;
                        case 'error':
                            echo '<i class="fas fa-exclamation-circle text-red-600"></i>';
                            break;
                        case 'info':
                            echo '<i class="fas fa-info-circle text-blue-600"></i>';
                            break;
                        default:
                            echo '<i class="fas fa-bell text-gray-600"></i>';
                    }
                    ?>
                </div>
                <div class="flex-1">
                    <div class="font-semibold text-sm mb-1">
                        <?php 
                        switch($messageType) {
                            case 'success': echo 'Success!'; break;
                            case 'error': echo 'Error!'; break;
                            case 'info': echo 'Information'; break;
                            default: echo 'Notice';
                        }
                        ?>
                    </div>
                    <div class="text-sm"><?php echo $message; ?></div>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" 
                        class="ml-4 flex-shrink-0 text-gray-400 hover:text-gray-600 transition-colors p-1 rounded-full hover:bg-white hover:bg-opacity-50">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Habit Categories -->
    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-gray-900 flex items-center">
                <i class="fas fa-tags mr-2 text-indigo-600"></i>
                Habit Categories
            </h2>
            <span class="px-3 py-1 bg-indigo-100 text-indigo-800 rounded-full text-sm font-semibold">
                <?php echo count($categories); ?> Categories
            </span>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <?php foreach ($categories as $category): ?>
            <div class="category-card bg-gradient-to-br from-white to-gray-50 border border-gray-200 rounded-xl p-4 hover:shadow-lg">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center">
                        <span class="text-2xl mr-3"><?php echo htmlspecialchars($category['icon']); ?></span>
                        <div>
                            <h3 class="font-semibold text-gray-900"><?php echo htmlspecialchars($category['name']); ?></h3>
                            <div class="w-4 h-4 rounded-full" style="background-color: <?php echo htmlspecialchars($category['color']); ?>"></div>
                        </div>
                    </div>
                    <div class="flex space-x-1">
                        <button onclick="editCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($category['description'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($category['icon'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($category['color'], ENT_QUOTES); ?>')" 
                                class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg transition-colors">
                            <i class="fas fa-edit text-sm"></i>
                        </button>
                        <button onclick="confirmDeleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name'], ENT_QUOTES); ?>')" 
                                class="p-2 text-red-600 hover:bg-red-100 rounded-lg transition-colors">
                            <i class="fas fa-trash text-sm"></i>
                        </button>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($category['description'] ?: 'No description'); ?></p>
                
                <?php
                // Get habit count for this category
                $stmt = $db->prepare("SELECT COUNT(*) as habit_count FROM user_habits WHERE category_id = ?");
                $stmt->execute([$category['id']]);
                $habitCount = $stmt->fetch()['habit_count'];
                ?>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">
                        <i class="fas fa-seedling mr-1"></i>
                        <?php echo $habitCount; ?> habit<?php echo $habitCount !== 1 ? 's' : ''; ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm">
        <form method="GET" class="flex flex-col lg:flex-row gap-4">
            <div class="flex-1">
                <input 
                    type="text" 
                    name="search" 
                    value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Search habits by title, description, or user..."
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                >
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <select name="category" class="px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo $categoryFilter == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                
                <select name="user" class="px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Users</option>
                    <?php foreach ($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>" <?php echo $userFilter == $user['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                
                <select name="sort" class="px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="created_at" <?php echo $sortBy === 'created_at' ? 'selected' : ''; ?>>Date Created</option>
                    <option value="title" <?php echo $sortBy === 'title' ? 'selected' : ''; ?>>Habit Title</option>
                    <option value="user_name" <?php echo $sortBy === 'user_name' ? 'selected' : ''; ?>>User Name</option>
                    <option value="category_name" <?php echo $sortBy === 'category_name' ? 'selected' : ''; ?>>Category</option>
                    <option value="eco_points" <?php echo $sortBy === 'eco_points' ? 'selected' : ''; ?>>Eco Points</option>
                    <option value="completion_count" <?php echo $sortBy === 'completion_count' ? 'selected' : ''; ?>>Completions</option>
                </select>
                
                <button type="submit" class="px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white font-semibold rounded-xl hover:from-blue-600 hover:to-indigo-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg">
                    <i class="fas fa-search mr-2"></i>Search
                </button>
            </div>
        </form>
    </div>

    <!-- Pending Habits for Approval -->
    <?php if (count($pendingHabits) > 0): ?>
    <div class="bg-gradient-to-r from-orange-50 to-amber-50 rounded-2xl p-6 border-2 border-orange-300 shadow-lg">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-orange-900 flex items-center">
                <i class="fas fa-hourglass-half mr-3 text-orange-600"></i>
                Pending Habit Approvals
            </h2>
            <span class="px-4 py-2 bg-orange-500 text-white rounded-full text-sm font-bold shadow-md pulse">
                <?php echo count($pendingHabits); ?> Waiting
            </span>
        </div>
        
        <div class="space-y-4">
            <?php foreach ($pendingHabits as $habit): ?>
            <div class="bg-white rounded-xl p-6 border-l-4 border-orange-400 shadow-md hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between space-y-4 lg:space-y-0">
                    <div class="flex-1">
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0">
                                <div class="w-16 h-16 rounded-full flex items-center justify-center text-3xl" 
                                     style="background-color: <?php echo htmlspecialchars($habit['category_color']); ?>20;">
                                    <?php echo htmlspecialchars($habit['category_icon']); ?>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($habit['title']); ?></h3>
                                
                                <p class="text-gray-700 mb-3"><?php echo htmlspecialchars($habit['description'] ?: 'No description provided'); ?></p>
                                
                                <div class="flex flex-wrap gap-3 mb-3">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-tag mr-1"></i><?php echo htmlspecialchars($habit['category_name']); ?>
                                    </span>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-leaf mr-1"></i><?php echo $habit['eco_points']; ?> points
                                    </span>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800">
                                        <i class="fas fa-calendar-alt mr-1"></i><?php echo ucfirst($habit['target_frequency']); ?>
                                    </span>
                                </div>
                                
                                <div class="flex items-center space-x-4 text-sm text-gray-600">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-gradient-to-r from-blue-400 to-purple-500 rounded-full flex items-center justify-center text-white font-bold text-xs mr-2">
                                            <?php echo strtoupper(substr($habit['first_name'], 0, 1) . substr($habit['last_name'], 0, 1)); ?>
                                        </div>
                                        <span class="font-medium"><?php echo htmlspecialchars($habit['first_name'] . ' ' . $habit['last_name']); ?></span>
                                    </div>
                                    <span class="text-gray-400">•</span>
                                    <span><?php echo htmlspecialchars($habit['email']); ?></span>
                                    <span class="text-gray-400">•</span>
                                    <span><?php echo date('M j, Y g:i A', strtotime($habit['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex lg:flex-col space-x-3 lg:space-x-0 lg:space-y-3">
                        <button onclick="approveHabit(<?php echo $habit['id']; ?>, '<?php echo htmlspecialchars($habit['title'], ENT_QUOTES); ?>')" 
                                class="flex-1 lg:w-40 px-6 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white font-semibold rounded-xl hover:from-green-600 hover:to-emerald-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                            <i class="fas fa-check-circle mr-2"></i>Approve
                        </button>
                        <button onclick="showRejectModal(<?php echo $habit['id']; ?>, '<?php echo htmlspecialchars($habit['title'], ENT_QUOTES); ?>')" 
                                class="flex-1 lg:w-40 px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-xl hover:from-red-600 hover:to-red-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                            <i class="fas fa-times-circle mr-2"></i>Reject
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Habits Table -->
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900 flex items-center">
                    <i class="fas fa-list mr-2 text-green-600"></i>
                    User Habits
                </h2>
                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                    <?php echo number_format($totalHabits); ?> Total
                </span>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Habit</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Points</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Activity</th>
                        <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($habits as $habit): ?>
                    <tr class="habit-row hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div>
                                <div class="text-sm font-medium text-gray-900 mb-1"><?php echo htmlspecialchars($habit['title']); ?></div>
                                <?php if ($habit['description']): ?>
                                <div class="text-sm text-gray-600"><?php echo htmlspecialchars(substr($habit['description'], 0, 60)); ?><?php echo strlen($habit['description']) > 60 ? '...' : ''; ?></div>
                                <?php endif; ?>
                                <div class="text-xs text-gray-500 mt-1">
                                    <i class="fas fa-calendar mr-1"></i><?php echo ucfirst($habit['target_frequency']); ?>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-gradient-to-r from-blue-400 to-purple-500 rounded-full flex items-center justify-center text-white font-bold text-sm mr-3">
                                    <?php echo strtoupper(substr($habit['first_name'], 0, 1) . substr($habit['last_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($habit['first_name'] . ' ' . $habit['last_name']); ?></div>
                                    <div class="text-sm text-gray-500">@<?php echo htmlspecialchars($habit['username']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <span class="text-lg mr-2"><?php echo htmlspecialchars($habit['category_icon']); ?></span>
                                <div>
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($habit['category_name']); ?></div>
                                    <div class="w-4 h-1 rounded-full mt-1" style="background-color: <?php echo htmlspecialchars($habit['category_color']); ?>"></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <i class="fas fa-leaf text-green-500 mr-1"></i>
                                <span class="text-sm font-semibold text-green-600"><?php echo number_format($habit['eco_points']); ?> pts</span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm">
                                <div class="font-medium text-gray-900"><?php echo number_format($habit['completion_count']); ?> completions</div>
                                <div class="text-gray-500">Last: <?php echo $habit['last_completed'] === 'Never' ? 'Never' : date('M j', strtotime($habit['last_completed'])); ?></div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                <?php echo $habit['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                <?php echo $habit['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end space-x-2">
                                <button onclick="viewHabitDetails(<?php echo $habit['id']; ?>)" 
                                        class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg transition-colors" 
                                        title="View Details">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                                <button onclick="confirmDeleteHabit(<?php echo $habit['id']; ?>, '<?php echo htmlspecialchars($habit['title'], ENT_QUOTES); ?>')" 
                                        class="p-2 text-red-600 hover:bg-red-100 rounded-lg transition-colors" 
                                        title="Delete Habit">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="bg-gray-50 px-6 py-3 flex items-center justify-between border-t border-gray-200">
            <div class="text-sm text-gray-700">
                Showing <?php echo (($page - 1) * $limit) + 1; ?> to <?php echo min($page * $limit, $totalHabits); ?> of <?php echo $totalHabits; ?> habits
            </div>
            <div class="flex space-x-1">
                <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                   class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">
                    Previous
                </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                   class="px-3 py-2 text-sm border rounded-md transition-colors <?php echo $i === $page ? 'bg-blue-600 text-white border-blue-600' : 'bg-white border-gray-300 hover:bg-gray-50'; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                   class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors">
                    Next
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Category Modal -->
<div id="categoryModal" class="fixed inset-0 bg-gray-900 bg-opacity-80 backdrop-blur-sm hidden z-50 transition-all duration-300">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full transform scale-95 opacity-0 transition-all duration-300" id="categoryModalContent">
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 px-6 py-4 rounded-t-2xl">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-white flex items-center" id="categoryModalTitle">
                        <i class="fas fa-plus-circle mr-3"></i>
                        Add Category
                    </h3>
                    <button onclick="closeCategoryModal()" class="text-white hover:text-gray-200 transition-colors p-1 rounded-full hover:bg-white hover:bg-opacity-20">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
            </div>
            <form id="categoryForm" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" id="categoryAction" value="create_category">
                <input type="hidden" name="category_id" id="categoryId" value="">
                
                <div>
                    <label for="categoryName" class="block text-sm font-medium text-gray-700 mb-2">Category Name</label>
                    <input type="text" name="name" id="categoryName" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200">
                </div>
                
                <div>
                    <label for="categoryDescription" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" id="categoryDescription" rows="3" 
                              class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200"></textarea>
                </div>
                
                <div>
                    <label for="categoryIcon" class="block text-sm font-medium text-gray-700 mb-2">Icon (Emoji)</label>
                    <input type="text" name="icon" id="categoryIcon" placeholder="🌱" 
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200">
                </div>
                
                <div>
                    <label for="categoryColor" class="block text-sm font-medium text-gray-700 mb-2">Color</label>
                    <input type="color" name="color" id="categoryColor" value="#10B981" 
                           class="w-full h-12 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200">
                </div>
                
                <div class="flex space-x-3 pt-4">
                    <button type="button" onclick="closeCategoryModal()" 
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white font-semibold rounded-xl hover:from-green-600 hover:to-emerald-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg">
                        <span id="categorySubmitText">Create Category</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div id="confirmModal" class="fixed inset-0 bg-gray-900 bg-opacity-90 backdrop-blur-md hidden z-50 transition-all duration-300">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full m-4 transform scale-90 opacity-0 transition-all duration-300" id="confirmModalContent">
            <div class="p-6 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2" id="confirmTitle">Confirm Action</h3>
                <p class="text-gray-600 mb-6" id="confirmMessage">Are you sure you want to proceed?</p>
                <div class="flex space-x-3">
                    <button onclick="closeConfirmModal()" 
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200">
                        Cancel
                    </button>
                    <button onclick="confirmAction()" 
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-xl hover:from-red-600 hover:to-red-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg" 
                            id="confirmButton">
                        Delete
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Habit Details Modal -->
<div id="habitDetailsModal" class="fixed inset-0 bg-gray-900 bg-opacity-80 backdrop-blur-sm hidden z-50 transition-all duration-300">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden transform scale-95 opacity-0 transition-all duration-300" id="habitDetailsContent-wrapper">
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 px-6 py-4 border-b border-gray-200 rounded-t-2xl">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-seedling mr-3"></i>
                        Habit Details
                    </h3>
                    <button onclick="closeHabitDetailsModal()" class="text-white hover:text-gray-200 transition-colors p-2 rounded-full hover:bg-white hover:bg-opacity-20">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
            </div>
            <div class="p-6 overflow-y-auto max-h-[80vh]">
                <div id="habitDetailsContent">
                    <div class="flex items-center justify-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-600"></div>
                        <span class="ml-3 text-gray-600">Loading habit details...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reject Habit Modal -->
<div id="rejectModal" class="fixed inset-0 bg-gray-900 bg-opacity-90 backdrop-blur-md hidden z-50 transition-all duration-300">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full m-4 transform scale-90 opacity-0 transition-all duration-300" id="rejectModalContent">
            <div class="bg-gradient-to-r from-red-500 to-red-600 px-6 py-4 rounded-t-3xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-times-circle mr-3"></i>
                        Reject Habit
                    </h3>
                    <button onclick="closeRejectModal()" class="text-white hover:text-gray-200 transition-colors p-1 rounded-full hover:bg-white hover:bg-opacity-20">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
            </div>
            <form id="rejectForm" method="POST" class="p-6">
                <input type="hidden" name="action" value="reject_habit">
                <input type="hidden" name="habit_id" id="rejectHabitId">
                
                <div class="mb-6">
                    <p class="text-gray-700 mb-4">
                        You are about to reject the habit: 
                        <strong class="text-gray-900" id="rejectHabitTitle"></strong>
                    </p>
                    <p class="text-sm text-gray-600 mb-4">
                        <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                        The user will see this reason. Please be constructive and helpful.
                    </p>
                    
                    <label for="rejection_reason" class="block text-sm font-medium text-gray-700 mb-2">
                        Reason for Rejection <span class="text-red-500">*</span>
                    </label>
                    <textarea 
                        name="rejection_reason" 
                        id="rejection_reason" 
                        rows="4" 
                        required
                        placeholder="Example: This habit is too vague. Please be more specific about what action you'll take."
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all duration-200"
                    ></textarea>
                </div>
                
                <div class="flex space-x-3">
                    <button type="button" onclick="closeRejectModal()" 
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-xl hover:from-red-600 hover:to-red-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg">
                        <i class="fas fa-ban mr-2"></i>Reject Habit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let pendingAction = null;

// Category Modal Functions
function showCategoryModal() {
    document.getElementById('categoryModalTitle').innerHTML = '<i class="fas fa-plus-circle mr-3"></i>Add Category';
    document.getElementById('categoryAction').value = 'create_category';
    document.getElementById('categoryId').value = '';
    document.getElementById('categorySubmitText').textContent = 'Create Category';
    document.getElementById('categoryForm').reset();
    document.getElementById('categoryColor').value = '#10B981';
    
    const modal = document.getElementById('categoryModal');
    const content = document.getElementById('categoryModalContent');
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function editCategory(id, name, description, icon, color) {
    document.getElementById('categoryModalTitle').innerHTML = '<i class="fas fa-edit mr-3"></i>Edit Category';
    document.getElementById('categoryAction').value = 'update_category';
    document.getElementById('categoryId').value = id;
    document.getElementById('categoryName').value = name;
    document.getElementById('categoryDescription').value = description;
    document.getElementById('categoryIcon').value = icon;
    document.getElementById('categoryColor').value = color;
    document.getElementById('categorySubmitText').textContent = 'Update Category';
    
    const modal = document.getElementById('categoryModal');
    const content = document.getElementById('categoryModalContent');
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeCategoryModal() {
    const modal = document.getElementById('categoryModal');
    const content = document.getElementById('categoryModalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Confirmation Modal Functions
function showConfirmModal(title, message, action) {
    document.getElementById('confirmTitle').textContent = title;
    document.getElementById('confirmMessage').textContent = message;
    pendingAction = action;
    
    const modal = document.getElementById('confirmModal');
    const content = document.getElementById('confirmModalContent');
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-90', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeConfirmModal() {
    const modal = document.getElementById('confirmModal');
    const content = document.getElementById('confirmModalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-90', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        pendingAction = null;
    }, 300);
}

function confirmAction() {
    if (pendingAction) {
        pendingAction();
        closeConfirmModal();
    }
}

function confirmDeleteCategory(categoryId, categoryName) {
    showConfirmModal(
        'Delete Category',
        `Are you sure you want to delete the category "${categoryName}"? This action cannot be undone.`,
        () => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_category">
                <input type="hidden" name="category_id" value="${categoryId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    );
}

function confirmDeleteHabit(habitId, habitTitle) {
    showConfirmModal(
        'Delete Habit',
        `Are you sure you want to delete the habit "${habitTitle}"? This will also remove all completion records.`,
        () => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_habit">
                <input type="hidden" name="habit_id" value="${habitId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    );
}

function viewHabitDetails(habitId) {
    const modal = document.getElementById('habitDetailsModal');
    const content = document.getElementById('habitDetailsContent');
    const wrapper = document.getElementById('habitDetailsContent-wrapper');
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        wrapper.classList.remove('scale-95', 'opacity-0');
        wrapper.classList.add('scale-100', 'opacity-100');
    }, 10);
    
    content.innerHTML = `
        <div class="flex items-center justify-center py-8">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-600"></div>
            <span class="ml-3 text-gray-600">Loading habit details...</span>
        </div>
    `;
    
    fetch(`../backend/api/adminHabits.php?habit_id=${habitId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const habit = data.data.habit;
                const stats = data.data.statistics;
                const completions = data.data.recent_completions;
                const monthlyData = data.data.monthly_data;
                
                content.innerHTML = `
                    <div class="space-y-6">
                        <!-- Habit Header -->
                        <div class="flex items-start space-x-6 p-6 bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl border-l-4 border-green-500">
                            <div class="flex-shrink-0">
                                <div class="w-16 h-16 bg-gradient-to-r from-green-500 to-emerald-600 rounded-full flex items-center justify-center text-white text-2xl">
                                    ${habit.category_icon}
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-2xl font-bold text-gray-900 mb-2">${habit.title}</h3>
                                <p class="text-gray-600 mb-3">${habit.description || 'No description provided'}</p>
                                
                                <div class="flex flex-wrap gap-3 mb-3">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-leaf mr-1"></i>${habit.eco_points} points
                                    </span>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-calendar mr-1"></i>${habit.target_frequency}
                                    </span>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${habit.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-800'}">
                                        <i class="fas ${habit.is_active ? 'fa-check-circle' : 'fa-pause-circle'} mr-1"></i>${habit.is_active ? 'Active' : 'Inactive'}
                                    </span>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <span class="font-medium text-gray-900">Owner:</span>
                                        <span class="text-gray-600">${habit.first_name} ${habit.last_name}</span>
                                    </div>
                                    <div>
                                        <span class="font-medium text-gray-900">Category:</span>
                                        <span class="text-gray-600">${habit.category_name}</span>
                                    </div>
                                    <div>
                                        <span class="font-medium text-gray-900">Created:</span>
                                        <span class="text-gray-600">${new Date(habit.created_at).toLocaleDateString()}</span>
                                    </div>
                                    <div>
                                        <span class="font-medium text-gray-900">User Email:</span>
                                        <span class="text-gray-600">${habit.email}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Statistics Grid -->
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 rounded-xl p-4 text-center">
                                <div class="text-3xl font-bold text-blue-600 mb-1">${stats.total_completions || 0}</div>
                                <div class="text-sm text-blue-700 flex items-center justify-center">
                                    <i class="fas fa-check-circle mr-1"></i>Total Completions
                                </div>
                            </div>
                            <div class="bg-gradient-to-br from-green-50 to-green-100 border border-green-200 rounded-xl p-4 text-center">
                                <div class="text-3xl font-bold text-green-600 mb-1">${stats.total_points_earned || 0}</div>
                                <div class="text-sm text-green-700 flex items-center justify-center">
                                    <i class="fas fa-leaf mr-1"></i>Points Earned
                                </div>
                            </div>
                            <div class="bg-gradient-to-br from-orange-50 to-orange-100 border border-orange-200 rounded-xl p-4 text-center">
                                <div class="text-3xl font-bold text-orange-600 mb-1">${stats.current_streak || 0}</div>
                                <div class="text-sm text-orange-700 flex items-center justify-center">
                                    <i class="fas fa-fire mr-1"></i>Current Streak
                                </div>
                            </div>
                            <div class="bg-gradient-to-br from-purple-50 to-purple-100 border border-purple-200 rounded-xl p-4 text-center">
                                <div class="text-3xl font-bold text-purple-600 mb-1">${stats.completion_rate || 0}%</div>
                                <div class="text-sm text-purple-700 flex items-center justify-center">
                                    <i class="fas fa-percentage mr-1"></i>Success Rate
                                </div>
                            </div>
                        </div>
                        
                        <!-- Activity Summary -->
                        <div class="bg-gradient-to-r from-gray-50 to-gray-100 p-6 rounded-xl">
                            <h4 class="font-bold text-lg mb-4 flex items-center text-gray-900">
                                <i class="fas fa-chart-line mr-2 text-indigo-600"></i>
                                Activity Summary
                            </h4>
                            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                                <div class="bg-white p-3 rounded-lg">
                                    <div class="font-semibold text-gray-900">${stats.completions_last_7_days || 0}</div>
                                    <div class="text-gray-600">Last 7 days</div>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <div class="font-semibold text-gray-900">${stats.completions_last_30_days || 0}</div>
                                    <div class="text-gray-600">Last 30 days</div>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <div class="font-semibold text-gray-900">${stats.first_completion ? new Date(stats.first_completion).toLocaleDateString() : 'Never'}</div>
                                    <div class="text-gray-600">First completion</div>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <div class="font-semibold text-gray-900">${stats.last_completion ? new Date(stats.last_completion).toLocaleDateString() : 'Never'}</div>
                                    <div class="text-gray-600">Last completion</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Recent Completions -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h4 class="font-bold text-lg mb-4 flex items-center text-gray-900">
                                <i class="fas fa-history mr-2 text-green-600"></i>
                                Recent Completions
                            </h4>
                            ${completions.length > 0 ? `
                                <div class="space-y-3 max-h-64 overflow-y-auto">
                                    ${completions.map(completion => `
                                        <div class="flex justify-between items-start p-4 bg-green-50 rounded-lg border-l-4 border-green-400 hover:bg-green-100 transition-colors">
                                            <div class="flex-1">
                                                <div class="flex items-center justify-between mb-2">
                                                    <div class="font-medium text-gray-900">${new Date(completion.completed_date).toLocaleDateString('en-US', {weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'})}</div>
                                                    <div class="text-green-600 font-bold">+${completion.eco_points_earned} pts</div>
                                                </div>
                                                ${completion.notes ? `
                                                    <div class="text-sm text-gray-600 bg-white p-2 rounded border-l-2 border-green-300">
                                                        <i class="fas fa-comment text-green-500 mr-1"></i>
                                                        ${completion.notes}
                                                    </div>
                                                ` : ''}
                                                <div class="text-xs text-gray-500 mt-2">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    Recorded ${new Date(completion.created_at).toLocaleString()}
                                                </div>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            ` : '<p class="text-gray-500 text-center py-8 italic">No completions recorded yet</p>'}
                        </div>
                        
                        <div class="flex justify-end pt-6 border-t">
                            <button onclick="closeHabitDetailsModal()" 
                                    class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                                <i class="fas fa-times mr-2"></i>
                                Close
                            </button>
                        </div>
                    </div>
                `;
            } else {
                content.innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                        <p class="text-red-600 text-lg mb-4">Failed to load habit details</p>
                        <button onclick="closeHabitDetailsModal()" 
                                class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                            <i class="fas fa-times mr-2"></i>
                            Close
                        </button>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading habit details:', error);
            content.innerHTML = `
                <div class="text-center py-12">
                    <i class="fas fa-wifi text-red-500 text-4xl mb-4"></i>
                    <p class="text-red-600 text-lg mb-4">Error loading habit details</p>
                    <button onclick="closeHabitDetailsModal()" 
                            class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                        <i class="fas fa-times mr-2"></i>
                        Close
                    </button>
                </div>
            `;
        });
}

function closeHabitDetailsModal() {
    const modal = document.getElementById('habitDetailsModal');
    const wrapper = document.getElementById('habitDetailsContent-wrapper');
    
    wrapper.classList.remove('scale-100', 'opacity-100');
    wrapper.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Auto-hide alerts
document.addEventListener('DOMContentLoaded', function() {
    const alert = document.getElementById('alertMessage');
    if (alert) {
        setTimeout(() => {
            alert.classList.add('animate-slide-out-right');
            setTimeout(() => alert.remove(), 300);
        }, 6000);
    }
});

// Habit Approval Functions
function approveHabit(habitId, habitTitle) {
    if (confirm(`Are you sure you want to approve the habit "${habitTitle}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="approve_habit">
            <input type="hidden" name="habit_id" value="${habitId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function showRejectModal(habitId, habitTitle) {
    document.getElementById('rejectHabitId').value = habitId;
    document.getElementById('rejectHabitTitle').textContent = habitTitle;
    document.getElementById('rejection_reason').value = '';
    
    const modal = document.getElementById('rejectModal');
    const content = document.getElementById('rejectModalContent');
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-90', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    const content = document.getElementById('rejectModalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-90', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Close modals when clicking outside
document.getElementById('categoryModal').addEventListener('click', function(e) {
    if (e.target === this) closeCategoryModal();
});

document.getElementById('confirmModal').addEventListener('click', function(e) {
    if (e.target === this) closeConfirmModal();
});

document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});
</script>

<?php include 'includes/footer.php'; ?>