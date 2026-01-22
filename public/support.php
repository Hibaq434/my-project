<?php
require_once '../backend/utils/session.php';

// Check if user is logged in
$isLoggedIn = isLoggedIn();
$currentUser = null;
if ($isLoggedIn) {
    $currentUser = getCurrentUser();
}

$pageTitle = "My Support Messages";
$additionalHead = '
    <style>
        .support-hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 50%, #0ea5e9 100%);
            position: relative;
            overflow: hidden;
        }
        .support-hero::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width=\"40\" height=\"40\" viewBox=\"0 0 40 40\" xmlns=\"http://www.w3.org/2000/svg\"%3E%3Cg fill=\"%23ffffff\" fill-opacity=\"0.1\"%3E%3Cpath d=\"M20 20L0 0h40v40L20 20z\"/%3E%3C/g%3E%3C/svg%3E") repeat;
            animation: float 15s ease-in-out infinite;
        }
        .message-card {
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }
        .message-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(16, 185, 129, 0.15);
        }
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .status-new {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .status-read {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .status-replied {
            background-color: #f3e8ff;
            color: #7c2d12;
        }
        .status-resolved {
            background-color: #d1fae5;
            color: #065f46;
        }
        .admin-response {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border-left: 4px solid #0284c7;
            border-radius: 12px;
            padding: 1rem;
            margin-top: 1rem;
        }
    </style>
';

include 'includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Hero Section -->
    <div class="support-hero text-white py-16 animate-fade-in-up">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto text-center">
                <div class="relative z-10">
                    <?php if ($isLoggedIn): ?>
                        <h1 class="text-5xl font-bold mb-6">My Support Messages</h1>
                        <p class="text-xl opacity-90 mb-8">Track your support requests and see responses from our team</p>
                        <div class="inline-block px-6 py-3 bg-white bg-opacity-20 backdrop-blur-sm rounded-full text-sm font-medium">
                            <i class="fas fa-user mr-2"></i>Welcome back, <?php echo htmlspecialchars($currentUser['first_name']); ?>!
                        </div>
                    <?php else: ?>
                        <h1 class="text-5xl font-bold mb-6">Support Dashboard</h1>
                        <p class="text-xl opacity-90 mb-8">Please log in to view your support messages and chat with our team</p>
                        <div class="space-x-4">
                            <a href="../auth/login.php" class="inline-block px-8 py-3 bg-white text-gray-900 font-semibold rounded-full hover:bg-gray-100 transition-colors">
                                Login
                            </a>
                            <a href="../auth/register.php" class="inline-block px-8 py-3 bg-white bg-opacity-20 backdrop-blur-sm text-white font-semibold rounded-full border border-white border-opacity-30 hover:bg-white hover:bg-opacity-30 transition-colors">
                                Register
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isLoggedIn): ?>
    <div class="container mx-auto px-4 py-16">
        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-16 -mt-8 relative z-10">
            <div class="message-card p-8 rounded-xl text-center animate-slide-in-left">
                <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full flex items-center justify-center text-white mx-auto mb-6">
                    <i class="fas fa-plus text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">New Support Request</h3>
                <p class="text-gray-600 mb-4">Submit a new support ticket</p>
                <a href="contact.php" class="text-primary hover:text-primary-dark font-semibold transition-colors">
                    Create Ticket
                </a>
            </div>

            <div class="message-card p-8 rounded-xl text-center animate-slide-in-left">
                <div class="w-16 h-16 bg-gradient-to-r from-purple-500 to-pink-500 rounded-full flex items-center justify-center text-white mx-auto mb-6">
                    <i class="fas fa-question-circle text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">FAQ</h3>
                <p class="text-gray-600 mb-4">Quick answers to common questions</p>
                <a href="contact.php#faq" class="text-primary hover:text-primary-dark font-semibold transition-colors">
                    View FAQ
                </a>
            </div>
        </div>

        <!-- Support Messages -->
        <div class="bg-white rounded-2xl p-8 shadow-lg">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">Your Support Messages</h2>
                    <p class="text-gray-600 mt-2">View and track all your support requests</p>
                </div>
                <button onclick="refreshMessages()" class="px-6 py-3 bg-primary text-white rounded-xl hover:bg-primary-dark transition-colors">
                    <i class="fas fa-refresh mr-2"></i>Refresh
                </button>
            </div>

            <div id="messagesContainer">
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-3xl text-primary mb-4"></i>
                    <p class="text-gray-600">Loading your messages...</p>
                </div>
            </div>
        </div>
    </div>

    <?php else: ?>
    <div class="container mx-auto px-4 py-16">
        <div class="text-center">
            <div class="w-24 h-24 bg-gradient-to-r from-primary to-secondary rounded-full flex items-center justify-center mx-auto mb-8">
                <i class="fas fa-lock text-white text-3xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Login Required</h2>
            <p class="text-gray-600 mb-8 max-w-md mx-auto">
                Please log in to your account to view your support messages and chat with our support team.
            </p>
            <div class="space-x-4">
                <a href="../auth/login.php" class="inline-block px-8 py-3 bg-primary text-white font-semibold rounded-full hover:bg-primary-dark transition-colors">
                    Login Now
                </a>
                <a href="../auth/register.php" class="inline-block px-8 py-3 border border-primary text-primary font-semibold rounded-full hover:bg-primary hover:text-white transition-colors">
                    Create Account
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
let unreadMessages = 0;

<?php if ($isLoggedIn): ?>
// Load user messages on page load
document.addEventListener('DOMContentLoaded', function() {
    loadUserMessages();
    checkForNewMessages();
    // Check for new messages every 30 seconds
    setInterval(checkForNewMessages, 30000);
});

async function loadUserMessages() {
    const container = document.getElementById('messagesContainer');
    
    try {
        const response = await fetch('../backend/api/support.php?action=get_user_messages', {
            method: 'GET',
            credentials: 'same-origin'
        });
        
        const result = await response.json();
        
        if (result.success) {
            if (result.data && result.data.length > 0) {
                container.innerHTML = result.data.map(message => `
                    <div class="message-card p-6 rounded-xl mb-6 hover:shadow-lg transition-all duration-300">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <h3 class="text-lg font-bold text-gray-900 mb-2">${escapeHtml(message.subject)}</h3>
                                <div class="flex items-center gap-4 text-sm text-gray-600">
                                    <span><i class="fas fa-calendar mr-1"></i>${new Date(message.created_at).toLocaleDateString()}</span>
                                    <span><i class="fas fa-clock mr-1"></i>${new Date(message.created_at).toLocaleTimeString()}</span>
                                </div>
                            </div>
                            <span class="status-badge status-${message.status}">
                                <i class="fas fa-${getStatusIcon(message.status)}"></i>
                                ${message.status.charAt(0).toUpperCase() + message.status.slice(1)}
                            </span>
                        </div>
                        
                        <div class="bg-gray-50 rounded-lg p-4 mb-4">
                            <h4 class="font-semibold text-gray-700 mb-2">Your Message:</h4>
                            <p class="text-gray-700 whitespace-pre-wrap">${escapeHtml(message.message)}</p>
                        </div>
                        
                        ${message.admin_response ? `
                            <div class="admin-response">
                                <div class="flex items-center gap-2 mb-3">
                                    <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user-tie text-white text-sm"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-semibold text-blue-800">Support Team Response</h4>
                                        <p class="text-xs text-blue-600">${message.updated_at ? new Date(message.updated_at).toLocaleDateString() + ' at ' + new Date(message.updated_at).toLocaleTimeString() : ''}</p>
                                    </div>
                                </div>
                                <p class="text-gray-700 whitespace-pre-wrap">${escapeHtml(message.admin_response)}</p>
                            </div>
                        ` : `
                            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-clock text-yellow-400"></i>
                                    </div>
                                    <div class="ml-3">
                                        <p class="text-sm text-yellow-700">
                                            ${message.status === 'new' ? 'We have received your message and will respond soon.' : 
                                              message.status === 'read' ? 'Our team is reviewing your message.' : 
                                              'We are working on your request.'}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        `}
                        
                        <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-200">
                            <div class="text-sm text-gray-500">
                                Message ID: #${message.id}
                            </div>
                            <div class="flex gap-2">
                                ${message.status === 'resolved' ? '' : `
                                    <button onclick="markAsResolved(${message.id})" class="px-4 py-2 text-green-600 hover:bg-green-600 hover:text-white rounded-lg transition-colors text-sm">
                                        <i class="fas fa-check mr-1"></i>Mark Resolved
                                    </button>
                                `}
                            </div>
                        </div>
                    </div>
                `).join('');
            } else {
                container.innerHTML = `
                    <div class="text-center py-16">
                        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-inbox text-gray-400 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">No Support Messages</h3>
                        <p class="text-gray-600 mb-6">You haven't submitted any support requests yet.</p>
                        <a href="contact.php" class="inline-block px-8 py-3 bg-primary text-white font-semibold rounded-full hover:bg-primary-dark transition-colors">
                            Submit Your First Request
                        </a>
                    </div>
                `;
            }
        } else {
            throw new Error(result.message || 'Failed to retrieve messages');
        }
        
    } catch (error) {
        console.error('Error loading messages:', error);
        container.innerHTML = `
            <div class="text-center py-16">
                <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-2">Error Loading Messages</h3>
                <p class="text-gray-600 mb-6">There was an error loading your support messages.</p>
                <button onclick="loadUserMessages()" class="inline-block px-8 py-3 bg-primary text-white font-semibold rounded-full hover:bg-primary-dark transition-colors">
                    Try Again
                </button>
            </div>
        `;
    }
}

async function checkForNewMessages() {
    try {
        const response = await fetch('../backend/api/support.php?action=get_unread_count', {
            method: 'GET',
            credentials: 'same-origin'
        });
        
        const result = await response.json();
        
        if (result.success) {
            unreadMessages = result.data.count;
            updateUnreadCount();
        }
        
    } catch (error) {
        console.error('Error checking for new messages:', error);
    }
}

function updateUnreadCount() {
    const unreadElement = document.getElementById('unreadCount');
    if (unreadMessages > 0) {
        unreadElement.textContent = unreadMessages;
        unreadElement.style.display = 'flex';
    } else {
        unreadElement.style.display = 'none';
    }
}

async function markAsResolved(messageId) {
    if (!confirm('Mark this message as resolved?')) return;
    
    try {
        const response = await fetch('../backend/api/support.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'mark_resolved',
                message_id: messageId
            }),
            credentials: 'same-origin'
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Message marked as resolved!', 'success');
            loadUserMessages(); // Refresh the list
        } else {
            showNotification(result.message || 'Error marking message as resolved', 'error');
        }
        
    } catch (error) {
        console.error('Error marking message as resolved:', error);
        showNotification('Error marking message as resolved', 'error');
    }
}

<?php endif; ?>

function getStatusIcon(status) {
    const icons = {
        'new': 'circle',
        'read': 'eye',
        'replied': 'reply',
        'resolved': 'check-circle'
    };
    return icons[status] || 'envelope';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function refreshMessages() {
    <?php if ($isLoggedIn): ?>
    loadUserMessages();
    checkForNewMessages();
    showNotification('Messages refreshed!', 'success');
    <?php endif; ?>
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 animate-slide-in-right ${
        type === 'success' ? 'bg-green-500' : 
        type === 'error' ? 'bg-red-500' : 
        'bg-blue-500'
    }`;
    notification.innerHTML = `<i class="fas ${
        type === 'success' ? 'fa-check' : 
        type === 'error' ? 'fa-exclamation-triangle' : 
        'fa-info'
    } mr-2"></i>${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('animate-slide-out-right');
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}
</script>

<?php include 'includes/footer.php'; ?>