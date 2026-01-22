<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = "Eco Challenges";
$additionalHead = '
    <style>
        .challenge-card {
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        .challenge-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transition: left 0.5s ease;
        }
        .challenge-card:hover::before {
            left: 0;
        }
        .challenge-card:hover {
            transform: translateY(-12px) rotateX(8deg);
            box-shadow: 0 25px 50px rgba(16, 185, 129, 0.25);
        }
        .progress-wave {
            position: relative;
            overflow: hidden;
        }
        .progress-wave::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transform: translateX(-100%);
            animation: wave 2s infinite;
        }
        @keyframes wave {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        .trophy-bounce {
            animation: trophyBounce 2s ease-in-out infinite;
        }
        @keyframes trophyBounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }
        .challenge-difficulty {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: bold;
        }
        .participant-avatar {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .participant-avatar:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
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
                <h1 class="text-4xl font-bold text-gray-900 mb-2">Eco Challenges 🏆</h1>
                <p class="text-gray-600 text-lg">Join community challenges and compete for a greener future</p>
            </div>
            <div class="mt-6 lg:mt-0 flex space-x-4">
                <button onclick="window.location.href='challenge-progress.php'" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg transition-all duration-300">
                    <i class="fas fa-chart-line mr-2"></i>My Progress
                </button>
                <button onclick="openCreateChallengeModal()" class="bg-primary hover:bg-primary-dark text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg transition-all duration-300">
                    <i class="fas fa-plus mr-2"></i>Create Challenge
                </button>
                <button onclick="toggleLeaderboard()" class="bg-yellow-500 hover:bg-yellow-600 text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg transition-all duration-300">
                    <i class="fas fa-crown mr-2"></i>Leaderboard
                </button>
            </div>
        </div>
    </div>

    <!-- Challenge Categories -->
    <div class="mb-8 animate-slide-in-left">
        <div class="flex flex-wrap gap-3">
            <button class="category-filter active" data-category="all">All Challenges</button>
            <button class="category-filter" data-category="weekly">🗓️ Weekly</button>
            <button class="category-filter" data-category="monthly">📅 Monthly</button>
            <button class="category-filter" data-category="community">👥 Community</button>
            <button class="category-filter" data-category="individual">👤 Individual</button>
            <button class="category-filter" data-category="team">🤝 Team</button>
        </div>
    </div>

    <!-- Featured Challenge -->
    <div class="mb-8 animate-fade-in-up" id="featuredChallenge">
        <!-- Featured challenge will be loaded dynamically -->
    </div>

    <!-- Active Challenges -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-900 animate-slide-in-left">Active Challenges</h2>
            <div class="flex space-x-2">
                <button onclick="sortChallenges('newest')" class="sort-btn active">Newest</button>
                <button onclick="sortChallenges('popular')" class="sort-btn">Most Popular</button>
                <button onclick="sortChallenges('ending')" class="sort-btn">Ending Soon</button>
            </div>
        </div>
        
        <div id="challengesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Challenges will be loaded dynamically -->
        </div>
    </div>

    <!-- Leaderboard Section (Initially Hidden) -->
    <div id="leaderboardSection" class="hidden animate-fade-in-up">
        <div class="eco-card p-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Global Leaderboard 🌍</h2>
                <select id="leaderboardFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary">
                    <option value="all">All Time</option>
                    <option value="monthly">This Month</option>
                    <option value="weekly">This Week</option>
                </select>
            </div>
            
            <div class="space-y-4" id="leaderboardList">
                <!-- Leaderboard items will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- My Challenges Section -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6 animate-slide-in-left">My Challenges</h2>
        <div id="myChallengesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- User's challenges will be loaded dynamically -->
        </div>
    </div>
</div>

<!-- Create Challenge Modal -->
<div id="createChallengeModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-2xl w-full my-8 animate-fade-in-up transform scale-95 opacity-0 transition-all duration-300" id="challengeModalContent">
        <div class="sticky top-0 bg-white border-b border-gray-200 px-8 py-6 rounded-t-2xl z-10">
            <div class="flex items-center justify-between">
                <h3 class="text-2xl font-bold text-gray-900">Create New Challenge</h3>
                <button onclick="closeChallengeModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <form id="createChallengeForm" class="p-8 max-h-[calc(90vh-180px)] overflow-y-auto">
            <div class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Challenge Title</label>
                    <input type="text" name="title" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="e.g., Plastic-Free July" required>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="4" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Describe your challenge and its goals..." required></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Duration (Days)</label>
                    <input type="number" name="duration" min="1" max="365" value="30" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Eco Points Reward</label>
                    <input type="number" name="eco_points" min="10" max="1000" value="100" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Difficulty</label>
                    <select name="difficulty" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                        <option value="bronze">🥉 Bronze (Easy)</option>
                        <option value="silver">🥈 Silver (Medium)</option>
                        <option value="gold">🥇 Gold (Hard)</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <select name="category" id="categorySelect" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                        <option value="individual">Individual</option>
                        <option value="team">Team</option>
                        <option value="community">Community</option>
                    </select>
                </div>
                
                <!-- Team Members Selection (shown only for team challenges) -->
                <div id="teamMembersSection" class="md:col-span-2 hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Team Members</label>
                    <div class="border border-gray-300 rounded-lg p-4 max-h-60 overflow-y-auto bg-gray-50">
                        <div id="teamMembersList" class="space-y-2">
                            <!-- Users will be loaded here -->
                            <div class="text-center text-gray-500 py-4">
                                <i class="fas fa-spinner fa-spin mr-2"></i>Loading users...
                            </div>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>Select at least one team member for this challenge
                    </p>
                </div>
            </div>
            </div>
            
            <div class="bg-white border-t border-gray-200 px-0 py-6 mt-6">
                <div class="flex space-x-4">
                    <button type="button" onclick="closeChallengeModal()" class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all duration-300 font-semibold">
                        <i class="fas fa-plus mr-2"></i>Create Challenge
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Progress Update Modal -->
<div id="progressUpdateModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-md w-full my-8 animate-fade-in-up transform scale-95 opacity-0 transition-all duration-300" id="progressModalContent">
        <div class="sticky top-0 bg-white border-b border-gray-200 px-8 py-6 rounded-t-2xl z-10">
            <div class="flex items-center justify-between">
                <h3 class="text-2xl font-bold text-gray-900">Update Progress</h3>
                <button onclick="closeProgressModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <form id="progressUpdateForm" class="p-8 max-h-[calc(90vh-180px)] overflow-y-auto space-y-6">
            <input type="hidden" id="progressChallengeId" name="challenge_id">
            
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-sm font-medium text-gray-700">Progress Percentage</label>
                    <span id="progressValue" class="text-lg font-bold text-primary">0%</span>
                </div>
                <div class="relative">
                    <input type="range" 
                           id="progressSlider" 
                           name="percentage" 
                           min="0" 
                           max="100" 
                           value="0"
                           class="w-full h-3 bg-gray-200 rounded-lg appearance-none cursor-pointer slider">
                    <div class="flex justify-between text-xs text-gray-500 mt-1">
                        <span>0%</span>
                        <span>25%</span>
                        <span>50%</span>
                        <span>75%</span>
                        <span>100%</span>
                    </div>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Progress Notes (Optional)</label>
                <textarea name="notes" 
                          rows="3" 
                          placeholder="Add notes about your progress, achievements, or challenges faced..."
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"></textarea>
            </div>
            
            <!-- Proof Upload Section -->
            <div class="border-2 border-dashed border-primary rounded-lg p-6 bg-primary-light/10">
                <label class="block text-sm font-medium text-gray-900 mb-3">
                    <i class="fas fa-camera text-primary mr-2"></i>Upload Proof (Required) *
                </label>
                <p class="text-xs text-gray-600 mb-4">Upload a photo or video showing your challenge completion. This will be reviewed by admin.</p>
                
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-2">Proof Type</label>
                        <select id="proofType" name="proof_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary" required>
                            <option value="">Select proof type</option>
                            <option value="image">📷 Photo/Image</option>
                            <option value="video">🎥 Video</option>
                        </select>
                    </div>
                    
                    <div id="fileUploadSection" class="hidden">
                        <label class="block text-xs font-medium text-gray-700 mb-2">Upload File</label>
                        <input type="file" 
                               id="proofFile" 
                               name="proof_file" 
                               accept="image/*,video/*"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary file:text-white hover:file:bg-primary-dark" 
                               required>
                        <p class="text-xs text-gray-500 mt-1" id="fileHelp">Max size: 10MB for images, 50MB for videos</p>
                    </div>
                    
                    <div id="filePreview" class="hidden mt-3">
                        <p class="text-xs font-medium text-gray-700 mb-2">Preview:</p>
                        <div id="previewContainer" class="bg-gray-100 rounded-lg p-3 flex items-center justify-center min-h-[100px]">
                            <!-- Preview will be shown here -->
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <div class="flex items-start space-x-2 text-sm text-yellow-800">
                    <i class="fas fa-exclamation-triangle text-yellow-600 mt-0.5"></i>
                    <div>
                        <p class="font-semibold mb-1">Admin Approval Required</p>
                        <p class="text-xs">Your progress and proof will be reviewed by an admin. Points will be awarded only after approval.</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white border-t border-gray-200 px-0 py-6 mt-6">
                <div class="flex space-x-4">
                    <button type="button" onclick="closeProgressModal()" class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all duration-300 font-semibold">
                        <i class="fas fa-check mr-2"></i>Update Progress
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Challenge Details Modal -->
<div id="challengeDetailsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto animate-fade-in-up transform scale-95 opacity-0 transition-all duration-300" id="detailsModalContent">
        <div class="sticky top-0 bg-white border-b border-gray-200 px-8 py-6 rounded-t-2xl">
            <div class="flex items-center justify-between">
                <h3 class="text-2xl font-bold text-gray-900" id="challengeDetailsTitle">Challenge Details</h3>
                <button onclick="closeChallengeDetailsModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <div class="p-8">
            <div id="challengeDetailsContent">
                <!-- Challenge details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
// Challenges page functionality
let challengesData = [];
let leaderboardData = [];
let currentCategory = 'all';
let currentSort = 'newest';
let availableUsers = [];

document.addEventListener('DOMContentLoaded', function() {
    loadChallengesData();
    loadLeaderboardData();
    initializeCategoryFilters();
    loadAvailableUsers();
    
    // Test modal functionality
    console.log('Page ready. Testing modal function...');
    console.log('openCreateChallengeModal function exists:', typeof openCreateChallengeModal);
    
    // Handle category change for team member selection
    const categorySelect = document.getElementById('categorySelect');
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            const teamMembersSection = document.getElementById('teamMembersSection');
            if (this.value === 'team') {
                teamMembersSection.classList.remove('hidden');
            } else {
                teamMembersSection.classList.add('hidden');
            }
        });
    }
});

