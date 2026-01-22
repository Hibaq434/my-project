<?php
// Start session to check authentication
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = "Eco Community";
$isLoggedIn = isset($_SESSION['user_id']);
$additionalHead = '
    <style>
        .community-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: visible;
        }
        .community-card > * {
            position: relative;
            z-index: 1;
        }
        .community-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(59, 130, 246, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
            z-index: 0;
        }
        .community-card:hover::before {
            opacity: 1;
        }
        .community-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.15);
        }
        .eco-card {
            @apply bg-white rounded-2xl shadow-lg border border-gray-100 hover:shadow-xl transition-all duration-300;
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }
        .animate-slide-in-left {
            animation: slideInLeft 0.6s ease-out forwards;
        }
        .stagger-animation {
            animation: fadeInUp 0.6s ease-out forwards;
            animation-delay: calc(var(--i, 0) * 0.1s);
        }
        .animate-bounce-in {
            animation: bounceIn 0.6s ease-out forwards;
        }
        .animate-slide-down {
            animation: slideDown 0.3s ease-out forwards;
        }
        .animate-pulse-heart {
            animation: pulseHeart 0.3s ease-out forwards;
        }
        @keyframes fadeInUp {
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
        @keyframes bounceIn {
            0% {
                opacity: 0;
                transform: scale(0.3);
            }
            50% {
                opacity: 1;
                transform: scale(1.05);
            }
            70% {
                transform: scale(0.9);
            }
            100% {
                transform: scale(1);
            }
        }
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
                max-height: 0;
            }
            to {
                opacity: 1;
                transform: translateY(0);
                max-height: 500px;
            }
        }
        @keyframes pulseHeart {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.3);
            }
            100% {
                transform: scale(1);
            }
        }
        @keyframes fadeOut {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(20px);
            }
        }
        .comment-section {
            display: none;
            opacity: 0;
            transform: scaleY(0);
            transform-origin: top;
            transition: all 0.3s ease-out;
        }
        .comment-section.open {
            display: block;
            opacity: 1;
            transform: scaleY(1);
        }
        .comment-input-area {
            background: linear-gradient(to bottom, #f9fafb, #ffffff);
            border-radius: 12px;
            padding: 16px;
            margin-top: 12px;
        }
        .like-btn {
            transition: all 0.2s ease;
            cursor: pointer;
            position: relative;
            z-index: 10;
        }
        .like-btn:hover {
            transform: scale(1.1);
        }
        .like-btn.liked {
            color: #ef4444;
            transform: scale(1.1);
        }
        button {
            position: relative;
            z-index: 10;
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
                <h1 class="text-4xl font-bold text-gray-900 mb-2">Eco Community 🌍</h1>
                <p class="text-gray-600 text-lg">Connect with eco-warriors worldwide and share your green journey</p>
            </div>
            <?php if ($isLoggedIn): ?>
            <div class="mt-6 lg:mt-0 flex space-x-4">
                <button onclick="openShareModal()" class="bg-primary hover:bg-primary-dark text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg transition-all duration-300">
                    <i class="fas fa-plus mr-2"></i>Create Post
                </button>
                <button onclick="loadCommunityData()" class="bg-secondary hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg transition-all duration-300">
                    <i class="fas fa-sync-alt mr-2"></i>Refresh
                </button>
            </div>
            <?php else: ?>
            <div class="mt-6 lg:mt-0">
                <a href="login.php" class="bg-primary hover:bg-primary-dark text-white px-6 py-3 rounded-lg font-semibold transform hover:scale-105 shadow-lg transition-all duration-300">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login to Participate
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Community Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="community-card eco-card p-6 text-center animate-slide-in-left stagger-animation cursor-pointer hover:shadow-lg transition-all duration-300" style="--i: 1;" onclick="showAllPosts()">
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-newspaper text-blue-600 text-2xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-blue-600" id="totalPosts">-</h3>
            <p class="text-gray-600 text-sm">Total Posts</p>
        </div>
        
        <div class="community-card eco-card p-6 text-center animate-slide-in-left stagger-animation cursor-pointer hover:shadow-lg transition-all duration-300" style="--i: 2;" onclick="showAnnouncements()">
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-bullhorn text-green-600 text-2xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-green-600" id="totalAnnouncements">-</h3>
            <p class="text-gray-600 text-sm">Announcements</p>
        </div>
        
        <div class="community-card eco-card p-6 text-center animate-slide-in-left stagger-animation cursor-pointer hover:shadow-lg transition-all duration-300" style="--i: 3;" onclick="showMostLiked()">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-heart text-red-500 text-2xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-red-600" id="totalLikes">-</h3>
            <p class="text-gray-600 text-sm">Total Likes</p>
        </div>
        
        <div class="community-card eco-card p-6 text-center animate-slide-in-left stagger-animation cursor-pointer hover:shadow-lg transition-all duration-300" style="--i: 4;" onclick="showMostCommented()">
            <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-comments text-purple-600 text-2xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-purple-600" id="totalComments">-</h3>
            <p class="text-gray-600 text-sm">Total Comments</p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="mb-8 animate-fade-in-up">
        <div class="eco-card p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
                <h3 class="text-lg font-semibold text-gray-900">Community Posts</h3>
                <div class="flex items-center space-x-4">
                    <select id="categoryFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        <option value="">All Categories</option>
                        <option value="tips">💡 Tips</option>
                        <option value="success">🏆 Success Stories</option>
                        <option value="challenge">🎯 Challenges</option>
                        <option value="discussion">� Discussion</option>
                        <option value="question">❓ Questions</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Community Feed -->
    <div class="space-y-6" id="communityFeed">
        <!-- Loading state -->
        <div class="text-center py-12" id="loadingState">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
            <p class="mt-2 text-gray-600">Loading community posts...</p>
        </div>
    </div>
    
    <!-- Load More Button -->
    <div class="text-center mt-8" id="loadMoreSection" style="display: none;">
        <button onclick="loadMorePosts()" id="loadMoreBtn" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-medium transition-all duration-300 transform hover:scale-105">
            <i class="fas fa-plus mr-2"></i>Load More Posts
        </button>
    </div>
</div>

<!-- Create Post Modal -->
<?php if ($isLoggedIn): ?>
<div id="shareModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-8 animate-fade-in-up transform scale-95 opacity-0 transition-all duration-300" id="shareModalContent">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-2xl font-bold text-gray-900">Create Community Post</h3>
            <button onclick="closeShareModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="shareStoryForm" class="space-y-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Post Title</label>
                <input type="text" name="title" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="What would you like to share?" required>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                <select name="category" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    <option value="">Select a category</option>
                    <option value="success">🏆 Success Story</option>
                    <option value="tips">💡 Eco Tip</option>
                    <option value="question">❓ Question</option>
                    <option value="discussion">💬 Discussion</option>
                    <option value="challenge">🎯 Challenge</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Your Post</label>
                <textarea name="content" rows="6" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Share your thoughts with the community..." required></textarea>
            </div>
            
            <div class="flex space-x-4 pt-4">
                <button type="button" onclick="closeShareModal()" class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300">
                    Cancel
                </button>
                <button type="submit" class="flex-1 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all duration-300 font-semibold">
                    <i class="fas fa-plus mr-2"></i>Create Post
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteCommentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-8 animate-fade-in-up transform scale-95 opacity-0 transition-all duration-300" id="deleteCommentModalContent">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-trash-alt text-red-600 text-2xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Delete Comment?</h3>
            <p class="text-gray-600">Are you sure you want to delete this comment? This action cannot be undone.</p>
        </div>
        
        <div class="flex space-x-4">
            <button onclick="closeDeleteCommentModal()" class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300 font-semibold">
                Cancel
            </button>
            <button onclick="confirmDeleteComment()" class="flex-1 px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-all duration-300 font-semibold">
                <i class="fas fa-trash mr-2"></i>Delete
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Community page functionality
let feedData = [];
let currentPage = 1;
let totalPages = 1;
let isLoading = false;
let currentCategory = '';

document.addEventListener('DOMContentLoaded', function() {
    loadCommunityData();
    initializeFilters();
});

async function loadCommunityData() {
    if (isLoading) return;
    isLoading = true;
    
    const loadingState = document.getElementById('loadingState');
    if (loadingState && currentPage === 1) {
        loadingState.style.display = 'block';
    }
    
    try {
        const params = new URLSearchParams({
            action: 'get_posts',
            page: currentPage,
            limit: 10
        });
        
        if (currentCategory) {
            params.append('category', currentCategory);
        }
        
        const response = await fetch(`../backend/api/community.php?${params}`);
        const result = await response.json();
        
        if (result.success) {
            const posts = result.data.posts || [];
            const stats = result.data.stats || {};
            const pagination = result.data.pagination || {};
            
            if (currentPage === 1) {
                feedData = posts;
                renderCommunityFeed(posts);
                updateStats(stats);
            } else {
                feedData = [...feedData, ...posts];
                appendPosts(posts);
            }
            
            currentPage = pagination.current_page || 1;
            totalPages = pagination.total_pages || 1;
            
            // Show/hide load more button
            const loadMoreSection = document.getElementById('loadMoreSection');
            const loadMoreBtn = document.getElementById('loadMoreBtn');
            if (loadMoreSection && loadMoreBtn) {
                if (currentPage < totalPages) {
                    loadMoreSection.style.display = 'block';
                    loadMoreBtn.disabled = false;
                    loadMoreBtn.innerHTML = '<i class="fas fa-plus mr-2"></i>Load More Posts';
                } else {
                    if (posts.length > 0) {
                        loadMoreSection.style.display = 'block';
                        loadMoreBtn.disabled = true;
                        loadMoreBtn.innerHTML = 'All posts loaded';
                    } else {
                        loadMoreSection.style.display = 'none';
                    }
                }
            }
        }
    } catch (error) {
        console.error('Error loading community data:', error);
        renderEmptyState('Error loading posts. Please try again.');
    } finally {
        isLoading = false;
        if (loadingState) {
            loadingState.style.display = 'none';
        }
    }
}

function updateStats(stats) {
    const totalPosts = document.getElementById('totalPosts');
    const totalAnnouncements = document.getElementById('totalAnnouncements');
    const totalLikes = document.getElementById('totalLikes');
    const totalComments = document.getElementById('totalComments');
    
    if (totalPosts) totalPosts.textContent = stats.total_posts || 0;
    if (totalAnnouncements) totalAnnouncements.textContent = stats.total_announcements || 0;
    if (totalLikes) totalLikes.textContent = stats.total_likes || 0;
    if (totalComments) totalComments.textContent = stats.total_comments || 0;
}

function renderCommunityFeed(posts) {
    const feed = document.getElementById('communityFeed');
    
    if (posts.length === 0) {
        renderEmptyState();
        return;
    }
    
    feed.innerHTML = posts.map((post, index) => createPostHTML(post, index)).join('');
    
    // Track views for initially loaded posts
    <?php if ($isLoggedIn): ?>
    posts.forEach(post => trackPostView(post.id));
    <?php endif; ?>
}

function appendPosts(posts) {
    const feed = document.getElementById('communityFeed');
    const newPostsHTML = posts.map((post, index) => createPostHTML(post, feedData.length - posts.length + index)).join('');
    feed.insertAdjacentHTML('beforeend', newPostsHTML);
    
    // Track views for newly loaded posts
    <?php if ($isLoggedIn): ?>
    posts.forEach(post => trackPostView(post.id));
    <?php endif; ?>
}

// Track post view
<?php if ($isLoggedIn): ?>
async function trackPostView(postId) {
    try {
        const response = await fetch('../backend/api/community.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'track_view',
                post_id: postId
            })
        });
        
        const result = await response.json();
        
        if (result.success && result.data.view_count !== undefined) {
            // Update the view count in the UI
            const viewCountElement = document.getElementById(`view-count-${postId}`);
            if (viewCountElement) {
                viewCountElement.textContent = result.data.view_count;
            }
        }
    } catch (error) {
        // Silently fail - view tracking is not critical
        console.debug('View tracking failed:', error);
    }
}
<?php endif; ?>

