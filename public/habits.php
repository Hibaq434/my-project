<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = "My Habits";
$additionalHead = '
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Custom scrollbar for proof modal */
        .overflow-y-auto::-webkit-scrollbar {
            width: 8px;
        }
        .overflow-y-auto::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        .overflow-y-auto::-webkit-scrollbar-thumb {
            background: #10B981;
            border-radius: 10px;
        }
        .overflow-y-auto::-webkit-scrollbar-thumb:hover {
            background: #059669;
        }
    </style>
';
include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8 animate-fade-in-up">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-4xl font-bold text-gray-900 mb-2">My Eco Habits 🌱</h1>
                <p class="text-gray-600 text-lg">Track your daily sustainable actions and build positive habits</p>
            </div>
            <div class="mt-6 lg:mt-0 flex space-x-4">
                <button onclick="openAddHabitModal()" class="morph-button bg-primary hover:bg-primary-dark text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg">
                    <i class="fas fa-plus mr-2"></i>Add New Habit
                </button>
                <button onclick="toggleStatsView()" class="morph-button bg-secondary hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg">
                    <i class="fas fa-chart-bar mr-2"></i>View Stats
                </button>
            </div>
        </div>
    </div>

   

    <!-- Filter and Sort -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-8 animate-fade-in-up">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
            <div class="flex flex-wrap gap-2">
                <button class="filter-btn active" data-filter="all">All Habits</button>
                <button class="filter-btn" data-filter="transportation">🚲 Transportation</button>
                <button class="filter-btn" data-filter="energy">⚡ Energy</button>
                <button class="filter-btn" data-filter="water">💧 Water</button>
                <button class="filter-btn" data-filter="waste">♻️ Waste</button>
                <button class="filter-btn" data-filter="food">🌱 Food</button>
                <button class="filter-btn" data-filter="lifestyle">🌍 Lifestyle</button>
            </div>
            <div class="flex items-center space-x-4">
                <select id="sortHabits" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    <option value="created">Recently Added</option>
                    <option value="completed">Most Completed</option>
                    <option value="points">Highest Points</option>
                    <option value="streak">Longest Streak</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Habits Grid -->
    <div id="habitsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <!-- Habits will be loaded dynamically -->
    </div>

    <!-- Stats View (Initially Hidden) -->
    <div id="statsView" class="hidden animate-fade-in-up">
        <!-- Stats Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="stats-card eco-card p-6 text-center">
                <div class="stats-card-icon w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-tasks text-blue-600 text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-blue-600" id="totalHabitsCount">0</h3>
                <p class="text-gray-600 text-sm">Total Active Habits</p>
            </div>
            
            <div class="stats-card eco-card p-6 text-center">
                <div class="stats-card-icon w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-double text-green-600 text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-green-600" id="totalCompletions">0</h3>
                <p class="text-gray-600 text-sm">All-Time Completions</p>
            </div>
            
            <div class="stats-card eco-card p-6 text-center">
                <div class="stats-card-icon w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-calendar-week text-purple-600 text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-purple-600" id="weeklyCompletions">0</h3>
                <p class="text-gray-600 text-sm">This Week</p>
            </div>
            
            <div class="stats-card eco-card p-6 text-center">
                <div class="stats-card-icon w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-calendar-alt text-orange-600 text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-orange-600" id="monthlyCompletions">0</h3>
                <p class="text-gray-600 text-sm">This Month</p>
            </div>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Weekly Progress Chart -->
            <div class="eco-card p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Weekly Progress</h3>
                    <div class="text-sm text-gray-600">Last 7 days</div>
                </div>
                <div style="height: 350px;">
                    <canvas id="weeklyChart"></canvas>
                </div>
            </div>
            
            <!-- Category Distribution -->
            <div class="eco-card p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Category Distribution</h3>
                    <div class="text-sm text-gray-600">Last 30 days</div>
                </div>
                <div style="height: 350px;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Habit Performance Table -->
        <div class="eco-card p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-900">Habit Performance</h3>
                <div class="text-sm text-gray-600">Top performing habits</div>
            </div>
            <div id="habitPerformanceTable">
                <!-- Performance table will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Add Habit Modal -->