async function loadChallengesData() {
    try {
        console.log('Loading challenges...');
        const response = await fetch('../backend/api/getChallenges.php');
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        console.log('API Response:', result);
        
        if (result.success) {
            challengesData = result.data.challenges || [];
            console.log('Challenges loaded:', challengesData.length, challengesData);
            renderChallenges(challengesData);
            renderMyChallenges(result.data.my_challenges || []);
            renderFeaturedChallenge(challengesData);
        } else {
            console.error('Failed to load challenges:', result.error);
            if (result.error === 'Authentication required') {
                window.location.href = 'login.php';
                return;
            }
            showNotification('Failed to load challenges data', 'error');
        }
    } catch (error) {
        console.error('Error loading challenges:', error);
        showNotification('Network error loading challenges', 'error');
    }
}

async function loadLeaderboardData() {
    try {
        const response = await fetch('../backend/api/getLeaderboard.php');
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            leaderboardData = result.data.leaderboard || [];
            renderLeaderboard(leaderboardData);
        } else {
            console.error('Failed to load leaderboard:', result.error);
            showNotification('Failed to load leaderboard data', 'error');
        }
    } catch (error) {
        console.error('Error loading leaderboard:', error);
        showNotification('Network error loading leaderboard', 'error');
    }
}

async function loadAvailableUsers() {
    try {
        const response = await fetch('../backend/api/getChallenges.php?action=get_users');
        
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            availableUsers = result.data.users || [];
            renderTeamMembersList();
        } else {
            console.error('Failed to load users:', result.error);
        }
    } catch (error) {
        console.error('Error loading users:', error);
    }
}

function renderTeamMembersList() {
    const container = document.getElementById('teamMembersList');
    
    if (availableUsers.length === 0) {
        container.innerHTML = `
            <div class="text-center text-gray-500 py-4">
                <i class="fas fa-users-slash mr-2"></i>No other users available
            </div>
        `;
        return;
    }
    
    container.innerHTML = availableUsers.map(user => `
        <label class="flex items-center space-x-3 p-3 hover:bg-gray-100 rounded-lg cursor-pointer transition-colors">
            <input type="checkbox" name="team_members[]" value="${user.id}" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
            <div class="flex items-center space-x-3 flex-1">
                <div class="w-8 h-8 bg-primary-light rounded-full flex items-center justify-center">
                    <span class="text-primary font-semibold text-sm">${user.full_name.charAt(0).toUpperCase()}</span>
                </div>
                <div>
                    <div class="font-medium text-gray-900">${user.full_name}</div>
                    <div class="text-sm text-gray-500">@${user.username}</div>
                </div>
            </div>
        </label>
    `).join('');
}

