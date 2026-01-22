<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Eco Tracker Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
    <style>
        /* Modern Sidebar Styles */
        :root {
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --primary-accent: #10b981;
            --primary-glow: rgba(16, 185, 129, 0.15);
        }

        .admin-sidebar {
            background-color: var(--sidebar-bg);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .nav-section-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            font-weight: 700;
            padding: 1.5rem 1rem 0.5rem;
        }

        .admin-nav-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            margin: 0.2rem 0.75rem;
            border-radius: 0.5rem;
            color: #94a3b8;
            font-weight: 500;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .admin-nav-item i {
            width: 1.25rem;
            font-size: 1.1rem;
            margin-right: 0.875rem;
            text-align: center;
            transition: transform 0.2s ease;
        }

        .admin-nav-item:hover {
            background-color: var(--sidebar-hover);
            color: #f8fafc;
        }

        .admin-nav-item:hover i {
            transform: translateX(2px);
            color: var(--primary-accent);
        }

        .admin-nav-item.active {
            background-color: var(--primary-glow);
            color: var(--primary-accent);
        }

        .admin-nav-item.active::before {
            content: "";
            position: absolute;
            left: -0.75rem;
            top: 0.5rem;
            bottom: 0.5rem;
            width: 4px;
            background-color: var(--primary-accent);
            border-radius: 0 4px 4px 0;
            box-shadow: 2px 0 8px var(--primary-glow);
        }

        .stats-card {
            background: white;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            border-color: var(--primary-accent);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        /* Custom scrollbar for sidebar */
        .admin-sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .admin-sidebar::-webkit-scrollbar-track {
            background: transparent;
        }
        .admin-sidebar::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 10px;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 font-sans">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside class="admin-sidebar w-64 min-h-screen flex flex-col hidden md:flex z-30">
            <div class="p-6">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-emerald-500 rounded-xl flex items-center justify-center shadow-lg shadow-emerald-500/20">
                        <i class="fas fa-leaf text-white text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-white font-bold text-lg tracking-tight">Eco Tracker</h1>
                        <span class="text-emerald-400 text-[10px] font-bold uppercase tracking-widest bg-emerald-400/10 px-1.5 py-0.5 rounded">Admin</span>
                    </div>
                </div>
            </div>
            
            <nav class="flex-1 overflow-y-auto pt-4">
                <div class="nav-section-label">Main Menu</div>
                <a href="dashboard.php" class="admin-nav-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>
                <a href="users.php" class="admin-nav-item">
                    <i class="fas fa-user-friends"></i>
                    <span>Users</span>
                </a>
                
                <div class="nav-section-label">Content</div>
                <a href="habits.php" class="admin-nav-item">
                    <i class="fas fa-seedling"></i>
                    <span>Habits</span>
                </a>
                <a href="challenges.php" class="admin-nav-item">
                    <i class="fas fa-trophy"></i>
                    <span>Challenges</span>
                </a>
                <a href="community.php" class="admin-nav-item">
                    <i class="fas fa-comments"></i>
                    <span>Community</span>
                </a>
                <a href="achievements.php" class="admin-nav-item">
                    <i class="fas fa-medal"></i>
                    <span>Achievements</span>
                </a>
                
                <div class="nav-section-label">System</div>
                <a href="contact.php" class="admin-nav-item">
                    <i class="fas fa-envelope-open-text"></i>
                    <span>Messages</span>
                </a>
                <a href="settings.php" class="admin-nav-item">
                    <i class="fas fa-sliders-h"></i>
                    <span>Settings</span>
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800">
                <a href="../public/dashboard.php" class="admin-nav-item text-blue-400 hover:bg-blue-400/10">
                    <i class="fas fa-external-link-alt"></i>
                    <span>View Portal</span>
                </a>
                <a href="../backend/auth/logout.php" class="admin-nav-item text-rose-400 hover:bg-rose-400/10">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Sign Out</span>
                </a>
            </div>
        </aside>
        
        <!-- Main content -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- Top navigation -->
            <header class="bg-white/80 backdrop-blur-md border-b border-slate-200 px-6 py-4 z-20">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <!-- Mobile menu button -->
                        <button id="mobile-menu-btn" class="md:hidden p-2 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h2 class="text-lg font-bold text-slate-800">
                            <?php echo isset($pageTitle) ? $pageTitle : 'Dashboard Overview'; ?>
                        </h2>
                    </div>
                    
                    <div class="flex items-center space-x-6">
                        <!-- Search Bar -->
                        <div class="relative hidden lg:block">
                            <div class="flex items-center bg-slate-100 rounded-full px-4 py-1.5 border border-transparent focus-within:border-emerald-500/30 focus-within:bg-white transition-all">
                                <i class="fas fa-search text-slate-400 text-sm"></i>
                                <input 
                                    type="text" 
                                    id="adminSearch" 
                                    placeholder="Search anything..." 
                                    class="bg-transparent border-none focus:outline-none text-sm ml-2 w-48 text-slate-600"
                                    autocomplete="off"
                                >
                            </div>
                            <!-- Search Results Dropdown -->
                            <div id="searchResults" class="absolute top-full mt-2 right-0 w-96 bg-white rounded-xl shadow-2xl border border-slate-200 hidden z-50 max-h-96 overflow-y-auto">
                                <div id="searchResultsContent" class="p-2">
                                    <!-- Results will be populated here -->
                                </div>
                            </div>
                        </div>

                        <!-- Notifications -->
                        <div class="relative">
                            <button 
                                id="notificationBtn"
                                class="w-10 h-10 flex items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 hover:text-emerald-500 transition-all relative">
                                <i class="fas fa-bell text-lg"></i>
                                <span id="notificationBadge" class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full border-2 border-white hidden"></span>
                                <span id="notificationCount" class="absolute -top-1 -right-1 bg-rose-500 text-white text-[10px] font-bold rounded-full w-5 h-5 flex items-center justify-center hidden"></span>
                            </button>
                            
                            <!-- Notifications Dropdown -->
                            <div id="notificationsDropdown" class="absolute top-full mt-2 right-0 w-96 bg-white rounded-xl shadow-2xl border border-slate-200 hidden z-50">
                                <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                                    <h3 class="font-bold text-slate-900">Notifications</h3>
                                    <div class="flex items-center space-x-2">
                                        <button 
                                            id="markAllRead"
                                            class="text-xs text-emerald-600 hover:text-emerald-700 font-semibold transition-colors">
                                            <i class="fas fa-check-double mr-1"></i>Mark all read
                                        </button>
                                       
                                    </div>
                                </div>
                                <div id="notificationsList" class="max-h-96 overflow-y-auto">
                                    <!-- Notifications will be populated here -->
                                </div>
                            </div>
                        </div>
                        
                        <!-- User menu -->
                        <div class="flex items-center space-x-3 pl-4 border-l border-slate-200">
                            <div class="hidden sm:text-right">
                                <p class="text-sm font-bold text-slate-800 leading-none">
                                    <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; ?>
                                </p>
                                <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tight">Super Admin</span>
                            </div>
                            <div class="w-10 h-10 bg-emerald-100 border border-emerald-200 rounded-xl flex items-center justify-center text-emerald-700 shadow-sm">
                                <i class="fas fa-user-shield"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Page content -->
            <main class="flex-1 overflow-y-auto bg-slate-50/50 p-6">
                <!-- Custom Confirmation Modal -->
                <div id="adminModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-4">
                    <div id="adminModalContent" class="bg-white rounded-2xl shadow-2xl max-w-md w-full transform transition-all scale-95 opacity-0">
                        <div class="p-6">
                            <div class="flex items-start space-x-4">
                                <div id="adminModalIcon" class="w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0">
                                    <i id="adminModalIconElement" class="text-2xl"></i>
                                </div>
                                <div class="flex-1">
                                    <h3 id="adminModalTitle" class="text-lg font-bold text-slate-900 mb-2"></h3>
                                    <p id="adminModalMessage" class="text-sm text-slate-600"></p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-slate-50 px-6 py-4 rounded-b-2xl flex items-center justify-end space-x-3">
                            <button id="adminModalCancel" class="px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200 rounded-lg transition-colors">
                                Cancel
                            </button>
                            <button id="adminModalConfirm" class="px-4 py-2 text-sm font-semibold text-white rounded-lg transition-all shadow-lg">
                                Confirm
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Custom Toast Notification -->
                <div id="adminToast" class="fixed top-4 right-4 z-[100] hidden">
                    <div class="bg-white rounded-xl shadow-2xl border-l-4 p-4 max-w-sm transform transition-all translate-x-full">
                        <div class="flex items-start space-x-3">
                            <div id="adminToastIcon" class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0">
                                <i id="adminToastIconElement" class="text-lg"></i>
                            </div>
                            <div class="flex-1">
                                <p id="adminToastMessage" class="text-sm font-semibold text-slate-900"></p>
                            </div>
                            <button onclick="hideAdminToast()" class="text-slate-400 hover:text-slate-600">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Mobile sidebar overlay -->
                <div id="mobile-sidebar-overlay" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 hidden md:hidden"></div>
                
                <!-- Mobile sidebar -->
                <nav id="mobile-sidebar" class="fixed left-0 top-0 bottom-0 w-72 admin-sidebar flex flex-col z-50 transform -translate-x-full transition-transform duration-300 ease-in-out md:hidden">
                    <div class="p-6 flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-emerald-500 rounded-xl flex items-center justify-center">
                                <i class="fas fa-leaf text-white text-xl"></i>
                            </div>
                            <h1 class="text-white font-bold text-lg">Eco Tracker</h1>
                        </div>
                        <button id="close-mobile-menu" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/5 text-white/50 hover:bg-white/10 hover:text-white transition-all">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div class="flex-1 overflow-y-auto pt-4">
                        <div class="nav-section-label">Main Menu</div>
                        <a href="dashboard.php" class="admin-nav-item">
                            <i class="fas fa-chart-line"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="users.php" class="admin-nav-item">
                            <i class="fas fa-user-friends"></i>
                            <span>Users</span>
                        </a>
                        
                        <div class="nav-section-label">Content</div>
                        <a href="habits.php" class="admin-nav-item">
                            <i class="fas fa-seedling"></i>
                            <span>Habits</span>
                        </a>
                        <a href="challenges.php" class="admin-nav-item">
                            <i class="fas fa-trophy"></i>
                            <span>Challenges</span>
                        </a>
                        <a href="community.php" class="admin-nav-item">
                            <i class="fas fa-comments"></i>
                            <span>Community</span>
                        </a>
                        <a href="achievements.php" class="admin-nav-item">
                            <i class="fas fa-medal"></i>
                            <span>Achievements</span>
                        </a>
                        
                        <div class="nav-section-label">System</div>
                        <a href="contact.php" class="admin-nav-item">
                            <i class="fas fa-envelope-open-text"></i>
                            <span>Messages</span>
                        </a>
                        <a href="settings.php" class="admin-nav-item">
                            <i class="fas fa-sliders-h"></i>
                            <span>Settings</span>
                        </a>
                    </div>

                    <div class="p-4 border-t border-slate-800">
                        <a href="../public/dashboard.php" class="admin-nav-item text-blue-400">
                            <i class="fas fa-external-link-alt"></i>
                            <span>View Site</span>
                        </a>
                        <a href="../backend/auth/logout.php" class="admin-nav-item text-rose-400">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </nav>

<script>
// Mobile menu functionality
document.getElementById('mobile-menu-btn').addEventListener('click', function() {
    document.getElementById('mobile-sidebar').classList.remove('-translate-x-full');
    document.getElementById('mobile-sidebar-overlay').classList.remove('hidden');
});

document.getElementById('close-mobile-menu').addEventListener('click', closeMobileMenu);
document.getElementById('mobile-sidebar-overlay').addEventListener('click', closeMobileMenu);

function closeMobileMenu() {
    document.getElementById('mobile-sidebar').classList.add('-translate-x-full');
    document.getElementById('mobile-sidebar-overlay').classList.add('hidden');
}

// Set active nav item
const currentPage = window.location.pathname.split('/').pop();
document.querySelectorAll('.admin-nav-item').forEach(item => {
    if (item.getAttribute('href') === currentPage) {
        item.classList.add('active');
    }
});

// ============ SEARCH FUNCTIONALITY ============
const searchInput = document.getElementById('adminSearch');
const searchResults = document.getElementById('searchResults');
const searchResultsContent = document.getElementById('searchResultsContent');
let searchTimeout;

searchInput?.addEventListener('input', function(e) {
    const query = e.target.value.trim();
    
    clearTimeout(searchTimeout);
    
    if (query.length < 2) {
        searchResults.classList.add('hidden');
        return;
    }
    
    searchTimeout = setTimeout(() => performSearch(query), 300);
});

searchInput?.addEventListener('focus', function() {
    if (this.value.trim().length >= 2) {
        searchResults.classList.remove('hidden');
    }
});

document.addEventListener('click', function(e) {
    if (!searchInput?.contains(e.target) && !searchResults?.contains(e.target)) {
        searchResults?.classList.add('hidden');
    }
});

async function performSearch(query) {
    try {
        searchResultsContent.innerHTML = '<div class="p-4 text-center"><i class="fas fa-spinner fa-spin text-emerald-500"></i></div>';
        searchResults.classList.remove('hidden');
        
        const response = await fetch(`api/search.php?q=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success && data.data.total > 0) {
            renderSearchResults(data.data);
        } else {
            searchResultsContent.innerHTML = `
                <div class="p-4 text-center text-slate-500">
                    <i class="fas fa-search text-2xl mb-2"></i>
                    <p class="text-sm">No results found for "${query}"</p>
                </div>
            `;
        }
    } catch (error) {
        console.error('Search error:', error);
        searchResultsContent.innerHTML = '<div class="p-4 text-center text-rose-500 text-sm">Error performing search</div>';
    }
}

function renderSearchResults(results) {
    let html = '';
    
    // Users
    if (results.users?.length > 0) {
        html += '<div class="p-2"><div class="text-xs font-bold text-slate-400 px-2 mb-1">USERS</div>';
        results.users.forEach(user => {
            html += `
                <a href="users.php?search=${encodeURIComponent(user.username)}" class="flex items-center space-x-3 p-2 rounded-lg hover:bg-slate-50 transition-colors">
                    <div class="w-8 h-8 bg-emerald-100 rounded-full flex items-center justify-center text-emerald-600">
                        <i class="fas fa-user text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">${user.name}</p>
                        <p class="text-xs text-slate-500 truncate">@${user.username}</p>
                    </div>
                </a>
            `;
        });
        html += '</div>';
    }
    
    // Habits
    if (results.habits?.length > 0) {
        html += '<div class="p-2 border-t border-slate-100"><div class="text-xs font-bold text-slate-400 px-2 mb-1">HABITS</div>';
        results.habits.forEach(habit => {
            html += `
                <a href="habits.php" class="flex items-center space-x-3 p-2 rounded-lg hover:bg-slate-50 transition-colors">
                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                        <i class="fas fa-seedling text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">${habit.title}</p>
                        <p class="text-xs text-slate-500 truncate">${habit.user_name}</p>
                    </div>
                </a>
            `;
        });
        html += '</div>';
    }
    
    // Challenges
    if (results.challenges?.length > 0) {
        html += '<div class="p-2 border-t border-slate-100"><div class="text-xs font-bold text-slate-400 px-2 mb-1">CHALLENGES</div>';
        results.challenges.forEach(challenge => {
            html += `
                <a href="challenges.php" class="flex items-center space-x-3 p-2 rounded-lg hover:bg-slate-50 transition-colors">
                    <div class="w-8 h-8 bg-amber-100 rounded-full flex items-center justify-center text-amber-600">
                        <i class="fas fa-trophy text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">${challenge.title}</p>
                        <p class="text-xs text-slate-500 truncate">${challenge.category}</p>
                    </div>
                </a>
            `;
        });
        html += '</div>';
    }
    
    // Posts
    if (results.posts?.length > 0) {
        html += '<div class="p-2 border-t border-slate-100"><div class="text-xs font-bold text-slate-400 px-2 mb-1">COMMUNITY POSTS</div>';
        results.posts.forEach(post => {
            html += `
                <a href="community.php" class="flex items-center space-x-3 p-2 rounded-lg hover:bg-slate-50 transition-colors">
                    <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center text-purple-600">
                        <i class="fas fa-comments text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">${post.title}</p>
                        <p class="text-xs text-slate-500 truncate">by ${post.author}</p>
                    </div>
                </a>
            `;
        });
        html += '</div>';
    }
    
    searchResultsContent.innerHTML = html;
}

// ============ NOTIFICATIONS FUNCTIONALITY ============
const notificationBtn = document.getElementById('notificationBtn');
const notificationsDropdown = document.getElementById('notificationsDropdown');
const notificationsList = document.getElementById('notificationsList');
const notificationBadge = document.getElementById('notificationBadge');
const notificationCount = document.getElementById('notificationCount');
const markAllReadBtn = document.getElementById('markAllRead');

// Toggle notifications dropdown
notificationBtn?.addEventListener('click', function(e) {
    e.stopPropagation();
    notificationsDropdown.classList.toggle('hidden');
    if (!notificationsDropdown.classList.contains('hidden')) {
        loadNotifications();
    }
});

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    if (!notificationBtn?.contains(e.target) && !notificationsDropdown?.contains(e.target)) {
        notificationsDropdown?.classList.add('hidden');
    }
});

// Mark all as read
markAllReadBtn?.addEventListener('click', async function() {
    try {
        const response = await fetch('api/notifications.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'mark_all_read' })
        });
        
        const result = await response.json();
        if (result.success) {
            loadNotifications();
            updateNotificationCount();
        }
    } catch (error) {
        console.error('Error marking all as read:', error);
    }
});

// Clear all notifications
document.getElementById('clearAllNotifications')?.addEventListener('click', async function() {
    showAdminModal({
        title: 'Clear All Notifications',
        message: 'This will remove all read notifications. Unread notifications will be preserved.',
        icon: 'trash',
        confirmText: 'Clear All',
        confirmClass: 'bg-rose-500 hover:bg-rose-600',
        onConfirm: async () => {
            try {
                const response = await fetch('api/notifications.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'clear_all' })
                });
                
                const result = await response.json();
                if (result.success) {
                    loadNotifications();
                    updateNotificationCount();
                    
                    const message = result.data.deleted_count > 0 
                        ? `${result.data.deleted_count} notification(s) cleared!` 
                        : 'No read notifications to clear';
                    
                    showAdminToast(message, 'success');
                }
            } catch (error) {
                console.error('Error clearing all notifications:', error);
                showAdminToast('Error clearing notifications', 'error');
            }
        }
    });
});

// Load notifications
async function loadNotifications() {
    try {
        notificationsList.innerHTML = '<div class="p-4 text-center"><i class="fas fa-spinner fa-spin text-emerald-500"></i></div>';
        
        const response = await fetch('api/notifications.php?action=list&limit=20');
        const data = await response.json();
        
        if (data.success && data.data.length > 0) {
            renderNotifications(data.data);
        } else {
            notificationsList.innerHTML = `
                <div class="p-8 text-center">
                    <i class="fas fa-bell-slash text-4xl text-slate-300 mb-2"></i>
                    <p class="text-sm text-slate-500">No notifications</p>
                </div>
            `;
        }
    } catch (error) {
        console.error('Error loading notifications:', error);
        notificationsList.innerHTML = '<div class="p-4 text-center text-rose-500 text-sm">Error loading notifications</div>';
    }
}

function renderNotifications(notifications) {
    const html = notifications.map(notif => {
        const iconMap = {
            'user': 'fa-user-plus text-blue-500',
            'habit': 'fa-seedling text-green-500',
            'challenge': 'fa-trophy text-amber-500',
            'post': 'fa-comments text-purple-500',
            'system': 'fa-info-circle text-slate-500',
            'warning': 'fa-exclamation-triangle text-orange-500'
        };
        
        const icon = iconMap[notif.type] || 'fa-bell text-slate-500';
        const bgClass = notif.is_read ? 'bg-white' : 'bg-emerald-50';
        
        return `
            <div class="${bgClass} p-3 border-b border-slate-100 hover:bg-slate-50 transition-colors group relative">
                <div class="flex items-start space-x-3">
                    <div class="w-8 h-8 bg-white rounded-full flex items-center justify-center flex-shrink-0 shadow-sm">
                        <i class="fas ${icon} text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0 cursor-pointer" onclick="handleNotificationClick(${notif.id}, '${notif.action_url || ''}')">
                        <p class="text-sm font-semibold text-slate-900">${notif.title}</p>
                        <p class="text-xs text-slate-600 mt-0.5">${notif.message}</p>
                        <p class="text-xs text-slate-400 mt-1">${notif.time_ago}</p>
                    </div>
                    <div class="flex items-center space-x-2 flex-shrink-0">
                        ${!notif.is_read ? '<div class="w-2 h-2 bg-emerald-500 rounded-full"></div>' : ''}
                        <button 
                            onclick="event.stopPropagation(); deleteNotification(${notif.id})" 
                            class="opacity-0 group-hover:opacity-100 transition-opacity w-7 h-7 flex items-center justify-center rounded-lg hover:bg-rose-100 text-slate-400 hover:text-rose-600"
                            title="Delete notification">
                            <i class="fas fa-trash-alt text-xs"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    notificationsList.innerHTML = html;
}

async function handleNotificationClick(notificationId, actionUrl) {
    try {
        await fetch('api/notifications.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                action: 'mark_read',
                notification_id: notificationId 
            })
        });
        
        updateNotificationCount();
        
        if (actionUrl) {
            window.location.href = actionUrl;
        } else {
            loadNotifications();
        }
    } catch (error) {
        console.error('Error marking notification as read:', error);
    }
}