<div id="addHabitModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="glass-effect bg-white rounded-2xl max-w-lg w-full p-8 animate-fade-in-up transform scale-95 opacity-0 transition-all duration-300" id="modalContent">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-gray-900">Create New Habit</h3>
            <button onclick="closeAddHabitModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="addHabitForm" class="space-y-6">
            <div class="space-y-4">
                <div class="animate-slide-in-left">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Habit Title</label>
                    <input type="text" name="title" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200" placeholder="e.g., Use reusable water bottle" required>
                </div>
                
                <div class="animate-slide-in-right">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <select name="category_id" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200" required>
                        <option value="">Select a category</option>
                        <option value="1">🚲 Transportation</option>
                        <option value="2">⚡ Energy</option>
                        <option value="3">💧 Water</option>
                        <option value="4">♻️ Waste</option>
                        <option value="5">🌱 Food</option>
                        <option value="6">🌍 Lifestyle</option>
                    </select>
                </div>
                
                <div class="animate-slide-in-left">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200" placeholder="Describe your eco-friendly habit..."></textarea>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="animate-slide-in-left">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Eco Points</label>
                        <input type="number" name="eco_points" min="1" max="100" value="10" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200">
                    </div>
                    <div class="animate-slide-in-right">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Frequency</label>
                        <select name="target_frequency" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200">
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex space-x-4 pt-4">
                    <button type="button" onclick="closeAddHabitModal()" class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300 transform hover:scale-105">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all duration-300 transform hover:scale-105 font-semibold">
                        <i class="fas fa-plus mr-2"></i>Create Habit
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Delete Habit Confirmation Modal -->
<div id="deleteHabitModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-8 animate-fade-in-up transform scale-95 opacity-0 transition-all duration-300" id="deleteHabitModalContent">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Delete Habit?</h3>
            <p class="text-gray-600 mb-4">You are about to delete:</p>
            <p class="font-semibold text-gray-900 mb-4" id="deleteHabitName">Habit Name</p>
        </div>
        
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
            <div class="flex items-start space-x-3">
                <i class="fas fa-info-circle text-yellow-600 text-xl mt-1"></i>
                <div class="text-sm text-yellow-800">
                    <p class="font-semibold mb-2">This will permanently delete:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>The habit and all its settings</li>
                        <li>All completion history and proof submissions</li>
                        <li>Associated eco points from this habit</li>
                        <li>Progress and streak data</li>
                    </ul>
                    <p class="font-semibold mt-3 text-red-600">⚠️ This action cannot be undone!</p>
                </div>
            </div>
        </div>
        
        <div class="flex space-x-4">
            <button onclick="closeDeleteHabitModal()" class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300 font-semibold">
                Cancel
            </button>
            <button onclick="confirmDeleteHabit()" class="flex-1 px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-all duration-300 font-semibold">
                <i class="fas fa-trash mr-2"></i>Delete
            </button>
        </div>
    </div>
</div>