function renderChallenges(challenges) {
    console.log('renderChallenges called with', challenges);
    try {
        const grid = document.getElementById('challengesGrid');
        console.log('Grid element:', grid);
        
        if (!grid) {
            console.error('challengesGrid element not found');
            return;
        }
        
        if (challenges.length === 0) {
            console.log('No challenges to display');
            grid.innerHTML = `
            <div class="col-span-full text-center py-12">
                <div class="text-6xl mb-4">🎯</div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">No challenges available</h3>
                <p class="text-gray-600 mb-6">Be the first to create an eco challenge!</p>
                <button onclick="openCreateChallengeModal()" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-primary-dark transition-all duration-300">
                    Create Challenge
                </button>
            </div>
        `;
        return;
    }
    
    grid.innerHTML = challenges.map((challenge, index) => `
        <div class="challenge-card eco-card p-6 animate-fade-in-up stagger-animation" style="--i: ${index + 1};" data-category="${challenge.category}">
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-primary-light rounded-full flex items-center justify-center">
                        <i class="fas ${getChallengeIcon(challenge.category)} text-primary text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 line-clamp-2">${challenge.title}</h3>
                        <p class="text-sm text-gray-600">${challenge.category}</p>
                    </div>
                </div>
                <span class="challenge-difficulty text-sm font-bold">${(challenge.difficulty || 'bronze').toUpperCase()}</span>
            </div>
            
            <p class="text-gray-600 text-sm mb-4 line-clamp-3">${challenge.description || ''}</p>
            
            <div class="space-y-3 mb-4">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">Progress</span>
                    <span class="font-medium">${challenge.progress || 0}%</span>
                </div>
                <div class="progress-wave bg-gray-200 rounded-full h-2 overflow-hidden">
                    <div class="bg-gradient-to-r from-primary to-secondary h-full transition-all duration-500" style="width: ${challenge.progress || 0}%"></div>
                </div>
                
                <div class="flex items-center justify-between text-sm text-gray-600">
                    <div class="flex items-center space-x-4">
                        <span><i class="fas fa-users mr-1"></i>${challenge.participants || 0}</span>
                        <span><i class="fas fa-calendar mr-1"></i>${challenge.days_left || 0} days</span>
                    </div>
                    <span class="font-semibold text-primary">${challenge.eco_points} pts</span>
                </div>
            </div>
            
            <div class="flex space-x-2">
                <button onclick="viewChallenge(${challenge.id})" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 py-2 px-4 rounded-lg transition-all duration-300 text-sm font-medium">
                    View Details
                </button>
                <button onclick="joinChallenge(${challenge.id})" class="flex-1 bg-primary hover:bg-primary-dark text-white py-2 px-4 rounded-lg transition-all duration-300 text-sm font-medium">
                    ${challenge.is_joined ? 'Joined' : 'Join'}
                </button>
            </div>
            
            ${challenge.participants > 0 ? `
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-gray-500">Recent participants</span>
                        <div class="flex -space-x-2">
                            ${(challenge.recent_participants || []).slice(0, 3).map(participant => `
                                <div class="participant-avatar w-6 h-6 bg-primary-light rounded-full border-2 border-white flex items-center justify-center text-xs text-primary font-semibold">
                                    ${participant.name.charAt(0).toUpperCase()}
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            ` : ''}
        </div>
    `).join('');
        console.log('Successfully rendered challenges to grid');
    } catch (error) {
        console.error('Error rendering challenges:', error);
        console.error('Stack trace:', error.stack);
        const grid = document.getElementById('challengesGrid');
        if (grid) {
            grid.innerHTML = '<div class="col-span-full text-center py-12 text-red-600">Error loading challenges. Please refresh the page.</div>';
        }
    }
}

function renderMyChallenges(challenges) {
    const grid = document.getElementById('myChallengesGrid');
    
    if (challenges.length === 0) {
        grid.innerHTML = `
            <div class="col-span-full text-center py-8">
                <div class="text-4xl mb-4">🌱</div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No active challenges</h3>
                <p class="text-gray-600">Join a challenge to start your eco journey!</p>
            </div>
        `;
        return;
    }
    
    grid.innerHTML = challenges.map((challenge, index) => {
        const isPending = challenge.approval_status === 'pending';
        const isApproved = challenge.approval_status === 'approved';
        const isRejected = challenge.approval_status === 'rejected';
        
        let statusBadge = '';
        let updateButtonHTML = '';
        
        if (isPending) {
            statusBadge = '<span class="text-xs px-2 py-1 bg-yellow-100 text-yellow-700 rounded-full ml-2"><i class="fas fa-clock mr-1"></i>Pending Approval</span>';
            updateButtonHTML = `
                <button disabled class="w-full bg-gray-300 text-gray-500 py-2 rounded-lg cursor-not-allowed text-sm font-medium" title="Waiting for admin approval">
                    <i class="fas fa-hourglass-half mr-2"></i>Awaiting Approval
                </button>
            `;
        } else if (isRejected) {
            statusBadge = '<span class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded-full ml-2"><i class="fas fa-times-circle mr-1"></i>Rejected</span>';
            updateButtonHTML = `
                <button onclick="updateProgress(${challenge.id})" class="w-full bg-secondary hover:bg-green-600 text-white py-2 rounded-lg transition-all duration-300 text-sm font-medium">
                    <i class="fas fa-redo mr-2"></i>Resubmit Progress
                </button>
            `;
        } else {
            statusBadge = isApproved ? '<span class="text-xs px-2 py-1 bg-green-100 text-green-700 rounded-full ml-2"><i class="fas fa-check-circle mr-1"></i>Approved</span>' : `<span class="text-xs px-2 py-1 bg-primary-light text-primary rounded-full">${challenge.status}</span>`;
            updateButtonHTML = `
                <button onclick="updateProgress(${challenge.id})" class="w-full bg-secondary hover:bg-green-600 text-white py-2 rounded-lg transition-all duration-300 text-sm font-medium">
                    Update Progress
                </button>
            `;
        }
        
        return `
        <div class="eco-card p-6 animate-slide-in-left stagger-animation" style="--i: ${index + 1};">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-900">${challenge.title}</h3>
                ${statusBadge}
            </div>
            
            <div class="space-y-3">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">Your Progress</span>
                    <span class="font-medium">${challenge.user_progress || 0}%</span>
                </div>
                <div class="bg-gray-200 rounded-full h-2">
                    <div class="bg-primary h-full rounded-full transition-all duration-500" style="width: ${challenge.user_progress || 0}%"></div>
                </div>
                
                <div class="flex items-center justify-between text-sm text-gray-600">
                    <span>${challenge.days_left || 0} days left</span>
                    <span class="font-semibold text-primary">${challenge.eco_points} pts</span>
                </div>
                
                ${updateButtonHTML}
            </div>
        </div>
    `;
    }).join('');
}

function renderLeaderboard(leaders) {
    const list = document.getElementById('leaderboardList');
    
    list.innerHTML = leaders.map((leader, index) => `
        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-all duration-300 animate-slide-in-right stagger-animation" style="--i: ${index + 1};">
            <div class="flex items-center space-x-4">
                <div class="w-8 h-8 flex items-center justify-center rounded-full ${index < 3 ? 'bg-gradient-to-r from-yellow-400 to-yellow-600 text-white' : 'bg-gray-300 text-gray-600'} font-bold text-sm">
                    ${index + 1}
                </div>
                <div class="w-10 h-10 bg-primary-light rounded-full flex items-center justify-center">
                    <span class="text-primary font-semibold">${leader.name.charAt(0).toUpperCase()}</span>
                </div>
                <div>
                    <div class="font-semibold text-gray-900">${leader.name}</div>
                    <div class="text-sm text-gray-600">${leader.challenges_completed || 0} challenges completed</div>
                </div>
            </div>
            <div class="text-right">
                <div class="font-bold text-primary">${leader.total_points || 0}</div>
                <div class="text-sm text-gray-600">points</div>
            </div>
        </div>
    `).join('');
}

function renderFeaturedChallenge(challenges) {
    const featuredContainer = document.getElementById('featuredChallenge');
    
    if (!challenges || challenges.length === 0) {
        featuredContainer.innerHTML = `
            <div class="bg-gradient-to-r from-gray-500 to-gray-600 rounded-2xl p-8 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white bg-opacity-10 rounded-full -mr-16 -mt-16"></div>
                <div class="absolute bottom-0 left-0 w-24 h-24 bg-white bg-opacity-10 rounded-full -ml-12 -mb-12"></div>
                
                <div class="relative z-10 text-center">
                    <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-plus text-white text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-2">No Challenges Available</h3>
                    <p class="text-lg mb-6 opacity-95">Be the first to create an eco challenge for the community!</p>
                    <button onclick="openCreateChallengeModal()" class="bg-white text-gray-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-all duration-300 transform hover:scale-105">
                        Create Challenge
                    </button>
                </div>
            </div>
        `;
        return;
    }
    
    // Select featured challenge (prioritize challenges user hasn't joined, then by participants, then by eco points)
    let featuredChallenge;
    
    // First, filter to only challenges the user hasn't joined
    const unjoinedChallenges = challenges.filter(c => !c.is_joined && !c.has_joined);
    
    if (unjoinedChallenges.length > 0) {
        // Among unjoined challenges, prioritize by participants, then by eco points
        const popularUnjoinedChallenges = unjoinedChallenges.filter(c => (c.participants || 0) > 0);
        
        if (popularUnjoinedChallenges.length > 0) {
            // Pick most popular unjoined challenge
            featuredChallenge = popularUnjoinedChallenges.reduce((prev, current) => 
                (current.participants || 0) > (prev.participants || 0) ? current : prev
            );
        } else {
            // If no popular unjoined challenges, pick highest eco points among unjoined
            featuredChallenge = unjoinedChallenges.reduce((prev, current) => 
                (current.eco_points || 0) > (prev.eco_points || 0) ? current : prev
            );
        }
    } else {
        // Fallback: if user has joined all challenges, show most popular overall
        const popularChallenges = challenges.filter(c => (c.participants || 0) > 0);
        if (popularChallenges.length > 0) {
            featuredChallenge = popularChallenges.reduce((prev, current) => 
                (current.participants || 0) > (prev.participants || 0) ? current : prev
            );
        } else {
            // Last resort: pick one with highest eco points
            featuredChallenge = challenges.reduce((prev, current) => 
                (current.eco_points || 0) > (prev.eco_points || 0) ? current : prev
            );
        }
    }
    
    if (!featuredChallenge) {
        featuredChallenge = challenges[0]; // Fallback to first challenge
    }
    
    // Check if user has joined all challenges
    const hasJoinedAll = challenges.length > 0 && challenges.every(c => c.is_joined || c.has_joined);
    
    // Calculate days left
    const endDate = new Date(featuredChallenge.end_date);
    const today = new Date();
    const daysLeft = Math.max(0, Math.ceil((endDate - today) / (1000 * 60 * 60 * 24)));
    
    // Determine if this is an unjoined challenge
    const isUnjoined = !featuredChallenge.is_joined && !featuredChallenge.has_joined;
    
    // Get difficulty badge color
    const difficultyColors = {
        'bronze': 'bg-yellow-600 text-yellow-100',
        'silver': 'bg-gray-400 text-gray-900',
        'gold': 'bg-yellow-400 text-yellow-900',
        'easy': 'bg-green-500 text-green-100',
        'medium': 'bg-yellow-500 text-yellow-100',
        'hard': 'bg-red-500 text-red-100'
    };
    
    const difficultyClass = difficultyColors[featuredChallenge.difficulty?.toLowerCase()] || 'bg-yellow-400 text-yellow-900';
    
    // Get gradient colors based on category
    const gradientColors = {
        'individual': 'from-blue-500 to-blue-600',
        'team': 'from-green-500 to-green-600',
        'community': 'from-purple-500 to-purple-600',
        'weekly': 'from-orange-500 to-orange-600',
        'monthly': 'from-red-500 to-red-600'
    };
    
    const gradientClass = gradientColors[featuredChallenge.category] || 'from-primary to-secondary';
    
    featuredContainer.innerHTML = `
        <div class="bg-gradient-to-r ${gradientClass} rounded-2xl p-8 text-white relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white bg-opacity-10 rounded-full -mr-16 -mt-16"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-white bg-opacity-10 rounded-full -ml-12 -mb-12"></div>
            
            <div class="relative z-10">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-6">
                    <div class="flex items-center space-x-4 mb-4 lg:mb-0">
                        <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                            <i class="fas fa-trophy text-yellow-300 text-2xl trophy-bounce"></i>
                        </div>
                        <div>
                            <span class="${difficultyClass} px-3 py-1 rounded-full text-sm font-semibold">
                                ${isUnjoined ? '⭐ Recommended for You' : (hasJoinedAll ? '✅ Your Challenge' : 'Featured Challenge')}
                            </span>
                            <h3 class="text-2xl font-bold mt-2">${featuredChallenge.title}</h3>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-3xl font-bold">${featuredChallenge.participants || 0}</div>
                        <div class="text-sm opacity-90">Participants</div>
                    </div>
                </div>
                
                <p class="text-lg mb-6 opacity-95">
                    ${isUnjoined ? `🚀 ${featuredChallenge.description}` : featuredChallenge.description}
                    ${isUnjoined ? ' Join now and start making a difference!' : ''}
                </p>
                
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                    <div class="grid grid-cols-3 gap-6 mb-6 lg:mb-0">
                        <div class="text-center lg:text-left">
                            <div class="text-2xl font-bold">${daysLeft}</div>
                            <div class="text-sm opacity-80">Days Left</div>
                        </div>
                        <div class="text-center lg:text-left">
                            <div class="text-2xl font-bold">${featuredChallenge.eco_points || 0}</div>
                            <div class="text-sm opacity-80">Eco Points</div>
                        </div>
                        <div class="text-center lg:text-left">
                            <div class="text-2xl font-bold">${featuredChallenge.difficulty ? featuredChallenge.difficulty.charAt(0).toUpperCase() + featuredChallenge.difficulty.slice(1) : 'Medium'}</div>
                            <div class="text-sm opacity-80">Difficulty</div>
                        </div>
                    </div>
                    <div class="flex space-x-3">
                        <button onclick="viewChallenge(${featuredChallenge.id})" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-6 py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 border border-white border-opacity-30">
                            View Details
                        </button>
                        <button onclick="joinChallenge(${featuredChallenge.id})" class="${isUnjoined ? 'bg-yellow-400 hover:bg-yellow-300 text-gray-900 animate-pulse' : 'bg-white hover:bg-gray-100 text-gray-800'} px-8 py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 ${isUnjoined ? 'shadow-lg shadow-yellow-400/50' : ''}">
                            ${featuredChallenge.is_joined || featuredChallenge.has_joined ? 'Already Joined ✓' : (isUnjoined ? '🌟 Join Now!' : 'Join Challenge')}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function getChallengeIcon(category) {
    const icons = {
        'individual': 'fa-user',
        'team': 'fa-users',
        'community': 'fa-globe',
        'weekly': 'fa-calendar-week',
        'monthly': 'fa-calendar-alt'
    };
    return icons[category] || 'fa-leaf';
}

function initializeCategoryFilters() {
    const filterBtns = document.querySelectorAll('.category-filter');
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            currentCategory = this.dataset.category;
            filterChallenges();
        });
    });
}

