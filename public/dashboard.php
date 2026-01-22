<?php
require_once '../backend/utils/session.php';

// Check if user is logged in, redirect if not
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Get current user information
$currentUser = getCurrentUser();
$userName = $currentUser['first_name'] ?? $currentUser['username'] ?? 'Eco Warrior';

$pageTitle = "Dashboard";
$additionalHead = '
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
    <script src="assets/js/charts.js"></script>
    <style>
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        .chart-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 300px;
            color: #9CA3AF;
            font-size: 14px;
        }
        .chart-no-data {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 300px;
            color: #9CA3AF;
            font-size: 14px;
        }
    </style>
';
include 'includes/header.php';
?>

<!-- Dashboard Content -->
<div class="container mx-auto px-4 py-8">
    <!-- Welcome Section -->
    <div class="mb-8 animate-fade-in-up">
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Welcome back, <?php echo htmlspecialchars($userName ?: 'Eco Warrior'); ?>! 🌱</h1>
        <p class="text-gray-600">Track your eco-friendly journey and make a positive impact on our planet.</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-8">
        <!-- Eco Score Card -->
        <div class="eco-card p-4 sm:p-6 animate-fade-in-up">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Eco Score</p>
                    <p class="text-2xl sm:text-3xl font-bold text-primary" id="ecoScore">0</p>
                    <p class="text-xs text-green-600 flex items-center mt-1">
                        <i class="fas fa-arrow-up mr-1"></i>
                        <span id="ecoScoreChange">+12 this week</span>
                    </p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-primary-light rounded-full flex items-center justify-center">
                    <i class="fas fa-leaf text-primary text-lg sm:text-xl animate-float"></i>
                </div>
            </div>
        </div>

        <!-- Habits Completed Card -->
        <div class="eco-card p-4 sm:p-6 animate-fade-in-up animation-delay-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Habits Today</p>
                    <p class="text-2xl sm:text-3xl font-bold text-secondary" id="habitsToday">0</p>
                    <p class="text-xs text-gray-500">
                        of <span id="totalHabits">0</span> goals
                    </p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-secondary text-xl animate-pulse-eco"></i>
                </div>
            </div>
        </div>

        <!-- Current Streak Card -->
        <div class="eco-card p-6 animate-fade-in-up animation-delay-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Current Streak</p>
                    <p class="text-3xl font-bold text-orange-500" id="currentStreak">0</p>
                    <p class="text-xs text-gray-500">days</p>
                </div>
                <div class="streak-counter">
                    <span id="streakDays">0</span>
                </div>
            </div>
        </div>

        <!-- Weekly Goal Card -->
        <div class="eco-card p-6 animate-fade-in-up animation-delay-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Weekly Goal</p>
                    <p class="text-3xl font-bold text-primary-dark" id="weeklyProgress">0%</p>
                    <div class="habit-progress mt-2">
                        <div class="habit-progress-fill" id="weeklyProgressBar" style="width: 0%"></div>
                    </div>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-bullseye text-primary-dark text-xl animate-bounce-gentle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
        <!-- Charts and Insights -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 sm:gap-8 mb-6 sm:mb-8">
        <!-- Progress Chart -->
        <div class="eco-card p-6 animate-slide-in-left">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Weekly Progress</h3>
            <div class="chart-container">
                <canvas id="progressChart"></canvas>
                <div id="progressChartLoading" class="chart-loading">
                    <i class="fas fa-spinner fa-spin mr-2"></i>
                    Loading chart data...
                </div>
                <div id="progressChartNoData" class="chart-no-data" style="display: none;">
                    <i class="fas fa-chart-line text-4xl mb-2 opacity-50"></i>
                    <p>No data available</p>
                    <p class="text-xs">Complete some habits to see your progress!</p>
                </div>
            </div>
        </div>

        <!-- Category Breakdown -->
        <div class="eco-card p-6 animate-slide-in-right">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Habit Categories</h3>
            <div class="chart-container">
                <canvas id="categoryChart"></canvas>
                <div id="categoryChartLoading" class="chart-loading">
                    <i class="fas fa-spinner fa-spin mr-2"></i>
                    Loading chart data...
                </div>
                <div id="categoryChartNoData" class="chart-no-data" style="display: none;">
                    <i class="fas fa-chart-pie text-4xl mb-2 opacity-50"></i>
                    <p>No category data available</p>
                    <p class="text-xs">Complete habits in different categories!</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities & Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8">
        <!-- Recent Activities -->
        <div class="lg:col-span-2 eco-card p-6 animate-fade-in-up">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Recent Activities</h3>
                <a href="habits.php" class="text-primary hover:text-primary-dark text-sm font-medium transition-colors duration-300">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div id="recentActivities" class="space-y-4">
                <!-- Activities will be loaded dynamically -->
                <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-lg">
                    <div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center">
                        <i class="fas fa-bicycle text-white text-sm"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-900">Biked to work</p>
                        <p class="text-xs text-gray-500">2 hours ago • +20 eco points</p>
                    </div>
                    <div class="achievement-badge eco">Completed</div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="eco-card p-6 animate-fade-in-up animation-delay-100">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
            <div class="space-y-3">
                <button class="w-full flex items-center space-x-3 p-3 bg-primary hover:bg-primary-dark text-white rounded-lg transition-all duration-300 transform hover:scale-105" onclick="openAddHabitModal()">
                    <i class="fas fa-plus"></i>
                    <span>Add New Habit</span>
                </button>
                
                <button class="w-full flex items-center space-x-3 p-3 bg-secondary hover:bg-primary text-white rounded-lg transition-all duration-300 transform hover:scale-105" onclick="markHabitComplete()">
                    <i class="fas fa-check"></i>
                    <span>Mark Habit Complete</span>
                </button>
                
                <a href="challenges.php" class="w-full flex items-center space-x-3 p-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-trophy"></i>
                    <span>View Challenges</span>
                </a>
                
                <a href="community.php" class="w-full flex items-center space-x-3 p-3 bg-gradient-eco-primary text-white rounded-lg transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-users"></i>
                    <span>Join Community</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Active Challenges Section -->
    <div class="mt-8 eco-card p-6 animate-fade-in-up">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Active Challenges</h3>
            <a href="challenges.php" class="text-primary hover:text-primary-dark text-sm font-medium transition-colors duration-300">
                View All <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        <div id="activeChallenges" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- Challenges will be loaded dynamically -->
        </div>
    </div>
