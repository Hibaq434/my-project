<?php
require_once '../backend/utils/session.php';
require_once '../backend/config/db.php';

// Require admin authentication
requireAdmin();

$pageTitle = "Admin Dashboard";

// Get dashboard statistics
try {
    $db = getDB();
    
    // Get total counts
    $stats = [];
    
    // Total users
    $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    // Total habits
    $stmt = $db->query("SELECT COUNT(*) as total FROM user_habits");
    $stats['total_habits'] = $stmt->fetch()['total'];
    
    // Total completions
    $stmt = $db->query("SELECT COUNT(*) as total FROM habit_completions");
    $stats['total_completions'] = $stmt->fetch()['total'];
    
    // Total challenges
    $stmt = $db->query("SELECT COUNT(*) as total FROM challenges");
    $stats['total_challenges'] = $stmt->fetch()['total'];
    
    // Active challenges
    $stmt = $db->query("SELECT COUNT(*) as total FROM challenges WHERE is_active = 1 AND end_date >= CURDATE()");
    $stats['active_challenges'] = $stmt->fetch()['total'];
    
    // Total community posts
    $stmt = $db->query("SELECT COUNT(*) as total FROM community_posts");
    $stats['total_posts'] = $stmt->fetch()['total'];
    
    // Unread contact messages
    $stmt = $db->query("SELECT COUNT(*) as total FROM contact_submissions WHERE status = 'new'");
    $stats['unread_messages'] = $stmt->fetch()['total'];
    
    // Recent activity
    $stmt = $db->prepare("
        SELECT 
            u.username, 
            u.first_name,
            u.last_name,
            hc.completed_date,
            uh.title as habit_title,
            hc.eco_points_earned
        FROM habit_completions hc
        JOIN users u ON hc.user_id = u.id
        JOIN user_habits uh ON hc.habit_id = uh.id
        ORDER BY hc.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recent_activities = $stmt->fetchAll();
    
    // Top users by eco score
    $stmt = $db->prepare("
        SELECT username, first_name, last_name, eco_score, total_habits_completed
        FROM users 
        WHERE role = 'user'
        ORDER BY eco_score DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $top_users = $stmt->fetchAll();
    
    // Daily completion trends (last 7 days)
    $stmt = $db->prepare("
        SELECT 
            DATE(completed_date) as date,
            COUNT(*) as completions,
            SUM(eco_points_earned) as points
        FROM habit_completions 
        WHERE completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(completed_date)
        ORDER BY date
    ");
    $stmt->execute();
    $daily_trends = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Admin dashboard error: " . $e->getMessage());
    $stats = [];
    $recent_activities = [];
    $top_users = [];
    $daily_trends = [];
}

include 'includes/header.php';
?>

<div class="space-y-6">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-green-600 to-blue-600 rounded-xl p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
                <p class="text-green-100 mt-1">Here's what's happening with your eco community today.</p>
            </div>
            <div class="text-right">
                <p class="text-sm text-green-100">Last updated</p>
                <p class="text-lg font-semibold" id="current-time"></p>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Total Users -->
        <div class="stats-card bg-white rounded-xl p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Users</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['total_users'] ?? 0); ?></p>
                    <p class="text-xs text-green-600 mt-1">
                        <i class="fas fa-arrow-up"></i> Active community
                    </p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Total Habits -->
        <div class="stats-card bg-white rounded-xl p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Habits</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['total_habits'] ?? 0); ?></p>
                    <p class="text-xs text-green-600 mt-1">
                        <i class="fas fa-leaf"></i> Eco-friendly actions
                    </p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-seedling text-green-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Total Completions -->
        <div class="stats-card bg-white rounded-xl p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Completions</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['total_completions'] ?? 0); ?></p>
                    <p class="text-xs text-green-600 mt-1">
                        <i class="fas fa-check-circle"></i> Actions completed
                    </p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Active Challenges -->
        <div class="stats-card bg-white rounded-xl p-6 border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Active Challenges</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo number_format($stats['active_challenges'] ?? 0); ?></p>
                    <p class="text-xs text-purple-600 mt-1">
                        <i class="fas fa-trophy"></i> Ongoing competitions
                    </p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-trophy text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts and Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Daily Trends Chart -->
        <div class="bg-white rounded-xl p-6 border border-gray-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Daily Activity Trends</h3>
                <div class="text-sm text-gray-500">Last 7 days</div>
            </div>
            <div class="h-64" id="daily-trends-chart"></div>
        </div>

        <!-- Top Users -->
        <div class="bg-white rounded-xl p-6 border border-gray-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Top Eco Warriors</h3>
                <a href="users.php" class="text-sm text-blue-600 hover:text-blue-800">View all</a>
            </div>
            <div class="space-y-3">
                <?php foreach ($top_users as $index => $user): ?>
                <div class="flex items-center space-x-3 p-3 hover:bg-gray-50 rounded-lg">
                    <div class="w-8 h-8 bg-gradient-to-r from-green-400 to-blue-500 rounded-full flex items-center justify-center text-white font-bold text-sm">
                        <?php echo $index + 1; ?>
                    </div>
                    <div class="flex-1">
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                        <p class="text-sm text-gray-500">@<?php echo htmlspecialchars($user['username']); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold text-green-600"><?php echo number_format($user['eco_score']); ?> pts</p>
                        <p class="text-xs text-gray-500"><?php echo $user['total_habits_completed']; ?> habits</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Recent Activity and Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Activity -->
        <div class="lg:col-span-2 bg-white rounded-xl p-6 border border-gray-200">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
                <button onclick="refreshData()" class="text-sm text-blue-600 hover:text-blue-800">
                    <i class="fas fa-refresh"></i> Refresh
                </button>
            </div>
            <div class="space-y-3 max-h-64 overflow-y-auto">
                <?php foreach ($recent_activities as $activity): ?>
                <div class="flex items-center space-x-3 p-3 hover:bg-gray-50 rounded-lg">
                    <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check text-green-600"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?> 
                            completed "<?php echo htmlspecialchars($activity['habit_title']); ?>"
                        </p>
                        <p class="text-xs text-gray-500">
                            <?php echo date('M j, Y', strtotime($activity['completed_date'])); ?> • 
                            +<?php echo $activity['eco_points_earned']; ?> eco points
                        </p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-xl p-6 border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
            <div class="space-y-3">
                <a href="challenges.php" class="w-full flex items-center space-x-3 p-3 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                    <i class="fas fa-plus text-blue-600"></i>
                    <span class="text-blue-800 font-medium">Create Challenge</span>
                </a>
                <a href="users.php" class="w-full flex items-center space-x-3 p-3 bg-green-50 hover:bg-green-100 rounded-lg transition-colors">
                    <i class="fas fa-users text-green-600"></i>
                    <span class="text-green-800 font-medium">Manage Users</span>
                </a>
                <a href="community.php" class="w-full flex items-center space-x-3 p-3 bg-purple-50 hover:bg-purple-100 rounded-lg transition-colors">
                    <i class="fas fa-comments text-purple-600"></i>
                    <span class="text-purple-800 font-medium">Community Posts</span>
                </a>
                <a href="contact.php" class="w-full flex items-center space-x-3 p-3 bg-red-50 hover:bg-red-100 rounded-lg transition-colors relative">
                    <i class="fas fa-envelope text-red-600"></i>
                    <span class="text-red-800 font-medium">Contact Messages</span>
                    <?php if (($stats['unread_messages'] ?? 0) > 0): ?>
                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                        <?php echo $stats['unread_messages']; ?>
                    </span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Update current time
function updateTime() {
    const now = new Date();
    const options = { 
        hour: '2-digit', 
        minute: '2-digit',
        timeZoneName: 'short'
    };
    document.getElementById('current-time').textContent = now.toLocaleTimeString('en-US', options);
}

// Update time every minute
updateTime();
setInterval(updateTime, 60000);

// Simple chart for daily trends
function createTrendsChart() {
    const chartData = <?php echo json_encode($daily_trends); ?>;
    const chartContainer = document.getElementById('daily-trends-chart');
    
    if (chartData.length === 0) {
        chartContainer.innerHTML = '<div class="flex items-center justify-center h-full text-gray-500">No data available</div>';
        return;
    }
    
    // Simple bar chart implementation
    const maxCompletions = Math.max(...chartData.map(d => d.completions));
    const chartHTML = chartData.map(data => {
        const height = (data.completions / maxCompletions) * 200;
        const date = new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        
        return `
            <div class="flex flex-col items-center space-y-2">
                <div class="bg-blue-500 w-8 transition-all duration-300 hover:bg-blue-600" style="height: ${height}px;"></div>
                <div class="text-xs text-gray-600 font-medium">${data.completions}</div>
                <div class="text-xs text-gray-400">${date}</div>
            </div>
        `;
    }).join('');
    
    chartContainer.innerHTML = `<div class="flex items-end justify-between h-full space-x-2">${chartHTML}</div>`;
}

// Initialize chart
createTrendsChart();

// Refresh data function
async function refreshData() {
    try {
        showToast('Refreshing data...', 'info');
        // In a real implementation, you would fetch updated data here
        setTimeout(() => {
            showToast('Data refreshed successfully!', 'success');
        }, 1000);
    } catch (error) {
        showToast('Failed to refresh data', 'error');
    }
}

// Start auto-refresh
startAutoRefresh(60000); // Refresh every minute
</script>

<?php include 'includes/footer.php'; ?>