function filterChallenges() {
    const filteredChallenges = currentCategory === 'all' 
        ? challengesData 
        : challengesData.filter(challenge => challenge.category === currentCategory);
    
    renderChallenges(filteredChallenges);
    renderFeaturedChallenge(filteredChallenges); // Update featured challenge based on filter
}

function sortChallenges(sortType) {
    const sortBtns = document.querySelectorAll('.sort-btn');
    sortBtns.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    currentSort = sortType;
    
    let sortedChallenges = [...challengesData];
    
    switch(sortType) {
        case 'popular':
            sortedChallenges.sort((a, b) => (b.participants || 0) - (a.participants || 0));
            break;
        case 'ending':
            sortedChallenges.sort((a, b) => (a.days_left || 0) - (b.days_left || 0));
            break;
        default: // newest
            sortedChallenges.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
    }
    
    renderChallenges(sortedChallenges);
    renderFeaturedChallenge(sortedChallenges); // Update featured challenge based on sort
}

function toggleLeaderboard() {
    const leaderboard = document.getElementById('leaderboardSection');
    const challengesGrid = document.getElementById('challengesGrid').parentElement;
    
    if (leaderboard.classList.contains('hidden')) {
        leaderboard.classList.remove('hidden');
        challengesGrid.style.display = 'none';
    } else {
        leaderboard.classList.add('hidden');
        challengesGrid.style.display = 'block';
    }
}

