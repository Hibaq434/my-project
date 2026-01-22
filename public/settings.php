<?php
$pageTitle = "Settings";
$additionalHead = '
    <style>
        .settings-section {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .settings-section:hover {
            border-left-color: var(--primary);
            background: rgba(16, 185, 129, 0.02);
        }
        .danger-zone {
            border-left-color: #ef4444 !important;
            background: rgba(239, 68, 68, 0.02);
        }
        .toggle-switch {
            position: relative;
            width: 50px;
            height: 26px;
            background: #ccc;
            border-radius: 13px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .toggle-switch.active {
            background: var(--primary);
        }
        .toggle-switch::after {
            content: "";
            position: absolute;
            top: 2px;
            left: 2px;
            width: 22px;
            height: 22px;
            background: white;
            border-radius: 50%;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .toggle-switch.active::after {
            left: 26px;
        }
        .settings-icon {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            animation: settingsRotate 8s linear infinite;
        }
        @keyframes settingsRotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .notification-preview {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        .notification-preview::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: shimmer 3s ease-in-out infinite;
        }
        @keyframes shimmer {
            0%, 100% { transform: rotate(0deg); }
            50% { transform: rotate(180deg); }
        }
        .data-stat {
            background: linear-gradient(145deg, #f8fafc, #e2e8f0);
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: all 0.3s ease;
        }
        .data-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.15);
        }
        .backup-progress {
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            height: 6px;
            border-radius: 3px;
            animation: backupProgress 2s ease-in-out infinite;
        }
        @keyframes backupProgress {
            0%, 100% { width: 0%; }
            50% { width: 100%; }
        }
    </style>
';
include 'includes/header.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="container mx-auto px-4">
        <!-- Page Header -->
        <div class="mb-8 animate-fade-in-up">
            <div class="flex items-center space-x-4 mb-4">
                <div class="settings-icon w-12 h-12 rounded-full flex items-center justify-center text-white">
                    <i class="fas fa-cog text-xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Settings</h1>
                    <p class="text-gray-600">Manage your account and application preferences</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Settings Navigation -->
            <div class="lg:col-span-1">
                <div class="sticky top-24">
                    <div class="eco-card p-6 animate-slide-in-left">
                        <h3 class="font-semibold text-gray-900 mb-4">Quick Settings</h3>
                        <nav class="space-y-2">
                            <button onclick="scrollToSection('account')" class="settings-nav-btn active w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-all duration-200">
                                <i class="fas fa-user mr-3"></i>Account
                            </button>
                            <button onclick="scrollToSection('notifications')" class="settings-nav-btn w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-all duration-200">
                                <i class="fas fa-bell mr-3"></i>Notifications
                            </button>
                            <button onclick="scrollToSection('privacy')" class="settings-nav-btn w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-all duration-200">
                                <i class="fas fa-shield-alt mr-3"></i>Privacy
                            </button>
                            <button onclick="scrollToSection('data')" class="settings-nav-btn w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-all duration-200">
                                <i class="fas fa-database mr-3"></i>Data & Storage
                            </button>
                            <button onclick="scrollToSection('appearance')" class="settings-nav-btn w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-all duration-200">
                                <i class="fas fa-palette mr-3"></i>Appearance
                            </button>
                            <button onclick="scrollToSection('danger')" class="settings-nav-btn w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-all duration-200 text-red-600">
                                <i class="fas fa-exclamation-triangle mr-3"></i>Danger Zone
                            </button>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Settings Content -->
            <div class="lg:col-span-3 space-y-8">
                <!-- Account Settings -->
                <div id="account" class="settings-section eco-card p-8 animate-fade-in-up">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-user text-blue-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Account Settings</h2>
                            <p class="text-gray-600 text-sm">Manage your account information and security</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <!-- Email Verification -->
                        <div class="flex items-center justify-between p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <i class="fas fa-exclamation-triangle text-yellow-600"></i>
                                <div>
                                    <h4 class="font-medium text-yellow-800">Email Verification Required</h4>
                                    <p class="text-sm text-yellow-700">Please verify your email address to secure your account</p>
                                </div>
                            </div>
                            <button onclick="sendVerificationEmail()" class="bg-yellow-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-yellow-700 transition-colors">
                                Send Verification
                            </button>
                        </div>

                        <!-- Password Change -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                                <input type="password" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter current password">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                <input type="password" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter new password">
                            </div>
                        </div>

                        <button onclick="changePassword()" class="bg-primary text-white px-6 py-3 rounded-lg font-medium hover:bg-primary-dark transition-all duration-300 transform hover:scale-105">
                            <i class="fas fa-key mr-2"></i>Update Password
                        </button>

                        <!-- Two-Factor Authentication -->
                        <div class="border-t pt-6">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h4 class="font-medium text-gray-900">Two-Factor Authentication</h4>
                                    <p class="text-sm text-gray-600">Add an extra layer of security to your account</p>
                                </div>
                                <div class="toggle-switch" onclick="toggleSwitch(this, 'two_factor')">
                                    <input type="hidden" name="two_factor" value="0">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notification Settings -->
                <div id="notifications" class="settings-section eco-card p-8 animate-slide-in-left">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-bell text-purple-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Notification Settings</h2>
                            <p class="text-gray-600 text-sm">Control how and when you receive notifications</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        <div class="lg:col-span-2 space-y-6">
                            <!-- Email Notifications -->
                            <div>
                                <h3 class="font-medium text-gray-900 mb-4">Email Notifications</h3>
                                <div class="space-y-4">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="font-medium text-gray-800">Daily Habit Reminders</h4>
                                            <p class="text-sm text-gray-600">Get reminded to complete your daily habits</p>
                                        </div>
                                        <div class="toggle-switch active" onclick="toggleSwitch(this, 'email_habits')">
                                            <input type="hidden" name="email_habits" value="1">
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="font-medium text-gray-800">Challenge Updates</h4>
                                            <p class="text-sm text-gray-600">New challenges and progress updates</p>
                                        </div>
                                        <div class="toggle-switch active" onclick="toggleSwitch(this, 'email_challenges')">
                                            <input type="hidden" name="email_challenges" value="1">
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="font-medium text-gray-800">Community Activity</h4>
                                            <p class="text-sm text-gray-600">Updates from the eco community</p>
                                        </div>
                                        <div class="toggle-switch" onclick="toggleSwitch(this, 'email_community')">
                                            <input type="hidden" name="email_community" value="0">
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="font-medium text-gray-800">Weekly Reports</h4>
                                            <p class="text-sm text-gray-600">Summary of your eco achievements</p>
                                        </div>
                                        <div class="toggle-switch active" onclick="toggleSwitch(this, 'email_reports')">
                                            <input type="hidden" name="email_reports" value="1">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Push Notifications -->
                            <div>
                                <h3 class="font-medium text-gray-900 mb-4">Push Notifications</h3>
                                <div class="space-y-4">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="font-medium text-gray-800">Instant Notifications</h4>
                                            <p class="text-sm text-gray-600">Real-time updates and alerts</p>
                                        </div>
                                        <div class="toggle-switch" onclick="toggleSwitch(this, 'push_instant')">
                                            <input type="hidden" name="push_instant" value="0">
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h4 class="font-medium text-gray-800">Achievement Alerts</h4>
                                            <p class="text-sm text-gray-600">Celebrate your eco milestones</p>
                                        </div>
                                        <div class="toggle-switch active" onclick="toggleSwitch(this, 'push_achievements')">
                                            <input type="hidden" name="push_achievements" value="1">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notification Schedule -->
                            <div>
                                <h3 class="font-medium text-gray-900 mb-4">Notification Schedule</h3>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Start Time</label>
                                        <input type="time" value="08:00" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">End Time</label>
                                        <input type="time" value="22:00" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Notification Preview -->
                        <div>
                            <h3 class="font-medium text-gray-900 mb-4">Preview</h3>
                            <div class="notification-preview text-white p-4 rounded-lg mb-4">
                                <div class="relative z-10">
                                    <div class="flex items-center space-x-3 mb-2">
                                        <div class="w-8 h-8 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                                            <i class="fas fa-leaf text-sm"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-medium text-sm">Eco Tracker</h4>
                                            <p class="text-xs opacity-80">2 minutes ago</p>
                                        </div>
                                    </div>
                                    <h4 class="font-medium mb-1">Daily Habit Reminder</h4>
                                    <p class="text-sm opacity-90">Don't forget to complete your eco habits today! 🌱</p>
                                </div>
                            </div>
                            
                            <button onclick="testNotification()" class="w-full bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-50 transition-colors">
                                <i class="fas fa-bell mr-2"></i>Test Notification
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Privacy Settings -->
                <div id="privacy" class="settings-section eco-card p-8 animate-slide-in-right">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-shield-alt text-green-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Privacy Settings</h2>
                            <p class="text-gray-600 text-sm">Control your privacy and data sharing preferences</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium text-gray-900">Public Profile</h4>
                                <p class="text-sm text-gray-600">Allow others to view your profile and achievements</p>
                            </div>
                            <div class="toggle-switch active" onclick="toggleSwitch(this, 'public_profile')">
                                <input type="hidden" name="public_profile" value="1">
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium text-gray-900">Activity Sharing</h4>
                                <p class="text-sm text-gray-600">Share your eco activities with the community</p>
                            </div>
                            <div class="toggle-switch active" onclick="toggleSwitch(this, 'activity_sharing')">
                                <input type="hidden" name="activity_sharing" value="1">
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium text-gray-900">Leaderboard Participation</h4>
                                <p class="text-sm text-gray-600">Show your name and stats on leaderboards</p>
                            </div>
                            <div class="toggle-switch active" onclick="toggleSwitch(this, 'leaderboard')">
                                <input type="hidden" name="leaderboard" value="1">
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium text-gray-900">Analytics & Insights</h4>
                                <p class="text-sm text-gray-600">Help improve the app with anonymous usage data</p>
                            </div>
                            <div class="toggle-switch active" onclick="toggleSwitch(this, 'analytics')">
                                <input type="hidden" name="analytics" value="1">
                            </div>
                        </div>

                        <div class="border-t pt-6">
                            <button onclick="downloadData()" class="bg-gray-100 text-gray-700 px-6 py-3 rounded-lg font-medium hover:bg-gray-200 transition-colors mr-4">
                                <i class="fas fa-download mr-2"></i>Download My Data
                            </button>
                            <button onclick="requestDataDeletion()" class="bg-red-100 text-red-700 px-6 py-3 rounded-lg font-medium hover:bg-red-200 transition-colors">
                                <i class="fas fa-trash mr-2"></i>Request Data Deletion
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Data & Storage -->
                <div id="data" class="settings-section eco-card p-8 animate-fade-in-up">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-database text-indigo-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Data & Storage</h2>
                            <p class="text-gray-600 text-sm">Manage your data, backups, and storage usage</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <div class="data-stat p-6 rounded-lg text-center">
                            <div class="text-2xl font-bold text-indigo-600 mb-2">2.4 MB</div>
                            <div class="text-sm text-gray-600">Total Data Used</div>
                        </div>
                        <div class="data-stat p-6 rounded-lg text-center">
                            <div class="text-2xl font-bold text-green-600 mb-2">145</div>
                            <div class="text-sm text-gray-600">Habits Tracked</div>
                        </div>
                        <div class="data-stat p-6 rounded-lg text-center">
                            <div class="text-2xl font-bold text-purple-600 mb-2">28 days</div>
                            <div class="text-sm text-gray-600">Data History</div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <!-- Auto Backup -->
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium text-gray-900">Automatic Backup</h4>
                                <p class="text-sm text-gray-600">Automatically backup your data daily</p>
                            </div>
                            <div class="toggle-switch active" onclick="toggleSwitch(this, 'auto_backup')">
                                <input type="hidden" name="auto_backup" value="1">
                            </div>
                        </div>

                        <!-- Last Backup -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-medium text-gray-700">Last Backup</span>
                                <span class="text-sm text-gray-600">2 hours ago</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="backup-progress rounded-full"></div>
                            </div>
                        </div>

                        <!-- Data Export -->
                        <div class="border-t pt-6">
                            <h4 class="font-medium text-gray-900 mb-4">Data Export</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <button onclick="exportData('json')" class="bg-blue-100 text-blue-700 px-6 py-3 rounded-lg font-medium hover:bg-blue-200 transition-colors">
                                    <i class="fas fa-file-code mr-2"></i>Export as JSON
                                </button>
                                <button onclick="exportData('csv')" class="bg-green-100 text-green-700 px-6 py-3 rounded-lg font-medium hover:bg-green-200 transition-colors">
                                    <i class="fas fa-file-csv mr-2"></i>Export as CSV
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Appearance -->
                <div id="appearance" class="settings-section eco-card p-8 animate-slide-in-left">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-pink-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-palette text-pink-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Appearance</h2>
                            <p class="text-gray-600 text-sm">Customize the look and feel of your app</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <!-- Theme Selection -->
                        <div>
                            <h4 class="font-medium text-gray-900 mb-4">Theme</h4>
                            <div class="grid grid-cols-3 gap-4">
                                <label class="theme-option cursor-pointer">
                                    <input type="radio" name="theme" value="light" class="sr-only" checked>
                                    <div class="p-4 border-2 border-primary bg-white rounded-lg text-center">
                                        <div class="w-full h-16 bg-gradient-to-br from-gray-100 to-gray-200 rounded mb-3"></div>
                                        <span class="text-sm font-medium">Light</span>
                                    </div>
                                </label>
                                <label class="theme-option cursor-pointer">
                                    <input type="radio" name="theme" value="dark" class="sr-only">
                                    <div class="p-4 border-2 border-gray-300 bg-gray-800 text-white rounded-lg text-center">
                                        <div class="w-full h-16 bg-gradient-to-br from-gray-700 to-gray-900 rounded mb-3"></div>
                                        <span class="text-sm font-medium">Dark</span>
                                    </div>
                                </label>
                                <label class="theme-option cursor-pointer">
                                    <input type="radio" name="theme" value="auto" class="sr-only">
                                    <div class="p-4 border-2 border-gray-300 bg-gradient-to-br from-white to-gray-800 text-gray-900 rounded-lg text-center">
                                        <div class="w-full h-16 bg-gradient-to-br from-gray-100 via-gray-400 to-gray-800 rounded mb-3"></div>
                                        <span class="text-sm font-medium">Auto</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Language -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Language</label>
                            <select class="w-full md:w-1/2 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                <option value="en">English</option>
                                <option value="es">Español</option>
                                <option value="fr">Français</option>
                                <option value="de">Deutsch</option>
                                <option value="zh">中文</option>
                            </select>
                        </div>

                        <!-- Reduced Motion -->
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium text-gray-900">Reduce Motion</h4>
                                <p class="text-sm text-gray-600">Minimize animations and transitions</p>
                            </div>
                            <div class="toggle-switch" onclick="toggleSwitch(this, 'reduce_motion')">
                                <input type="hidden" name="reduce_motion" value="0">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Danger Zone -->
                <div id="danger" class="settings-section danger-zone eco-card p-8 animate-fade-in-up">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-exclamation-triangle text-red-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">Danger Zone</h2>
                            <p class="text-gray-600 text-sm">Irreversible and destructive actions</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="border border-red-200 rounded-lg p-6">
                            <h4 class="font-medium text-red-900 mb-2">Reset All Data</h4>
                            <p class="text-sm text-red-700 mb-4">This will permanently delete all your habits, progress, and achievements. This action cannot be undone.</p>
                            <button onclick="confirmReset()" class="bg-red-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-red-700 transition-colors">
                                <i class="fas fa-undo mr-2"></i>Reset All Data
                            </button>
                        </div>

                        <div class="border border-red-200 rounded-lg p-6">
                            <h4 class="font-medium text-red-900 mb-2">Delete Account</h4>
                            <p class="text-sm text-red-700 mb-4">Permanently delete your account and all associated data. This action is irreversible.</p>
                            <button onclick="confirmDeleteAccount()" class="bg-red-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-red-700 transition-colors">
                                <i class="fas fa-trash mr-2"></i>Delete Account
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Save Button -->
                <div class="text-center pt-8 animate-fade-in-up">
                    <button onclick="saveSettings()" class="bg-primary text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-primary-dark transition-all duration-300 transform hover:scale-105 shadow-lg">
                        <i class="fas fa-save mr-2"></i>Save All Settings
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Settings page functionality
document.addEventListener('DOMContentLoaded', function() {
    loadCurrentSettings();
    setupNavigationHighlight();
});

function loadCurrentSettings() {
    // Load user settings from backend
    // This would typically fetch from an API
    console.log('Loading current settings...');
}

function scrollToSection(sectionId) {
    const section = document.getElementById(sectionId);
    const offset = 100;
    
    window.scrollTo({
        top: section.offsetTop - offset,
        behavior: 'smooth'
    });
    
    // Update navigation
    updateNavigation(sectionId);
}

function updateNavigation(activeSection) {
    const navBtns = document.querySelectorAll('.settings-nav-btn');
    navBtns.forEach(btn => {
        btn.classList.remove('active', 'bg-primary', 'text-white');
        btn.classList.add('text-gray-600', 'hover:bg-gray-100');
    });
    
    const activeBtn = document.querySelector(`[onclick="scrollToSection('${activeSection}')"]`);
    if (activeBtn) {
        activeBtn.classList.add('active', 'bg-primary', 'text-white');
        activeBtn.classList.remove('text-gray-600', 'hover:bg-gray-100');
    }
}

function setupNavigationHighlight() {
    const sections = document.querySelectorAll('.settings-section');
    const options = {
        threshold: 0.3,
        rootMargin: '-100px 0px -50% 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                updateNavigation(entry.target.id);
            }
        });
    }, options);
    
    sections.forEach(section => observer.observe(section));
}