</div>

<!-- Add Habit Modal -->
<div id="addHabitModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg max-w-md w-full p-6 animate-fade-in-up">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Add New Habit</h3>
            <button onclick="closeAddHabitModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="addHabitForm">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Habit Title</label>
                    <input type="text" name="title" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="e.g., Use reusable water bottle" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                        <option value="">Select a category</option>
                        <option value="1">Transportation 🚲</option>
                        <option value="2">Energy ⚡</option>
                        <option value="3">Water 💧</option>
                        <option value="4">Waste ♻️</option>
                        <option value="5">Food 🌱</option>
                        <option value="6">Lifestyle 🌍</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Describe your eco-friendly habit..."></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Eco Points</label>
                    <input type="number" name="eco_points" min="1" max="100" value="10" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <div class="flex space-x-3 pt-4">
                    <button type="button" onclick="closeAddHabitModal()" class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors duration-300">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all duration-300 transform hover:scale-105">
                        Add Habit
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Dashboard functionality
let progressChart, categoryChart;

document.addEventListener('DOMContentLoaded', function() {
    loadDashboardData();
    initializeCharts();
});

async function loadDashboardData() {
    try {
        const response = await fetch('../backend/api/getDashboard.php');
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            const data = result.data;
            console.log('Dashboard data received:', data); // Debug log
            updateDashboardStats(data);
            updateRecentActivities(data.recent_completions || []);
            updateActiveChallenges(data.active_challenges || []);
            updateCharts(data);
        } else {
            console.error('Failed to load dashboard data:', result.error);
            if (result.error === 'Authentication required') {
                window.location.href = 'login.php';
                return;
            }
            showNotification('Failed to load dashboard data', 'error');
        }
    } catch (error) {
        console.error('Error loading dashboard data:', error);
        showNotification('Network error loading dashboard', 'error');
    }
}

