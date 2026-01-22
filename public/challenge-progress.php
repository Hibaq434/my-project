<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = "Challenge Progress";
$additionalHead = '
    <style>
        .progress-card {
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-left: 4px solid var(--primary);
        }
        .progress-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.15);
        }
        .progress-ring {
            transform: rotate(-90deg);
        }
        .progress-bar {
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 10px;
            height: 8px;
            transition: width 0.8s ease;
        }
        .milestone {
            position: relative;
            padding: 20px;
            margin: 20px 0;
            background: white;
            border-radius: 12px;
            border-left: 4px solid var(--secondary);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .milestone::before {
            content: "";
            position: absolute;
            left: -8px;
            top: 50%;
            transform: translateY(-50%);
            width: 12px;
            height: 12px;
            background: var(--secondary);
            border-radius: 50%;
        }
        .activity-timeline {
            position: relative;
        }
        .activity-timeline::before {
            content: "";
            position: absolute;
            left: 20px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
        }
        .activity-item {
            position: relative;
            margin-left: 40px;
            padding: 15px 0;
        }
        .activity-item::before {
            content: "";
            position: absolute;
            left: -27px;
            top: 20px;
            width: 10px;
            height: 10px;
            background: var(--primary);
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 0 0 3px var(--primary);
        }
        .completion-celebration {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            animation: celebrate 2s ease-in-out infinite alternate;
        }
        @keyframes celebrate {
            0% { transform: scale(1); }
            100% { transform: scale(1.05); }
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
                <h1 class="text-4xl font-bold text-gray-900 mb-2">Challenge Progress 📈</h1>
                <p class="text-gray-600 text-lg">Track your progress and achievements in eco challenges</p>
            </div>
            <div class="mt-6 lg:mt-0 flex space-x-4">
                <button onclick="window.history.back()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg transition-all duration-300">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </button>
                <button onclick="window.location.href='challenges.php'" class="bg-primary hover:bg-primary-dark text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg transition-all duration-300">
                    <i class="fas fa-trophy mr-2"></i>All Challenges
                </button>
            </div>
        </div>
    </div>

    <!-- Progress Overview -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="eco-card p-6 text-center animate-slide-in-left">
            <div class="text-3xl mb-2">🏆</div>
            <div class="text-2xl font-bold text-primary" id="totalChallenges">0</div>
            <div class="text-sm text-gray-600">Active Challenges</div>
        </div>
        <div class="eco-card p-6 text-center animate-slide-in-left stagger-animation" style="--i: 2;">
            <div class="text-3xl mb-2">✅</div>
            <div class="text-2xl font-bold text-secondary" id="completedChallenges">0</div>
            <div class="text-sm text-gray-600">Completed</div>
        </div>
        <div class="eco-card p-6 text-center animate-slide-in-left stagger-animation" style="--i: 3;">
            <div class="text-3xl mb-2">🎯</div>
            <div class="text-2xl font-bold text-yellow-600" id="averageProgress">0%</div>
            <div class="text-sm text-gray-600">Average Progress</div>
        </div>
        <div class="eco-card p-6 text-center animate-slide-in-left stagger-animation" style="--i: 4;">
            <div class="text-3xl mb-2">⭐</div>
            <div class="text-2xl font-bold text-purple-600" id="totalPoints">0</div>
            <div class="text-sm text-gray-600">Points Earned</div>
        </div>
    </div>

    <!-- Active Challenges Progress -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6 animate-slide-in-left">My Active Challenges</h2>
        <div id="activeChallengesGrid" class="space-y-6">
            <!-- Active challenges will be loaded dynamically -->
        </div>
    </div>

    <!-- Completed Challenges -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6 animate-slide-in-left">Completed Challenges</h2>
        <div id="completedChallengesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Completed challenges will be loaded dynamically -->
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6 animate-slide-in-left">Recent Activity</h2>
        <div class="eco-card p-6">
            <div id="activityTimeline" class="activity-timeline">
                <!-- Activity items will be loaded dynamically -->
            </div>
        </div>
    </div>
</div>

<!-- Progress Update Modal -->
<div id="progressUpdateModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-8 animate-fade-in-up transform scale-95 opacity-0 transition-all duration-300" id="progressModalContent">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-gray-900">Update Progress</h3>
            <button onclick="closeProgressModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="progressUpdateForm" class="space-y-6">
            <input type="hidden" id="progressChallengeId" name="challenge_id">
            
            <div id="challengeInfo" class="bg-gray-50 rounded-lg p-4 mb-4">
                <!-- Challenge info will be displayed here -->
            </div>
            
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
                <label class="block text-sm font-medium text-gray-700 mb-2">Progress Notes</label>
                <textarea name="notes" 
                          rows="4" 
                          placeholder="What did you accomplish? What challenges did you face? Share your experience..."
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent"></textarea>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
                <div class="flex items-center space-x-2 text-sm text-gray-600">
                    <i class="fas fa-lightbulb text-yellow-500"></i>
                    <span>Tip: Regular updates help track your eco journey and motivate others!</span>
                </div>
            </div>
            
            <div class="flex space-x-4 pt-4">
                <button type="button" onclick="closeProgressModal()" class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300">
                    Cancel
                </button>
                <button type="submit" class="flex-1 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all duration-300 font-semibold">
                    <i class="fas fa-check mr-2"></i>Update Progress
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Challenge Progress page functionality
let challengesData = [];
let completedChallenges = [];
let activityData = [];

document.addEventListener('DOMContentLoaded', function() {
    loadProgressData();
});

async function loadProgressData() {
    try {
        const response = await fetch('../backend/api/getChallenges.php');
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            challengesData = result.data.my_challenges || [];
            renderProgressOverview();
            renderActiveChallenges();
            renderCompletedChallenges();
            renderActivityTimeline();
        } else {
            console.error('Failed to load challenges:', result.error);
            if (result.error === 'Authentication required') {
                window.location.href = 'login.php';
                return;
            }
            showNotification('Failed to load progress data', 'error');
        }
    } catch (error) {
        console.error('Error loading progress:', error);
        showNotification('Network error loading progress', 'error');
    }
}

function renderProgressOverview() {
    const activeChallenges = challengesData.filter(c => c.status === 'active');
    const completed = challengesData.filter(c => c.status === 'completed');
    
    const totalProgress = activeChallenges.reduce((sum, c) => sum + (c.user_progress || 0), 0);
    const averageProgress = activeChallenges.length > 0 ? Math.round(totalProgress / activeChallenges.length) : 0;
    const totalPoints = completed.reduce((sum, c) => sum + (c.eco_points || 0), 0);
    
    document.getElementById('totalChallenges').textContent = activeChallenges.length;
    document.getElementById('completedChallenges').textContent = completed.length;
    document.getElementById('averageProgress').textContent = averageProgress + '%';
    document.getElementById('totalPoints').textContent = totalPoints;
}

function renderActiveChallenges() {
    const activeChallenges = challengesData.filter(c => c.status === 'active');
    const grid = document.getElementById('activeChallengesGrid');
    
    if (activeChallenges.length === 0) {
        grid.innerHTML = `
            <div class="text-center py-12">
                <div class="text-6xl mb-4">🎯</div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">No active challenges</h3>
                <p class="text-gray-600 mb-6">Join a challenge to start tracking your progress!</p>
                <button onclick="window.location.href='challenges.php'" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-primary-dark transition-all duration-300">
                    Browse Challenges
                </button>
            </div>
        `;
        return;
    }
    
    grid.innerHTML = activeChallenges.map((challenge, index) => {
        const progress = challenge.user_progress || 0;
        const circumference = 2 * Math.PI * 45;
        const offset = circumference - (progress / 100) * circumference;
        
        return `
            <div class="progress-card p-6 rounded-xl animate-fade-in-up stagger-animation" style="--i: ${index + 1};">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-gray-900 mb-2">${challenge.title}</h3>
                        <p class="text-gray-600 text-sm mb-4 line-clamp-2">${challenge.description}</p>
                        
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-4">
                                <div class="text-sm">
                                    <span class="text-gray-600">Progress:</span>
                                    <span class="font-bold text-primary">${progress}%</span>
                                </div>
                                <div class="text-sm">
                                    <span class="text-gray-600">Days left:</span>
                                    <span class="font-bold text-orange-600">${challenge.days_left || 0}</span>
                                </div>
                            </div>
                            <div class="text-sm">
                                <span class="text-gray-600">Reward:</span>
                                <span class="font-bold text-yellow-600">${challenge.eco_points} pts</span>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="bg-gray-200 rounded-full h-3 overflow-hidden">
                                <div class="progress-bar" style="width: ${progress}%"></div>
                            </div>
                        </div>
                        
                        <div class="flex space-x-3">
                            <button onclick="updateProgress(${challenge.id}, '${challenge.title}', ${progress})" 
                                    class="flex-1 bg-primary hover:bg-primary-dark text-white py-2 px-4 rounded-lg transition-all duration-300 text-sm font-medium">
                                <i class="fas fa-edit mr-2"></i>Update Progress
                            </button>
                            <button onclick="viewChallengeDetails(${challenge.id})" 
                                    class="bg-gray-100 hover:bg-gray-200 text-gray-700 py-2 px-4 rounded-lg transition-all duration-300 text-sm font-medium">
                                <i class="fas fa-eye mr-1"></i>Details
                            </button>
                        </div>
                    </div>
                    
                    <div class="ml-6">
                        <div class="relative w-24 h-24">
                            <svg class="progress-ring w-full h-full">
                                <circle cx="48" cy="48" r="45" fill="none" stroke="#e5e7eb" stroke-width="6"/>
                                <circle cx="48" cy="48" r="45" fill="none" stroke="url(#progressGradient)" stroke-width="6" 
                                        stroke-dasharray="${circumference}" stroke-dashoffset="${offset}" stroke-linecap="round"/>
                                <defs>
                                    <linearGradient id="progressGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" style="stop-color:var(--primary);stop-opacity:1" />
                                        <stop offset="100%" style="stop-color:var(--secondary);stop-opacity:1" />
                                    </linearGradient>
                                </defs>
                            </svg>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="text-lg font-bold text-gray-900">${progress}%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function renderCompletedChallenges() {
    const completed = challengesData.filter(c => c.status === 'completed');
    const grid = document.getElementById('completedChallengesGrid');
    
    if (completed.length === 0) {
        grid.innerHTML = `
            <div class="col-span-full text-center py-8">
                <div class="text-4xl mb-4">🌟</div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No completed challenges yet</h3>
                <p class="text-gray-600">Complete your first challenge to see it here!</p>
            </div>
        `;
        return;
    }
    
    grid.innerHTML = completed.map((challenge, index) => `
        <div class="completion-celebration eco-card p-6 animate-slide-in-up stagger-animation" style="--i: ${index + 1};">
            <div class="text-center mb-4">
                <div class="text-4xl mb-2">🏆</div>
                <h3 class="font-bold text-white">${challenge.title}</h3>
            </div>
            
            <div class="bg-white bg-opacity-20 rounded-lg p-3 mb-4">
                <div class="flex items-center justify-between text-white text-sm">
                    <span>Completed</span>
                    <span class="font-bold">100%</span>
                </div>
                <div class="flex items-center justify-between text-white text-sm">
                    <span>Points Earned</span>
                    <span class="font-bold">${challenge.eco_points} pts</span>
                </div>
            </div>
            
            <div class="text-center">
                <div class="text-white text-xs opacity-80">
                    Completed on ${new Date(challenge.completed_at || challenge.end_date).toLocaleDateString()}
                </div>
            </div>
        </div>
    `).join('');
}

function renderActivityTimeline() {
    // Mock activity data - in a real implementation, this would come from the backend
    const activities = [
        { type: 'progress', challenge: 'Zero Waste Challenge', progress: 85, date: new Date(Date.now() - 1 * 24 * 60 * 60 * 1000) },
        { type: 'join', challenge: 'Green Transport Week', date: new Date(Date.now() - 2 * 24 * 60 * 60 * 1000) },
        { type: 'complete', challenge: 'Energy Saver Challenge', points: 120, date: new Date(Date.now() - 3 * 24 * 60 * 60 * 1000) },
        { type: 'progress', challenge: 'Plant-Based Month', progress: 60, date: new Date(Date.now() - 5 * 24 * 60 * 60 * 1000) }
    ];
    
    const timeline = document.getElementById('activityTimeline');
    
    timeline.innerHTML = activities.map(activity => {
        const timeAgo = getTimeAgo(activity.date);
        
        switch(activity.type) {
            case 'progress':
                return `
                    <div class="activity-item">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold text-gray-900">Progress Update</h4>
                                <p class="text-sm text-gray-600">Updated ${activity.challenge} to ${activity.progress}%</p>
                            </div>
                            <div class="text-xs text-gray-500">${timeAgo}</div>
                        </div>
                    </div>
                `;
            case 'join':
                return `
                    <div class="activity-item">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold text-gray-900">Joined Challenge</h4>
                                <p class="text-sm text-gray-600">Started participating in ${activity.challenge}</p>
                            </div>
                            <div class="text-xs text-gray-500">${timeAgo}</div>
                        </div>
                    </div>
                `;
            case 'complete':
                return `
                    <div class="activity-item">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold text-gray-900">Challenge Completed! 🎉</h4>
                                <p class="text-sm text-gray-600">Completed ${activity.challenge} and earned ${activity.points} points</p>
                            </div>
                            <div class="text-xs text-gray-500">${timeAgo}</div>
                        </div>
                    </div>
                `;
            default:
                return '';
        }
    }).join('');
}

function updateProgress(challengeId, challengeTitle, currentProgress) {
    // Set up the modal
    document.getElementById('progressChallengeId').value = challengeId;
    document.getElementById('progressSlider').value = currentProgress;
    document.getElementById('progressValue').textContent = currentProgress + '%';
    
    // Show challenge info
    document.getElementById('challengeInfo').innerHTML = `
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-primary-light rounded-full flex items-center justify-center">
                <i class="fas fa-trophy text-primary"></i>
            </div>
            <div>
                <h4 class="font-semibold text-gray-900">${challengeTitle}</h4>
                <p class="text-sm text-gray-600">Current progress: ${currentProgress}%</p>
            </div>
        </div>
    `;
    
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

function viewChallengeDetails(challengeId) {
    // Redirect to challenges page with specific challenge highlighted
    window.location.href = `challenges.php#challenge-${challengeId}`;
}

function getTimeAgo(date) {
    const now = new Date();
    const diffTime = Math.abs(now - date);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays === 1) return '1 day ago';
    if (diffDays < 7) return `${diffDays} days ago`;
    if (diffDays < 30) return `${Math.floor(diffDays / 7)} weeks ago`;
    return `${Math.floor(diffDays / 30)} months ago`;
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

// Handle progress update form submission
document.getElementById('progressUpdateForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const progressData = {
        action: 'update_progress',
        challenge_id: formData.get('challenge_id'),
        percentage: formData.get('percentage'),
        notes: formData.get('notes')
    };
    
    try {
        const response = await fetch('../backend/api/getChallenges.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(progressData)
        });
        
        // Handle authentication errors
        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        
        const result = await response.json();
        
        if (result.success) {
            closeProgressModal();
            loadProgressData(); // Refresh data
            
            if (result.data.completed) {
                showNotification(`🎉 Challenge completed! +${result.data.eco_points_earned} eco points earned!`, 'success');
                // Add celebration effect
                setTimeout(() => {
                    createCelebrationEffect();
                }, 500);
            } else {
                showNotification('Progress updated successfully!', 'success');
            }
        } else {
            showNotification(result.error || 'Failed to update progress', 'error');
        }
    } catch (error) {
        console.error('Error updating progress:', error);
        showNotification('Network error. Please try again.', 'error');
    }
});

function createCelebrationEffect() {
    // Create confetti effect for challenge completion
    const confetti = document.createElement('div');
    confetti.className = 'fixed inset-0 pointer-events-none z-50';
    confetti.innerHTML = `
        <div class="flex items-center justify-center h-full">
            <div class="text-6xl animate-bounce">🎉🏆🎉</div>
        </div>
    `;
    document.body.appendChild(confetti);
    
    setTimeout(() => {
        confetti.remove();
    }, 3000);
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 animate-slide-in-right ${type === 'success' ? 'bg-primary' : 'bg-red-500'}`;
    notification.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check' : 'fa-exclamation-triangle'} mr-2"></i>${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('animate-slide-out-right');
        setTimeout(() => notification.remove(), 300);
    }, 4000);
}

// Add CSS for progress slider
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
        background: #e5e7eb;
        border-radius: 5px;
        height: 12px;
    }
    
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
`;
document.head.appendChild(progressSliderStyle);
</script>

<?php include 'includes/footer.php'; ?>