function openCreateChallengeModal() {
    try {
        console.log('Opening create challenge modal...');
        const modal = document.getElementById('createChallengeModal');
        const content = document.getElementById('challengeModalContent');
        
        if (!modal) {
            console.error('Modal element not found!');
            alert('Error: Modal not found. Please refresh the page.');
            return;
        }
        
        if (!content) {
            console.error('Modal content element not found!');
            alert('Error: Modal content not found. Please refresh the page.');
            return;
        }
        
        console.log('Modal found, showing...');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
            console.log('Modal should be visible now');
        }, 10);
    } catch (error) {
        console.error('Error opening modal:', error);
        alert('Error opening modal: ' + error.message);
    }
}

function closeChallengeModal() {
    const modal = document.getElementById('createChallengeModal');
    const content = document.getElementById('challengeModalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

async function joinChallenge(challengeId) {
    // Check if already joined
    const challenge = challengesData.find(c => c.id === challengeId);
    if (challenge && (challenge.is_joined || challenge.has_joined)) {
        showFriendlyNotification(
            'Already Joined! 🎉',
            'You\'re already part of this challenge. Keep up the great work!',
            'info'
        );
        return;
    }
    
    // Find and disable all join buttons for this challenge
    const joinButtons = document.querySelectorAll(`button[onclick*="joinChallenge(${challengeId})"]`);
    const originalButtonContents = [];
    
    joinButtons.forEach((btn, index) => {
        originalButtonContents[index] = btn.innerHTML;
        btn.disabled = true;
        btn.classList.add('opacity-75', 'cursor-not-allowed');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Joining...';
    });
    
    try {
        const response = await fetch('../backend/api/getChallenges.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'join',
                challenge_id: challengeId
            })
        });
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            showFriendlyNotification(
                'Welcome Aboard! 🚀',
                `You've successfully joined "${challenge?.title || 'this challenge'}". Check your email for details and tips!`,
                'success'
            );
            loadChallengesData(); // Refresh data
        } else {
            // Restore button states
            joinButtons.forEach((btn, index) => {
                btn.disabled = false;
                btn.classList.remove('opacity-75', 'cursor-not-allowed');
                btn.innerHTML = originalButtonContents[index];
            });
            
            // Handle specific error cases with friendly messages
            let errorTitle = 'Oops! 😕';
            let errorMessage = result.error || 'Unable to join the challenge right now.';
            
            if (result.error && result.error.toLowerCase().includes('already joined')) {
                errorTitle = 'Already Joined! 🎉';
                errorMessage = 'You\'re already part of this challenge. Keep up the great work!';
                showFriendlyNotification(errorTitle, errorMessage, 'info');
            } else if (result.error && result.error.toLowerCase().includes('ended')) {
                errorTitle = 'Challenge Ended ⏰';
                errorMessage = 'This challenge has already ended. Check out our active challenges!';
                showFriendlyNotification(errorTitle, errorMessage, 'warning');
            } else if (result.error && result.error.toLowerCase().includes('full')) {
                errorTitle = 'Challenge Full 👥';
                errorMessage = 'This challenge has reached maximum participants. Try another one!';
                showFriendlyNotification(errorTitle, errorMessage, 'warning');
            } else {
                showFriendlyNotification(errorTitle, errorMessage, 'error');
            }
        }
    } catch (error) {
        console.error('Error joining challenge:', error);
        
        // Restore button states
        joinButtons.forEach((btn, index) => {
            btn.disabled = false;
            btn.classList.remove('opacity-75', 'cursor-not-allowed');
            btn.innerHTML = originalButtonContents[index];
        });
        
        showFriendlyNotification(
            'Connection Issue 🌐',
            'We couldn\'t connect to the server. Please check your internet and try again.',
            'error'
        );
    }
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-20 right-4 px-6 py-3 rounded-lg text-white z-[9999] animate-slide-in-right ${type === 'success' ? 'bg-primary' : 'bg-red-500'}`;
    notification.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check' : 'fa-exclamation-triangle'} mr-2"></i>${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('animate-slide-out-right');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function showFriendlyNotification(title, message, type = 'info') {
    // Remove any existing notifications
    const existingNotifications = document.querySelectorAll('.friendly-notification');
    existingNotifications.forEach(n => n.remove());
    
    // Create notification container
    const notification = document.createElement('div');
    notification.className = 'friendly-notification fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black bg-opacity-50 animate-fade-in';
    
    // Determine colors and icons based on type
    let bgColor, iconColor, icon, buttonColor;
    switch(type) {
        case 'success':
            bgColor = 'bg-white';
            iconColor = 'text-green-500';
            icon = 'fa-check-circle';
            buttonColor = 'bg-green-500 hover:bg-green-600';
            break;
        case 'error':
            bgColor = 'bg-white';
            iconColor = 'text-red-500';
            icon = 'fa-times-circle';
            buttonColor = 'bg-red-500 hover:bg-red-600';
            break;
        case 'warning':
            bgColor = 'bg-white';
            iconColor = 'text-yellow-500';
            icon = 'fa-exclamation-circle';
            buttonColor = 'bg-yellow-500 hover:bg-yellow-600';
            break;
        case 'info':
        default:
            bgColor = 'bg-white';
            iconColor = 'text-blue-500';
            icon = 'fa-info-circle';
            buttonColor = 'bg-blue-500 hover:bg-blue-600';
            break;
    }
    
    notification.innerHTML = `
        <div class="${bgColor} rounded-2xl shadow-2xl max-w-md w-full p-8 animate-scale-up transform">
            <div class="text-center">
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-opacity-20 ${iconColor.replace('text-', 'bg-')} mb-4">
                    <i class="fas ${icon} ${iconColor} text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-3">${title}</h3>
                <p class="text-gray-600 mb-6 leading-relaxed">${message}</p>
                <button onclick="closeFriendlyNotification()" 
                        class="${buttonColor} text-white px-8 py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 shadow-lg">
                    Got it!
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-close after 5 seconds
    setTimeout(() => {
        closeFriendlyNotification();
    }, 5000);
}