function updateDashboardStats(data) {
    const stats = data.stats || {};
    const user = data.user || {};
    
    // Animate numbers
    animateNumber('ecoScore', user.eco_score || 0);
    animateNumber('habitsToday', stats.completed_today || 0);
    animateNumber('currentStreak', stats.current_streak || 0);
    animateNumber('streakDays', stats.current_streak || 0);
    
    // Update totals
    document.getElementById('totalHabits').textContent = stats.total_habits || 0;
    
    // Calculate weekly progress percentage more accurately
    const weeklyHabits = data.weekly_habits || [];
    let totalCompletions = 0;
    let totalTargets = 0;
    
    weeklyHabits.forEach(habit => {
        const completions = parseInt(habit.completions_this_week) || 0;
        const targets = parseInt(habit.target_completions) || 1;
        totalCompletions += completions;
        totalTargets += targets;
    });
    
    // Calculate percentage, but cap at 100%
    const weeklyPercent = totalTargets > 0 ? Math.min(Math.round((totalCompletions / totalTargets) * 100), 100) : 0;
    
    // Update weekly progress display
    const weeklyProgressElement = document.getElementById('weeklyProgress');
    const weeklyProgressBar = document.getElementById('weeklyProgressBar');
    
    if (weeklyProgressElement && weeklyProgressBar) {
        weeklyProgressElement.textContent = weeklyPercent + '%';
        weeklyProgressBar.style.width = weeklyPercent + '%';
        
        // Add visual feedback based on progress
        weeklyProgressBar.className = 'habit-progress-fill transition-all duration-500';
        if (weeklyPercent >= 100) {
            weeklyProgressBar.style.background = 'linear-gradient(90deg, #10B981, #059669)';
        } else if (weeklyPercent >= 75) {
            weeklyProgressBar.style.background = 'linear-gradient(90deg, #10B981, #34D399)';
        } else if (weeklyPercent >= 50) {
            weeklyProgressBar.style.background = 'linear-gradient(90deg, #F59E0B, #FBBF24)';
        } else {
            weeklyProgressBar.style.background = 'linear-gradient(90deg, #EF4444, #F87171)';
        }
    }
    
    // Update eco score change with more realistic calculation
    const recentTrends = data.trends || [];
    let thisWeekPoints = 0;
    let lastWeekPoints = 0;
    
    // Calculate points for this week vs last week
    const today = new Date();
    recentTrends.forEach(trend => {
        const trendDate = new Date(trend.completed_date);
        const daysDiff = Math.floor((today - trendDate) / (1000 * 60 * 60 * 24));
        
        if (daysDiff <= 7) {
            thisWeekPoints += parseInt(trend.points_earned) || 0;
        } else if (daysDiff <= 14) {
            lastWeekPoints += parseInt(trend.points_earned) || 0;
        }
    });
    
    const scoreChange = thisWeekPoints - lastWeekPoints;
    const scoreChangeElement = document.getElementById('ecoScoreChange');
    if (scoreChangeElement) {
        if (scoreChange >= 0) {
            scoreChangeElement.innerHTML = `<i class="fas fa-arrow-up mr-1"></i>+${scoreChange} this week`;
            scoreChangeElement.className = 'text-xs text-green-600 flex items-center mt-1';
        } else {
            scoreChangeElement.innerHTML = `<i class="fas fa-arrow-down mr-1"></i>${scoreChange} this week`;
            scoreChangeElement.className = 'text-xs text-red-600 flex items-center mt-1';
        }
    }
    
    console.log('Dashboard stats updated:', {
        weeklyProgress: weeklyPercent,
        totalCompletions,
        totalTargets,
        scoreChange
    });
}