<!-- Proof Submission Modal -->
<div id="proofModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col transform scale-95 opacity-0 transition-all duration-300" id="proofModalContent">
        <!-- Modal Header (Fixed) -->
        <div class="flex items-center justify-between p-8 pb-4 flex-shrink-0">
            <h3 class="text-2xl font-bold text-gray-900">
                <i class="fas fa-check-circle text-primary mr-2"></i>
                Prove Your Habit Completion
            </h3>
            <button onclick="closeProofModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Content (Scrollable) -->
        <div class="overflow-y-auto px-8 pb-8 flex-1">
            <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-start space-x-3">
                    <i class="fas fa-info-circle text-blue-600 text-xl mt-1"></i>
                    <div>
                        <h4 class="font-semibold text-blue-900 mb-1">Why proof is required?</h4>
                        <p class="text-sm text-blue-700">
                            Providing proof helps build accountability and authenticity in our eco-community. 
                            You can upload a photo or describe what you did in text.
                        </p>
                    </div>
                </div>
            </div>
            
            <form id="proofSubmissionForm" class="space-y-6">
            <input type="hidden" id="proofHabitId" name="habit_id">
            
            <!-- Habit Info Display -->
            <div class="bg-gray-50 rounded-lg p-4">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-primary-light rounded-full flex items-center justify-center">
                        <span class="text-2xl" id="proofHabitIcon">🌱</span>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900" id="proofHabitTitle">Habit Name</h4>
                        <p class="text-sm text-gray-600" id="proofHabitCategory">Category</p>
                    </div>
                </div>
            </div>

            <!-- Proof Type Selection -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-3">Choose Proof Method</label>
                <div class="grid grid-cols-3 gap-4">
                    <label class="proof-type-btn active cursor-pointer">
                        <input type="radio" name="proof_type" value="text" class="hidden" checked onchange="selectProofType('text')">
                        <i class="fas fa-comment-alt text-2xl mb-2 block"></i>
                        <span class="block text-sm font-medium">Text Description</span>
                    </label>
                    <label class="proof-type-btn cursor-pointer">
                        <input type="radio" name="proof_type" value="image" class="hidden" onchange="selectProofType('image')">
                        <i class="fas fa-camera text-2xl mb-2 block"></i>
                        <span class="block text-sm font-medium">Upload Photo</span>
                    </label>
                    <label class="proof-type-btn cursor-pointer">
                        <input type="radio" name="proof_type" value="both" class="hidden" onchange="selectProofType('both')">
                        <i class="fas fa-layer-group text-2xl mb-2 block"></i>
                        <span class="block text-sm font-medium">Both</span>
                    </label>
                </div>
            </div>

            <!-- Text Proof Section -->
            <div id="textProofSection">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-pen mr-1"></i>
                    Describe what you did
                </label>
                <textarea 
                    id="proofText" 
                    name="proof_text" 
                    rows="4" 
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200" 
                    placeholder="Example: I biked 10km to work today instead of driving. The weather was great and I saved fuel and emissions!"
                    required
                ></textarea>
                <p class="text-xs text-gray-500 mt-1">
                    <i class="fas fa-lightbulb text-yellow-500"></i>
                    Tip: Be specific about what you did, when, and how it helped the environment
                </p>
            </div>

            <!-- Image Proof Section -->
            <div id="imageProofSection" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-image mr-1"></i>
                    Upload Proof Photo
                </label>
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-primary transition-colors duration-200">
                    <input 
                        type="file" 
                        id="proofImage" 
                        name="proof_image" 
                        accept="image/*" 
                        class="hidden" 
                        onchange="handleImagePreview(this)"
                    >
                    <label for="proofImage" class="cursor-pointer">
                        <div id="imagePreviewContainer">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                            <p class="text-gray-600 mb-1">Click to upload or drag and drop</p>
                            <p class="text-xs text-gray-500">PNG, JPG, GIF up to 5MB</p>
                        </div>
                        <img id="imagePreview" class="hidden max-w-full h-64 mx-auto rounded-lg mt-3" alt="Preview">
                    </label>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex space-x-4 pt-4">
                <button type="button" onclick="closeProofModal()" class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-times mr-2"></i>Cancel
                </button>
                <button type="submit" class="flex-1 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all duration-300 transform hover:scale-105 font-semibold">
                    <i class="fas fa-check mr-2"></i>Submit & Complete
                </button>
            </div>
            </form>
        </div>
    </div>
</div>

<script>
// Habits page functionality
let habitsData = [];
let statsData = {};
let currentFilter = 'all';
let weeklyChart = null;
let categoryChart = null;

document.addEventListener('DOMContentLoaded', function() {
    loadHabitsData();
    initializeFilters();
});

async function loadHabitsData() {
    try {
        const response = await fetch('../backend/api/addHabit.php?action=get_habits');
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        console.log('Habits data loaded:', result); // Debug log
        
        if (result.success) {
            habitsData = result.data.habits || [];
            updateStats(result.data.stats || {});
            renderHabits(habitsData);
        } else {
            console.error('Failed to load habits:', result.error);
            if (result.error === 'Authentication required') {
                window.location.href = 'login.php';
                return;
            }
            showNotification('Failed to load habits data', 'error');
        }
    } catch (error) {
        console.error('Error loading habits:', error);
        showNotification('Network error loading habits', 'error');
    }
}

async function loadStatsData() {
    try {
        const response = await fetch('../backend/api/addHabit.php?action=get_stats_data');
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            statsData = result.data;
            updateStatsOverview();
            initializeCharts();
            renderHabitPerformanceTable();
        } else {
            console.error('Failed to load stats:', result.error);
            showNotification('Failed to load statistics', 'error');
        }
    } catch (error) {
        console.error('Error loading stats:', error);
        showNotification('Network error loading statistics', 'error');
    }
}

function updateStats(stats) {
    console.log('Updating stats:', stats); // Debug log
    
    // Parse and validate all stat values
    const streakDays = parseInt(stats.streak_days) || 0;
    const completedToday = parseInt(stats.completed_today) || 0;
    const ecoPoints = parseInt(stats.eco_points) || 0;
    const carbonSaved = parseFloat(stats.carbon_saved) || 0;
    
    console.log('Parsed values:', { streakDays, completedToday, ecoPoints, carbonSaved }); // Debug log
    
    // Animate all counters
    animateCounter('currentStreak', streakDays);
    animateCounter('completedToday', completedToday);
    animateCounter('ecoPoints', ecoPoints);
    animateCarbonCounter('carbonSaved', carbonSaved);
}

function animateCounter(elementId, target) {
    const element = document.getElementById(elementId);
    if (!element) {
        console.error('Element not found:', elementId);
        return;
    }
    
    const start = 0;
    const duration = 1000;
    const startTime = Date.now();
    
    function update() {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const current = Math.floor(start + (target - start) * progress);
        
        element.textContent = current;
        
        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            // Ensure final value is exact
            element.textContent = target;
        }
    }
    
    update();
}