function closeFriendlyNotification() {
    const notification = document.querySelector('.friendly-notification');
    if (notification) {
        notification.classList.add('animate-fade-out');
        setTimeout(() => notification.remove(), 300);
    }
}

// Add CSS for filter and sort buttons
const style = document.createElement('style');
style.textContent = `
    .category-filter, .sort-btn {
        @apply px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all duration-200 transform hover:scale-105;
    }
    .category-filter.active, .sort-btn.active {
        @apply bg-primary text-white;
    }
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .line-clamp-3 {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    @keyframes fade-in {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }
    @keyframes fade-out {
        from {
            opacity: 1;
        }
        to {
            opacity: 0;
        }
    }
    @keyframes scale-up {
        from {
            transform: scale(0.9);
            opacity: 0;
        }
        to {
            transform: scale(1);
            opacity: 1;
        }
    }
    .animate-fade-in {
        animation: fade-in 0.3s ease-out;
    }
    .animate-fade-out {
        animation: fade-out 0.3s ease-out;
    }
    .animate-scale-up {
        animation: scale-up 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
`;
document.head.appendChild(style);

// Handle create challenge form submission
document.getElementById('createChallengeForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const category = formData.get('category');
    
    // Collect team members if it's a team challenge
    let teamMembers = [];
    if (category === 'team') {
        const checkboxes = document.querySelectorAll('input[name="team_members[]"]:checked');
        teamMembers = Array.from(checkboxes).map(cb => parseInt(cb.value));
        
        if (teamMembers.length === 0) {
            showFriendlyNotification(
                'Team Members Required 👥',
                'Please select at least one team member for this team challenge.',
                'warning'
            );
            return;
        }
    }
    
    const challengeData = {
        action: 'create',
        title: formData.get('title'),
        description: formData.get('description'),
        duration: formData.get('duration'),
        eco_points: formData.get('eco_points'),
        difficulty: formData.get('difficulty'),
        category: category,
        team_members: teamMembers
    };
    
    try {
        const response = await fetch('../backend/api/getChallenges.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(challengeData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            closeChallengeModal();
            loadChallengesData();
            
            let successMessage = 'Your challenge has been created successfully. ';
            if (category === 'individual') {
                successMessage += 'This is your personal challenge!';
            } else if (category === 'community') {
                successMessage += 'Everyone can now join!';
            } else if (category === 'team') {
                successMessage += `${teamMembers.length} team member(s) have been invited!`;
            }
            
            showFriendlyNotification(
                'Challenge Created! 🎯',
                successMessage,
                'success'
            );
            e.target.reset();
            
            // Reset team members section
            document.getElementById('teamMembersSection').classList.add('hidden');
            const checkboxes = document.querySelectorAll('input[name="team_members[]"]');
            checkboxes.forEach(cb => cb.checked = false);
        } else {
            showFriendlyNotification(
                'Could Not Create Challenge 😕',
                result.error || 'We couldn\'t create your challenge right now. Please try again.',
                'error'
            );
        }
    } catch (error) {
        console.error('Error creating challenge:', error);
        showFriendlyNotification(
            'Connection Issue 🌐',
            'We couldn\'t connect to the server. Please check your internet and try again.',
            'error'
        );
    }
});

// Progress Update Functions
function updateProgress(challengeId) {
    // Find the challenge data to get current progress
    let currentProgress = 0;
    const myChallenges = challengesData.filter(c => c.is_joined);
    const challenge = myChallenges.find(c => c.id === challengeId);
    
    if (challenge) {
        currentProgress = challenge.progress || 0;
    }
    
    // Set up the modal
    document.getElementById('progressChallengeId').value = challengeId;
    document.getElementById('progressSlider').value = currentProgress;
    document.getElementById('progressValue').textContent = currentProgress + '%';
    
    // Clear notes
    document.querySelector('#progressUpdateForm textarea[name="notes"]').value = '';
    
    openProgressModal();
}

