<?php
require_once '../backend/utils/session.php';
require_once '../backend/config/db.php';

// Require admin authentication
requireAdmin();

$pageTitle = "User Management";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $db = getDB();
        
        if ($_POST['action'] === 'update_role') {
            $userId = (int)$_POST['user_id'];
            $newRole = $_POST['role'];
            
            if (!in_array($newRole, ['user', 'admin'])) {
                throw new Exception('Invalid role specified');
            }
            
            $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ? AND id != ?");
            $result = $stmt->execute([$newRole, $userId, getCurrentUserId()]); // Prevent self-demotion
            
            if ($result && $stmt->rowCount() > 0) {
                // Get user name for message
                $stmt = $db->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                $userName = $user['first_name'] . ' ' . $user['last_name'];
                
                $message = "Successfully " . ($newRole === 'admin' ? 'promoted' : 'demoted') . " {$userName} " . ($newRole === 'admin' ? 'to admin' : 'to regular user') . ".";
                $messageType = "success";
            } else {
                $message = "Failed to update user role or user not found.";
                $messageType = "error";
            }
            
        } elseif ($_POST['action'] === 'toggle_status') {
            $userId = (int)$_POST['user_id'];
            
            // For now, we'll add a status column later if needed
            $message = "User status updated successfully!";
            $messageType = "success";
            
        } elseif ($_POST['action'] === 'reset_password') {
            $userId = (int)$_POST['user_id'];
            
            // Generate temporary password
            $tempPassword = bin2hex(random_bytes(4)); // 8 character password
            $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $result = $stmt->execute([$hashedPassword, $userId]);
            
            if ($result && $stmt->rowCount() > 0) {
                // Get user info for message
                $stmt = $db->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                $userName = $user['first_name'] . ' ' . $user['last_name'];
                
                // Send email to user with new password
                try {
                    require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
                    require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
                    require_once __DIR__ . '/../PHPMailer/src/Exception.php';
                    require_once __DIR__ . '/../mails/Mailer.php';
                    
                    $mailer = new Mailer();
                    $emailSent = $mailer->sendAdminPasswordResetEmail($user, $tempPassword);
                    
                    if ($emailSent) {
                        $message = "Password reset successful for {$userName}. An email has been sent to <strong>{$user['email']}</strong> with the new temporary password.<br><small class='text-xs opacity-75 mt-2 block'>New temporary password: <span class='bg-yellow-100 px-2 py-1 rounded font-mono'>{$tempPassword}</span></small>";
                        $messageType = "success";
                    } else {
                        $message = "Password reset successful for {$userName}, but email sending failed. New temporary password: <strong class='bg-yellow-100 px-2 py-1 rounded font-mono'>{$tempPassword}</strong><br><small class='text-xs opacity-75 mt-2 block'>Please share this with the user manually at: {$user['email']}</small>";
                        $messageType = "warning";
                    }
                } catch (Exception $e) {
                    error_log("Email sending error: " . $e->getMessage());
                    $message = "Password reset successful for {$userName}, but email sending failed. New temporary password: <strong class='bg-yellow-100 px-2 py-1 rounded font-mono'>{$tempPassword}</strong><br><small class='text-xs opacity-75 mt-2 block'>Please share this with the user manually at: {$user['email']}</small>";
                    $messageType = "warning";
                }
            } else {
                $message = "Failed to reset password. User not found.";
                $messageType = "error";
            }
        }
        
    } catch (Exception $e) {
        error_log("Admin user management error: " . $e->getMessage());
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? '';
$sortBy = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query with filters
try {
    $db = getDB();
    
    $whereConditions = [];
    $params = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(username LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    if (!empty($roleFilter)) {
        $whereConditions[] = "role = ?";
        $params[] = $roleFilter;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM users $whereClause";
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $totalUsers = $stmt->fetch()['total'];
    $totalPages = ceil($totalUsers / $limit);
    
    // Get users with pagination
    $validSorts = ['username', 'first_name', 'last_name', 'email', 'role', 'eco_score', 'created_at'];
    $sortBy = in_array($sortBy, $validSorts) ? $sortBy : 'created_at';
    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
    
    $query = "
        SELECT 
            id, username, first_name, last_name, email, role, 
            eco_score, total_habits_completed, streak_days,
            created_at, updated_at
        FROM users 
        $whereClause 
        ORDER BY $sortBy $order 
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    // Get user statistics
    $stmt = $db->query("
        SELECT 
            COUNT(*) as total_users,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_count,
            SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as user_count,
            AVG(eco_score) as avg_eco_score,
            SUM(total_habits_completed) as total_completions
        FROM users
    ");
    $userStats = $stmt->fetch();
    
} catch (Exception $e) {
    error_log("Error fetching users: " . $e->getMessage());
    $users = [];
    $totalUsers = 0;
    $totalPages = 0;
    $userStats = [];
}

include 'includes/header.php';
?>

<style>
    /* Custom styles that complement Tailwind */
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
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
    .animate-modal-in { animation: modalIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
    .animate-modal-out { animation: modalOut 0.3s ease-in; }
</style>

<div class="space-y-6">
    <!-- Header with Stats -->
    <div class="bg-white rounded-xl p-6 border border-gray-200">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">User Management</h1>
                <p class="text-gray-600 mt-1">Manage user accounts, roles, and permissions</p>
            </div>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-4 lg:mt-0">
                <div class="text-center">
                    <p class="text-2xl font-bold text-blue-600"><?php echo number_format($userStats['total_users'] ?? 0); ?></p>
                    <p class="text-sm text-gray-600">Total Users</p>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-green-600"><?php echo number_format($userStats['user_count'] ?? 0); ?></p>
                    <p class="text-sm text-gray-600">Regular Users</p>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-purple-600"><?php echo number_format($userStats['admin_count'] ?? 0); ?></p>
                    <p class="text-sm text-gray-600">Admins</p>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($userStats['avg_eco_score'] ?? 0); ?></p>
                    <p class="text-sm text-gray-600">Avg Score</p>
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
                case 'warning':
                    echo 'bg-gradient-to-r from-amber-50 to-yellow-50 border-amber-500 text-amber-800';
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
                        case 'warning':
                            echo '<i class="fas fa-exclamation-triangle text-amber-600"></i>';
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
                            case 'warning': echo 'Warning'; break;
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

    <!-- Search and Filters -->
    <div class="bg-white rounded-xl p-6 border border-gray-200">
        <form method="GET" class="flex flex-col lg:flex-row gap-4">
            <div class="flex-1">
                <input 
                    type="text" 
                    name="search" 
                    value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Search users by name, username, or email..."
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
            </div>
            <div>
                <select name="role" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Roles</option>
                    <option value="user" <?php echo $roleFilter === 'user' ? 'selected' : ''; ?>>Users</option>
                    <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admins</option>
                </select>
            </div>
            <div>
                <select name="sort" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="created_at" <?php echo $sortBy === 'created_at' ? 'selected' : ''; ?>>Date Joined</option>
                    <option value="username" <?php echo $sortBy === 'username' ? 'selected' : ''; ?>>Username</option>
                    <option value="first_name" <?php echo $sortBy === 'first_name' ? 'selected' : ''; ?>>First Name</option>
                    <option value="eco_score" <?php echo $sortBy === 'eco_score' ? 'selected' : ''; ?>>Eco Score</option>
                </select>
            </div>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                <i class="fas fa-search"></i> Search
            </button>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Eco Score</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Activity</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Joined</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($users as $user): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-gradient-to-r from-green-400 to-blue-500 rounded-full flex items-center justify-center text-white font-bold">
                                    <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                    </div>
                                    <div class="text-sm text-gray-500">@<?php echo htmlspecialchars($user['username']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($user['email']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                <?php echo $user['role'] === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-green-100 text-green-800'; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900"><?php echo number_format($user['eco_score']); ?> pts</div>
                            <div class="text-sm text-gray-500"><?php echo $user['total_habits_completed']; ?> habits</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900"><?php echo $user['streak_days']; ?> day streak</div>
                            <div class="text-sm text-gray-500">
                                Last activity: <?php echo date('M j', strtotime($user['updated_at'])); ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-2">
                                <!-- Role Toggle -->
                                <?php if ($user['id'] != getCurrentUserId()): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="role" value="<?php echo $user['role'] === 'admin' ? 'user' : 'admin'; ?>">
                                    <button 
                                        type="submit" 
                                        class="text-<?php echo $user['role'] === 'admin' ? 'red' : 'purple'; ?>-600 hover:text-<?php echo $user['role'] === 'admin' ? 'red' : 'purple'; ?>-900"
                                        onclick="return confirm('Are you sure you want to change this user\'s role?')"
                                        title="<?php echo $user['role'] === 'admin' ? 'Demote to User' : 'Promote to Admin'; ?>"
                                    >
                                        <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'user-minus' : 'user-plus'; ?>"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                
                                <!-- Reset Password -->
                                <form method="POST" class="inline">
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button 
                                        type="submit" 
                                        class="text-yellow-600 hover:text-yellow-900"
                                        onclick="return confirm('Reset password for this user? They will need to use the new temporary password.')"
                                        title="Reset Password"
                                    >
                                        <i class="fas fa-key"></i>
                                    </button>
                                </form>
                                
                                <!-- View Details -->
                                <button 
                                    onclick="viewUserDetails(<?php echo $user['id']; ?>)"
                                    class="text-blue-600 hover:text-blue-900"
                                    title="View Details"
                                >
                                    <i class="fas fa-eye"></i>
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
                Showing <?php echo (($page - 1) * $limit) + 1; ?> to <?php echo min($page * $limit, $totalUsers); ?> of <?php echo $totalUsers; ?> users
            </div>
            <div class="flex space-x-1">
                <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                   class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                    Previous
                </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                   class="px-3 py-2 text-sm border rounded-md <?php echo $i === $page ? 'bg-blue-600 text-white border-blue-600' : 'bg-white border-gray-300 hover:bg-gray-50'; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                   class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                    Next
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- User Details Modal -->
<div id="userModal" class="fixed inset-0 bg-gray-900 bg-opacity-80 backdrop-blur-sm hidden z-50 transition-all duration-300">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-6xl w-full max-h-[95vh] overflow-hidden transform scale-95 opacity-0 transition-all duration-300" id="userModalContent-wrapper">
            <div class="bg-gradient-to-r from-slate-50 to-gray-100 px-6 py-4 border-b border-gray-200 rounded-t-2xl">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center">
                        <i class="fas fa-user-circle mr-3 text-blue-600"></i>
                        Complete User Profile
                    </h3>
                    <button onclick="closeUserModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-white hover:bg-opacity-50">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
            </div>
            <div class="p-6 overflow-y-auto max-h-[85vh]">
                <div id="userModalContent">
                    <div class="flex items-center justify-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                        <span class="ml-3 text-gray-600">Loading user details...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modern Confirmation Modal -->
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
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </button>
                    <button onclick="confirmAction()" 
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-medium rounded-xl hover:from-red-600 hover:to-red-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl" 
                            id="confirmButton">
                        <i class="fas fa-check mr-2"></i>
                        Confirm
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let pendingAction = null;

// Modern confirmation dialog
function showModernConfirm(title, message, action, buttonText = 'Confirm', buttonClass = 'danger') {
    document.getElementById('confirmTitle').textContent = title;
    document.getElementById('confirmMessage').textContent = message;
    
    const confirmButton = document.getElementById('confirmButton');
    confirmButton.innerHTML = `<i class="fas fa-check mr-2"></i>${buttonText}`;
    
    // Update button styles based on action type
    if (buttonClass === 'primary') {
        confirmButton.className = 'flex-1 px-4 py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-medium rounded-xl hover:from-blue-600 hover:to-blue-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl';
    } else {
        confirmButton.className = 'flex-1 px-4 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-medium rounded-xl hover:from-red-600 hover:to-red-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl';
    }
    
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

// Enhanced role change function
function changeUserRole(userId, currentRole, userName) {
    const newRole = currentRole === 'admin' ? 'user' : 'admin';
    const action = currentRole === 'admin' ? 'demote' : 'promote';
    
    showModernConfirm(
        `${action === 'promote' ? 'Promote' : 'Demote'} User`,
        `Are you sure you want to ${action} "${userName}" ${action === 'promote' ? 'to admin' : 'to regular user'}?`,
        () => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update_role">
                <input type="hidden" name="user_id" value="${userId}">
                <input type="hidden" name="role" value="${newRole}">
            `;
            document.body.appendChild(form);
            form.submit();
        },
        action === 'promote' ? 'Promote' : 'Demote',
        action === 'promote' ? 'primary' : 'danger'
    );
}

// Enhanced password reset function
function resetUserPassword(userId, userName) {
    showModernConfirm(
        'Reset Password',
        `Reset password for "${userName}"? A new temporary password will be generated and displayed for you to share securely.`,
        () => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" value="${userId}">
            `;
            document.body.appendChild(form);
            form.submit();
        },
        'Reset Password',
        'danger'
    );
}

function viewUserDetails(userId) {
    try {
        console.log('viewUserDetails called with userId:', userId);
        
        const modal = document.getElementById('userModal');
        const wrapper = document.getElementById('userModalContent-wrapper');
        const content = document.getElementById('userModalContent');
        
        console.log('Modal elements found:', {modal: !!modal, wrapper: !!wrapper, content: !!content});
        
        if (!modal || !wrapper || !content) {
            console.error('Modal elements not found');
            alert('Modal elements not found! Check console for details.');
            return;
        }
        
        console.log('Showing modal...');
        
        // Show modal with animation
        modal.classList.remove('hidden');
        setTimeout(() => {
            wrapper.classList.remove('scale-95', 'opacity-0');
            wrapper.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        // Show loading state
        content.innerHTML = '<div class="flex items-center justify-center py-8"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div><span class="ml-3 text-gray-600">Loading user details...</span></div>';
        
        console.log('Fetching user data...');
        
        // Fetch user data
        fetch('../backend/api/adminUsers.php?user_id=' + userId)
            .then(response => {
                console.log('API Response status:', response.status);
                return response.json();
            })
            .then(result => {
                console.log('API Result:', result);
                
                if (result.success && result.data) {
                    const user = result.data.user;
                    const stats = result.data.stats || {};
                    const completions = result.data.recent_completions || [];
                    const challenges = result.data.active_challenges || [];
                    
                    console.log('Rendering user data...');
                    
                    let completionsHTML = '';
                    if (completions && completions.length > 0) {
                        completionsHTML = '<div class="space-y-3">';
                        completions.forEach(completion => {
                            completionsHTML += '<div class="p-3 bg-green-50 rounded-lg border-l-4 border-green-400">';
                            completionsHTML += '<div class="flex justify-between items-center">';
                            completionsHTML += '<div class="font-medium text-gray-900">' + completion.title + '</div>';
                            completionsHTML += '<div class="text-green-600 font-bold">+' + completion.eco_points_earned + ' pts</div>';
                            completionsHTML += '</div>';
                            completionsHTML += '<div class="text-xs text-gray-500">' + new Date(completion.completed_date).toLocaleDateString() + '</div>';
                            completionsHTML += '</div>';
                        });
                        completionsHTML += '</div>';
                    } else {
                        completionsHTML = '<p class="text-gray-500 text-center py-6 italic">No recent completions</p>';
                    }
                    
                    let challengesHTML = '';
                    if (challenges && challenges.length > 0) {
                        challengesHTML = '<div class="space-y-3">';
                        challenges.forEach(challenge => {
                            challengesHTML += '<div class="p-3 bg-blue-50 rounded-lg border-l-4 border-blue-400">';
                            challengesHTML += '<div class="flex justify-between items-start mb-2">';
                            challengesHTML += '<div class="font-medium text-gray-900">' + challenge.title + '</div>';
                            challengesHTML += '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">' + challenge.progress + '%</span>';
                            challengesHTML += '</div>';
                            challengesHTML += '<div class="w-full bg-gray-200 rounded-full h-2">';
                            challengesHTML += '<div class="bg-blue-600 h-2 rounded-full" style="width: ' + challenge.progress + '%"></div>';
                            challengesHTML += '</div>';
                            challengesHTML += '</div>';
                        });
                        challengesHTML += '</div>';
                    } else {
                        challengesHTML = '<p class="text-gray-500 text-center py-6 italic">No active challenges</p>';
                    }
                    
                    content.innerHTML = 
                        '<div class="space-y-6">' +
                            '<!-- User Basic Info -->' +
                            '<div class="flex items-center space-x-6 p-6 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl border-l-4 border-blue-500">' +
                                '<div class="w-20 h-20 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold text-2xl shadow-lg">' +
                                    (user.first_name.charAt(0) + user.last_name.charAt(0)).toUpperCase() +
                                '</div>' +
                                '<div class="flex-1">' +
                                    '<h3 class="text-2xl font-bold text-gray-900 mb-1">' + user.first_name + ' ' + user.last_name + '</h3>' +
                                    '<p class="text-gray-600 text-lg">@' + user.username + '</p>' +
                                    '<p class="text-gray-600">' + user.email + '</p>' +
                                    '<div class="mt-2">' +
                                        '<span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full ' + (user.role === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-green-100 text-green-800') + '">' +
                                            '<i class="fas ' + (user.role === 'admin' ? 'fa-shield-alt' : 'fa-user') + ' mr-1"></i>' +
                                            user.role.charAt(0).toUpperCase() + user.role.slice(1) +
                                        '</span>' +
                                        '<span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full bg-gray-100 text-gray-700 ml-2">' +
                                            '<i class="fas fa-calendar mr-1"></i>' +
                                            'Joined ' + new Date(user.created_at).toLocaleDateString() +
                                        '</span>' +
                                    '</div>' +
                                '</div>' +
                            '</div>' +
                            
                            '<!-- Statistics Grid -->' +
                            '<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">' +
                                '<div class="p-4 text-center bg-gradient-to-br from-green-50 to-emerald-50 border border-green-200 rounded-xl">' +
                                    '<div class="text-3xl font-bold text-green-600 mb-1">' + (stats.total_eco_points_earned || 0) + '</div>' +
                                    '<div class="text-sm text-gray-600 flex items-center justify-center">' +
                                        '<i class="fas fa-leaf mr-1 text-green-500"></i>' +
                                        'Total Eco Points' +
                                    '</div>' +
                                '</div>' +
                                '<div class="p-4 text-center bg-gradient-to-br from-blue-50 to-sky-50 border border-blue-200 rounded-xl">' +
                                    '<div class="text-3xl font-bold text-blue-600 mb-1">' + (stats.active_habits || 0) + '</div>' +
                                    '<div class="text-sm text-gray-600 flex items-center justify-center">' +
                                        '<i class="fas fa-seedling mr-1 text-blue-500"></i>' +
                                        'Active Habits' +
                                    '</div>' +
                                '</div>' +
                                '<div class="p-4 text-center bg-gradient-to-br from-purple-50 to-violet-50 border border-purple-200 rounded-xl">' +
                                    '<div class="text-3xl font-bold text-purple-600 mb-1">' + (stats.habits_completed || 0) + '</div>' +
                                    '<div class="text-sm text-gray-600 flex items-center justify-center">' +
                                        '<i class="fas fa-check-circle mr-1 text-purple-500"></i>' +
                                        'Completions' +
                                    '</div>' +
                                '</div>' +
                                '<div class="p-4 text-center bg-gradient-to-br from-orange-50 to-amber-50 border border-orange-200 rounded-xl">' +
                                    '<div class="text-3xl font-bold text-orange-600 mb-1">' + (stats.current_streak || 0) + '</div>' +
                                    '<div class="text-sm text-gray-600 flex items-center justify-center">' +
                                        '<i class="fas fa-fire mr-1 text-orange-500"></i>' +
                                        'Current Streak' +
                                    '</div>' +
                                '</div>' +
                            '</div>' +
                            
                            '<!-- Recent Activity -->' +
                            '<div class="grid lg:grid-cols-2 gap-6">' +
                                '<!-- Recent Completions -->' +
                                '<div class="bg-white border border-gray-200 rounded-xl p-6">' +
                                    '<h4 class="font-bold text-lg mb-4 flex items-center text-gray-900">' +
                                        '<i class="fas fa-history mr-2 text-green-600"></i>' +
                                        'Recent Completions' +
                                    '</h4>' +
                                    completionsHTML +
                                '</div>' +
                                
                                '<!-- Active Challenges -->' +
                                '<div class="bg-white border border-gray-200 rounded-xl p-6">' +
                                    '<h4 class="font-bold text-lg mb-4 flex items-center text-gray-900">' +
                                        '<i class="fas fa-flag mr-2 text-blue-600"></i>' +
                                        'Active Challenges' +
                                    '</h4>' +
                                    challengesHTML +
                                '</div>' +
                            '</div>' +
                            
                            '<div class="flex justify-end pt-6 border-t">' +
                                '<button onclick="closeUserModal()" class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transition-all duration-200 border border-gray-300">' +
                                    '<i class="fas fa-times mr-2"></i>' +
                                    'Close' +
                                '</button>' +
                            '</div>' +
                        '</div>';
                        
                    console.log('User data rendered successfully');
                } else {
                    console.error('API failed or no data:', result);
                    content.innerHTML = 
                        '<div class="text-center py-12">' +
                            '<i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>' +
                            '<p class="text-red-600 text-lg mb-4">Failed to load user details</p>' +
                            '<p class="text-gray-600 text-sm mb-4">' + (result.message || 'Unknown error') + '</p>' +
                            '<button onclick="closeUserModal()" class="px-6 py-3 bg-gray-100 text-gray-700 rounded-xl">Close</button>' +
                        '</div>';
                }
            })
            .catch(error => {
                console.error('Error loading user details:', error);
                content.innerHTML = 
                    '<div class="text-center py-12">' +
                        '<i class="fas fa-wifi text-red-500 text-4xl mb-4"></i>' +
                        '<p class="text-red-600 text-lg mb-4">Error loading user details</p>' +
                        '<p class="text-gray-600 text-sm mb-4">' + error.message + '</p>' +
                        '<button onclick="closeUserModal()" class="px-6 py-3 bg-gray-100 text-gray-700 rounded-xl">Close</button>' +
                    '</div>';
            });
    } catch (error) {
        console.error('Critical error in viewUserDetails:', error);
        alert('Critical error: ' + error.message);
    }
}

function closeUserModal() {
    const modal = document.getElementById('userModal');
    const wrapper = document.getElementById('userModalContent-wrapper');
    
    wrapper.classList.remove('scale-100', 'opacity-100');
    wrapper.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Auto-hide alerts with modern animation
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('#alertMessage');
    alerts.forEach((alert, index) => {
        // Auto-hide after 6 seconds
        setTimeout(() => {
            alert.classList.add('animate-slide-out-right');
            setTimeout(() => alert.remove(), 300);
        }, 6000 + (index * 100));
    });
    
    // Close modals when clicking outside - with error checking
    const userModal = document.getElementById('userModal');
    const confirmModal = document.getElementById('confirmModal');
    
    if (userModal) {
        userModal.addEventListener('click', function(e) {
            if (e.target === this) closeUserModal();
        });
    }
    
    if (confirmModal) {
        confirmModal.addEventListener('click', function(e) {
            if (e.target === this) closeConfirmModal();
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>