function animateCarbonCounter(elementId, target) {
    const element = document.getElementById(elementId);
    if (!element) {
        console.error('Element not found:', elementId);
        return;
    }
    
    const start = 0;
    const duration = 1000;
    const startTime = Date.now();
    
    function update() {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const current = start + (target - start) * progress;
        
        // Format to 1 decimal place
        element.textContent = current.toFixed(1) + ' kg';
        
        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            // Ensure final value is exact
            element.textContent = target.toFixed(1) + ' kg';
        }
    }
    
    update();
}

function renderHabits(habits) {
    const grid = document.getElementById('habitsGrid');
    
    if (habits.length === 0) {
        grid.innerHTML = `
            <div class="col-span-full text-center py-12">
                <div class="text-6xl mb-4">🌱</div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">No habits yet</h3>
                <p class="text-gray-600 mb-6">Start your eco journey by creating your first habit!</p>
                <button onclick="openAddHabitModal()" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-primary-dark transition-all duration-300 transform hover:scale-105">
                    Create Your First Habit
                </button>
            </div>
        `;
        return;
    }
    
    grid.innerHTML = habits.map((habit, index) => `
        <div class="habit-card eco-card p-6 animate-fade-in-up stagger-animation ${habit.approval_status === 'pending' ? 'opacity-75' : ''}" style="--i: ${index + 1};" data-category="${habit.category_name}">
            ${habit.approval_status === 'pending' ? `
                <div class="mb-3 bg-yellow-50 border border-yellow-200 rounded-lg px-3 py-2 flex items-center space-x-2">
                    <i class="fas fa-clock text-yellow-600"></i>
                    <span class="text-xs text-yellow-700 font-medium">Awaiting Admin Approval</span>
                </div>
            ` : habit.approval_status === 'rejected' ? `
                <div class="mb-3 bg-red-50 border border-red-200 rounded-lg px-3 py-2 flex items-center space-x-2">
                    <i class="fas fa-times-circle text-red-600"></i>
                    <span class="text-xs text-red-700 font-medium">Rejected${habit.rejection_reason ? ': ' + habit.rejection_reason : ''}</span>
                </div>
            ` : ''}
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-primary-light rounded-full flex items-center justify-center">
                        <span class="text-xl">${getCategoryIcon(habit.category_id)}</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">${habit.title}</h3>
                        <p class="text-sm text-gray-600">${habit.category_name}</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="text-primary font-semibold">${habit.eco_points}pts</span>
                    <div class="relative">
                        <button onclick="toggleHabitMenu(${habit.id})" class="text-gray-400 hover:text-gray-600 p-2">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <div id="habitMenu${habit.id}" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 z-10">
                            <button onclick="openDeleteHabitModal(${habit.id}, '${habit.title.replace(/'/g, "\\'")}')", closeHabitMenu(${habit.id})" class="w-full text-left px-4 py-3 text-red-600 hover:bg-red-50 rounded-lg transition-colors duration-200 flex items-center space-x-2">
                                <i class="fas fa-trash-alt"></i>
                                <span>Delete Habit</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <p class="text-gray-600 text-sm mb-4">${habit.description || 'No description'}</p>
            
            ${habit.approval_status === 'approved' ? `
                <div class="flex items-center justify-between mb-4">
                    <div class="text-sm text-gray-600">
                        <span class="font-medium">${habit.streak_days || 0}</span> day streak
                    </div>
                    <div class="text-sm text-gray-600">
                        ${habit.target_frequency} goal
                    </div>
                </div>
                
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Progress this week</span>
                        <span class="text-sm font-medium">${habit.weekly_progress || 0}%</span>
                    </div>
                    <div class="habit-progress">
                        <div class="habit-progress-fill" style="width: ${habit.weekly_progress || 0}%"></div>
                    </div>
                    
                    <button onclick="completeHabit(${habit.id}, this)" class="w-full morph-button ${habit.completed_today ? 'bg-secondary' : 'bg-primary'} hover:bg-primary-dark text-white py-2 rounded-lg transition-all duration-300 transform hover:scale-105">
                        <i class="fas ${habit.completed_today ? 'fa-check' : 'fa-plus'} mr-2"></i>
                        ${habit.completed_today ? 'Completed Today' : 'Mark Complete'}
                    </button>
                </div>
            ` : `
                <div class="mt-4 space-y-2">
                    <button disabled class="w-full ${habit.approval_status === 'rejected' ? 'bg-red-100 text-red-700 border border-red-300' : 'bg-yellow-100 text-yellow-700 border border-yellow-300'} py-2 rounded-lg cursor-not-allowed">
                        <i class="fas ${habit.approval_status === 'rejected' ? 'fa-times-circle' : 'fa-hourglass-half'} mr-2"></i>
                        ${habit.approval_status === 'pending' ? 'Awaiting Approval' : 'Not Approved'}
                    </button>
                    ${habit.approval_status === 'rejected' ? `
                        <button onclick="deleteHabit(${habit.id}, this)" class="w-full bg-red-600 hover:bg-red-700 text-white py-2 rounded-lg transition-all duration-300 transform hover:scale-105">
                            <i class="fas fa-trash-alt mr-2"></i>Delete Habit
                        </button>
                    ` : ''}
                </div>
            `}
        </div>
    `).join('');
}