function updateRecentActivities(activities) {
    const container = document.getElementById('recentActivities');
    
    if (!activities || activities.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-seedling text-4xl mb-4 opacity-50"></i>
                <p>No recent activities yet.</p>
                <p class="text-sm">Complete some habits to see them here!</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = activities.map(activity => {
        const timeAgo = getTimeAgo(activity.completed_date);
        const categoryIcon = getCategoryIcon(activity.habit_title);
        
        return `
            <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors duration-200">
                <div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center">
                    <i class="${categoryIcon} text-white text-sm"></i>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900">${activity.habit_title}</p>
                    <p class="text-xs text-gray-500">${timeAgo} • +${activity.eco_points_earned} eco points</p>
                </div>
                <div class="achievement-badge eco">Completed</div>
            </div>
        `;
    }).join('');
}

function updateActiveChallenges(challenges) {
    const container = document.getElementById('activeChallenges');
    
    if (!challenges || challenges.length === 0) {
        container.innerHTML = `
            <div class="col-span-full text-center py-8 text-gray-500">
                <i class="fas fa-trophy text-4xl mb-4 opacity-50"></i>
                <p>No active challenges.</p>
                <a href="challenges.php" class="text-primary hover:text-primary-dark">Browse challenges</a>
            </div>
        `;
        return;
    }
    
    container.innerHTML = challenges.map(challenge => {
        const progress = Math.round((challenge.progress / challenge.target_value) * 100);
        const daysLeft = challenge.days_remaining;
        
        return `
            <div class="bg-white p-4 rounded-lg border border-gray-200 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="font-medium text-gray-900 text-sm">${challenge.title}</h4>
                    <span class="text-xs px-2 py-1 bg-primary-light text-primary rounded-full">
                        ${daysLeft} days left
                    </span>
                </div>
                <p class="text-xs text-gray-600 mb-3">${challenge.description}</p>
                <div class="space-y-2">
                    <div class="flex justify-between text-xs">
                        <span>${challenge.progress}/${challenge.target_value} ${challenge.unit}</span>
                        <span>${progress}%</span>
                    </div>
                    <div class="habit-progress">
                        <div class="habit-progress-fill" style="width: ${progress}%"></div>
                    </div>
                </div>
                <div class="mt-2 text-xs text-gray-500">
                    Reward: ${challenge.eco_points_reward} eco points
                </div>
            </div>
        `;
    }).join('');
}

function updateCharts(data) {
    try {
        console.log('Updating charts with data:', data);
        updateProgressChart(data);
        updateCategoryChart(data);
    } catch (error) {
        console.error('Error updating charts:', error);
        // Show error state for charts if they fail to load
        const progressNoDataEl = document.getElementById('progressChartNoData');
        const categoryNoDataEl = document.getElementById('categoryChartNoData');
        
        if (progressNoDataEl) {
            progressNoDataEl.style.display = 'flex';
            progressNoDataEl.innerHTML = `
                <i class="fas fa-exclamation-triangle text-4xl mb-2 opacity-50 text-yellow-500"></i>
                <p>Error loading chart</p>
                <p class="text-xs">Please refresh the page</p>
            `;
        }
        
        if (categoryNoDataEl) {
            categoryNoDataEl.style.display = 'flex';
            categoryNoDataEl.innerHTML = `
                <i class="fas fa-exclamation-triangle text-4xl mb-2 opacity-50 text-yellow-500"></i>
                <p>Error loading chart</p>
                <p class="text-xs">Please refresh the page</p>
            `;
        }
    }
}

function updateProgressChart(data) {
    const ctx = document.getElementById('progressChart').getContext('2d');
    const loadingEl = document.getElementById('progressChartLoading');
    const noDataEl = document.getElementById('progressChartNoData');
    
    // Hide loading state
    loadingEl.style.display = 'none';
    
    // Prepare trend data for the last 7 days
    const last7Days = [];
    const completionsData = [];
    const pointsData = [];
    
    for (let i = 6; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        const dateStr = date.toISOString().split('T')[0];
        
        last7Days.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
        
        // Find data for this date
        const dayData = (data.trends || []).find(t => t.completed_date === dateStr);
        completionsData.push(dayData ? parseInt(dayData.completions) || 0 : 0);
        pointsData.push(dayData ? parseInt(dayData.points_earned) || 0 : 0);
    }
    
    console.log('Chart data prepared:', { last7Days, completionsData, pointsData });
    
    // Check if there's any data
    const hasData = completionsData.some(val => val > 0) || pointsData.some(val => val > 0);
    
    if (!hasData) {
        console.log('No chart data available, showing no-data state');
        noDataEl.style.display = 'flex';
        ctx.canvas.style.display = 'none';
        return;
    } else {
        console.log('Chart data available, creating chart');
        noDataEl.style.display = 'none';
        ctx.canvas.style.display = 'block';
    }
    
    if (progressChart) {
        progressChart.destroy();
    }
    
    // Check if Chart.js is loaded
    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not loaded');
        noDataEl.style.display = 'flex';
        noDataEl.innerHTML = `
            <i class="fas fa-exclamation-triangle text-4xl mb-2 opacity-50 text-red-500"></i>
            <p>Chart library not loaded</p>
            <p class="text-xs">Please refresh the page</p>
        `;
        return;
    }
    
    // Create gradient for better visual appeal
    const gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
    gradient.addColorStop(1, 'rgba(16, 185, 129, 0.05)');
    
    progressChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: last7Days,
            datasets: [{
                label: 'Habits Completed',
                data: completionsData,
                borderColor: '#10B981',
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#10B981',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }, {
                label: 'Eco Points Earned',
                data: pointsData,
                borderColor: '#F59E0B',
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                fill: false,
                tension: 0.4,
                pointBackgroundColor: '#F59E0B',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#6B7280',
                        font: {
                            size: 11
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    position: 'left',
                    ticks: {
                        stepSize: 1,
                        color: '#6B7280',
                        callback: function(value) {
                            return Math.round(value);
                        }
                    },
                    grid: {
                        color: 'rgba(107, 114, 128, 0.1)'
                    },
                    title: {
                        display: true,
                        text: 'Habits',
                        color: '#374151',
                        font: {
                            size: 12,
                            weight: 'bold'
                        }
                    }
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    ticks: {
                        color: '#6B7280',
                        callback: function(value) {
                            return Math.round(value);
                        }
                    },
                    grid: {
                        drawOnChartArea: false
                    },
                    title: {
                        display: true,
                        text: 'Points',
                        color: '#374151',
                        font: {
                            size: 12,
                            weight: 'bold'
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        color: '#374151',
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: '#10B981',
                    borderWidth: 1,
                    cornerRadius: 8,
                    displayColors: true,
                    callbacks: {
                        title: function(tooltipItems) {
                            return tooltipItems[0].label;
                        },
                        label: function(context) {
                            const label = context.dataset.label || '';
                            const value = context.raw;
                            if (label.includes('Points')) {
                                return `${label}: ${value} points`;
                            }
                            return `${label}: ${value} ${value === 1 ? 'habit' : 'habits'}`;
                        }
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeOutQuart'
            }
        }
    });
}

function updateCategoryChart(data) {
    const ctx = document.getElementById('categoryChart').getContext('2d');
    const loadingEl = document.getElementById('categoryChartLoading');
    const noDataEl = document.getElementById('categoryChartNoData');
    
    // Hide loading state
    loadingEl.style.display = 'none';
    
    const categoryData = data.category_breakdown || [];
    
    if (categoryData.length === 0) {
        // Show no data state
        noDataEl.style.display = 'flex';
        ctx.canvas.style.display = 'none';
        return;
    } else {
        noDataEl.style.display = 'none';
        ctx.canvas.style.display = 'block';
    }
    
    if (categoryChart) {
        categoryChart.destroy();
    }
    
    const colors = [
        '#10B981', // eco-green
        '#3B82F6', // eco-blue  
        '#F59E0B', // eco-yellow
        '#8B5CF6', // eco-purple
        '#EF4444', // red
        '#06B6D4'  // cyan
    ];
    
    categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: categoryData.map(cat => cat.category_name),
            datasets: [{
                data: categoryData.map(cat => parseInt(cat.completions) || 0),
                backgroundColor: categoryData.map((_, index) => colors[index % colors.length]),
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverBorderWidth: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        usePointStyle: true,
                        color: '#374151',
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: '#10B981',
                    borderWidth: 1,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                            return `${label}: ${value} habits (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeOutQuart'
            }
        }
    });
}

function initializeCharts() {
    // Initialize with empty data first
    const progressCtx = document.getElementById('progressChart');
    const categoryCtx = document.getElementById('categoryChart');
    
    if (!progressCtx || !categoryCtx) {
        console.error('Chart canvas elements not found');
        return;
    }
    
    // Show loading state for both charts
    const progressLoadingEl = document.getElementById('progressChartLoading');
    const categoryLoadingEl = document.getElementById('categoryChartLoading');
    
    if (progressLoadingEl) progressLoadingEl.style.display = 'flex';
    if (categoryLoadingEl) categoryLoadingEl.style.display = 'flex';
    
    console.log('Charts initialized, waiting for data...');
}

function animateNumber(elementId, targetValue) {
    const element = document.getElementById(elementId);
    const startValue = 0;
    const duration = 1000;
    const startTime = Date.now();
    
    function updateNumber() {
        const currentTime = Date.now();
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // Easing function
        const easedProgress = 1 - Math.pow(1 - progress, 3);
        const currentValue = Math.floor(startValue + (targetValue - startValue) * easedProgress);
        element.textContent = currentValue;
        
        if (progress < 1) {
            requestAnimationFrame(updateNumber);
        }
    }
    
    updateNumber();
}

function getTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now - date) / 1000);
    
    if (diffInSeconds < 60) return 'Just now';
    if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)} minutes ago`;
    if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)} hours ago`;
    if (diffInSeconds < 2592000) return `${Math.floor(diffInSeconds / 86400)} days ago`;
    
    return date.toLocaleDateString();
}

function getCategoryIcon(habitTitle) {
    const title = habitTitle.toLowerCase();
    
    if (title.includes('bike') || title.includes('walk') || title.includes('transport')) {
        return 'fas fa-bicycle';
    }
    if (title.includes('energy') || title.includes('light') || title.includes('unplug')) {
        return 'fas fa-bolt';
    }
    if (title.includes('water') || title.includes('shower')) {
        return 'fas fa-tint';
    }
    if (title.includes('recycle') || title.includes('waste') || title.includes('compost')) {
        return 'fas fa-recycle';
    }
    if (title.includes('food') || title.includes('eat') || title.includes('vegetarian')) {
        return 'fas fa-leaf';
    }
    
    return 'fas fa-seedling'; // Default icon
}

function openAddHabitModal() {
    document.getElementById('addHabitModal').classList.remove('hidden');
}

function closeAddHabitModal() {
    document.getElementById('addHabitModal').classList.add('hidden');
}

function markHabitComplete() {
    // This would open a quick completion modal or redirect to habits page
    window.location.href = 'habits.php';
}

// Handle add habit form submission
let isSubmittingHabit = false;
document.getElementById('addHabitForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    // Prevent double submission
    if (isSubmittingHabit) {
        return;
    }
    
    isSubmittingHabit = true;
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating...';
    
    const formData = new FormData(e.target);
    const habitData = {
        action: 'create_habit',
        title: formData.get('title'),
        category_id: formData.get('category_id'),
        description: formData.get('description'),
        eco_points: formData.get('eco_points'),
        target_frequency: 'daily'
    };
    
    try {
        const response = await fetch('../backend/api/addHabit.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(habitData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            closeAddHabitModal();
            loadDashboardData(); // Refresh data
            
            // Show success notification
            showNotification('Habit created successfully! Awaiting admin approval.', 'success');
            e.target.reset();
        } else {
            showNotification(result.error || 'Failed to create habit', 'error');
        }
    } catch (error) {
        console.error('Error creating habit:', error);
        showNotification('Network error. Please try again.', 'error');
    } finally {
        isSubmittingHabit = false;
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    }
});

function showNotification(message, type) {
    // Simple notification system
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 animate-fade-in-up ${type === 'success' ? 'bg-primary' : 'bg-red-500'}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}
</script>

<?php include 'includes/footer.php'; ?>