function toggleSwitch(element, settingName) {
    const hiddenInput = element.parentElement.querySelector('input[type="hidden"]');
    
    if (element.classList.contains('active')) {
        element.classList.remove('active');
        hiddenInput.value = '0';
    } else {
        element.classList.add('active');
        hiddenInput.value = '1';
    }
    
    // Immediate save for certain settings
    if (['reduce_motion', 'push_instant'].includes(settingName)) {
        saveSpecificSetting(settingName, hiddenInput.value);
    }
}

function sendVerificationEmail() {
    showNotification('Verification email sent!', 'success');
}

function changePassword() {
    showNotification('Password change functionality coming soon!', 'info');
}

function testNotification() {
    if ('Notification' in window) {
        if (Notification.permission === 'granted') {
            new Notification('Eco Tracker', {
                body: 'This is a test notification! 🌱',
                icon: '/favicon.ico'
            });
        } else if (Notification.permission !== 'denied') {
            Notification.requestPermission().then(permission => {
                if (permission === 'granted') {
                    new Notification('Eco Tracker', {
                        body: 'This is a test notification! 🌱',
                        icon: '/favicon.ico'
                    });
                }
            });
        } else {
            showNotification('Notifications are disabled in your browser', 'error');
        }
    } else {
        showNotification('Notifications not supported in this browser', 'error');
    }
}