function getCategoryIcon(categoryId) {
    const icons = {
        1: '🚲', 2: '⚡', 3: '💧', 4: '♻️', 5: '🌱', 6: '🌍'
    };
    return icons[categoryId] || '🌱';
}

function initializeFilters() {
    const filterBtns = document.querySelectorAll('.filter-btn');
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            currentFilter = this.dataset.filter;
            filterHabits();
        });
    });
}

function updateStatsOverview() {
    if (!statsData.overall_stats) return;
    
    const stats = statsData.overall_stats;
    document.getElementById('totalHabitsCount').textContent = stats.total_habits || 0;
    document.getElementById('totalCompletions').textContent = stats.total_completions || 0;
    document.getElementById('weeklyCompletions').textContent = stats.completions_this_week || 0;
    document.getElementById('monthlyCompletions').textContent = stats.completions_this_month || 0;
}

function renderHabitPerformanceTable() {
    const tableContainer = document.getElementById('habitPerformanceTable');
    const performanceData = statsData.habit_performance || [];
    
    if (performanceData.length === 0) {
        tableContainer.innerHTML = `
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-chart-line text-4xl mb-4"></i>
                <p>No performance data available</p>
                <p class="text-sm">Complete some habits to see performance metrics</p>
            </div>
        `;
        return;
    }
    
    tableContainer.innerHTML = `
        <div class="overflow-x-auto">
            <table class="performance-table w-full">
                <thead>
                    <tr class="border-b border-gray-200">
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Habit</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Category</th>
                        <th class="text-center py-3 px-4 font-semibold text-gray-700">Total</th>
                        <th class="text-center py-3 px-4 font-semibold text-gray-700">This Week</th>
                        <th class="text-center py-3 px-4 font-semibold text-gray-700">Points</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Last Done</th>
                    </tr>
                </thead>
                <tbody>
                    ${performanceData.map((habit, index) => `
                        <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors duration-200">
                            <td class="py-3 px-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-primary-light rounded-full flex items-center justify-center text-sm">
                                        ${index + 1}
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900">${habit.title}</div>
                                        <div class="text-sm text-gray-500">${habit.eco_points} pts each</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                    ${habit.category}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="font-semibold text-primary">${habit.total_completions || 0}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="font-semibold text-secondary">${habit.week_completions || 0}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="font-semibold text-yellow-600">${(habit.total_completions || 0) * habit.eco_points}</span>
                            </td>
                            <td class="py-3 px-4">
                                ${habit.last_completed ? `
                                    <div class="text-sm">
                                        <div class="text-gray-900">${formatDate(habit.last_completed)}</div>
                                        <div class="text-gray-500">${habit.days_since_last || 0} days ago</div>
                                    </div>
                                ` : '<span class="text-gray-400">Never</span>'}
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
}

function formatDate(dateString) {
    if (!dateString) return 'Never';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric',
        year: date.getFullYear() !== new Date().getFullYear() ? 'numeric' : undefined
    });
}

function filterHabits() {
    const filteredHabits = currentFilter === 'all' 
        ? habitsData 
        : habitsData.filter(habit => habit.category_name.toLowerCase() === currentFilter);
    
    renderHabits(filteredHabits);
}