// Delete individual notification
async function deleteNotification(notificationId) {
    try {
        const response = await fetch('api/notifications.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                action: 'delete',
                notification_id: notificationId 
            })
        });
        
        const result = await response.json();
        if (result.success) {
            // Reload notifications to reflect deletion
            loadNotifications();
            updateNotificationCount();
            showAdminToast('Notification deleted', 'success');
        } else {
            showAdminToast('Failed to delete notification', 'error');
        }
    } catch (error) {
        console.error('Error deleting notification:', error);
        showAdminToast('Error deleting notification', 'error');
    }
}

// Update notification count
async function updateNotificationCount() {
    try {
        const response = await fetch('api/notifications.php?action=count');
        const data = await response.json();
        
        if (data.success) {
            const count = data.data.unread_count;
            
            if (count > 0) {
                notificationBadge?.classList.remove('hidden');
                notificationCount?.classList.remove('hidden');
                notificationCount.textContent = count > 9 ? '9+' : count;
            } else {
                notificationBadge?.classList.add('hidden');
                notificationCount?.classList.add('hidden');
            }
        }
    } catch (error) {
        console.error('Error updating notification count:', error);
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updateNotificationCount();

// ============ CUSTOM MODAL & TOAST FUNCTIONS ============
function showAdminModal(options) {
    const modal = document.getElementById('adminModal');
    const modalContent = document.getElementById('adminModalContent');
    const title = document.getElementById('adminModalTitle');
    const message = document.getElementById('adminModalMessage');
    const iconContainer = document.getElementById('adminModalIcon');
    const iconElement = document.getElementById('adminModalIconElement');
    const confirmBtn = document.getElementById('adminModalConfirm');
    const cancelBtn = document.getElementById('adminModalCancel');
    
    // Set content
    title.textContent = options.title || 'Confirm Action';
    message.textContent = options.message || 'Are you sure?';
    confirmBtn.textContent = options.confirmText || 'Confirm';
    
    // Set icon
    const iconMap = {
        'trash': { icon: 'fa-trash-alt', bg: 'bg-rose-100', color: 'text-rose-600' },
        'warning': { icon: 'fa-exclamation-triangle', bg: 'bg-amber-100', color: 'text-amber-600' },
        'info': { icon: 'fa-info-circle', bg: 'bg-blue-100', color: 'text-blue-600' },
        'success': { icon: 'fa-check-circle', bg: 'bg-emerald-100', color: 'text-emerald-600' },
        'danger': { icon: 'fa-exclamation-circle', bg: 'bg-rose-100', color: 'text-rose-600' }
    };
    
    const iconConfig = iconMap[options.icon] || iconMap['info'];
    iconContainer.className = `w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0 ${iconConfig.bg}`;
    iconElement.className = `text-2xl fas ${iconConfig.icon} ${iconConfig.color}`;
    
    // Set button style
    confirmBtn.className = `px-4 py-2 text-sm font-semibold text-white rounded-lg transition-all shadow-lg ${options.confirmClass || 'bg-emerald-500 hover:bg-emerald-600'}`;
    
    // Show modal with animation
    modal.classList.remove('hidden');
    setTimeout(() => {
        modalContent.classList.remove('scale-95', 'opacity-0');
        modalContent.classList.add('scale-100', 'opacity-100');
    }, 10);
    
    // Handle confirm
    const handleConfirm = () => {
        hideAdminModal();
        if (options.onConfirm) {
            options.onConfirm();
        }
    };
    
    // Handle cancel
    const handleCancel = () => {
        hideAdminModal();
        if (options.onCancel) {
            options.onCancel();
        }
    };
    
    // Remove old listeners and add new ones
    const newConfirmBtn = confirmBtn.cloneNode(true);
    const newCancelBtn = cancelBtn.cloneNode(true);
    confirmBtn.replaceWith(newConfirmBtn);
    cancelBtn.replaceWith(newCancelBtn);
    
    document.getElementById('adminModalConfirm').addEventListener('click', handleConfirm);
    document.getElementById('adminModalCancel').addEventListener('click', handleCancel);
    
    // Close on backdrop click
    modal.onclick = function(e) {
        if (e.target === modal) {
            handleCancel();
        }
    };
}

function hideAdminModal() {
    const modal = document.getElementById('adminModal');
    const modalContent = document.getElementById('adminModalContent');
    
    modalContent.classList.remove('scale-100', 'opacity-100');
    modalContent.classList.add('scale-95', 'opacity-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

function showAdminToast(message, type = 'success') {
    const toast = document.getElementById('adminToast');
    const toastMessage = document.getElementById('adminToastMessage');
    const toastIconContainer = document.getElementById('adminToastIcon');
    const toastIconElement = document.getElementById('adminToastIconElement');
    
    // Set message
    toastMessage.textContent = message;
    
    // Set icon and colors
    const typeConfig = {
        'success': { icon: 'fa-check-circle', bg: 'bg-emerald-100', color: 'text-emerald-600', border: 'border-emerald-500' },
        'error': { icon: 'fa-exclamation-circle', bg: 'bg-rose-100', color: 'text-rose-600', border: 'border-rose-500' },
        'warning': { icon: 'fa-exclamation-triangle', bg: 'bg-amber-100', color: 'text-amber-600', border: 'border-amber-500' },
        'info': { icon: 'fa-info-circle', bg: 'bg-blue-100', color: 'text-blue-600', border: 'border-blue-500' }
    };
    
    const config = typeConfig[type] || typeConfig['success'];
    toastIconContainer.className = `w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 ${config.bg}`;
    toastIconElement.className = `text-lg fas ${config.icon} ${config.color}`;
    
    const toastContainer = toast.querySelector('div');
    toastContainer.className = `bg-white rounded-xl shadow-2xl border-l-4 ${config.border} p-4 max-w-sm transform transition-all duration-300`;
    
    // Show toast with animation
    toast.classList.remove('hidden');
    setTimeout(() => {
        toastContainer.classList.remove('translate-x-full');
        toastContainer.classList.add('translate-x-0');
    }, 10);
    
    // Auto hide after 3 seconds
    setTimeout(() => {
        hideAdminToast();
    }, 3000);
}

function hideAdminToast() {
    const toast = document.getElementById('adminToast');
    const toastContainer = toast.querySelector('div');
    
    toastContainer.classList.remove('translate-x-0');
    toastContainer.classList.add('translate-x-full');
    
    setTimeout(() => {
        toast.classList.add('hidden');
    }, 300);
}
    // Update count every 30 seconds
    setInterval(updateNotificationCount, 30000);
});
</script>