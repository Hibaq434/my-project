<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../public/login.php');
    exit();
}

require_once __DIR__ . '/../backend/config/db.php';

$pageTitle = 'Challenge Management';
$currentPage = 'challenges';

try {
    $db = getDB();
    
    // Get challenge statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total_challenges,
            COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_challenges,
            COUNT(CASE WHEN end_date < NOW() THEN 1 END) as completed_challenges,
            COUNT(CASE WHEN start_date > NOW() THEN 1 END) as upcoming_challenges
        FROM challenges
    ";
    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->execute();
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get total participants
    $participantsQuery = "SELECT COUNT(DISTINCT user_id) as total_participants FROM challenge_participants";
    $participantsStmt = $db->prepare($participantsQuery);
    $participantsStmt->execute();
    $participantsData = $participantsStmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_participants'] = $participantsData['total_participants'];
    
    // Get pending approvals count
    $pendingQuery = "SELECT COUNT(*) as pending_approvals FROM challenge_participants WHERE approval_status = 'pending' AND proof_url IS NOT NULL";
    $pendingStmt = $db->prepare($pendingQuery);
    $pendingStmt->execute();
    $pendingData = $pendingStmt->fetch(PDO::FETCH_ASSOC);
    $stats['pending_approvals'] = $pendingData['pending_approvals'];

} catch (Exception $e) {
    error_log("Error loading challenge stats: " . $e->getMessage());
    $stats = [
        'total_challenges' => 0,
        'active_challenges' => 0,
        'completed_challenges' => 0,
        'upcoming_challenges' => 0,
        'total_participants' => 0,
        'pending_approvals' => 0
    ];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - EcoTracker Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'eco-green': '#10B981',
                        'eco-blue': '#3B82F6',
                        'eco-yellow': '#F59E0B'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gradient-to-br from-green-50 via-emerald-50 to-teal-50 min-h-screen">
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Page Header -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-4xl font-bold text-gray-900 mb-2">
                        <i class="fas fa-trophy text-eco-yellow mr-3"></i>
                        Challenge Management
                    </h1>
                    <p class="text-gray-600 text-lg">Create and manage community challenges</p>
                </div>
                <div class="mt-4 md:mt-0">
                    <button onclick="openCreateChallengeModal()" 
                            class="px-6 py-3 bg-gradient-to-r from-eco-green to-emerald-600 text-white font-semibold rounded-xl hover:from-eco-green hover:to-emerald-700 transform hover:-translate-y-0.5 transition-all duration-300 shadow-lg hover:shadow-xl">
                        <i class="fas fa-plus mr-2"></i>
                        Create Challenge
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-6 mb-8">
            <div class="bg-gradient-to-br from-red-500 to-red-600 text-white p-6 rounded-xl shadow-lg transform hover:-translate-y-1 transition-all duration-300 cursor-pointer" onclick="showTab('approvals')">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm">Pending Approvals</p>
                        <p class="text-3xl font-bold"><?php echo number_format($stats['pending_approvals']); ?></p>
                    </div>
                    <i class="fas fa-clock text-red-200 text-2xl animate-pulse"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-6 rounded-xl shadow-lg transform hover:-translate-y-1 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm">Total Challenges</p>
                        <p class="text-3xl font-bold"><?php echo number_format($stats['total_challenges']); ?></p>
                    </div>
                    <i class="fas fa-trophy text-blue-200 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-6 rounded-xl shadow-lg transform hover:-translate-y-1 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm">Active Challenges</p>
                        <p class="text-3xl font-bold"><?php echo number_format($stats['active_challenges']); ?></p>
                    </div>
                    <i class="fas fa-play-circle text-green-200 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white p-6 rounded-xl shadow-lg transform hover:-translate-y-1 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm">Completed</p>
                        <p class="text-3xl font-bold"><?php echo number_format($stats['completed_challenges']); ?></p>
                    </div>
                    <i class="fas fa-check-circle text-orange-200 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white p-6 rounded-xl shadow-lg transform hover:-translate-y-1 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm">Upcoming</p>
                        <p class="text-3xl font-bold"><?php echo number_format($stats['upcoming_challenges']); ?></p>
                    </div>
                    <i class="fas fa-calendar-plus text-purple-200 text-2xl"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white p-6 rounded-xl shadow-lg transform hover:-translate-y-1 transition-all duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-indigo-100 text-sm">Participants</p>
                        <p class="text-3xl font-bold"><?php echo number_format($stats['total_participants']); ?></p>
                    </div>
                    <i class="fas fa-users text-indigo-200 text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- Filters and Search -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                <div class="flex-1">
                    <div class="relative">
                        <input type="text" 
                               id="searchInput" 
                               placeholder="Search challenges by title or description..." 
                               class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200"
                               onkeyup="filterChallenges()">
                        <i class="fas fa-search absolute left-3 top-4 text-gray-400"></i>
                    </div>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-4">
                    <select id="statusFilter" 
                            onchange="filterChallenges()" 
                            class="px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                        <option value="">All Statuses</option>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                        <option value="upcoming">Upcoming</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    
                    <select id="sortBy" 
                            onchange="filterChallenges()" 
                            class="px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                        <option value="created_desc">Newest First</option>
                        <option value="created_asc">Oldest First</option>
                        <option value="participants_desc">Most Participants</option>
                        <option value="end_date_asc">Ending Soon</option>
                        <option value="title_asc">Title A-Z</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Alert Container -->
        <div id="alertContainer" class="fixed top-4 right-4 z-50 space-y-4"></div>

        <!-- Tab Navigation -->
        <div class="bg-white rounded-xl shadow-lg mb-8 overflow-hidden">
            <div class="flex border-b border-gray-200">
                <button onclick="showTab('challenges')" 
                        id="tab-challenges"
                        class="tab-btn flex-1 px-6 py-4 font-semibold text-gray-700 hover:bg-gray-50 transition-all duration-200 border-b-2 border-eco-green bg-green-50">
                    <i class="fas fa-trophy mr-2"></i>
                    All Challenges
                </button>
                <button onclick="showTab('approvals')" 
                        id="tab-approvals"
                        class="tab-btn flex-1 px-6 py-4 font-semibold text-gray-700 hover:bg-gray-50 transition-all duration-200 border-b-2 border-transparent">
                    <i class="fas fa-clock mr-2"></i>
                    Pending Approvals
                    <?php if ($stats['pending_approvals'] > 0): ?>
                        <span class="ml-2 px-2 py-1 bg-red-500 text-white text-xs rounded-full"><?php echo $stats['pending_approvals']; ?></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <!-- Pending Approvals Section -->
        <div id="approvalsSection" class="hidden">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
                <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-gray-100">
                    <h2 class="text-xl font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-hourglass-half mr-2 text-orange-500 animate-pulse"></i>
                        Pending Challenge Approvals
                    </h2>
                    <p class="text-sm text-gray-600 mt-1">Review and approve user challenge progress submissions</p>
                </div>
                
                <div id="approvalsContainer" class="p-6">
                    <div class="flex items-center justify-center py-12">
                        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-eco-green"></div>
                        <span class="ml-3 text-gray-600 text-lg">Loading pending approvals...</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Challenges Table -->
        <div id="challengesSection" class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-gray-100">
                <h2 class="text-xl font-semibold text-gray-900 flex items-center">
                    <i class="fas fa-list mr-2 text-eco-green"></i>
                    Challenges Overview
                </h2>
            </div>
            
            <div id="challengesContainer" class="p-6">
                <div class="flex items-center justify-center py-12">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-eco-green"></div>
                    <span class="ml-3 text-gray-600 text-lg">Loading challenges...</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Challenge Modal -->
    <div id="createChallengeModal" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div id="createChallengeModal-wrapper" class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto transform scale-95 opacity-0 transition-all duration-300">
            <div class="p-6 border-b border-gray-200 bg-gradient-to-r from-eco-green to-emerald-600 text-white rounded-t-2xl">
                <h3 class="text-2xl font-bold flex items-center">
                    <i class="fas fa-plus-circle mr-3"></i>
                    Create New Challenge
                </h3>
                <p class="text-green-100 mt-1">Create engaging challenges to motivate your community</p>
            </div>
            
            <form id="createChallengeForm" class="p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-heading mr-1 text-eco-green"></i>
                            Challenge Title *
                        </label>
                        <input type="text" 
                               id="challengeTitle" 
                               required 
                               placeholder="Enter challenge title..."
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-align-left mr-1 text-eco-green"></i>
                            Description *
                        </label>
                        <textarea id="challengeDescription" 
                                  required 
                                  rows="4" 
                                  placeholder="Describe the challenge objectives and rules..."
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200"></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-calendar-start mr-1 text-eco-green"></i>
                            Start Date *
                        </label>
                        <input type="date" 
                               id="startDate" 
                               required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-calendar-times mr-1 text-eco-green"></i>
                            End Date *
                        </label>
                        <input type="date" 
                               id="endDate" 
                               required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-tag mr-1 text-eco-green"></i>
                            Challenge Type *
                        </label>
                        <select id="challengeType" 
                                required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                            <option value="">Select Type</option>
                            <option value="individual">Individual</option>
                            <option value="community">Community</option>
                            <option value="team">Team</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-ruler mr-1 text-eco-green"></i>
                            Unit *
                        </label>
                        <select id="challengeUnit" 
                                required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                            <option value="completions">Completions</option>
                            <option value="days">Days</option>
                            <option value="percent">Percent</option>
                            <option value="percentage">Percentage</option>
                            <option value="actions">Actions</option>
                            <option value="meals">Meals</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-bullseye mr-1 text-eco-green"></i>
                            Target Value *
                        </label>
                        <input type="number" 
                               id="targetValue" 
                               required 
                               min="1"
                               placeholder="e.g. 30, 20, 100"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-leaf mr-1 text-eco-green"></i>
                            Eco Points Reward *
                        </label>
                        <input type="number" 
                               id="ecoPoints" 
                               required 
                               min="1" 
                               placeholder="e.g. 100"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-eco-green focus:border-eco-green transition-all duration-200">
                    </div>
                </div>
                
                <div class="flex items-center">
                    <input type="checkbox" 
                           id="isActive" 
                           checked
                           class="h-4 w-4 text-eco-green focus:ring-eco-green border-gray-300 rounded">
                    <label for="isActive" class="ml-2 text-sm text-gray-700">
                        <i class="fas fa-eye mr-1 text-eco-green"></i>
                        Make challenge active immediately
                    </label>
                </div>
                
                <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                    <button type="button" 
                            onclick="closeCreateChallengeModal()" 
                            class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-6 py-3 bg-gradient-to-r from-eco-green to-emerald-600 text-white font-medium rounded-xl hover:from-eco-green hover:to-emerald-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                        <i class="fas fa-plus-circle mr-2"></i>
                        Create Challenge
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Challenge Details Modal -->
    <div id="challengeDetailsModal" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div id="challengeDetailsModal-wrapper" class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto transform scale-95 opacity-0 transition-all duration-300">
            <div class="p-6 border-b border-gray-200 bg-gradient-to-r from-eco-blue to-blue-600 text-white rounded-t-2xl">
                <h3 class="text-2xl font-bold flex items-center">
                    <i class="fas fa-info-circle mr-3"></i>
                    Challenge Details
                </h3>
                <p class="text-blue-100 mt-1">Comprehensive challenge information and statistics</p>
            </div>
            
            <div id="challengeDetailsContent" class="p-6">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmModal" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div id="confirmModal-wrapper" class="bg-white rounded-2xl shadow-2xl max-w-md w-full transform scale-95 opacity-0 transition-all duration-300">
            <div class="p-6 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2" id="confirmTitle">Confirm Action</h3>
                <p class="text-gray-600 mb-6" id="confirmMessage">Are you sure you want to proceed?</p>
                <div class="flex justify-center space-x-4">
                    <button onclick="closeConfirmModal()" 
                            class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </button>
                    <button id="confirmButton" 
                            onclick="confirmAction()" 
                            class="px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-medium rounded-xl hover:from-red-600 hover:to-red-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                        <i class="fas fa-check mr-2"></i>
                        Confirm
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Rejection Reason Modal -->
    <div id="rejectionModal" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div id="rejectionModal-wrapper" class="bg-white rounded-2xl shadow-2xl max-w-lg w-full transform scale-95 opacity-0 transition-all duration-300">
            <div class="p-6 border-b border-gray-200 bg-gradient-to-r from-red-500 to-red-600 text-white rounded-t-2xl">
                <h3 class="text-2xl font-bold flex items-center">
                    <i class="fas fa-times-circle mr-3"></i>
                    Reject Submission
                </h3>
                <p class="text-red-100 mt-1">Please provide a reason for rejecting this submission</p>
            </div>
            
            <form id="rejectionForm" class="p-6 space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-comment-alt mr-1 text-red-500"></i>
                        Rejection Reason *
                    </label>
                    <textarea id="rejectionReason" 
                              required 
                              rows="5" 
                              placeholder="Explain why this submission is being rejected (e.g., proof is unclear, doesn't meet requirements, etc.)..."
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-all duration-200"></textarea>
                    <p class="text-xs text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        This reason will be saved and can be viewed by the user.
                    </p>
                </div>
                
                <div class="flex justify-end space-x-4 pt-4 border-t border-gray-200">
                    <button type="button" 
                            onclick="closeRejectionModal()" 
                            class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-medium rounded-xl hover:from-red-600 hover:to-red-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                        <i class="fas fa-check mr-2"></i>
                        Confirm Rejection
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentChallenges = [];
        let pendingAction = null;
        let pendingRejectionId = null;

        // Load challenges on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadChallenges();
            
            // Set minimum date to today for start date
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('startDate').min = today;
            
            // Update end date minimum when start date changes
            document.getElementById('startDate').addEventListener('change', function() {
                document.getElementById('endDate').min = this.value;
            });

            // Handle rejection form submission
            const rejectionForm = document.getElementById('rejectionForm');
            if (rejectionForm) {
                rejectionForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    
                    const reason = document.getElementById('rejectionReason').value.trim();
                    
                    if (!reason) {
                        showAlert('Rejection reason is required', 'error');
                        return;
                    }
                    
                    if (pendingRejectionId) {
                        closeRejectionModal();
                        await processApproval(pendingRejectionId, 'reject', reason);
                    }
                });
            }
        });

        async function loadChallenges() {
            try {
                const response = await fetch('../backend/api/adminChallenges.php?action=get_all');
                const data = await response.json();
                
                if (data.success) {
                    currentChallenges = data.data;
                    displayChallenges(currentChallenges);
                } else {
                    throw new Error(data.message || 'Failed to load challenges');
                }
            } catch (error) {
                console.error('Error loading challenges:', error);
                document.getElementById('challengesContainer').innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                        <p class="text-red-600 text-lg">Error loading challenges: ${error.message}</p>
                        <button onclick="loadChallenges()" 
                                class="mt-4 px-6 py-3 bg-gradient-to-r from-eco-green to-emerald-600 text-white font-medium rounded-xl hover:from-eco-green hover:to-emerald-700 transform hover:-translate-y-0.5 transition-all duration-200">
                            <i class="fas fa-refresh mr-2"></i>
                            Retry
                        </button>
                    </div>
                `;
            }
        }

        function displayChallenges(challenges) {
            const container = document.getElementById('challengesContainer');
            
            if (challenges.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-trophy text-gray-300 text-6xl mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">No Challenges Found</h3>
                        <p class="text-gray-500 mb-6">Create your first challenge to get started!</p>
                        <button onclick="openCreateChallengeModal()" 
                                class="px-6 py-3 bg-gradient-to-r from-eco-green to-emerald-600 text-white font-semibold rounded-xl hover:from-eco-green hover:to-emerald-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                            <i class="fas fa-plus mr-2"></i>
                            Create First Challenge
                        </button>
                    </div>
                `;
                return;
            }

            const challengeCards = challenges.map(challenge => {
                const now = new Date();
                const startDate = new Date(challenge.start_date);
                const endDate = new Date(challenge.end_date);
                
                let status = 'upcoming';
                let statusColor = 'purple';
                let statusIcon = 'calendar-plus';
                
                if (!challenge.is_active) {
                    status = 'inactive';
                    statusColor = 'gray';
                    statusIcon = 'pause-circle';
                } else if (now >= startDate && now <= endDate) {
                    status = 'active';
                    statusColor = 'green';
                    statusIcon = 'play-circle';
                } else if (now > endDate) {
                    status = 'completed';
                    statusColor = 'orange';
                    statusIcon = 'check-circle';
                }

                return `
                    <div class="bg-gradient-to-br from-white to-gray-50 border border-gray-200 rounded-xl p-6 hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex-1">
                                <h3 class="text-xl font-bold text-gray-900 mb-2">${challenge.title}</h3>
                                <p class="text-gray-600 mb-3 line-clamp-2">${challenge.description}</p>
                                
                                <div class="flex flex-wrap gap-2 mb-3">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-${statusColor}-100 text-${statusColor}-800">
                                        <i class="fas fa-${statusIcon} mr-1"></i>${status.charAt(0).toUpperCase() + status.slice(1)}
                                    </span>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-users mr-1"></i>${challenge.participant_count || 0} participants
                                    </span>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-leaf mr-1"></i>${challenge.eco_points_reward} points
                                    </span>
                                </div>
                                
                                <div class="text-sm text-gray-500 space-y-1">
                                    <div><i class="fas fa-calendar-start mr-2"></i>Starts: ${new Date(challenge.start_date).toLocaleDateString()}</div>
                                    <div><i class="fas fa-calendar-times mr-2"></i>Ends: ${new Date(challenge.end_date).toLocaleDateString()}</div>
                                    <div><i class="fas fa-tag mr-2"></i>Type: ${challenge.challenge_type}</div>
                                    <div><i class="fas fa-bullseye mr-2"></i>Target: ${challenge.target_value} ${challenge.unit}</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                            <button onclick="viewChallengeDetails(${challenge.id})" 
                                    class="px-4 py-2 bg-gradient-to-r from-blue-100 to-blue-200 text-blue-700 font-medium rounded-lg hover:from-blue-200 hover:to-blue-300 transform hover:-translate-y-0.5 transition-all duration-200">
                                <i class="fas fa-info-circle mr-1"></i>
                                Details
                            </button>
                            <button onclick="toggleChallengeStatus(${challenge.id}, ${challenge.is_active ? 0 : 1})" 
                                    class="px-4 py-2 bg-gradient-to-r from-${challenge.is_active ? 'orange' : 'green'}-100 to-${challenge.is_active ? 'orange' : 'green'}-200 text-${challenge.is_active ? 'orange' : 'green'}-700 font-medium rounded-lg hover:from-${challenge.is_active ? 'orange' : 'green'}-200 hover:to-${challenge.is_active ? 'orange' : 'green'}-300 transform hover:-translate-y-0.5 transition-all duration-200">
                                <i class="fas fa-${challenge.is_active ? 'pause' : 'play'} mr-1"></i>
                                ${challenge.is_active ? 'Deactivate' : 'Activate'}
                            </button>
                            <button onclick="confirmDeleteChallenge(${challenge.id}, '${challenge.title.replace(/'/g, "\\\'")}')" 
                                    class="px-4 py-2 bg-gradient-to-r from-red-100 to-red-200 text-red-700 font-medium rounded-lg hover:from-red-200 hover:to-red-300 transform hover:-translate-y-0.5 transition-all duration-200">
                                <i class="fas fa-trash mr-1"></i>
                                Delete
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            container.innerHTML = `
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    ${challengeCards}
                </div>
            `;
        }

        function filterChallenges() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value;
            const sortBy = document.getElementById('sortBy').value;
            
            let filtered = currentChallenges.filter(challenge => {
                const matchesSearch = challenge.title.toLowerCase().includes(searchTerm) || 
                                    challenge.description.toLowerCase().includes(searchTerm);
                
                if (!matchesSearch) return false;
                
                if (statusFilter) {
                    const now = new Date();
                    const startDate = new Date(challenge.start_date);
                    const endDate = new Date(challenge.end_date);
                    
                    let status = 'upcoming';
                    if (!challenge.is_active) {
                        status = 'inactive';
                    } else if (now >= startDate && now <= endDate) {
                        status = 'active';
                    } else if (now > endDate) {
                        status = 'completed';
                    }
                    
                    if (status !== statusFilter) return false;
                }
                
                return true;
            });
            
            // Sort challenges
            filtered.sort((a, b) => {
                switch (sortBy) {
                    case 'created_asc':
                        return new Date(a.created_at) - new Date(b.created_at);
                    case 'created_desc':
                        return new Date(b.created_at) - new Date(a.created_at);
                    case 'participants_desc':
                        return (b.participant_count || 0) - (a.participant_count || 0);
                    case 'end_date_asc':
                        return new Date(a.end_date) - new Date(b.end_date);
                    case 'title_asc':
                        return a.title.localeCompare(b.title);
                    default:
                        return new Date(b.created_at) - new Date(a.created_at);
                }
            });
            
            displayChallenges(filtered);
        }

        // Modal functions
        function openCreateChallengeModal() {
            const modal = document.getElementById('createChallengeModal');
            const wrapper = document.getElementById('createChallengeModal-wrapper');
            
            modal.classList.remove('hidden');
            setTimeout(() => {
                wrapper.classList.remove('scale-95', 'opacity-0');
                wrapper.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeCreateChallengeModal() {
            const modal = document.getElementById('createChallengeModal');
            const wrapper = document.getElementById('createChallengeModal-wrapper');
            
            wrapper.classList.remove('scale-100', 'opacity-100');
            wrapper.classList.add('scale-95', 'opacity-0');
            
            setTimeout(() => {
                modal.classList.add('hidden');
                document.getElementById('createChallengeForm').reset();
            }, 300);
        }

        async function viewChallengeDetails(challengeId) {
            const modal = document.getElementById('challengeDetailsModal');
            const content = document.getElementById('challengeDetailsContent');
            const wrapper = document.getElementById('challengeDetailsModal-wrapper');
            
            modal.classList.remove('hidden');
            setTimeout(() => {
                wrapper.classList.remove('scale-95', 'opacity-0');
                wrapper.classList.add('scale-100', 'opacity-100');
            }, 10);
            
            content.innerHTML = `
                <div class="flex items-center justify-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-600"></div>
                    <span class="ml-3 text-gray-600">Loading challenge details...</span>
                </div>
            `;
            
            try {
                const response = await fetch(`../backend/api/adminChallenges.php?action=get_details&challenge_id=${challengeId}`);
                const result = await response.json();
                
                if (result.success) {
                    const data = result.data;
                    const challenge = data.challenge;
                    const participants = data.participants;
                    const recentActivity = data.recent_activity;
                    
                    const completionRate = challenge.participant_count > 0 
                        ? Math.round((challenge.completion_count / challenge.participant_count) * 100) 
                        : 0;
                    
                    const statusColor = challenge.is_active ? 'green' : 'gray';
                    const statusText = challenge.is_active ? 'Active' : 'Inactive';
                    const statusIcon = challenge.is_active ? 'play' : 'pause';
                    
                    const startDate = new Date(challenge.start_date);
                    const endDate = new Date(challenge.end_date);
                    const today = new Date();
                    const isOngoing = today >= startDate && today <= endDate;
                    const isUpcoming = today < startDate;
                    const isCompleted = today > endDate;
                    
                    let timeStatus = '';
                    let timeColor = '';
                    if (isUpcoming) {
                        timeStatus = 'Upcoming';
                        timeColor = 'blue';
                    } else if (isOngoing) {
                        timeStatus = 'Ongoing';
                        timeColor = 'green';
                    } else {
                        timeStatus = 'Completed';
                        timeColor = 'gray';
                    }
                    
                    content.innerHTML = `
                        <div class="space-y-6">
                            <!-- Header -->
                            <div class="flex items-start justify-between">
                                <div>
                                    <h3 class="text-2xl font-bold text-gray-900 mb-2">${challenge.title}</h3>
                                    <div class="flex flex-wrap gap-2 mb-4">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-${statusColor}-100 text-${statusColor}-800">
                                            <i class="fas fa-${statusIcon} mr-1"></i>${statusText}
                                        </span>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-${timeColor}-100 text-${timeColor}-800">
                                            <i class="fas fa-clock mr-1"></i>${timeStatus}
                                        </span>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800">
                                            <i class="fas fa-tag mr-1"></i>${challenge.challenge_type}
                                        </span>
                                    </div>
                                </div>
                                <button onclick="closeChallengeDetailsModal()" 
                                        class="p-2 text-gray-400 hover:text-gray-600 transition-colors">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>

                            <!-- Description -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="text-lg font-semibold text-gray-900 mb-2">Description</h4>
                                <p class="text-gray-700">${challenge.description}</p>
                            </div>

                            <!-- Statistics Grid -->
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-lg p-4 text-center">
                                    <i class="fas fa-users text-blue-600 text-2xl mb-2"></i>
                                    <div class="text-2xl font-bold text-blue-900">${challenge.participant_count}</div>
                                    <div class="text-sm text-blue-700">Participants</div>
                                </div>
                                <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-lg p-4 text-center">
                                    <i class="fas fa-trophy text-green-600 text-2xl mb-2"></i>
                                    <div class="text-2xl font-bold text-green-900">${challenge.completion_count}</div>
                                    <div class="text-sm text-green-700">Completed</div>
                                </div>
                                <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 rounded-lg p-4 text-center">
                                    <i class="fas fa-percentage text-yellow-600 text-2xl mb-2"></i>
                                    <div class="text-2xl font-bold text-yellow-900">${completionRate}%</div>
                                    <div class="text-sm text-yellow-700">Success Rate</div>
                                </div>
                                <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-lg p-4 text-center">
                                    <i class="fas fa-leaf text-purple-600 text-2xl mb-2"></i>
                                    <div class="text-2xl font-bold text-purple-900">${challenge.eco_points_reward}</div>
                                    <div class="text-sm text-purple-700">Eco Points</div>
                                </div>
                            </div>

                            <!-- Challenge Info -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-4">
                                    <h4 class="text-lg font-semibold text-gray-900">Challenge Details</h4>
                                    <div class="space-y-3">
                                        <div class="flex items-center text-gray-600">
                                            <i class="fas fa-calendar-start w-5 text-center mr-3"></i>
                                            <span class="font-medium">Start Date:</span>
                                            <span class="ml-2">${startDate.toLocaleDateString()}</span>
                                        </div>
                                        <div class="flex items-center text-gray-600">
                                            <i class="fas fa-calendar-times w-5 text-center mr-3"></i>
                                            <span class="font-medium">End Date:</span>
                                            <span class="ml-2">${endDate.toLocaleDateString()}</span>
                                        </div>
                                        <div class="flex items-center text-gray-600">
                                            <i class="fas fa-bullseye w-5 text-center mr-3"></i>
                                            <span class="font-medium">Target:</span>
                                            <span class="ml-2">${challenge.target_value} ${challenge.unit}</span>
                                        </div>
                                        <div class="flex items-center text-gray-600">
                                            <i class="fas fa-user-plus w-5 text-center mr-3"></i>
                                            <span class="font-medium">Created:</span>
                                            <span class="ml-2">${new Date(challenge.created_at).toLocaleDateString()}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <h4 class="text-lg font-semibold text-gray-900">Recent Activity</h4>
                                    <div class="bg-gray-50 rounded-lg p-4 max-h-48 overflow-y-auto">
                                        ${recentActivity.length > 0 ? recentActivity.map(activity => `
                                            <div class="flex items-center justify-between py-2 border-b border-gray-200 last:border-b-0">
                                                <div class="flex items-center">
                                                    <div class="w-8 h-8 rounded-full bg-${activity.completed ? 'green' : 'blue'}-100 flex items-center justify-center mr-3">
                                                        <i class="fas fa-${activity.completed ? 'check' : 'clock'} text-${activity.completed ? 'green' : 'blue'}-600 text-xs"></i>
                                                    </div>
                                                    <div>
                                                        <div class="text-sm font-medium">${activity.first_name} ${activity.last_name}</div>
                                                        <div class="text-xs text-gray-500">${activity.completed ? 'Completed' : activity.progress + '% progress'}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        `).join('') : '<p class="text-gray-500 text-center py-4">No recent activity</p>'}
                                    </div>
                                </div>
                            </div>

                            <!-- Participants List -->
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-lg font-semibold text-gray-900">Participants (${participants.length})</h4>
                                </div>
                                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                                    <div class="max-h-64 overflow-y-auto">
                                        ${participants.length > 0 ? `
                                            <table class="w-full">
                                                <thead class="bg-gray-50">
                                                    <tr>
                                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Participant</th>
                                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Progress</th>
                                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Joined</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-200">
                                                    ${participants.map(participant => `
                                                        <tr>
                                                            <td class="px-4 py-3">
                                                                <div class="flex items-center">
                                                                    <div class="w-8 h-8 rounded-full bg-gradient-to-r from-green-400 to-blue-500 flex items-center justify-center text-white text-sm font-semibold mr-3">
                                                                        ${participant.first_name.charAt(0)}${participant.last_name.charAt(0)}
                                                                    </div>
                                                                    <div>
                                                                        <div class="text-sm font-medium">${participant.first_name} ${participant.last_name}</div>
                                                                        <div class="text-xs text-gray-500">${participant.email}</div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="px-4 py-3">
                                                                <div class="flex items-center">
                                                                    <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                                                                        <div class="bg-green-500 h-2 rounded-full" style="width: ${Math.min(participant.progress, 100)}%"></div>
                                                                    </div>
                                                                    <span class="text-sm font-medium">${participant.progress}%</span>
                                                                </div>
                                                            </td>
                                                            <td class="px-4 py-3">
                                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${participant.completed ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'}">
                                                                    <i class="fas fa-${participant.completed ? 'check-circle' : 'clock'} mr-1"></i>
                                                                    ${participant.completed ? 'Completed' : 'In Progress'}
                                                                </span>
                                                            </td>
                                                            <td class="px-4 py-3 text-sm text-gray-500">
                                                                ${new Date(participant.joined_at).toLocaleDateString()}
                                                            </td>
                                                        </tr>
                                                    `).join('')}
                                                </tbody>
                                            </table>
                                        ` : '<p class="text-gray-500 text-center py-8">No participants yet</p>'}
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex justify-end space-x-3 pt-6 border-t border-gray-200">
                                <button onclick="toggleChallengeStatus(${challenge.id}, ${challenge.is_active ? 0 : 1})" 
                                        class="px-6 py-3 bg-gradient-to-r from-${challenge.is_active ? 'orange' : 'green'}-100 to-${challenge.is_active ? 'orange' : 'green'}-200 text-${challenge.is_active ? 'orange' : 'green'}-700 font-medium rounded-xl hover:from-${challenge.is_active ? 'orange' : 'green'}-200 hover:to-${challenge.is_active ? 'orange' : 'green'}-300 transform hover:-translate-y-0.5 transition-all duration-200">
                                    <i class="fas fa-${challenge.is_active ? 'pause' : 'play'} mr-2"></i>
                                    ${challenge.is_active ? 'Deactivate' : 'Activate'}
                                </button>
                                <button onclick="closeChallengeDetailsModal()" 
                                        class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                                    <i class="fas fa-times mr-2"></i>Close
                                </button>
                            </div>
                        </div>
                    `;
                } else {
                    throw new Error(result.message || 'Failed to load challenge details');
                }
            } catch (error) {
                console.error('Error loading challenge details:', error);
                content.innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                        <p class="text-gray-600 text-lg mb-2">Error Loading Challenge Details</p>
                        <p class="text-sm text-gray-500 mb-6">${error.message}</p>
                        <button onclick="closeChallengeDetailsModal()" 
                                class="px-6 py-3 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 font-medium rounded-xl hover:from-gray-200 hover:to-gray-300 transform hover:-translate-y-0.5 transition-all duration-200 border border-gray-300">
                            <i class="fas fa-times mr-2"></i>Close
                        </button>
                    </div>
                `;
            }
        }

        function closeChallengeDetailsModal() {
            const modal = document.getElementById('challengeDetailsModal');
            const wrapper = document.getElementById('challengeDetailsModal-wrapper');
            
            wrapper.classList.remove('scale-100', 'opacity-100');
            wrapper.classList.add('scale-95', 'opacity-0');
            
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        async function toggleChallengeStatus(challengeId, newStatus) {
            try {
                const response = await fetch('../backend/api/adminChallenges.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'toggle_status',
                        challenge_id: challengeId,
                        is_active: newStatus
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert(`Challenge ${newStatus ? 'activated' : 'deactivated'} successfully!`, 'success');
                    loadChallenges();
                    // Close details modal if it's open
                    if (!document.getElementById('challengeDetailsModal').classList.contains('hidden')) {
                        closeChallengeDetailsModal();
                    }
                } else {
                    throw new Error(data.message || 'Failed to update challenge status');
                }
            } catch (error) {
                console.error('Error toggling challenge status:', error);
                showAlert('Error updating challenge status: ' + error.message, 'error');
            }
        }

        function confirmDeleteChallenge(challengeId, challengeTitle) {
            pendingAction = () => deleteChallenge(challengeId);
            
            document.getElementById('confirmTitle').textContent = 'Delete Challenge';
            document.getElementById('confirmMessage').innerHTML = `
                Are you sure you want to delete the challenge "<strong>${challengeTitle}</strong>"?<br>
                <span class="text-red-600 text-sm">This action cannot be undone and will remove all participant data.</span>
            `;
            
            const modal = document.getElementById('confirmModal');
            const wrapper = document.getElementById('confirmModal-wrapper');
            
            modal.classList.remove('hidden');
            setTimeout(() => {
                wrapper.classList.remove('scale-95', 'opacity-0');
                wrapper.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeConfirmModal() {
            const modal = document.getElementById('confirmModal');
            const wrapper = document.getElementById('confirmModal-wrapper');
            
            wrapper.classList.remove('scale-100', 'opacity-100');
            wrapper.classList.add('scale-95', 'opacity-0');
            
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

        async function deleteChallenge(challengeId) {
            try {
                const response = await fetch('../backend/api/adminChallenges.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        challenge_id: challengeId
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('Challenge deleted successfully!', 'success');
                    loadChallenges();
                } else {
                    throw new Error(data.message || 'Failed to delete challenge');
                }
            } catch (error) {
                console.error('Error deleting challenge:', error);
                showAlert('Error deleting challenge: ' + error.message, 'error');
            }
        }

        // Form submission
        document.getElementById('createChallengeForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = {
                title: document.getElementById('challengeTitle').value,
                description: document.getElementById('challengeDescription').value,
                start_date: document.getElementById('startDate').value,
                end_date: document.getElementById('endDate').value,
                challenge_type: document.getElementById('challengeType').value,
                unit: document.getElementById('challengeUnit').value,
                target_value: document.getElementById('targetValue').value,
                eco_points_reward: document.getElementById('ecoPoints').value,
                is_active: document.getElementById('isActive').checked ? 1 : 0
            };
            
            try {
                const response = await fetch('../backend/api/adminChallenges.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'create',
                        ...formData
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('Challenge created successfully!', 'success');
                    closeCreateChallengeModal();
                    loadChallenges();
                } else {
                    throw new Error(data.message || 'Failed to create challenge');
                }
            } catch (error) {
                console.error('Error creating challenge:', error);
                showAlert('Error creating challenge: ' + error.message, 'error');
            }
        });

        // Alert system
        function showAlert(message, type = 'info') {
            const alertContainer = document.getElementById('alertContainer');
            const alertId = 'alert-' + Date.now();
            
            const bgColors = {
                success: 'from-green-500 to-emerald-600',
                error: 'from-red-500 to-red-600',
                warning: 'from-yellow-500 to-orange-600',
                info: 'from-blue-500 to-indigo-600'
            };
            
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-exclamation-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle'
            };
            
            const alertHtml = `
                <div id="${alertId}" class="bg-gradient-to-r ${bgColors[type]} text-white px-6 py-4 rounded-xl shadow-lg transform translate-x-full transition-all duration-300 max-w-md">
                    <div class="flex items-center">
                        <i class="fas ${icons[type]} mr-3 text-lg"></i>
                        <span class="font-medium">${message}</span>
                        <button onclick="dismissAlert('${alertId}')" class="ml-auto text-white hover:text-gray-200 focus:outline-none">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            `;
            
            alertContainer.insertAdjacentHTML('beforeend', alertHtml);
            const alertElement = document.getElementById(alertId);
            
            // Animate in
            setTimeout(() => {
                alertElement.classList.remove('translate-x-full');
                alertElement.classList.add('translate-x-0');
            }, 100);
            
            // Auto dismiss after 5 seconds
            setTimeout(() => {
                dismissAlert(alertId);
            }, 5000);
        }

        function dismissAlert(alertId) {
            const alertElement = document.getElementById(alertId);
            if (alertElement) {
                alertElement.classList.remove('translate-x-0');
                alertElement.classList.add('translate-x-full');
                
                setTimeout(() => {
                    alertElement.remove();
                }, 300);
            }
        }

        // Close modals with escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCreateChallengeModal();
                closeChallengeDetailsModal();
                closeConfirmModal();
            }
        });

        // Tab switching function
        function showTab(tabName) {
            // Update tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('border-eco-green', 'bg-green-50');
                btn.classList.add('border-transparent');
            });
            
            const activeTab = document.getElementById(`tab-${tabName}`);
            activeTab.classList.add('border-eco-green', 'bg-green-50');
            activeTab.classList.remove('border-transparent');
            
            // Show/hide sections
            if (tabName === 'approvals') {
                document.getElementById('approvalsSection').classList.remove('hidden');
                document.getElementById('challengesSection').classList.add('hidden');
                loadPendingApprovals();
            } else {
                document.getElementById('approvalsSection').classList.add('hidden');
                document.getElementById('challengesSection').classList.remove('hidden');
            }
        }

        // Load pending approvals
        async function loadPendingApprovals() {
            const container = document.getElementById('approvalsContainer');
            container.innerHTML = `
                <div class="flex items-center justify-center py-12">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-eco-green"></div>
                    <span class="ml-3 text-gray-600 text-lg">Loading pending approvals...</span>
                </div>
            `;
            
            try {
                const response = await fetch('../backend/api/adminChallengeApprovals.php?action=get_pending');
                const data = await response.json();
                
                console.log('API Response:', data); // Debug log
                
                if (data.success) {
                    // Ensure data.data is an array
                    const approvals = Array.isArray(data.data) ? data.data : [];
                    displayPendingApprovals(approvals);
                } else {
                    throw new Error(data.message || 'Failed to load approvals');
                }
            } catch (error) {
                console.error('Error loading approvals:', error);
                container.innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                        <p class="text-red-600 text-lg">Error loading approvals: ${error.message}</p>
                        <button onclick="loadPendingApprovals()" 
                                class="mt-4 px-6 py-3 bg-eco-green text-white font-medium rounded-xl hover:bg-emerald-700 transition-all">
                            <i class="fas fa-refresh mr-2"></i>Retry
                        </button>
                    </div>
                `;
            }
        }

        // Display pending approvals
        function displayPendingApprovals(approvals) {
            const container = document.getElementById('approvalsContainer');
            
            if (approvals.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-check-circle text-green-300 text-6xl mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">All Caught Up!</h3>
                        <p class="text-gray-500">No pending approvals at the moment.</p>
                    </div>
                `;
                return;
            }
            
            const html = approvals.map(approval => `
                <div class="border border-gray-200 rounded-xl p-6 hover:shadow-lg transition-all duration-300 mb-4">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
                        <!-- User & Challenge Info -->
                        <div class="flex-1">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 bg-gradient-to-br from-eco-green to-emerald-600 rounded-full flex items-center justify-center text-white font-bold text-lg">
                                    ${approval.username.charAt(0).toUpperCase()}
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-bold text-lg text-gray-900">${approval.challenge_title}</h3>
                                    <p class="text-sm text-gray-600 mt-1">
                                        <i class="fas fa-user mr-1 text-eco-green"></i>
                                        ${approval.username} (${approval.email})
                                    </p>
                                    <div class="flex items-center gap-4 mt-3">
                                        <span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full">
                                            <i class="fas fa-chart-line mr-1"></i>
                                            Progress: ${approval.progress}%
                                        </span>
                                        <span class="px-3 py-1 bg-yellow-100 text-yellow-700 text-xs font-semibold rounded-full">
                                            <i class="fas fa-coins mr-1"></i>
                                            ${approval.eco_points_reward} Points
                                        </span>
                                        ${approval.completed_at ? `
                                        <span class="text-xs text-gray-500">
                                            <i class="fas fa-clock mr-1"></i>
                                            ${new Date(approval.completed_at).toLocaleDateString()}
                                        </span>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                            
                            ${approval.notes ? `
                                <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                                    <p class="text-sm text-gray-700">
                                        <i class="fas fa-comment mr-2 text-gray-500"></i>
                                        <strong>Notes:</strong> ${approval.notes}
                                    </p>
                                </div>
                            ` : ''}
                        </div>
                        
                        <!-- Proof Display -->
                        <div class="lg:w-64">
                            ${approval.proof_url ? `
                                <p class="text-xs font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-${approval.proof_type === 'image' ? 'image' : 'video'} mr-1 text-eco-green"></i>
                                    Uploaded Proof:
                                </p>
                                ${approval.proof_type === 'image' ? `
                                    <img src="../public/${approval.proof_url}" 
                                         alt="Proof" 
                                         class="w-full h-48 object-cover rounded-lg border-2 border-gray-200 cursor-pointer hover:border-eco-green transition-all"
                                         onclick="window.open('../public/${approval.proof_url}', '_blank')">
                                ` : `
                                    <video controls 
                                           class="w-full h-48 object-cover rounded-lg border-2 border-gray-200">
                                        <source src="../public/${approval.proof_url}" type="video/mp4">
                                        Your browser does not support the video tag.
                                    </video>
                                `}
                                <p class="text-xs text-gray-500 mt-2 text-center">
                                    Click to view full size
                                </p>
                            ` : `
                                <div class="w-full h-48 bg-yellow-50 border-2 border-dashed border-yellow-300 rounded-lg flex flex-col items-center justify-center">
                                    <i class="fas fa-exclamation-triangle text-yellow-500 text-3xl mb-2"></i>
                                    <p class="text-sm font-semibold text-yellow-700">No Proof Uploaded</p>
                                    <p class="text-xs text-yellow-600 mt-1 px-4 text-center">This is an old submission without proof</p>
                                </div>
                            `}
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex gap-3 mt-6 pt-6 border-t border-gray-200">
                        <button onclick="handleApproval(${approval.id}, 'approve')" 
                                class="flex-1 px-6 py-3 bg-gradient-to-r from-green-500 to-green-600 text-white font-semibold rounded-xl hover:from-green-600 hover:to-green-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                            <i class="fas fa-check-circle mr-2"></i>
                            Approve & Award Points
                        </button>
                        <button onclick="handleApproval(${approval.id}, 'reject')" 
                                class="flex-1 px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-xl hover:from-red-600 hover:to-red-700 transform hover:-translate-y-0.5 transition-all duration-200 shadow-lg hover:shadow-xl">
                            <i class="fas fa-times-circle mr-2"></i>
                            Reject Submission
                        </button>
                    </div>
                </div>
            `).join('');
            
            container.innerHTML = html;
        }

        // Handle approval/rejection
        async function handleApproval(participationId, action) {
            if (action === 'approve') {
                if (!confirm('Are you sure you want to approve this submission? Points will be awarded to the user.')) {
                    return;
                }
                processApproval(participationId, action, null);
            } else {
                // For rejection, open modal for reason
                openRejectionModal(participationId);
            }
        }

        // Open rejection modal
        function openRejectionModal(participationId) {
            pendingRejectionId = participationId;
            document.getElementById('rejectionReason').value = '';
            
            const modal = document.getElementById('rejectionModal');
            const wrapper = document.getElementById('rejectionModal-wrapper');
            
            modal.classList.remove('hidden');
            setTimeout(() => {
                wrapper.classList.remove('scale-95', 'opacity-0');
                wrapper.classList.add('scale-100', 'opacity-100');
                document.getElementById('rejectionReason').focus();
            }, 10);
        }

        // Close rejection modal
        function closeRejectionModal() {
            const modal = document.getElementById('rejectionModal');
            const wrapper = document.getElementById('rejectionModal-wrapper');
            
            wrapper.classList.remove('scale-100', 'opacity-100');
            wrapper.classList.add('scale-95', 'opacity-0');
            
            setTimeout(() => {
                modal.classList.add('hidden');
                pendingRejectionId = null;
                document.getElementById('rejectionReason').value = '';
            }, 300);
        }

        // Process approval/rejection
        async function processApproval(participationId, action, reason) {
            try {
                const requestBody = {
                    action: action,
                    participation_id: participationId
                };
                
                // Add reason only for rejection
                if (action === 'reject' && reason) {
                    requestBody.reason = reason;
                }
                
                const response = await fetch('../backend/api/adminChallengeApprovals.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(requestBody)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert(
                        action === 'approve' ? 'Approved successfully! Points awarded.' : 'Submission rejected.',
                        'success'
                    );
                    loadPendingApprovals(); // Reload the list
                    
                    // Update pending count in header
                    location.reload(); // Reload to update stats
                } else {
                    throw new Error(data.message || 'Action failed');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error: ' + error.message, 'error');
            }
        }
    </script>
</body>
</html>