function openAddHabitModal() {
    const modal = document.getElementById('addHabitModal');
    const content = document.getElementById('modalContent');
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeAddHabitModal() {
    const modal = document.getElementById('addHabitModal');
    const content = document.getElementById('modalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

function toggleStatsView() {
    const statsView = document.getElementById('statsView');
    const habitsGrid = document.getElementById('habitsGrid');
    
    if (statsView.classList.contains('hidden')) {
        statsView.classList.remove('hidden');
        habitsGrid.classList.add('hidden');
        
        // Load stats data if not already loaded
        if (!statsData.weekly_chart) {
            loadStatsData();
        } else {
            // Update overview and reinitialize charts if data already exists
            updateStatsOverview();
            initializeCharts();
            renderHabitPerformanceTable();
        }
    } else {
        statsView.classList.add('hidden');
        habitsGrid.classList.remove('hidden');
    }
}

function initializeCharts() {
    if (!statsData.weekly_chart) return;
    
    // Initialize weekly progress chart
    initializeWeeklyChart();
    
    // Initialize category distribution chart
    initializeCategoryChart();
}

function initializeWeeklyChart() {
    const ctx = document.getElementById('weeklyChart');
    if (!ctx) return;
    
    // Destroy existing chart if it exists
    if (weeklyChart) {
        weeklyChart.destroy();
    }
    
    const weeklyData = statsData.weekly_chart || [];
    
    weeklyChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: weeklyData.map(day => day.day),
            datasets: [{
                label: 'Habits Completed',
                data: weeklyData.map(day => day.completions),
                backgroundColor: 'rgba(16, 185, 129, 0.8)',
                borderColor: 'rgba(16, 185, 129, 1)',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false,
            }, {
                label: 'Eco Points Earned',
                data: weeklyData.map(day => day.points),
                backgroundColor: 'rgba(59, 130, 246, 0.6)',
                borderColor: 'rgba(59, 130, 246, 1)',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Your Weekly Habit Progress',
                    font: {
                        size: 16,
                        weight: 'bold'
                    }
                },
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Habits Completed'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Eco Points'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeOutQuart'
            }
        }
    });
}