function openProgressModal() {
    const modal = document.getElementById('progressUpdateModal');
    const content = document.getElementById('progressModalContent');
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeProgressModal() {
    const modal = document.getElementById('progressUpdateModal');
    const content = document.getElementById('progressModalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Progress slider functionality
document.getElementById('progressSlider').addEventListener('input', function() {
    const value = this.value;
    document.getElementById('progressValue').textContent = value + '%';
    
    // Change color based on progress
    const progressValue = document.getElementById('progressValue');
    if (value >= 100) {
        progressValue.className = 'text-lg font-bold text-yellow-600';
    } else if (value >= 75) {
        progressValue.className = 'text-lg font-bold text-green-600';
    } else if (value >= 50) {
        progressValue.className = 'text-lg font-bold text-blue-600';
    } else {
        progressValue.className = 'text-lg font-bold text-primary';
    }
});

// Proof type change handler
document.getElementById('proofType').addEventListener('change', function() {
    const fileUploadSection = document.getElementById('fileUploadSection');
    const proofFile = document.getElementById('proofFile');
    
    if (this.value) {
        fileUploadSection.classList.remove('hidden');
        
        // Update accepted file types
        if (this.value === 'image') {
            proofFile.accept = 'image/*';
            document.getElementById('fileHelp').textContent = 'Max size: 10MB. Supported: JPG, PNG, GIF';
        } else {
            proofFile.accept = 'video/*';
            document.getElementById('fileHelp').textContent = 'Max size: 50MB. Supported: MP4, MOV, AVI';
        }
    } else {
        fileUploadSection.classList.add('hidden');
        document.getElementById('filePreview').classList.add('hidden');
    }
});

// File upload preview handler
document.getElementById('proofFile').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const previewSection = document.getElementById('filePreview');
    const previewContainer = document.getElementById('previewContainer');
    const proofType = document.getElementById('proofType').value;
    
    if (!file) {
        previewSection.classList.add('hidden');
        return;
    }
    
    // Check file size
    const maxSize = proofType === 'image' ? 10 * 1024 * 1024 : 50 * 1024 * 1024;
    if (file.size > maxSize) {
        alert(`File size too large. Maximum ${proofType === 'image' ? '10MB' : '50MB'} allowed.`);
        this.value = '';
        previewSection.classList.add('hidden');
        return;
    }
    
    // Show preview
    previewSection.classList.remove('hidden');
    
    if (proofType === 'image') {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewContainer.innerHTML = `<img src="${e.target.result}" class="max-h-48 rounded-lg" alt="Preview">`;
        };
        reader.readAsDataURL(file);
    } else {
        previewContainer.innerHTML = `
            <div class="text-center">
                <i class="fas fa-video text-primary text-4xl mb-2"></i>
                <p class="text-sm text-gray-700 font-medium">${file.name}</p>
                <p class="text-xs text-gray-500">${(file.size / (1024 * 1024)).toFixed(2)} MB</p>
            </div>
        `;
    }
});

// Handle progress update form submission
document.getElementById('progressUpdateForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const proofType = formData.get('proof_type');
    const proofFile = formData.get('proof_file');
    
    // Validate proof upload
    if (!proofType || !proofFile || proofFile.size === 0) {
        showFriendlyNotification(
            'Proof Required! 📸',
            'Please upload a photo or video as proof of your challenge completion.',
            'warning'
        );
        return;
    }
    
    // Add action field
    formData.append('action', 'update_progress');
    
    try {
        const response = await fetch('../backend/api/getChallenges.php', {
            method: 'POST',
            body: formData  // Send as FormData for file upload
        });
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            closeProgressModal();
            loadChallengesData(); // Refresh data
            
            showFriendlyNotification(
                'Progress Submitted! ⏳',
                'Your progress and proof have been submitted for admin review. You\'ll be notified once approved!',
                'success'
            );
        } else {
            // Handle specific error for pending approval
            if (result.error && result.error.includes('pending')) {
                showFriendlyNotification(
                    'Update Already Pending ⏳',
                    'You have a progress update waiting for admin approval. Please wait for the admin to review before submitting another update.',
                    'warning'
                );
            } else {
                showFriendlyNotification(
                    'Could Not Update Progress 😕',
                    result.error || 'We couldn\'t update your progress right now. Please try again.',
                    'error'
                );
            }
        }
    } catch (error) {
        console.error('Error updating progress:', error);
        showFriendlyNotification(
            'Connection Issue 🌐',
            'We couldn\'t connect to the server. Please check your internet and try again.',
            'error'
        );
    }
});