function createPostHTML(post, index) {
    const createdDate = new Date(post.created_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    const isAnnouncement = post.is_announcement == 1;
    const authorName = post.author || `${post.first_name || ''} ${post.last_name || ''}`.trim() || post.username || 'Anonymous';
    
    return `
    <div class="community-card eco-card p-6 animate-fade-in-up stagger-animation" style="--i: ${(index % 10) + 1};" data-post-id="${post.id}">
        ${isAnnouncement ? `
            <div class="bg-gradient-to-r from-yellow-400 to-orange-500 text-white px-4 py-2 rounded-full text-sm font-semibold inline-flex items-center mb-4 animate-bounce-in">
                <i class="fas fa-bullhorn mr-2"></i>
                Official Announcement
            </div>
        ` : ''}
        
        <!-- Post Header -->
        <div class="flex items-start space-x-4 mb-4">
            <div class="w-12 h-12 bg-gradient-to-br from-primary to-primary-dark rounded-full flex items-center justify-center flex-shrink-0 shadow-md">
                <span class="text-white font-bold text-lg">${authorName.charAt(0).toUpperCase()}</span>
            </div>
            <div class="flex-1">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="font-semibold text-gray-900 text-lg">${authorName}</h4>
                        <p class="text-sm text-gray-600 flex items-center">
                            <i class="fas fa-clock mr-1"></i>
                            ${createdDate}
                        </p>
                    </div>
                    <span class="text-xs px-3 py-1 bg-${getCategoryColor(post.category)}-100 text-${getCategoryColor(post.category)}-600 rounded-full border border-${getCategoryColor(post.category)}-200 font-semibold">
                        ${getCategoryIcon(post.category)} ${post.category.charAt(0).toUpperCase() + post.category.slice(1)}
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Post Content -->
        <div class="mb-6">
            <h3 class="text-xl font-bold text-gray-900 mb-3 leading-tight">${escapeHtml(post.title)}</h3>
            <div class="text-gray-700 leading-relaxed" style="white-space: pre-line;">${escapeHtml(post.content)}</div>
        </div>
        
        <!-- Engagement Bar -->
        <div class="flex items-center justify-between py-4 border-t border-gray-100">
            <div class="flex items-center space-x-6">
                <!-- Like Button -->
                <button onclick="likePost(${post.id}, this)" class="like-btn flex items-center space-x-2 transition-all duration-200 group ${post.user_liked ? 'text-red-500' : 'text-gray-600 hover:text-red-500'} ${<?php echo $isLoggedIn ? 'true' : 'false'; ?> ? '' : 'opacity-50 cursor-not-allowed'}" ${<?php echo $isLoggedIn ? 'true' : 'false'; ?> ? '' : 'disabled'}>
                    <div class="relative">
                        <i class="fas fa-heart text-lg ${post.user_liked ? 'text-red-500' : ''} group-hover:animate-pulse-heart"></i>
                        <div class="absolute -top-1 -right-1 w-3 h-3 bg-red-500 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-200"></div>
                    </div>
                    <span class="font-semibold">${post.likes_count || 0}</span>
                </button>
                
                <!-- Comment Button -->
                <button onclick="toggleComments(${post.id})" id="comment-btn-${post.id}" class="flex items-center space-x-2 text-gray-600 hover:text-blue-500 transition-all duration-200 group" title="View and add comments">
                    <i class="fas fa-comment text-lg group-hover:scale-110 transition-transform duration-200"></i>
                    <span class="font-semibold">${post.comments_count || 0}</span>
                    <span class="text-xs hidden group-hover:inline-block ml-1">Comments</span>
                </button>
                
                <!-- Share Button -->
                <button onclick="sharePost(${post.id})" class="flex items-center space-x-2 text-gray-600 hover:text-green-500 transition-all duration-200 group">
                    <i class="fas fa-share text-lg group-hover:scale-110 transition-transform duration-200"></i>
                    <span class="font-semibold">Share</span>
                </button>
            </div>
            
            <div class="text-sm text-gray-500">
                <i class="fas fa-eye mr-1"></i>
                <span id="view-count-${post.id}">${post.view_count || 0}</span> ${(post.view_count || 0) === 1 ? 'view' : 'views'}
            </div>
        </div>
        
        <!-- Comments Section -->
        <div class="comment-section" id="comments-${post.id}">
            <div class="pt-4 border-t border-gray-200 bg-gray-50 rounded-b-xl px-4 pb-4 -mx-6 -mb-6 mt-4">
                <!-- Comments Header -->
                <div class="flex items-center justify-between mb-4">
                    <h4 class="font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-comments text-blue-500 mr-2"></i>
                        Comments (<span id="comments-count-${post.id}">${post.comments_count || 0}</span>)
                    </h4>
                    <button onclick="toggleComments(${post.id})" class="text-gray-500 hover:text-gray-700 text-sm">
                        <i class="fas fa-times"></i> Close
                    </button>
                </div>
                
                <!-- Comments List -->
                <div class="space-y-3 mb-4 max-h-96 overflow-y-auto" id="comments-list-${post.id}">
                    <!-- Comments will be loaded here -->
                </div>
                
                <!-- Add Comment Form (for logged in users) -->
                ${<?php echo $isLoggedIn ? 'true' : 'false'; ?> ? `
                <div class="comment-input-area">
                    <form onsubmit="addComment(event, ${post.id})" class="space-y-3">
                        <div class="flex items-start space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-primary to-primary-dark rounded-full flex items-center justify-center flex-shrink-0 shadow-md">
                                <i class="fas fa-user text-white text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <textarea 
                                    name="comment" 
                                    rows="3" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent resize-none shadow-sm" 
                                    placeholder="Write your comment here... ✍️" 
                                    required
                                ></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-6 py-2.5 bg-primary text-white font-semibold rounded-lg hover:bg-primary-dark transition-all duration-200 shadow-md hover:shadow-lg transform hover:scale-105">
                                <i class="fas fa-paper-plane mr-2"></i>
                                Post Comment
                            </button>
                        </div>
                    </form>
                </div>
                ` : `
                <div class="comment-input-area text-center py-6">
                    <i class="fas fa-lock text-gray-400 text-3xl mb-3"></i>
                    <p class="text-gray-600 mb-4 font-medium">Join the conversation!</p>
                    <a href="login.php" class="inline-flex items-center px-6 py-3 bg-primary text-white font-semibold rounded-lg hover:bg-primary-dark transition-all duration-200 shadow-md hover:shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Login to Comment
                    </a>
                </div>
                `}
            </div>
        </div>
    </div>
    `;
}

function renderEmptyState(message = null) {
    const feed = document.getElementById('communityFeed');
    const defaultMessage = currentCategory ? 
        `No posts found in the "${currentCategory}" category.` :
        'No community posts yet. Be the first to share!';
    
    feed.innerHTML = `
        <div class="text-center py-12">
            <div class="text-6xl mb-4">🌱</div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">${message || defaultMessage}</h3>
            <p class="text-gray-600 mb-6">Start connecting with fellow eco-warriors by sharing your story.</p>
            ${<?php echo $isLoggedIn ? 'true' : 'false'; ?> ? 
                '<button onclick="openShareModal()" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-primary-dark transition-all duration-300">Share Your Story</button>' :
                '<a href="login.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-primary-dark transition-all duration-300 inline-block">Login to Share Posts</a>'
            }
        </div>
    `;
}

function initializeFilters() {
    const categoryFilter = document.getElementById('categoryFilter');
    if (categoryFilter) {
        categoryFilter.addEventListener('change', function() {
            currentCategory = this.value;
            currentPage = 1;
            loadCommunityData();
        });
    }
}

function getCategoryColor(category) {
    const colors = {
        'success': 'green',
        'tips': 'blue',
        'question': 'yellow',
        'challenge': 'purple',
        'discussion': 'indigo'
    };
    return colors[category] || 'gray';
}

function getCategoryIcon(category) {
    const icons = {
        'success': '🏆',
        'tips': '💡',
        'question': '❓',
        'challenge': '🎯',
        'discussion': '💬'
    };
    return icons[category] || '📝';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function openShareModal() {
    <?php if (!$isLoggedIn): ?>
        showNotification('Please log in to create posts', 'error');
        setTimeout(() => {
            window.location.href = 'login.php';
        }, 2000);
        return;
    <?php endif; ?>
    
    const modal = document.getElementById('shareModal');
    const content = document.getElementById('shareModalContent');
    
    if (modal && content) {
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }
}

function closeShareModal() {
    const modal = document.getElementById('shareModal');
    const content = document.getElementById('shareModalContent');
    
    if (modal && content) {
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }
}

function loadMorePosts() {
    if (currentPage < totalPages) {
        currentPage++;
        loadCommunityData();
    }
}

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    const colors = {
        success: 'bg-green-500 border-green-400',
        error: 'bg-red-500 border-red-400',
        info: 'bg-blue-500 border-blue-400',
        warning: 'bg-yellow-500 border-yellow-400'
    };
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        info: 'fa-info-circle',
        warning: 'fa-exclamation-triangle'
    };
    
    notification.className = `fixed top-4 right-4 px-6 py-4 rounded-xl text-white z-50 ${colors[type]} border-l-4 shadow-2xl transform translate-x-full transition-all duration-500 max-w-sm`;
    notification.innerHTML = `
        <div class="flex items-start space-x-3">
            <i class="fas ${icons[type]} text-xl flex-shrink-0 mt-0.5"></i>
            <div class="flex-1">
                <p class="font-semibold text-sm leading-tight">${message}</p>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="text-white/80 hover:text-white transition-colors">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
        notification.classList.add('translate-x-0');
    }, 100);
    
    // Auto dismiss
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 500);
    }, 4000);
}

// Handle create post form submission
<?php if ($isLoggedIn): ?>
document.getElementById('shareStoryForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const postData = {
        action: 'create_post',
        title: formData.get('title'),
        category: formData.get('category'),
        content: formData.get('content')
    };
    
    try {
        const response = await fetch('../backend/api/community.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(postData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            closeShareModal();
            currentPage = 1;
            loadCommunityData();
            showNotification('Post created successfully!', 'success');
            e.target.reset();
        } else {
            showNotification(result.message || 'Failed to create post', 'error');
        }
    } catch (error) {
        console.error('Error creating post:', error);
        showNotification('Network error. Please try again.', 'error');
    }
});
<?php endif; ?>

// Interactive functions for posts
async function likePost(postId, buttonElement) {
    <?php if (!$isLoggedIn): ?>
        showNotification('Please log in to like posts', 'error');
        return;
    <?php endif; ?>
    
    // Add immediate visual feedback
    buttonElement.classList.add('liked');
    const heartIcon = buttonElement.querySelector('i');
    heartIcon.style.animation = 'pulseHeart 0.3s ease-out';
    
    try {
        const response = await fetch('../backend/api/community.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'like_post', post_id: postId })
        });
        
        const result = await response.json();
        if (result.success) {
            // Update like count
            const countSpan = buttonElement.querySelector('span');
            let currentCount = parseInt(countSpan.textContent) || 0;
            
            if (result.data && result.data.liked) {
                countSpan.textContent = currentCount + 1;
                buttonElement.classList.add('liked');
                showNotification('Post liked! ❤️', 'success');
            } else {
                countSpan.textContent = Math.max(0, currentCount - 1);
                buttonElement.classList.remove('liked');
                showNotification('Like removed', 'info');
            }
            
            // Add bounce animation
            countSpan.style.animation = 'bounceIn 0.3s ease-out';
            setTimeout(() => {
                countSpan.style.animation = '';
            }, 300);
            
        } else {
            // Revert visual feedback on error
            buttonElement.classList.remove('liked');
            showNotification(result.message || 'Failed to like post', 'error');
        }
    } catch (error) {
        // Revert visual feedback on error
        buttonElement.classList.remove('liked');
        console.error('Error liking post:', error);
        showNotification('Network error. Please try again.', 'error');
    } finally {
        // Reset animation
        setTimeout(() => {
            heartIcon.style.animation = '';
        }, 300);
    }
}

async function toggleComments(postId) {
    console.log('Toggle comments called for post:', postId);
    
    const commentsSection = document.getElementById(`comments-${postId}`);
    const commentsList = document.getElementById(`comments-list-${postId}`);
    const commentBtn = document.getElementById(`comment-btn-${postId}`);
    
    console.log('Elements found:', {
        section: !!commentsSection,
        list: !!commentsList,
        button: !!commentBtn
    });
    
    if (!commentsSection || !commentsList) {
        console.error('Comments section not found for post:', postId);
        showNotification('Error: Comment section not found', 'error');
        return;
    }
    
    // Check if already open
    const isOpen = commentsSection.classList.contains('open');
    console.log('Is currently open:', isOpen);
    
    if (isOpen) {
        // Close comments
        commentsSection.classList.remove('open');
        if (commentBtn) {
            commentBtn.classList.remove('text-blue-500');
            commentBtn.classList.add('text-gray-600');
        }
        console.log('Comments closed');
        return;
    }
    
    // Open comments section
    console.log('Opening comments section');
    commentsSection.classList.add('open');
    
    if (commentBtn) {
        commentBtn.classList.remove('text-gray-600');
        commentBtn.classList.add('text-blue-500');
    }
    
    // Scroll to comments
    setTimeout(() => {
        commentsSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }, 300);
    
    // Load comments
    commentsList.innerHTML = `
        <div class="flex items-center justify-center py-8">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
            <span class="ml-3 text-gray-600 font-medium">Loading comments...</span>
        </div>
    `;
    
    try {
        console.log('Fetching comments from API...');
        const response = await fetch(`../backend/api/community.php?action=get_comments&post_id=${postId}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        console.log('API Response:', result);
        
        if (result.success && result.data) {
            const comments = result.data.comments || [];
            const currentUserId = result.data.current_user_id || null;
            
            if (comments.length > 0) {
                console.log(`Rendering ${comments.length} comments`);
                renderComments(postId, comments, currentUserId);
            } else {
                console.log('No comments found');
                commentsList.innerHTML = `
                    <div class="text-center py-8">
                        <div class="text-5xl mb-3">💬</div>
                        <p class="text-gray-600 font-medium mb-1">No comments yet</p>
                        <p class="text-sm text-gray-500">Be the first to share your thoughts!</p>
                    </div>
                `;
            }
        } else {
            console.log('No comments found');
            commentsList.innerHTML = `
                <div class="text-center py-8">
                    <div class="text-5xl mb-3">💬</div>
                    <p class="text-gray-600 font-medium mb-1">No comments yet</p>
                    <p class="text-sm text-gray-500">Be the first to share your thoughts!</p>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading comments:', error);
        commentsList.innerHTML = `
            <div class="text-center py-8 bg-red-50 rounded-lg">
                <i class="fas fa-exclamation-circle text-red-500 text-3xl mb-3"></i>
                <p class="text-red-600 font-medium mb-2">Error loading comments</p>
                <p class="text-sm text-gray-600 mb-3">${error.message}</p>
                <button onclick="loadCommentsAgain(${postId})" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors font-medium">
                    <i class="fas fa-redo mr-2"></i>Try Again
                </button>
            </div>
        `;
    }
}

// Helper function to retry loading comments
async function loadCommentsAgain(postId) {
    const commentsList = document.getElementById(`comments-list-${postId}`);
    if (commentsList) {
        commentsList.dataset.loaded = 'false';
        commentsList.innerHTML = '';
    }
    // Close and reopen to trigger load
    const commentsSection = document.getElementById(`comments-${postId}`);
    if (commentsSection) {
        commentsSection.classList.remove('open');
        commentsSection.style.maxHeight = '0';
        setTimeout(() => toggleComments(postId), 100);
    }
}

function renderComments(postId, comments, currentUserId = null) {
    const commentsList = document.getElementById(`comments-list-${postId}`);
    
    if (!comments || comments.length === 0) {
        commentsList.innerHTML = `
            <div class="text-center py-8">
                <div class="text-5xl mb-3">💬</div>
                <p class="text-gray-600 font-medium mb-1">No comments yet</p>
                <p class="text-sm text-gray-500">Be the first to share your thoughts!</p>
            </div>
        `;
        return;
    }
    
    commentsList.innerHTML = comments.map((comment, index) => {
        const commentDate = new Date(comment.created_at).toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        const authorName = comment.first_name && comment.last_name 
            ? `${comment.first_name} ${comment.last_name}`
            : comment.username || 'Anonymous';
        const isOwner = currentUserId && comment.user_id == currentUserId;
        
        return `
            <div class="flex space-x-3 bg-white rounded-lg p-3 shadow-sm hover:shadow-md transition-shadow duration-200 animate-slide-down group" style="animation-delay: ${index * 0.05}s;" data-comment-id="${comment.id}">
                <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-500 rounded-full flex items-center justify-center flex-shrink-0 shadow-md">
                    <span class="text-white font-bold text-sm">${authorName.charAt(0).toUpperCase()}</span>
                </div>
                <div class="flex-1">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-bold text-gray-900">${escapeHtml(authorName)}</span>
                        <div class="flex items-center space-x-2">
                            <span class="text-xs text-gray-500">
                                <i class="far fa-clock mr-1"></i>${commentDate}
                            </span>
                            ${isOwner ? `
                                <button onclick="deleteComment(${comment.id}, ${postId})" 
                                    class="opacity-0 group-hover:opacity-100 transition-opacity duration-200 text-red-500 hover:text-red-700 p-1" 
                                    title="Delete comment">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
                            ` : ''}
                        </div>
                    </div>
                    <p class="text-gray-700 text-sm leading-relaxed">${escapeHtml(comment.content)}</p>
                </div>
            </div>
        `;
    }).join('');
    
    // Update comment count display
    const countElement = document.getElementById(`comments-count-${postId}`);
    if (countElement) {
        countElement.textContent = comments.length;
    }
}

async function addComment(event, postId) {
    event.preventDefault();
    
    console.log('=== ADD COMMENT DEBUG ===');
    console.log('Post ID:', postId);
    
    const form = event.target;
    const textarea = form.querySelector('textarea[name="comment"]');
    const content = textarea.value.trim();
    
    console.log('Comment content:', content);
    
    if (!content) {
        showNotification('Please enter a comment', 'error');
        return;
    }
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalHTML = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Posting...';
    
    try {
        const apiUrl = '../backend/api/community.php';
        const payload = {
            action: 'add_comment',
            post_id: postId,
            content: content
        };
        
        console.log('API URL:', apiUrl);
        console.log('Payload:', payload);
        
        const response = await fetch(apiUrl, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });
        
        console.log('Response status:', response.status);
        console.log('Response ok:', response.ok);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const responseText = await response.text();
        console.log('Raw response:', responseText);
        
        let result;
        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            console.error('JSON parse error:', parseError);
            console.error('Response was:', responseText);
            throw new Error('Invalid JSON response from server');
        }
        
        console.log('Parsed result:', result);
        
        if (result.success) {
            // Clear the form
            textarea.value = '';
            
            // Show success message
            showNotification('Comment added successfully! 💬', 'success');
            
            // Update comment count in the post FIRST
            const postElement = document.querySelector(`[data-post-id="${postId}"]`);
            let newCount = 0;
            
            if (postElement) {
                const commentButton = postElement.querySelector('button[onclick*="toggleComments"]');
                if (commentButton) {
                    const countSpan = commentButton.querySelector('span');
                    let currentCount = parseInt(countSpan.textContent) || 0;
                    newCount = currentCount + 1;
                    countSpan.textContent = newCount;
                    countSpan.style.animation = 'bounceIn 0.3s ease-out';
                    setTimeout(() => countSpan.style.animation = '', 300);
                }
                
                // Also update the count in the comments header
                const commentsCountHeader = document.getElementById(`comments-count-${postId}`);
                if (commentsCountHeader) {
                    commentsCountHeader.textContent = newCount;
                }
            }
            
            // Reload comments to show the new one
            const commentsList = document.getElementById(`comments-list-${postId}`);
            if (commentsList) {
                commentsList.innerHTML = `
                    <div class="flex items-center justify-center py-4">
                        <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-primary"></div>
                        <span class="ml-2 text-gray-600">Refreshing comments...</span>
                    </div>
                `;
                
                // Fetch updated comments
                setTimeout(async () => {
                    try {
                        const commentsResponse = await fetch(`../backend/api/community.php?action=get_comments&post_id=${postId}`);
                        const commentsResult = await commentsResponse.json();
                        if (commentsResult.success && commentsResult.data) {
                            const comments = commentsResult.data.comments || [];
                            const currentUserId = commentsResult.data.current_user_id || null;
                            renderComments(postId, comments, currentUserId);
                        }
                    } catch (error) {
                        console.error('Error reloading comments:', error);
                    }
                }, 500);
            }
        } else {
            console.error('Server returned error:', result.message);
            showNotification(result.message || 'Failed to add comment', 'error');
        }
    } catch (error) {
        console.error('=== CATCH BLOCK ERROR ===');
        console.error('Error type:', error.name);
        console.error('Error message:', error.message);
        console.error('Error stack:', error.stack);
        showNotification(`Error: ${error.message}`, 'error');
    } finally {
        // Reset button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalHTML;
    }
}

async function sharePost(postId) {
    const postElement = document.querySelector(`[data-post-id="${postId}"]`);
    const postTitle = postElement ? postElement.querySelector('h3')?.textContent || 'Check out this eco post!' : 'Check out this eco post!';
    const shareUrl = `${window.location.origin}${window.location.pathname}?post=${postId}`;
    
    // Try native share API first (mobile devices)
    if (navigator.share) {
        try {
            await navigator.share({
                title: postTitle,
                text: 'Check out this amazing post from the Eco Community!',
                url: shareUrl
            });
            // Only show success if the share was not aborted
            // Note: If user completes the share, this line executes
            // If user cancels, it goes to catch block with AbortError
        } catch (error) {
            // User cancelled the share
            if (error.name === 'AbortError') {
                // Do nothing - user intentionally cancelled
                return;
            }
            // Other errors - fallback to clipboard
            console.error('Share failed:', error);
            await copyToClipboard(shareUrl);
        }
    } else {
        // Fallback to clipboard for desktop
        await copyToClipboard(shareUrl);
    }
}

// Helper function to copy to clipboard
async function copyToClipboard(text) {
    try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(text);
            showNotification('Link copied to clipboard! 📋', 'success');
        } else {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand('copy');
                showNotification('Link copied to clipboard! 📋', 'success');
            } catch (err) {
                console.error('Copy failed:', err);
                showNotification('Failed to copy link. Please copy manually.', 'error');
            }
            document.body.removeChild(textArea);
        }
    } catch (error) {
        console.error('Clipboard error:', error);
        showNotification('Failed to copy link. Please try again.', 'error');
    }
}

// Delete comment variables
let pendingDeleteCommentId = null;
let pendingDeletePostId = null;

// Delete comment function
function deleteComment(commentId, postId) {
    pendingDeleteCommentId = commentId;
    pendingDeletePostId = postId;
    openDeleteCommentModal();
}

function openDeleteCommentModal() {
    const modal = document.getElementById('deleteCommentModal');
    const content = document.getElementById('deleteCommentModalContent');
    
    if (modal && content) {
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }
}

function closeDeleteCommentModal() {
    const modal = document.getElementById('deleteCommentModal');
    const content = document.getElementById('deleteCommentModalContent');
    
    if (modal && content) {
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            modal.classList.add('hidden');
            pendingDeleteCommentId = null;
            pendingDeletePostId = null;
        }, 300);
    }
}

async function confirmDeleteComment() {
    if (!pendingDeleteCommentId || !pendingDeletePostId) {
        return;
    }
    
    const commentId = pendingDeleteCommentId;
    const postId = pendingDeletePostId;
    
    // Close modal
    closeDeleteCommentModal();
    
    try {
        const response = await fetch('../backend/api/community.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'delete_comment',
                comment_id: commentId
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Remove comment from UI with animation
            const commentElement = document.querySelector(`[data-comment-id="${commentId}"]`);
            if (commentElement) {
                commentElement.style.animation = 'fadeOut 0.3s ease-out';
                setTimeout(() => {
                    commentElement.remove();
                }, 300);
            }
            
            // Update comment count in the post
            const postElement = document.querySelector(`[data-post-id="${postId}"]`);
            if (postElement) {
                const commentButton = postElement.querySelector('button[onclick*="toggleComments"]');
                if (commentButton) {
                    const countSpan = commentButton.querySelector('span');
                    if (countSpan) {
                        let currentCount = parseInt(countSpan.textContent) || 0;
                        countSpan.textContent = Math.max(0, currentCount - 1);
                    }
                }
                
                // Update the count in comments header
                const commentsCountHeader = document.getElementById(`comments-count-${postId}`);
                if (commentsCountHeader) {
                    let currentCount = parseInt(commentsCountHeader.textContent) || 0;
                    commentsCountHeader.textContent = Math.max(0, currentCount - 1);
                }
            }
            
            showNotification('Comment deleted successfully! 🗑️', 'success');
            
            // If no comments left, show empty state
            const commentsList = document.getElementById(`comments-list-${postId}`);
            if (commentsList && commentsList.children.length === 0) {
                commentsList.innerHTML = `
                    <div class="text-center py-8">
                        <div class="text-5xl mb-3">💬</div>
                        <p class="text-gray-600 font-medium mb-1">No comments yet</p>
                        <p class="text-sm text-gray-500">Be the first to share your thoughts!</p>
                    </div>
                `;
            }
        } else {
            showNotification(result.message || 'Failed to delete comment', 'error');
        }
    } catch (error) {
        console.error('Error deleting comment:', error);
        showNotification('Network error. Please try again.', 'error');
    }
}

// Functions for stats card clicks
function showAllPosts() {
    currentCategory = '';
    currentPage = 1;
    showNotification('Showing all posts', 'info');
    loadCommunityData();
}

function showAnnouncements() {
    // Filter to show only announcements
    const announcements = feedData.filter(post => post.is_announcement == 1);
    renderCommunityFeed(announcements);
    showNotification(`Showing ${announcements.length} announcement(s)`, 'info');
}

async function showMostLiked() {
    try {
        const response = await fetch(`../backend/api/community.php?action=get_posts&page=1&limit=50`);
        const result = await response.json();
        
        if (result.success) {
            const mostLikedPosts = result.data.posts.sort((a, b) => b.likes_count - a.likes_count).slice(0, 10);
            renderCommunityFeed(mostLikedPosts);
            showNotification(`Showing top ${mostLikedPosts.length} most liked posts`, 'info');
        }
    } catch (error) {
        showNotification('Error loading most liked posts', 'error');
    }
}

async function showMostCommented() {
    try {
        const response = await fetch(`../backend/api/community.php?action=get_posts&page=1&limit=50`);
        const result = await response.json();
        
        if (result.success) {
            const mostCommentedPosts = result.data.posts.sort((a, b) => b.comments_count - a.comments_count).slice(0, 10);
            renderCommunityFeed(mostCommentedPosts);
            showNotification(`Showing top ${mostCommentedPosts.length} most commented posts`, 'info');
        }
    } catch (error) {
        showNotification('Error loading most commented posts', 'error');
    }
}
</script>

<?php include 'includes/footer.php'; ?>