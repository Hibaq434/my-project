<?php
require_once '../backend/utils/session.php';

// Check if user is logged in, redirect if not
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$pageTitle = "My Profile";
$additionalHead = '
    <style>
        .profile-hero {
            background: linear-gradient(135deg, #10B981 0%, #3B82F6 50%, #8B5CF6 100%) !important;
            position: relative;
            overflow: hidden;
            color: white;
        }
        .profile-hero::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width=\"60\" height=\"60\" viewBox=\"0 0 60 60\" xmlns=\"http://www.w3.org/2000/svg\"%3E%3Cg fill=\"none\" fill-rule=\"evenodd\"%3E%3Cg fill=\"%23ffffff\" fill-opacity=\"0.1\"%3E%3Ccircle cx=\"30\" cy=\"30\" r=\"4\"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
            animation: float 20s ease-in-out infinite;
        }
        .profile-hero * {
            position: relative;
            z-index: 2;
        }
        .profile-hero h1, .profile-hero p, .profile-hero span {
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        .achievement-badge {
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            position: relative;
        }
        .achievement-badge:hover {
            transform: scale(1.1) rotateY(10deg);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }
        .achievement-badge::after {
            content: "✨";
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 0.8rem;
            opacity: 0;
            transform: scale(0) rotate(180deg);
            transition: all 0.3s ease;
        }
        .achievement-badge:hover::after {
            opacity: 1;
            transform: scale(1) rotate(0deg);
        }
        .streak-calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 2px;
        }
        .streak-day {
            aspect-ratio: 1;
            border-radius: 2px;
            transition: all 0.3s ease;
            position: relative;
        }
        .streak-day.completed {
            background: var(--primary);
            animation: streakPop 0.3s ease;
        }
        .streak-day.today {
            border: 2px solid var(--secondary);
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
        }
        @keyframes streakPop {
            0% { transform: scale(0.8); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        .impact-meter {
            background: linear-gradient(90deg, #ef4444 0%, #f59e0b 50%, #10b981 100%);
            height: 20px;
            border-radius: 10px;
            position: relative;
            overflow: hidden;
        }
        .impact-indicator {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            transition: left 0.8s ease;
        }
        .journey-timeline {
            position: relative;
        }
        .journey-timeline::before {
            content: "";
            position: absolute;
            left: 30px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
        }
        .journey-milestone {
            position: relative;
            margin-left: 60px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        .journey-milestone::before {
            content: "";
            position: absolute;
            left: -45px;
            top: 25px;
            width: 20px;
            height: 20px;
            background: var(--primary);
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 0 0 4px var(--primary-light);
        }
        .journey-milestone:hover {
            transform: translateX(10px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
        }
        .stats-card {
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: all 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.15);
        }
        .floating-widget {
            animation: floatWidget 4s ease-in-out infinite;
        }
        @keyframes floatWidget {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        #profileAvatarContainer {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        #profileAvatarContainer:hover {
            transform: scale(1.05);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        #profileAvatarImage {
            transition: opacity 0.3s ease;
        }
    </style>
';
include 'includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Profile Hero Section -->
    <div class="profile-hero py-16 animate-fade-in-up" style="background: linear-gradient(135deg, #10B981 0%, #3B82F6 50%, #8B5CF6 100%);">
        <div class="container mx-auto px-4">
            <div class="flex flex-col lg:flex-row items-center justify-between">
                <div class="flex items-center space-x-8 mb-8 lg:mb-0">
                    <div class="relative">
                        <div class="w-32 h-32 rounded-full overflow-hidden border-4 border-white shadow-2xl relative" id="profileAvatarContainer">
                            <!-- Background for initials -->
                            <div class="absolute inset-0 bg-white bg-opacity-20 backdrop-blur-sm flex items-center justify-center">
                                <span id="profileInitial" class="text-6xl font-bold text-white">U</span>
                            </div>
                            <!-- Profile image (shows on top when available) -->
                            <img id="profileAvatarImage" src="" alt="Profile Picture" class="absolute inset-0 w-full h-full object-cover hidden">
                        </div>
                        <div class="absolute -bottom-2 -right-2 w-10 h-10 bg-yellow-400 rounded-full flex items-center justify-center text-xl shadow-lg">
                            🌟
                        </div>
                    </div>
                    <div>
                        <h1 class="text-4xl font-bold mb-2 text-white" id="profileName">Loading...</h1>
                        <p class="text-xl mb-4 text-white opacity-90" id="profileTitle">Eco Warrior</p>
                        <div class="flex items-center space-x-4">
                            <span class="bg-white bg-opacity-20 px-4 py-2 rounded-full text-sm font-medium text-white">
                                <i class="fas fa-calendar mr-2"></i>Member since <span id="memberSince">2024</span>
                            </span>
                            <span class="bg-white bg-opacity-20 px-4 py-2 rounded-full text-sm font-medium text-white">
                                <i class="fas fa-fire mr-2"></i><span id="currentStreak">0</span> day streak
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="text-center lg:text-right">
                    <div class="text-5xl font-bold mb-2 text-white" id="totalEcoPoints">0</div>
                    <p class="text-lg mb-4 text-white opacity-90">Total Eco Points</p>
                    <div class="flex space-x-4">
                        <button onclick="window.location.href='edit-profile.php'" class="bg-white text-green-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-all duration-300 transform hover:scale-105">
                            <i class="fas fa-edit mr-2"></i>Edit Profile
                        </button>
                        <button onclick="shareProfile()" class="bg-white bg-opacity-20 backdrop-blur-sm text-white px-6 py-3 rounded-lg font-semibold hover:bg-opacity-30 transition-all duration-300 transform hover:scale-105 border border-white border-opacity-30">
                            <i class="fas fa-share mr-2"></i>Share
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mx-auto px-4 py-8">
        <!-- Stats Overview -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 -mt-16 relative z-10">
            <div class="stats-card p-6 rounded-xl text-center animate-slide-in-left stagger-animation" style="--i: 1;">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4 floating-widget">
                    <i class="fas fa-seedling text-blue-600 text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-blue-600" id="totalHabits">0</h3>
                <p class="text-gray-600 text-sm">Active Habits</p>
            </div>
            
            <div class="stats-card p-6 rounded-xl text-center animate-slide-in-left stagger-animation" style="--i: 2;">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4 floating-widget">
                    <i class="fas fa-trophy text-green-600 text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-green-600" id="challengesCompleted">0</h3>
                <p class="text-gray-600 text-sm">Challenges Won</p>
            </div>
            
            <div class="stats-card p-6 rounded-xl text-center animate-slide-in-left stagger-animation" style="--i: 3;">
                <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4 floating-widget">
                    <i class="fas fa-globe text-purple-600 text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-purple-600" id="carbonSaved">0 kg</h3>
                <p class="text-gray-600 text-sm">CO₂ Saved</p>
            </div>
            
            <div class="stats-card p-6 rounded-xl text-center animate-slide-in-left stagger-animation" style="--i: 4;">
                <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4 floating-widget">
                    <i class="fas fa-users text-yellow-600 text-2xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-yellow-600" id="communityRank">#0</h3>
                <p class="text-gray-600 text-sm">Community Rank</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Achievements Section -->
                <div class="eco-card p-8 animate-fade-in-up">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold text-gray-900">Achievements</h2>
                        <span class="text-sm text-gray-600" id="achievementProgress">0/20 Unlocked</span>
                    </div>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4" id="achievementGrid">
                        <!-- Achievements will be loaded dynamically -->
                    </div>
                </div>

                <!-- Habit Progress -->
                <div class="eco-card p-8 animate-slide-in-left">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Habit Progress</h2>
                    
                    <div class="space-y-6" id="habitProgressList">
                        <!-- Habit progress will be loaded dynamically -->
                    </div>
                </div>

                <!-- Environmental Impact -->
                <div class="eco-card p-8 animate-slide-in-right">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Environmental Impact</h2>
                    
                    <div class="space-y-6">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-gray-700 font-medium">Carbon Footprint Reduction</span>
                                <span class="text-primary font-bold" id="impactPercentage">0%</span>
                            </div>
                            <div class="impact-meter">
                                <div class="impact-indicator" id="impactIndicator" style="left: 0%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-gray-500 mt-1">
                                <span>High Impact</span>
                                <span>Moderate</span>
                                <span>Low Impact</span>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-6">
                            <div class="text-center">
                                <div class="text-3xl font-bold text-green-600" id="waterSaved">0L</div>
                                <p class="text-sm text-gray-600">Water Saved</p>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-bold text-blue-600" id="wasteDiverted">0kg</div>
                                <p class="text-sm text-gray-600">Waste Diverted</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="space-y-8">
                <!-- Streak Calendar -->
                <div class="eco-card p-6 animate-fade-in-up">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Streak Calendar</h3>
                    
                    <div class="mb-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-gray-700">This Month</span>
                            <button onclick="changeMonth(-1)" class="text-gray-400 hover:text-gray-600">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <span class="font-semibold" id="currentMonth">January 2024</span>
                            <button onclick="changeMonth(1)" class="text-gray-400 hover:text-gray-600">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                        
                        <div class="streak-calendar mb-2" id="streakCalendar">
                            <!-- Calendar will be generated dynamically -->
                        </div>
                        
                        <div class="flex items-center justify-between text-xs text-gray-500">
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 bg-gray-200 rounded-sm"></div>
                                <span>No activity</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 bg-primary rounded-sm"></div>
                                <span>Completed</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="eco-card p-6 animate-slide-in-right">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Activity</h3>
                    
                    <div class="space-y-4" id="recentActivityList">
                        <!-- Recent activity will be loaded dynamically -->
                    </div>
                    
                    <button onclick="viewAllActivity()" class="w-full mt-4 text-primary hover:text-primary-dark font-medium text-sm transition-colors">
                        View All Activity
                    </button>
                </div>

                <!-- Quick Stats -->
                <div class="eco-card p-6 animate-fade-in-up">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Stats</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">This Week</span>
                            <span class="font-semibold text-primary" id="weeklyPoints">0 pts</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">This Month</span>
                            <span class="font-semibold text-primary" id="monthlyPoints">0 pts</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Best Streak</span>
                            <span class="font-semibold text-primary" id="bestStreak">0 days</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Level</span>
                            <span class="font-semibold text-primary" id="userLevel">Beginner</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Journey Timeline -->
        <div class="mt-12 animate-fade-in-up">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 text-center">Your Eco Journey</h2>
            
            <div class="journey-timeline max-w-4xl mx-auto" id="journeyTimeline">
                <!-- Journey milestones will be loaded dynamically -->
            </div>
        </div>
    </div>
</div>

<script>
// Profile page functionality
let currentMonthOffset = 0;
let profileData = {};

document.addEventListener('DOMContentLoaded', function() {
    loadProfileData();
    generateStreakCalendar();
});

async function loadProfileData() {
    try {
        console.log('Loading profile data...');
        const response = await fetch('../backend/api/getProfile.php');
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        console.log('API Response:', result);
        
        if (result.success) {
            profileData = result.data;
            console.log('Profile data loaded:', profileData); // Debug log
            updateProfileDisplay(profileData);
            renderAchievements(profileData.achievements || []);
            renderHabitProgress(profileData.habits || []);
            renderRecentActivity(profileData.recent_activity || []);
            renderJourneyTimeline(profileData.journey || []);
            updateEnvironmentalImpact(profileData.impact || {});
        } else {
            console.error('API returned error:', result.message);
            throw new Error(result.message || 'Failed to load profile data');
        }
    } catch (error) {
        console.error('Error loading profile data:', error);
        showNotification('Failed to load profile data: ' + error.message, 'error');
        
        // Show fallback data
        showFallbackProfile();
    }
}

function showFallbackProfile() {
    // Display basic fallback data if API fails
    const fallbackData = {
        name: 'User',
        member_since: '2024',
        streak_days: 0,
        eco_points: 0,
        total_habits: 0,
        challenges_completed: 0,
        carbon_saved: 0,
        community_rank: 0,
        weekly_points: 0,
        monthly_points: 0,
        best_streak: 0,
        level: 'Beginner',
        habits: [],
        achievements: [],
        recent_activity: [],
        journey: [],
        impact: {
            reduction_percentage: 0,
            water_saved: 0,
            waste_diverted: 0
        }
    };
    
    profileData = fallbackData;
    updateProfileDisplay(profileData);
    renderAchievements(profileData.achievements);
    renderHabitProgress(profileData.habits);
    renderRecentActivity(profileData.recent_activity);
    renderJourneyTimeline(profileData.journey);
    updateEnvironmentalImpact(profileData.impact);
}

function updateProfileDisplay(data) {
    console.log('Updating profile display with data:', data);
    
    // Update profile name and basic info
    const profileName = data.name || data.username || 'User';
    const profileInitial = profileName.charAt(0).toUpperCase();
    
    // Update profile picture
    const profileAvatarImage = document.getElementById('profileAvatarImage');
    const profileInitialElement = document.getElementById('profileInitial');
    const profileAvatarContainer = document.getElementById('profileAvatarContainer');
    
    if (data.avatar_url) {
        // Show profile picture
        profileAvatarImage.src = data.avatar_url;
        profileAvatarImage.classList.remove('hidden');
        profileInitialElement.classList.add('hidden');
        profileAvatarContainer.classList.remove('text-6xl');
    } else {
        // Show initials
        profileInitialElement.textContent = profileInitial;
        profileInitialElement.classList.remove('hidden');
        profileAvatarImage.classList.add('hidden');
        profileAvatarContainer.classList.add('text-6xl');
    }
    
    document.getElementById('profileName').textContent = profileName;
    document.getElementById('memberSince').textContent = data.member_since || '2024';
    document.getElementById('currentStreak').textContent = data.streak_days || 0;
    document.getElementById('totalEcoPoints').textContent = data.eco_points || 0;
    
    // Update stats cards
    document.getElementById('totalHabits').textContent = data.total_habits || 0;
    document.getElementById('challengesCompleted').textContent = data.challenges_completed || 0;
    document.getElementById('carbonSaved').textContent = (data.carbon_saved || 0) + ' kg';
    document.getElementById('communityRank').textContent = '#' + (data.community_rank || 0);
    
    // Update quick stats
    document.getElementById('weeklyPoints').textContent = (data.weekly_points || 0) + ' pts';
    document.getElementById('monthlyPoints').textContent = (data.monthly_points || 0) + ' pts';
    document.getElementById('bestStreak').textContent = (data.best_streak || 0) + ' days';
    document.getElementById('userLevel').textContent = data.level || 'Beginner';
    
    console.log('Profile display updated successfully');
    
    // Animate eco points counter
    animateCounter('totalEcoPoints', data.eco_points || 0);
}

function animateCounter(elementId, target) {
    const element = document.getElementById(elementId);
    const start = 0;
    const duration = 1500;
    const startTime = Date.now();
    
    function update() {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const current = Math.floor(start + (target - start) * progress);
        
        element.textContent = current;
        
        if (progress < 1) {
            requestAnimationFrame(update);
        }
    }
    
    update();
}

function renderAchievements(achievements) {
    const grid = document.getElementById('achievementGrid');
    const progress = document.getElementById('achievementProgress');
    
    const unlocked = achievements.filter(a => a.unlocked).length;
    progress.textContent = `${unlocked}/${achievements.length} Unlocked`;
    
    grid.innerHTML = achievements.map((achievement, index) => `
        <div class="achievement-badge text-center p-4 rounded-lg ${achievement.unlocked ? 'bg-gradient-to-br from-yellow-400 to-yellow-600 text-white' : 'bg-gray-100 text-gray-400'} animate-fade-in-up stagger-animation" style="--i: ${index + 1};" title="${achievement.description}">
            <div class="text-2xl mb-2">${achievement.icon}</div>
            <h4 class="font-semibold text-sm">${achievement.name}</h4>
            ${achievement.unlocked ? `<p class="text-xs opacity-90 mt-1">${achievement.date_unlocked}</p>` : ''}
        </div>
    `).join('');
}

function renderHabitProgress(habits) {
    const list = document.getElementById('habitProgressList');
    
    if (habits.length === 0) {
        list.innerHTML = `
            <div class="text-center py-8">
                <div class="text-4xl mb-4">🌱</div>
                <p class="text-gray-600">No active habits yet</p>
                <button onclick="window.location.href='habits.php'" class="mt-4 bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary-dark transition-colors">
                    Create Your First Habit
                </button>
            </div>
        `;
        return;
    }
    
    list.innerHTML = habits.slice(0, 5).map((habit, index) => `
        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg animate-slide-in-left stagger-animation" style="--i: ${index + 1};">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-primary-light rounded-full flex items-center justify-center">
                    <span class="text-xl">${habit.icon || '🌱'}</span>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900">${habit.title}</h4>
                    <p class="text-sm text-gray-600">${habit.streak_days || 0} day streak</p>
                </div>
            </div>
            <div class="text-right">
                <div class="text-lg font-bold text-primary">${habit.completion_rate || 0}%</div>
                <div class="text-xs text-gray-600">This month</div>
            </div>
        </div>
    `).join('');
}

function renderRecentActivity(activities) {
    const list = document.getElementById('recentActivityList');
    
    if (activities.length === 0) {
        list.innerHTML = `
            <div class="text-center py-4">
                <p class="text-gray-600 text-sm">No recent activity</p>
            </div>
        `;
        return;
    }
    
    list.innerHTML = activities.slice(0, 5).map((activity, index) => `
        <div class="flex items-start space-x-3 animate-slide-in-right stagger-animation" style="--i: ${index + 1};">
            <div class="w-8 h-8 bg-primary-light rounded-full flex items-center justify-center flex-shrink-0">
                <i class="fas ${getActivityIcon(activity.type)} text-primary text-sm"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm text-gray-900">${activity.description}</p>
                <p class="text-xs text-gray-600">${activity.created_at}</p>
            </div>
            ${activity.points ? `<span class="text-xs font-semibold text-primary">+${activity.points}</span>` : ''}
        </div>
    `).join('');
}

function renderJourneyTimeline(journey) {
    const timeline = document.getElementById('journeyTimeline');
    
    if (journey.length === 0) {
        timeline.innerHTML = `
            <div class="text-center py-12">
                <div class="text-6xl mb-4">🌱</div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Your eco journey starts here!</h3>
                <p class="text-gray-600">Complete habits and challenges to build your timeline.</p>
            </div>
        `;
        return;
    }
    
    timeline.innerHTML = journey.map((milestone, index) => `
        <div class="journey-milestone mb-8 animate-slide-in-left stagger-animation" style="--i: ${index + 1};">
            <div class="flex items-start justify-between">
                <div class="flex-1">
                    <h4 class="font-semibold text-gray-900 mb-2">${milestone.title}</h4>
                    <p class="text-gray-600 text-sm mb-3">${milestone.description}</p>
                    <div class="flex items-center space-x-4 text-xs text-gray-500">
                        <span><i class="fas fa-calendar mr-1"></i>${milestone.date}</span>
                        ${milestone.points ? `<span class="text-primary font-semibold">+${milestone.points} points</span>` : ''}
                    </div>
                </div>
                <div class="text-2xl">${milestone.icon}</div>
            </div>
        </div>
    `).join('');
}

function updateEnvironmentalImpact(impact) {
    const percentage = Math.min((impact.reduction_percentage || 0), 100);
    document.getElementById('impactPercentage').textContent = percentage + '%';
    document.getElementById('impactIndicator').style.left = (100 - percentage) + '%';
    document.getElementById('waterSaved').textContent = (impact.water_saved || 0) + 'L';
    document.getElementById('wasteDiverted').textContent = (impact.waste_diverted || 0) + 'kg';
}

function generateStreakCalendar() {
    const calendar = document.getElementById('streakCalendar');
    const monthElement = document.getElementById('currentMonth');
    
    const today = new Date();
    const currentDate = new Date(today.getFullYear(), today.getMonth() + currentMonthOffset, 1);
    
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();
    
    monthElement.textContent = currentDate.toLocaleString('default', { month: 'long', year: 'numeric' });
    
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const firstDay = new Date(year, month, 1).getDay();
    
    let calendarHTML = '';
    
    // Add empty cells for days before the first day of the month
    for (let i = 0; i < firstDay; i++) {
        calendarHTML += '<div class="streak-day"></div>';
    }
    
    // Add days of the month
    for (let day = 1; day <= daysInMonth; day++) {
        const isToday = currentMonthOffset === 0 && day === today.getDate();
        const isCompleted = Math.random() > 0.7; // Simulated data
        
        calendarHTML += `
            <div class="streak-day bg-gray-200 ${isCompleted ? 'completed' : ''} ${isToday ? 'today' : ''}" 
                 title="${day}/${month + 1}/${year}">
            </div>
        `;
    }
    
    calendar.innerHTML = calendarHTML;
}

function changeMonth(direction) {
    currentMonthOffset += direction;
    generateStreakCalendar();
}

function getActivityIcon(type) {
    const icons = {
        'habit': 'fa-check',
        'challenge': 'fa-trophy',
        'achievement': 'fa-star',
        'milestone': 'fa-flag'
    };
    return icons[type] || 'fa-leaf';
}

function shareProfile() {
    if (navigator.share) {
        navigator.share({
            title: 'My Eco Profile',
            text: `Check out my eco journey! I've saved ${profileData.carbon_saved || 0}kg of CO₂ and earned ${profileData.eco_points || 0} eco points!`,
            url: window.location.href
        });
    } else {
        // Fallback: copy to clipboard
        const text = `Check out my eco journey! I've saved ${profileData.carbon_saved || 0}kg of CO₂ and earned ${profileData.eco_points || 0} eco points! ${window.location.href}`;
        navigator.clipboard.writeText(text).then(() => {
            showNotification('Profile link copied to clipboard!', 'success');
        });
    }
}

function viewAllActivity() {
    // This could open a modal or redirect to a dedicated activity page
    showNotification('Activity history coming soon!', 'info');
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 animate-slide-in-right ${type === 'success' ? 'bg-primary' : type === 'error' ? 'bg-red-500' : 'bg-blue-500'}`;
    notification.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check' : type === 'error' ? 'fa-exclamation-triangle' : 'fa-info'} mr-2"></i>${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('animate-slide-out-right');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}
</script>

<?php include 'includes/footer.php'; ?>