// View challenge details function
async function viewChallenge(challengeId) {
    try {
        const challenge = challengesData.find(c => c.id == challengeId);
        if (!challenge) {
            showNotification('Challenge not found', 'error');
            return;
        }

        // Set modal title
        document.getElementById('challengeDetailsTitle').textContent = challenge.title || challenge.name;

        // Build challenge details content
        const content = document.getElementById('challengeDetailsContent');
        const joinedDate = challenge.joined_date ? new Date(challenge.joined_date).toLocaleDateString() : null;
        const endDate = new Date(challenge.end_date).toLocaleDateString();
        const startDate = new Date(challenge.start_date).toLocaleDateString();
        const isActive = new Date() <= new Date(challenge.end_date);
        const hasJoined = challenge.has_joined;
        const progress = challenge.user_progress || 0;

        content.innerHTML = `
            <div class="grid md:grid-cols-2 gap-8">
                <!-- Challenge Info -->
                <div class="space-y-6">
                    <div class="bg-gradient-to-r from-primary to-primary-dark rounded-xl p-6 text-white">
                        <h4 class="text-xl font-bold mb-2">${challenge.title || challenge.name}</h4>
                        <p class="opacity-90">${challenge.description}</p>
                    </div>

                    <div class="bg-gray-50 rounded-xl p-6 space-y-4">
                        <h5 class="font-semibold text-gray-900 mb-4">Challenge Information</h5>
                        
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-primary/20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-calendar-alt text-primary"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Duration</p>
                                <p class="font-medium">${startDate} - ${endDate}</p>
                            </div>
                        </div>

                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-secondary/20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-users text-secondary"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Participants</p>
                                <p class="font-medium">${challenge.participant_count || challenge.participants || 0} joined</p>
                            </div>
                        </div>

                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-accent/20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-star text-accent"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Reward</p>
                                <p class="font-medium">${challenge.eco_points_reward || challenge.eco_points || 0} Eco Points</p>
                            </div>
                        </div>

                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 ${isActive ? 'bg-green-100' : 'bg-red-100'} rounded-lg flex items-center justify-center">
                                <i class="fas ${isActive ? 'fa-play' : 'fa-stop'} ${isActive ? 'text-green-600' : 'text-red-600'}"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Status</p>
                                <p class="font-medium ${isActive ? 'text-green-600' : 'text-red-600'}">${isActive ? 'Active' : 'Ended'}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress & Actions -->
                <div class="space-y-6">
                    ${hasJoined ? `
                        <div class="bg-white border-2 border-gray-100 rounded-xl p-6">
                            <h5 class="font-semibold text-gray-900 mb-4">Your Progress</h5>
                            
                            <div class="relative mb-4">
                                <div class="w-full bg-gray-200 rounded-full h-4">
                                    <div class="bg-gradient-to-r from-primary to-secondary h-4 rounded-full transition-all duration-500" 
                                         style="width: ${progress}%"></div>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mt-2">
                                    <span>0%</span>
                                    <span class="font-semibold text-primary">${progress}%</span>
                                    <span>100%</span>
                                </div>
                            </div>

                            ${joinedDate ? `
                                <div class="flex items-center space-x-3 mb-4">
                                    <div class="w-8 h-8 bg-primary/20 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-calendar-check text-primary"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Joined Date</p>
                                        <p class="font-medium">${joinedDate}</p>
                                    </div>
                                </div>
                            ` : ''}

                            ${progress === 100 ? `
                                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                    <div class="flex items-center space-x-2">
                                        <i class="fas fa-trophy text-green-600"></i>
                                        <span class="font-semibold text-green-800">Challenge Completed!</span>
                                    </div>
                                    <p class="text-green-700 text-sm mt-1">Congratulations! You've earned ${challenge.eco_points_reward || challenge.eco_points || 0} eco points.</p>
                                </div>
                            ` : `
                                <div class="space-y-3">
                                    ${isActive ? `
                                        <button onclick="updateProgress(${challenge.id}); closeChallengeDetailsModal();" 
                                                class="w-full px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all duration-300 font-semibold">
                                            <i class="fas fa-chart-line mr-2"></i>Update Progress
                                        </button>
                                    ` : `
                                        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                            <div class="flex items-center space-x-2">
                                                <i class="fas fa-clock text-red-600"></i>
                                                <span class="font-semibold text-red-800">Challenge Ended</span>
                                            </div>
                                            <p class="text-red-700 text-sm mt-1">This challenge has ended. Progress can no longer be updated.</p>
                                        </div>
                                    `}
                                </div>
                            `}
                        </div>
                    ` : `
                        <div class="bg-white border-2 border-gray-100 rounded-xl p-6">
                            <h5 class="font-semibold text-gray-900 mb-4">Join Challenge</h5>
                            
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                                <div class="flex items-center space-x-2">
                                    <i class="fas fa-info-circle text-blue-600"></i>
                                    <span class="font-semibold text-blue-800">Ready to take the challenge?</span>
                                </div>
                                <p class="text-blue-700 text-sm mt-1">Join now and start tracking your progress toward a more sustainable lifestyle!</p>
                            </div>

                            ${isActive ? `
                                <button onclick="joinChallenge(${challenge.id}); closeChallengeDetailsModal();" 
                                        class="w-full px-6 py-3 bg-gradient-to-r from-primary to-secondary text-white rounded-lg hover:shadow-lg transform hover:scale-105 transition-all duration-300 font-semibold">
                                    <i class="fas fa-plus mr-2"></i>Join Challenge
                                </button>
                            ` : `
                                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                    <div class="flex items-center space-x-2">
                                        <i class="fas fa-clock text-red-600"></i>
                                        <span class="font-semibold text-red-800">Challenge Ended</span>
                                    </div>
                                    <p class="text-red-700 text-sm mt-1">This challenge has ended and is no longer accepting new participants.</p>
                                </div>
                            `}
                        </div>
                    `}

                    <!-- Challenge Tips -->
                    <div class="bg-gradient-to-br from-accent/10 to-secondary/10 rounded-xl p-6">
                        <h5 class="font-semibold text-gray-900 mb-4">💡 Challenge Tips</h5>
                        <div class="space-y-3 text-sm text-gray-700">
                            <div class="flex items-start space-x-2">
                                <i class="fas fa-check-circle text-primary mt-0.5"></i>
                                <span>Track your daily progress to stay motivated</span>
                            </div>
                            <div class="flex items-start space-x-2">
                                <i class="fas fa-check-circle text-primary mt-0.5"></i>
                                <span>Share your achievements with the community</span>
                            </div>
                            <div class="flex items-start space-x-2">
                                <i class="fas fa-check-circle text-primary mt-0.5"></i>
                                <span>Set reminders to maintain consistency</span>
                            </div>
                            <div class="flex items-start space-x-2">
                                <i class="fas fa-check-circle text-primary mt-0.5"></i>
                                <span>Celebrate small wins along the way</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Show modal
        const modal = document.getElementById('challengeDetailsModal');
        const modalContent = document.getElementById('detailsModalContent');
        
        modal.classList.remove('hidden');
        
        setTimeout(() => {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }, 10);

    } catch (error) {
        console.error('Error loading challenge details:', error);
        showFriendlyNotification(
            'Could Not Load Details 😕',
            'We couldn\'t load the challenge details right now. Please try again.',
            'error'
        );
    }
}

// Close challenge details modal
function closeChallengeDetailsModal() {
    const modal = document.getElementById('challengeDetailsModal');
    const content = document.getElementById('detailsModalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Add CSS for the progress slider
const progressSliderStyle = document.createElement('style');
progressSliderStyle.textContent = `
    .slider::-webkit-slider-thumb {
        appearance: none;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--primary);
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        transition: all 0.3s ease;
    }
    
    .slider::-webkit-slider-thumb:hover {
        background: var(--primary-dark);
        transform: scale(1.1);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
    }
    
    .slider::-webkit-slider-track {
        background: linear-gradient(90deg, var(--primary) 0%, var(--primary) var(--progress, 0%), #e5e7eb var(--progress, 0%), #e5e7eb 100%);
        border-radius: 5px;
        height: 12px;
    }
    
    .slider::-moz-range-thumb {
        appearance: none;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--primary);
        cursor: pointer;
        border: none;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
    }
    
    .slider::-moz-range-track {
        background: #e5e7eb;
        border-radius: 5px;
        height: 12px;
    }
`;
document.head.appendChild(progressSliderStyle);

// Close modals when clicking outside
document.getElementById('challengeDetailsModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeChallengeDetailsModal();
    }
});

document.getElementById('progressUpdateModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeProgressModal();
    }
});

document.getElementById('createChallengeModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeChallengeModal();
    }
});

// Global error handler for debugging
window.addEventListener('error', function(e) {
    console.error('JavaScript Error:', e.error);
    console.error('Message:', e.message);
    console.error('Source:', e.filename, 'Line:', e.lineno);
});
</script>

<?php include 'includes/footer.php'; ?>