function downloadData() {
    showNotification('Preparing your data download...', 'info');
    
    // Simulate download preparation
    setTimeout(() => {
        showNotification('Data download ready! Check your downloads folder.', 'success');
    }, 2000);
}

function requestDataDeletion() {
    if (confirm('Are you sure you want to request data deletion? This action cannot be undone.')) {
        showNotification('Data deletion request submitted. You will receive a confirmation email.', 'success');
    }
}

function exportData(format) {
    showNotification(`Exporting data as ${format.toUpperCase()}...`, 'info');
    
    // Simulate export
    setTimeout(() => {
        showNotification(`Data exported successfully as ${format.toUpperCase()}!`, 'success');
    }, 1500);
}

function confirmReset() {
    const confirmation = prompt('Type "RESET" to confirm you want to reset all your data:');
    if (confirmation === 'RESET') {
        showNotification('All data has been reset. You can start fresh!', 'success');
    } else if (confirmation !== null) {
        showNotification('Reset cancelled - confirmation text did not match.', 'error');
    }
}

function confirmDeleteAccount() {
    const confirmation = prompt('Type "DELETE" to confirm you want to delete your account:');
    if (confirmation === 'DELETE') {
        showNotification('Account deletion initiated. You will receive a confirmation email.', 'success');
        setTimeout(() => {
            window.location.href = 'login.php';
        }, 3000);
    } else if (confirmation !== null) {
        showNotification('Account deletion cancelled - confirmation text did not match.', 'error');
    }
}

async function saveSettings() {
    const button = event.target;
    const originalText = button.innerHTML;
    
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving Settings...';
    
    try {
        // Collect all settings
        const settings = {
            notifications: {},
            privacy: {},
            appearance: {},
            // ... collect all form data
        };
        
        // Simulate API call
        await new Promise(resolve => setTimeout(resolve, 2000));
        
        showNotification('All settings saved successfully!', 'success');
    } catch (error) {
        console.error('Error saving settings:', error);
        showNotification('Failed to save settings. Please try again.', 'error');
    } finally {
        button.disabled = false;
        button.innerHTML = originalText;
    }
}

function saveSpecificSetting(settingName, value) {
    // Save individual setting immediately
    console.log(`Saving ${settingName}: ${value}`);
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

// Add CSS for navigation buttons
const style = document.createElement('style');
style.textContent = `
    .settings-nav-btn {
        @apply text-gray-600 hover:bg-gray-100;
    }
    .settings-nav-btn.active {
        @apply bg-primary text-white;
    }
    .theme-option input:checked + div {
        @apply border-primary;
    }
`;
document.head.appendChild(style);
</script>

<?php include 'includes/footer.php'; ?>