function initializeCategoryChart() {
    const ctx = document.getElementById('categoryChart');
    if (!ctx) return;
    
    // Destroy existing chart if it exists
    if (categoryChart) {
        categoryChart.destroy();
    }
    
    const categoryData = statsData.category_distribution || [];
    
    if (categoryData.length === 0) {
        // Show empty state
        const container = ctx.parentElement;
        container.innerHTML = `
            <div class="flex items-center justify-center h-64 text-gray-500">
                <div class="text-center">
                    <i class="fas fa-chart-pie text-4xl mb-4"></i>
                    <p>No data available yet</p>
                    <p class="text-sm">Complete some habits to see category distribution</p>
                </div>
            </div>
        `;
        return;
    }
    
    const colors = [
        'rgba(16, 185, 129, 0.8)',   // Green
        'rgba(59, 130, 246, 0.8)',   // Blue  
        'rgba(245, 158, 11, 0.8)',   // Yellow
        'rgba(239, 68, 68, 0.8)',    // Red
        'rgba(139, 92, 246, 0.8)',   // Purple
        'rgba(6, 182, 212, 0.8)'     // Cyan
    ];
    
    categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: categoryData.map(cat => cat.category),
            datasets: [{
                data: categoryData.map(cat => cat.completions_last_30_days || cat.habit_count),
                backgroundColor: colors.slice(0, categoryData.length),
                borderColor: colors.slice(0, categoryData.length).map(color => color.replace('0.8', '1')),
                borderWidth: 2,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Habit Completions by Category (Last 30 Days)',
                    font: {
                        size: 16,
                        weight: 'bold'
                    }
                },
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 15,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return `${label}: ${value} completions (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                animateRotate: true,
                duration: 1000
            }
        }
    });
}

async function completeHabit(habitId, buttonElement) {
    // Check if habit is already completed today
    const habit = habitsData.find(h => h.id === habitId);
    if (habit && habit.completed_today) {
        showNotification('Habit already completed today!', 'error');
        return;
    }
    
    // Show loading state on the button if provided
    let originalButtonHTML = '';
    if (buttonElement) {
        originalButtonHTML = buttonElement.innerHTML;
        buttonElement.disabled = true;
        buttonElement.classList.add('opacity-75', 'cursor-not-allowed');
        buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Loading...';
    }
    
    // Open proof modal instead of directly completing
    openProofModal(habitId, habit.title, habit.category_name, getCategoryIcon(habit.category_id));
    
    // Restore button state after modal opens
    if (buttonElement) {
        setTimeout(() => {
            buttonElement.disabled = false;
            buttonElement.classList.remove('opacity-75', 'cursor-not-allowed');
            buttonElement.innerHTML = originalButtonHTML;
        }, 300);
    }
}

// Delete habit modal management
let pendingDeleteHabitId = null;
let pendingDeleteHabitName = '';

function toggleHabitMenu(habitId) {
    const menu = document.getElementById(`habitMenu${habitId}`);
    
    // Close all other open menus first
    document.querySelectorAll('[id^="habitMenu"]').forEach(m => {
        if (m.id !== `habitMenu${habitId}`) {
            m.classList.add('hidden');
        }
    });
    
    // Toggle this menu
    if (menu) {
        menu.classList.toggle('hidden');
    }
}

function closeHabitMenu(habitId) {
    const menu = document.getElementById(`habitMenu${habitId}`);
    if (menu) {
        menu.classList.add('hidden');
    }
}

// Close menus when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('[onclick*="toggleHabitMenu"]') && !e.target.closest('[id^="habitMenu"]')) {
        document.querySelectorAll('[id^="habitMenu"]').forEach(menu => {
            menu.classList.add('hidden');
        });
    }
});

function openDeleteHabitModal(habitId, habitName) {
    pendingDeleteHabitId = habitId;
    pendingDeleteHabitName = habitName;
    
    document.getElementById('deleteHabitName').textContent = habitName;
    
    const modal = document.getElementById('deleteHabitModal');
    const content = document.getElementById('deleteHabitModalContent');
    
    if (modal && content) {
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }
}

function closeDeleteHabitModal() {
    const modal = document.getElementById('deleteHabitModal');
    const content = document.getElementById('deleteHabitModalContent');
    
    if (modal && content) {
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            modal.classList.add('hidden');
            pendingDeleteHabitId = null;
            pendingDeleteHabitName = '';
        }, 300);
    }
}

async function confirmDeleteHabit() {
    if (!pendingDeleteHabitId) {
        return;
    }
    
    const habitId = pendingDeleteHabitId;
    
    // Close modal
    closeDeleteHabitModal();
    
    // Show loading notification
    showNotification('Deleting habit...', 'info');
    
    try {
        const response = await fetch('../backend/api/addHabit.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'delete_habit',
                habit_id: habitId
            })
        });
        
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Habit and all associated data deleted successfully! 🗑️', 'success');
            loadHabitsData(); // Refresh the habits list
        } else {
            showNotification(result.error || 'Failed to delete habit', 'error');
        }
    } catch (error) {
        console.error('Error deleting habit:', error);
        showNotification('Network error. Please try again.', 'error');
    }
}

function openProofModal(habitId, habitTitle, habitCategory, habitIcon) {
    const modal = document.getElementById('proofModal');
    const content = document.getElementById('proofModalContent');
    
    // Populate modal with habit info
    document.getElementById('proofHabitId').value = habitId;
    document.getElementById('proofHabitTitle').textContent = habitTitle;
    document.getElementById('proofHabitCategory').textContent = habitCategory;
    document.getElementById('proofHabitIcon').textContent = habitIcon;
    
    // Reset form
    document.getElementById('proofSubmissionForm').reset();
    document.getElementById('proofHabitId').value = habitId; // Restore after reset
    const imagePreview = document.getElementById('imagePreview');
    const imageContainer = document.getElementById('imagePreviewContainer');
    if (imagePreview && imageContainer) {
        imagePreview.classList.add('hidden');
        imageContainer.classList.remove('hidden');
    }
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
    
    // Set default proof type
    selectProofType('text');
    
    // Close modal when clicking backdrop
    modal.onclick = function(e) {
        if (e.target === modal) {
            closeProofModal();
        }
    };
}

function closeProofModal() {
    const modal = document.getElementById('proofModal');
    const content = document.getElementById('proofModalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

function selectProofType(type) {
    // Update radio button and label styles
    document.querySelectorAll('.proof-type-btn').forEach(btn => {
        btn.classList.remove('active');
        const radio = btn.querySelector('input[type="radio"]');
        if (radio && radio.value === type) {
            radio.checked = true;
            btn.classList.add('active');
        }
    });
    
    // Show/hide sections based on type
    const textSection = document.getElementById('textProofSection');
    const imageSection = document.getElementById('imageProofSection');
    const textInput = document.getElementById('proofText');
    const imageInput = document.getElementById('proofImage');
    
    if (type === 'text') {
        textSection.classList.remove('hidden');
        imageSection.classList.add('hidden');
        textInput.required = true;
        imageInput.required = false;
    } else if (type === 'image') {
        textSection.classList.add('hidden');
        imageSection.classList.remove('hidden');
        textInput.required = false;
        imageInput.required = true;
    } else if (type === 'both') {
        textSection.classList.remove('hidden');
        imageSection.classList.remove('hidden');
        textInput.required = true;
        imageInput.required = true;
    }
}

function handleImagePreview(input) {
    const preview = document.getElementById('imagePreview');
    const container = document.getElementById('imagePreviewContainer');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            container.classList.add('hidden');
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500',
        warning: 'bg-yellow-500'
    };
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-triangle',
        info: 'fa-info-circle',
        warning: 'fa-exclamation-circle'
    };
    
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 animate-slide-in-right ${colors[type] || 'bg-gray-500'}`;
    notification.innerHTML = `<i class="fas ${icons[type] || 'fa-bell'} mr-2"></i>${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('animate-slide-out-right');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Add CSS for filter buttons and proof modal
const style = document.createElement('style');
style.textContent = `
    .filter-btn {
        @apply px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all duration-200 transform hover:scale-105;
    }
    .filter-btn.active {
        @apply bg-primary text-white;
    }
    .animate-slide-out-right {
        animation: slideOutRight 0.3s ease-in forwards;
    }
    @keyframes slideOutRight {
        to { transform: translateX(100%); opacity: 0; }
    }
    
    /* Proof Modal Styles */
    .proof-type-btn {
        padding: 1rem;
        border: 2px solid #e5e7eb;
        border-radius: 0.75rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: white;
    }
    .proof-type-btn:hover {
        border-color: #4ecb4a;
        background: #f0fdf4;
        transform: translateY(-2px);
    }
    .proof-type-btn.active {
        border-color: #4ecb4a;
        background: linear-gradient(135deg, #dffac0 0%, #c8f5c5 100%);
        color: #45af2a;
        font-weight: 600;
    }
    .proof-type-btn i {
        color: #6b7280;
        transition: color 0.3s ease;
    }
    .proof-type-btn.active i {
        color: #45af2a;
    }
`;
document.head.appendChild(style);

// Handle proof submission form
let isSubmittingProof = false;
document.getElementById('proofSubmissionForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    // Prevent double submission
    if (isSubmittingProof) {
        return;
    }
    
    const formData = new FormData();
    const habitId = document.getElementById('proofHabitId').value;
    const proofType = document.querySelector('input[name="proof_type"]:checked').value;
    const proofText = document.getElementById('proofText').value;
    const proofImage = document.getElementById('proofImage').files[0];
    
    // Validate based on proof type
    if (proofType === 'text' && !proofText.trim()) {
        showNotification('Please provide a text description', 'error');
        return;
    }
    if (proofType === 'image' && !proofImage) {
        showNotification('Please upload an image', 'error');
        return;
    }
    if (proofType === 'both' && (!proofText.trim() || !proofImage)) {
        showNotification('Please provide both text and image proof', 'error');
        return;
    }
    
    isSubmittingProof = true;
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Submitting...';
    
    try {
        // If image is included, we need to handle file upload differently
        if (proofImage) {
            formData.append('action', 'complete_habit');
            formData.append('habit_id', habitId);
            formData.append('proof_type', proofType);
            formData.append('proof_text', proofText || '');
            formData.append('proof_image', proofImage);
            
            const response = await fetch('../backend/api/addHabit.php', {
                method: 'POST',
                body: formData
            });
            
            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }
            
            const result = await response.json();
            
            if (result.success) {
                closeProofModal();
                
                // Update stats immediately if returned from backend
                if (result.data && result.data.updated_stats) {
                    updateStats(result.data.updated_stats);
                }
                
                showNotification('Habit completed with proof! +' + (result.data.eco_points_earned || 0) + ' eco points', 'success');
                loadHabitsData();
            } else {
                showNotification(result.error || 'Failed to submit proof', 'error');
            }
        } else {
            // Text-only proof - also needs to be sent as FormData to match backend expectations
            formData.append('action', 'complete_habit');
            formData.append('habit_id', habitId);
            formData.append('proof_type', proofType);
            formData.append('proof_text', proofText || '');
            
            const response = await fetch('../backend/api/addHabit.php', {
                method: 'POST',
                body: formData
            });
            
            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }
            
            const result = await response.json();
            
            if (result.success) {
                closeProofModal();
                
                // Update stats immediately if returned from backend
                if (result.data && result.data.updated_stats) {
                    updateStats(result.data.updated_stats);
                }
                
                showNotification('Habit completed with proof! +' + (result.data.eco_points_earned || 0) + ' eco points', 'success');
                loadHabitsData();
            } else {
                showNotification(result.error || 'Failed to submit proof', 'error');
            }
        }
    } catch (error) {
        console.error('Error submitting proof:', error);
        showNotification('Network error. Please try again.', 'error');
    } finally {
        isSubmittingProof = false;
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    }
});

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
        target_frequency: formData.get('target_frequency')
    };
    
    try {
        const response = await fetch('../backend/api/addHabit.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(habitData)
        });
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            closeAddHabitModal();
            loadHabitsData();
            showNotification('Habit created! Awaiting admin approval before you can use it.', 'success');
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
</script>

<?php include 'includes/footer.php'; ?>