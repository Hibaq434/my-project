<?php
require_once '../backend/utils/session.php';

// Check if user is logged in, redirect if not
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$pageTitle = "Edit Profile";
$additionalHead = '
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css">
    <style>
        .form-section {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .form-section:hover {
            border-left-color: var(--primary);
            background: rgba(16, 185, 129, 0.02);
        }
        .form-input {
            transition: all 0.3s ease;
            position: relative;
        }
        .form-input:focus-within {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.15);
        }
        .form-input input, .form-input select, .form-input textarea {
            transition: all 0.3s ease;
        }
        .form-input input:focus, .form-input select:focus, .form-input textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        .profile-preview {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            position: relative;
            overflow: hidden;
        }
        .profile-preview::before {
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
        .save-button {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            position: relative;
            overflow: hidden;
        }
        .save-button::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }
        .save-button:hover::before {
            left: 100%;
        }
        .preference-card {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .preference-card:hover {
            border-color: var(--primary);
            box-shadow: 0 5px 20px rgba(16, 185, 129, 0.1);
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
        .progress-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 4px;
            transition: width 0.8s ease;
            position: relative;
        }
        .progress-fill::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: progress-shine 2s ease-in-out infinite;
        }
        @keyframes progress-shine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        .avatar-upload-area {
            position: relative;
            border: 3px dashed #d1d5db;
            border-radius: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .avatar-upload-area:hover {
            border-color: var(--primary);
            background: rgba(16, 185, 129, 0.05);
        }
        .avatar-upload-area.dragover {
            border-color: var(--primary);
            background: rgba(16, 185, 129, 0.1);
            transform: scale(1.02);
        }
        .avatar-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
        }
        .avatar-preview:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.2);
        }
        .avatar-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: bold;
            border: 4px solid white;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        .crop-container {
            max-width: 400px;
            max-height: 300px;
            margin: 0 auto;
        }
        .upload-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
            border-radius: 12px;
            pointer-events: none;
        }
        .avatar-upload-area:hover .upload-overlay {
            opacity: 1;
        }
        .image-controls {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .control-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        .control-btn:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }
        .control-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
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
                <button onclick="window.history.back()" class="w-10 h-10 bg-white rounded-full flex items-center justify-center shadow-md hover:shadow-lg transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-arrow-left text-gray-600"></i>
                </button>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Edit Profile</h1>
                    <p class="text-gray-600">Customize your eco journey and preferences</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Profile Preview -->
            <div class="lg:col-span-1">
                <div class="sticky top-24">
                    <!-- Profile Card Preview -->
                    <div class="profile-preview text-white p-6 rounded-2xl mb-6 animate-slide-in-left">
                        <div class="relative z-10 text-center">
                            <div class="w-24 h-24 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl font-bold backdrop-blur-sm overflow-hidden" id="previewAvatar">
                                <span id="previewAvatarText">U</span>
                            </div>
                            <h3 class="text-xl font-bold" id="previewName">Your Name</h3>
                            <p class="opacity-90" id="previewTitle">Eco Warrior</p>
                            <div class="mt-4 pt-4 border-t border-white border-opacity-20">
                                <div class="text-2xl font-bold" id="previewEcoPoints">0</div>
                                <div class="text-sm opacity-80">Eco Points</div>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Completion -->
                    <div class="eco-card p-6 animate-slide-in-left">
                        <h3 class="font-semibold text-gray-900 mb-4">Profile Completion</h3>
                        <div class="progress-bar mb-2">
                            <div class="progress-fill" id="completionProgress" style="width: 60%"></div>
                        </div>
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>60% Complete</span>
                            <span id="completionPercentage">6/10 sections</span>
                        </div>
                        <div class="mt-4 space-y-2 text-sm">
                            <div class="flex items-center justify-between">
                                <span>Basic Info</span>
                                <i class="fas fa-check text-green-500"></i>
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Bio</span>
                                <i class="fas fa-times text-red-500"></i>
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Goals</span>
                                <i class="fas fa-check text-green-500"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Form -->
            <div class="lg:col-span-3">
                <form id="editProfileForm" class="space-y-8">
                    <!-- Profile Picture Section -->
                    <div class="form-section eco-card p-8 animate-fade-in-up">
                        <div class="flex items-center mb-6">
                            <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center mr-4">
                                <i class="fas fa-camera text-indigo-600"></i>
                            </div>
                            <h2 class="text-xl font-bold text-gray-900">Profile Picture</h2>
                        </div>

                        <div class="flex flex-col lg:flex-row items-center gap-8">
                            <!-- Current Avatar Display -->
                            <div class="flex-shrink-0">
                                <div class="relative">
                                    <div id="currentAvatarContainer">
                                        <div class="avatar-placeholder" id="avatarPlaceholder">
                                            <span id="avatarInitial">U</span>
                                        </div>
                                        <img id="currentAvatar" class="avatar-preview hidden" src="" alt="Profile Picture">
                                    </div>
                                    <button type="button" onclick="removeAvatar()" class="absolute -top-2 -right-2 w-8 h-8 bg-red-500 text-white rounded-full flex items-center justify-center hover:bg-red-600 transition-colors" id="removeAvatarBtn" style="display: none;">
                                        <i class="fas fa-times text-sm"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Upload Area -->
                            <div class="flex-1 w-full">
                                <div class="avatar-upload-area p-8 text-center" id="avatarUploadArea" onclick="document.getElementById('avatarInput').click()">
                                    <input type="file" id="avatarInput" accept="image/*" class="hidden" onchange="handleAvatarUpload(event)">
                                    
                                    <div class="upload-overlay">
                                        <div class="text-white text-center">
                                            <i class="fas fa-camera text-3xl mb-2"></i>
                                            <p class="font-medium">Change Photo</p>
                                        </div>
                                    </div>
                                    
                                    <div id="uploadContent">
                                        <div class="text-6xl mb-4 text-gray-400">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                        </div>
                                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Upload Profile Picture</h3>
                                        <p class="text-gray-600 mb-4">Drag and drop your image here, or click to browse</p>
                                        <div class="text-sm text-gray-500">
                                            <p>Recommended: Square image, at least 200x200px</p>
                                            <p>Supported formats: JPG, PNG, GIF (max 5MB)</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Image Preview and Crop Section -->
                                <div id="imageCropSection" class="mt-6 hidden">
                                    <h4 class="font-semibold text-gray-900 mb-4">Crop Your Image</h4>
                                    <div class="crop-container">
                                        <img id="cropImage" src="" alt="Crop preview" style="max-width: 100%;">
                                    </div>
                                    
                                    <div class="mt-4">
                                        <div class="image-controls">
                                            <button type="button" class="control-btn" onclick="rotateImage(-90)">
                                                <i class="fas fa-undo mr-1"></i> Rotate Left
                                            </button>
                                            <button type="button" class="control-btn" onclick="rotateImage(90)">
                                                <i class="fas fa-redo mr-1"></i> Rotate Right
                                            </button>
                                            <button type="button" class="control-btn" onclick="flipImage('horizontal')">
                                                <i class="fas fa-arrows-alt-h mr-1"></i> Flip H
                                            </button>
                                            <button type="button" class="control-btn" onclick="flipImage('vertical')">
                                                <i class="fas fa-arrows-alt-v mr-1"></i> Flip V
                                            </button>
                                        </div>
                                        
                                        <div class="flex justify-center gap-4 mt-4">
                                            <button type="button" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600" onclick="cancelCrop()">
                                                Cancel
                                            </button>
                                            <button type="button" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark" onclick="applyCrop()">
                                                Apply Crop
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Upload Progress -->
                                <div id="uploadProgress" class="mt-4 hidden">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-medium text-gray-700">Uploading...</span>
                                        <span class="text-sm text-gray-500" id="uploadPercentage">0%</span>
                                    </div>
                                    <div class="progress-bar h-2">
                                        <div class="progress-fill" id="uploadProgressBar" style="width: 0%;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Personal Information -->
                    <div class="form-section eco-card p-8 animate-fade-in-up">
                        <div class="flex items-center mb-6">
                            <div class="w-10 h-10 bg-primary-light rounded-full flex items-center justify-center mr-4">
                                <i class="fas fa-user text-primary"></i>
                            </div>
                            <h2 class="text-xl font-bold text-gray-900">Personal Information</h2>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="form-input">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                                <input type="text" name="name" id="nameInput" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter your full name" required>
                            </div>

                            <div class="form-input">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                                <input type="email" name="email" id="emailInput" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="your@email.com" required>
                            </div>

                            <div class="form-input">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                                <input type="text" name="location" id="locationInput" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="City, Country">
                            </div>

                            <div class="form-input">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Eco Level</label>
                                <select name="eco_level" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                    <option value="beginner">🌱 Beginner</option>
                                    <option value="intermediate">🌿 Intermediate</option>
                                    <option value="advanced">🌳 Advanced</option>
                                    <option value="expert">🏆 Expert</option>
                                </select>
                            </div>

                            <div class="form-input md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Bio</label>
                                <textarea name="bio" rows="4" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Tell us about your eco journey..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Eco Goals & Preferences -->
                    <div class="form-section eco-card p-8 animate-slide-in-left">
                        <div class="flex items-center mb-6">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center mr-4">
                                <i class="fas fa-target text-green-600"></i>
                            </div>
                            <h2 class="text-xl font-bold text-gray-900">Eco Goals & Preferences</h2>
                        </div>

                        <div class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="form-input">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Monthly CO₂ Reduction Goal</label>
                                    <div class="relative">
                                        <input type="number" name="co2_goal" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent pr-12" placeholder="50">
                                        <span class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500">kg</span>
                                    </div>
                                </div>

                                <div class="form-input">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Weekly Activity Goal</label>
                                    <select name="activity_goal" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                                        <option value="3">3 activities per week</option>
                                        <option value="5">5 activities per week</option>
                                        <option value="7">Daily activities</option>
                                        <option value="10">10+ activities per week</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-4">Primary Focus Areas</label>
                                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                                    <label class="preference-card p-4 rounded-lg bg-gray-50 cursor-pointer">
                                        <input type="checkbox" name="focus_areas[]" value="transportation" class="sr-only">
                                        <div class="text-center">
                                            <div class="text-2xl mb-2">🚲</div>
                                            <div class="font-medium">Transportation</div>
                                        </div>
                                    </label>
                                    <label class="preference-card p-4 rounded-lg bg-gray-50 cursor-pointer">
                                        <input type="checkbox" name="focus_areas[]" value="energy" class="sr-only">
                                        <div class="text-center">
                                            <div class="text-2xl mb-2">⚡</div>
                                            <div class="font-medium">Energy</div>
                                        </div>
                                    </label>
                                    <label class="preference-card p-4 rounded-lg bg-gray-50 cursor-pointer">
                                        <input type="checkbox" name="focus_areas[]" value="waste" class="sr-only">
                                        <div class="text-center">
                                            <div class="text-2xl mb-2">♻️</div>
                                            <div class="font-medium">Waste</div>
                                        </div>
                                    </label>
                                    <label class="preference-card p-4 rounded-lg bg-gray-50 cursor-pointer">
                                        <input type="checkbox" name="focus_areas[]" value="food" class="sr-only">
                                        <div class="text-center">
                                            <div class="text-2xl mb-2">🌱</div>
                                            <div class="font-medium">Food</div>
                                        </div>
                                    </label>
                                    <label class="preference-card p-4 rounded-lg bg-gray-50 cursor-pointer">
                                        <input type="checkbox" name="focus_areas[]" value="water" class="sr-only">
                                        <div class="text-center">
                                            <div class="text-2xl mb-2">💧</div>
                                            <div class="font-medium">Water</div>
                                        </div>
                                    </label>
                                    <label class="preference-card p-4 rounded-lg bg-gray-50 cursor-pointer">
                                        <input type="checkbox" name="focus_areas[]" value="lifestyle" class="sr-only">
                                        <div class="text-center">
                                            <div class="text-2xl mb-2">🌍</div>
                                            <div class="font-medium">Lifestyle</div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notification Settings -->
                    <div class="form-section eco-card p-8 animate-slide-in-right">
                        <div class="flex items-center mb-6">
                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-4">
                                <i class="fas fa-bell text-blue-600"></i>
                            </div>
                            <h2 class="text-xl font-bold text-gray-900">Notification Preferences</h2>
                        </div>

                        <div class="space-y-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-gray-900">Daily Reminders</h4>
                                    <p class="text-sm text-gray-600">Get reminded to complete your daily eco habits</p>
                                </div>
                                <div class="toggle-switch" onclick="toggleSwitch(this)" data-name="daily_reminders">
                                    <input type="hidden" name="daily_reminders" value="0">
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-gray-900">Challenge Updates</h4>
                                    <p class="text-sm text-gray-600">Notifications about new challenges and progress</p>
                                </div>
                                <div class="toggle-switch active" onclick="toggleSwitch(this)" data-name="challenge_updates">
                                    <input type="hidden" name="challenge_updates" value="1">
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-gray-900">Community Activity</h4>
                                    <p class="text-sm text-gray-600">Updates from the eco community</p>
                                </div>
                                <div class="toggle-switch" onclick="toggleSwitch(this)" data-name="community_activity">
                                    <input type="hidden" name="community_activity" value="0">
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-gray-900">Achievement Alerts</h4>
                                    <p class="text-sm text-gray-600">Celebrate your eco milestones and achievements</p>
                                </div>
                                <div class="toggle-switch active" onclick="toggleSwitch(this)" data-name="achievement_alerts">
                                    <input type="hidden" name="achievement_alerts" value="1">
                                </div>
                            </div>

                            <div class="form-input">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Notification Time</label>
                                <input type="time" name="notification_time" value="09:00" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                            </div>
                        </div>
                    </div>

                    <!-- Privacy Settings -->
                    <div class="form-section eco-card p-8 animate-fade-in-up">
                        <div class="flex items-center mb-6">
                            <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center mr-4">
                                <i class="fas fa-shield-alt text-purple-600"></i>
                            </div>
                            <h2 class="text-xl font-bold text-gray-900">Privacy Settings</h2>
                        </div>

                        <div class="space-y-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-gray-900">Public Profile</h4>
                                    <p class="text-sm text-gray-600">Allow others to view your profile and eco achievements</p>
                                </div>
                                <div class="toggle-switch active" onclick="toggleSwitch(this)" data-name="public_profile">
                                    <input type="hidden" name="public_profile" value="1">
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-gray-900">Show on Leaderboard</h4>
                                    <p class="text-sm text-gray-600">Display your name and stats on community leaderboards</p>
                                </div>
                                <div class="toggle-switch active" onclick="toggleSwitch(this)" data-name="show_leaderboard">
                                    <input type="hidden" name="show_leaderboard" value="1">
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-gray-900">Activity Sharing</h4>
                                    <p class="text-sm text-gray-600">Share your eco activities with the community</p>
                                </div>
                                <div class="toggle-switch" onclick="toggleSwitch(this)" data-name="activity_sharing">
                                    <input type="hidden" name="activity_sharing" value="0">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Password Change Section -->
                    <div class="form-section eco-card p-8 animate-slide-in-left">
                        <div class="flex items-center mb-6">
                            <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center mr-4">
                                <i class="fas fa-lock text-red-600"></i>
                            </div>
                            <h2 class="text-xl font-bold text-gray-900">Change Password</h2>
                        </div>

                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-yellow-700">
                                        For security reasons, you'll need to provide your current password to make changes.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-6" id="passwordSection">
                            <div class="form-input">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                                <div class="relative">
                                    <input type="password" name="current_password" id="currentPassword" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent pr-12" placeholder="Enter current password">
                                    <button type="button" onclick="togglePasswordVisibility('currentPassword', this)" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="form-input">
                                <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                <div class="relative">
                                    <input type="password" name="new_password" id="newPassword" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent pr-12" placeholder="Enter new password">
                                    <button type="button" onclick="togglePasswordVisibility('newPassword', this)" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="mt-2">
                                    <div class="text-xs text-gray-600 mb-1">Password strength:</div>
                                    <div class="progress-bar h-2">
                                        <div class="progress-fill h-full" id="passwordStrength" style="width: 0%; background: #dc2626;"></div>
                                    </div>
                                    <div class="text-xs text-gray-600 mt-1">
                                        Must be at least 6 characters long and include letters and numbers.
                                    </div>
                                </div>
                            </div>

                            <div class="form-input">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                                <div class="relative">
                                    <input type="password" name="confirm_password" id="confirmPassword" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent pr-12" placeholder="Confirm new password">
                                    <button type="button" onclick="togglePasswordVisibility('confirmPassword', this)" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="mt-2" id="passwordMatch">
                                    <!-- Password match indicator will appear here -->
                                </div>
                            </div>

                            <div class="flex space-x-4">
                                <button type="button" onclick="changePassword()" class="flex-1 bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition-all duration-300 transform hover:scale-105 font-medium">
                                    <i class="fas fa-key mr-2"></i>Change Password
                                </button>
                                <button type="button" onclick="clearPasswordFields()" class="flex-1 bg-gray-300 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-400 transition-all duration-300 transform hover:scale-105 font-medium">
                                    <i class="fas fa-times mr-2"></i>Clear
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex space-x-4 pt-6 animate-fade-in-up">
                        <button type="button" onclick="window.history.back()" class="flex-1 px-6 py-4 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-300 transform hover:scale-105 font-medium">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </button>
                        <button type="submit" class="save-button flex-1 px-6 py-4 text-white rounded-lg font-semibold transition-all duration-300 transform hover:scale-105">
                            <i class="fas fa-save mr-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Edit profile functionality
let profileData = {};
let cropper = null;
let currentImageFile = null;

document.addEventListener('DOMContentLoaded', function() {
    loadCurrentProfile();
    setupFormInteractions();
    setupDragAndDrop();
    updatePreview();
});

// Profile picture functionality
function setupDragAndDrop() {
    const uploadArea = document.getElementById('avatarUploadArea');
    
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });
    
    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
    });
    
    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleImageFile(files[0]);
        }
    });
}

function handleAvatarUpload(event) {
    const file = event.target.files[0];
    if (file) {
        handleImageFile(file);
    }
}

function handleImageFile(file) {
    // Validate file type
    if (!file.type.startsWith('image/')) {
        showNotification('Please select a valid image file', 'error');
        return;
    }
    
    // Validate file size (5MB max)
    if (file.size > 5 * 1024 * 1024) {
        showNotification('Image size should be less than 5MB', 'error');
        return;
    }
    
    currentImageFile = file;
    
    const reader = new FileReader();
    reader.onload = function(e) {
        showImageCropper(e.target.result);
    };
    reader.readAsDataURL(file);
}

function showImageCropper(imageSrc) {
    const cropSection = document.getElementById('imageCropSection');
    const cropImage = document.getElementById('cropImage');
    
    cropImage.src = imageSrc;
    cropSection.classList.remove('hidden');
    
    // Destroy existing cropper if any
    if (cropper) {
        cropper.destroy();
    }
    
    // Initialize cropper
    cropper = new Cropper(cropImage, {
        aspectRatio: 1,
        viewMode: 2,
        dragMode: 'move',
        autoCropArea: 1,
        restore: false,
        guides: false,
        center: false,
        highlight: false,
        cropBoxMovable: false,
        cropBoxResizable: true,
        toggleDragModeOnDblclick: false,
        ready: function() {
            // Cropper is ready
        }
    });
}

function rotateImage(degrees) {
    if (cropper) {
        cropper.rotate(degrees);
    }
}

function flipImage(direction) {
    if (cropper) {
        const imageData = cropper.getImageData();
        if (direction === 'horizontal') {
            cropper.scaleX(imageData.scaleX === 1 ? -1 : 1);
        } else {
            cropper.scaleY(imageData.scaleY === 1 ? -1 : 1);
        }
    }
}

function cancelCrop() {
    const cropSection = document.getElementById('imageCropSection');
    cropSection.classList.add('hidden');
    
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }
    
    // Reset file input
    document.getElementById('avatarInput').value = '';
    currentImageFile = null;
}

async function applyCrop() {
    if (!cropper) return;
    
    const canvas = cropper.getCroppedCanvas({
        width: 300,
        height: 300,
        imageSmoothingQuality: 'high'
    });
    
    canvas.toBlob(async function(blob) {
        await uploadAvatar(blob);
    }, 'image/jpeg', 0.9);
}

async function uploadAvatar(blob) {
    const formData = new FormData();
    formData.append('avatar', blob, 'avatar.jpg');
    formData.append('action', 'upload_avatar');
    
    try {
        showUploadProgress(true);
        
        const response = await fetch('../backend/api/uploadAvatar.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            updateAvatarDisplay(result.data.avatar_url);
            showNotification('Profile picture updated successfully!', 'success');
            cancelCrop();
        } else {
            showNotification(result.error || 'Failed to upload avatar', 'error');
        }
    } catch (error) {
        console.error('Error uploading avatar:', error);
        showNotification('Upload failed. Please try again.', 'error');
    } finally {
        showUploadProgress(false);
    }
}

function showUploadProgress(show) {
    const progressContainer = document.getElementById('uploadProgress');
    
    if (show) {
        progressContainer.classList.remove('hidden');
        // Simulate progress
        let progress = 0;
        const interval = setInterval(() => {
            progress += Math.random() * 30;
            if (progress >= 100) {
                progress = 100;
                clearInterval(interval);
            }
            document.getElementById('uploadProgressBar').style.width = progress + '%';
            document.getElementById('uploadPercentage').textContent = Math.round(progress) + '%';
        }, 200);
    } else {
        progressContainer.classList.add('hidden');
        document.getElementById('uploadProgressBar').style.width = '0%';
        document.getElementById('uploadPercentage').textContent = '0%';
    }
}

function updateAvatarDisplay(avatarUrl) {
    const placeholder = document.getElementById('avatarPlaceholder');
    const avatarImg = document.getElementById('currentAvatar');
    const removeBtn = document.getElementById('removeAvatarBtn');
    const previewAvatar = document.getElementById('previewAvatar');
    
    if (avatarUrl) {
        placeholder.classList.add('hidden');
        avatarImg.src = avatarUrl;
        avatarImg.classList.remove('hidden');
        removeBtn.style.display = 'flex';
        
        // Update preview avatar too
        if (previewAvatar) {
            previewAvatar.style.backgroundImage = `url(${avatarUrl})`;
            previewAvatar.style.backgroundSize = 'cover';
            previewAvatar.style.backgroundPosition = 'center';
            previewAvatar.textContent = '';
        }
        
        // Store avatar URL in profile data
        profileData.avatar_url = avatarUrl;
    } else {
        placeholder.classList.remove('hidden');
        avatarImg.classList.add('hidden');
        removeBtn.style.display = 'none';
        
        // Reset preview avatar
        if (previewAvatar) {
            previewAvatar.style.backgroundImage = '';
            previewAvatar.textContent = (profileData.name || 'User').charAt(0).toUpperCase();
        }
        
        profileData.avatar_url = null;
    }
}

async function removeAvatar() {
    if (!confirm('Are you sure you want to remove your profile picture?')) {
        return;
    }
    
    try {
        const response = await fetch('../backend/api/uploadAvatar.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'remove_avatar' })
        });
        
        const result = await response.json();
        
        if (result.success) {
            updateAvatarDisplay(null);
            showNotification('Profile picture removed successfully!', 'success');
        } else {
            showNotification(result.error || 'Failed to remove avatar', 'error');
        }
    } catch (error) {
        console.error('Error removing avatar:', error);
        showNotification('Failed to remove avatar. Please try again.', 'error');
    }
}

async function loadCurrentProfile() {
    try {
        const response = await fetch('../backend/api/getProfile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get_profile' })
        });
        const result = await response.json();
        
        if (result.success) {
            profileData = result.data.profile;
            populateForm(profileData);
            updatePreview();
        } else {
            console.error('Failed to load profile:', result.error);
        }
    } catch (error) {
        console.error('Error loading profile data:', error);
    }
}

function populateForm(data) {
    // Handle avatar display
    if (data.avatar_url) {
        updateAvatarDisplay(data.avatar_url);
    } else {
        // Set initial based on name
        const initialLetter = (data.name || data.first_name || 'U').charAt(0).toUpperCase();
        document.getElementById('avatarInitial').textContent = initialLetter;
    }
    
    // Basic information
    document.getElementById('nameInput').value = data.name || '';
    document.getElementById('emailInput').value = data.email || '';
    document.getElementById('locationInput').value = data.location || '';
    
    // Set select values
    const ecoLevelSelect = document.querySelector('select[name="eco_level"]');
    if (ecoLevelSelect) {
        ecoLevelSelect.value = data.eco_level || 'beginner';
    }
    
    const activityGoalSelect = document.querySelector('select[name="activity_goal"]');
    if (activityGoalSelect) {
        activityGoalSelect.value = data.activity_goal || '5';
    }
    
    // Set textarea value
    const bioTextarea = document.querySelector('textarea[name="bio"]');
    if (bioTextarea) {
        bioTextarea.value = data.bio || '';
    }
    
    // Set CO2 goal
    const co2GoalInput = document.querySelector('input[name="co2_goal"]');
    if (co2GoalInput) {
        co2GoalInput.value = data.co2_goal || '50';
    }
    
    // Set notification time
    const notificationTimeInput = document.querySelector('input[name="notification_time"]');
    if (notificationTimeInput) {
        notificationTimeInput.value = data.notification_time || '09:00';
    }
    
    // Set focus areas checkboxes
    if (data.focus_areas && Array.isArray(data.focus_areas)) {
        data.focus_areas.forEach(area => {
            const checkbox = document.querySelector(`input[value="${area}"]`);
            if (checkbox) {
                checkbox.checked = true;
                checkbox.closest('.preference-card').classList.add('border-primary', 'bg-primary-light');
            }
        });
    }
    
    // Set notification preferences with defaults
    const defaultNotifications = {
        daily_reminders: false,
        challenge_updates: true,
        community_activity: false,
        achievement_alerts: true
    };
    
    const notifications = data.notification_preferences || defaultNotifications;
    Object.keys(defaultNotifications).forEach(key => {
        const toggle = document.querySelector(`[data-name="${key}"]`);
        const hiddenInput = document.querySelector(`input[name="${key}"]`);
        if (toggle && hiddenInput) {
            const isActive = notifications[key] !== undefined ? notifications[key] : defaultNotifications[key];
            if (isActive) {
                toggle.classList.add('active');
                hiddenInput.value = '1';
            } else {
                toggle.classList.remove('active');
                hiddenInput.value = '0';
            }
        }
    });
    
    // Set privacy settings with defaults
    const defaultPrivacy = {
        public_profile: true,
        show_leaderboard: true,
        activity_sharing: false
    };
    
    const privacy = data.privacy_settings || defaultPrivacy;
    Object.keys(defaultPrivacy).forEach(key => {
        const toggle = document.querySelector(`[data-name="${key}"]`);
        const hiddenInput = document.querySelector(`input[name="${key}"]`);
        if (toggle && hiddenInput) {
            const isActive = privacy[key] !== undefined ? privacy[key] : defaultPrivacy[key];
            if (isActive) {
                toggle.classList.add('active');
                hiddenInput.value = '1';
            } else {
                toggle.classList.remove('active');
                hiddenInput.value = '0';
            }
        }
    });
}

function setupFormInteractions() {
    // Name input listener
    document.getElementById('nameInput').addEventListener('input', updatePreview);
    
    // Preference card interactions
    const preferenceCards = document.querySelectorAll('.preference-card');
    preferenceCards.forEach(card => {
        card.addEventListener('click', function() {
            const checkbox = this.querySelector('input[type="checkbox"]');
            checkbox.checked = !checkbox.checked;
            
            if (checkbox.checked) {
                this.classList.add('border-primary', 'bg-primary-light');
            } else {
                this.classList.remove('border-primary', 'bg-primary-light');
            }
            
            updateProfileCompletion();
        });
    });
    
    // Form input listeners for completion tracking
    const formInputs = document.querySelectorAll('input, select, textarea');
    formInputs.forEach(input => {
        input.addEventListener('change', updateProfileCompletion);
    });
    
    // Password strength checking
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    
    if (newPasswordInput) {
        newPasswordInput.addEventListener('input', checkPasswordStrength);
    }
    
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);
    }
}

function updatePreview() {
    const name = document.getElementById('nameInput').value || 'Your Name';
    const avatar = name.charAt(0).toUpperCase();
    
    document.getElementById('previewName').textContent = name;
    document.getElementById('previewEcoPoints').textContent = profileData.eco_score || 0;
    
    // Update preview avatar
    const previewAvatar = document.getElementById('previewAvatar');
    const previewAvatarText = document.getElementById('previewAvatarText');
    
    if (profileData.avatar_url) {
        previewAvatar.style.backgroundImage = `url(${profileData.avatar_url})`;
        previewAvatar.style.backgroundSize = 'cover';
        previewAvatar.style.backgroundPosition = 'center';
        previewAvatarText.textContent = '';
    } else {
        previewAvatar.style.backgroundImage = '';
        previewAvatarText.textContent = avatar;
    }
    
    // Also update the main avatar initial
    document.getElementById('avatarInitial').textContent = avatar;
}

function updateProfileCompletion() {
    const form = document.getElementById('editProfileForm');
    const formData = new FormData(form);
    let completed = 0;
    let total = 10;
    
    // Check completion criteria
    if (formData.get('name') && formData.get('name').trim()) completed++;
    if (formData.get('email') && formData.get('email').trim()) completed++;
    if (formData.get('location') && formData.get('location').trim()) completed++;
    if (formData.get('bio') && formData.get('bio').trim()) completed++;
    if (formData.get('eco_level')) completed++;
    if (formData.get('co2_goal')) completed++;
    if (formData.get('activity_goal')) completed++;
    if (formData.getAll('focus_areas[]').length > 0) completed++;
    if (formData.get('notification_time')) completed++;
    
    // Always count privacy settings as completed (they have defaults)
    completed++;
    
    const percentage = Math.round((completed / total) * 100);
    
    document.getElementById('completionProgress').style.width = percentage + '%';
    document.getElementById('completionPercentage').textContent = `${completed}/${total} sections`;
    
    // Update completion text
    const completionTextElement = document.querySelector('.progress-bar + .flex .text-sm');
    if (completionTextElement) {
        completionTextElement.textContent = percentage + '% Complete';
    }
}

function toggleSwitch(element) {
    const hiddenInput = element.parentElement.querySelector('input[type="hidden"]');
    
    if (element.classList.contains('active')) {
        element.classList.remove('active');
        hiddenInput.value = '0';
    } else {
        element.classList.add('active');
        hiddenInput.value = '1';
    }
    
    updateProfileCompletion();
}

// Handle form submission
document.getElementById('editProfileForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const profileData = {
        action: 'update_profile',
        name: formData.get('name'),
        email: formData.get('email'),
        location: formData.get('location'),
        bio: formData.get('bio'),
        eco_level: formData.get('eco_level'),
        co2_goal: formData.get('co2_goal'),
        activity_goal: formData.get('activity_goal'),
        focus_areas: formData.getAll('focus_areas[]'),
        notification_time: formData.get('notification_time'),
        notifications: {
            daily_reminders: formData.get('daily_reminders') === '1',
            challenge_updates: formData.get('challenge_updates') === '1',
            community_activity: formData.get('community_activity') === '1',
            achievement_alerts: formData.get('achievement_alerts') === '1'
        },
        privacy: {
            public_profile: formData.get('public_profile') === '1',
            show_leaderboard: formData.get('show_leaderboard') === '1',
            activity_sharing: formData.get('activity_sharing') === '1'
        }
    };
    
    try {
        const saveButton = e.target.querySelector('button[type="submit"]');
        saveButton.disabled = true;
        saveButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
        
        console.log('Making API request with data:', profileData);
        
        const response = await fetch('../backend/api/testUpdateProfile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(profileData)
        });
        
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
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
            throw new Error('Invalid JSON response: ' + responseText);
        }
        
        console.log('Parsed result:', result);
        
        if (result.success) {
            showNotification('Profile updated successfully!', 'success');
            
            // Redirect back to profile after a short delay
            setTimeout(() => {
                window.location.href = 'profile.php';
            }, 1500);
        } else {
            showNotification(result.error || result.message || 'Failed to update profile', 'error');
        }
    } catch (error) {
        console.error('Error updating profile:', error);
        showNotification('Network error: ' + error.message, 'error');
    } finally {
        const saveButton = e.target.querySelector('button[type="submit"]');
        saveButton.disabled = false;
        saveButton.innerHTML = '<i class="fas fa-save mr-2"></i>Save Changes';
    }
});

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 animate-slide-in-right ${type === 'success' ? 'bg-primary' : 'bg-red-500'}`;
    notification.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check' : 'fa-exclamation-triangle'} mr-2"></i>${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('animate-slide-out-right');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Password management functions
function togglePasswordVisibility(inputId, button) {
    const input = document.getElementById(inputId);
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

function checkPasswordStrength() {
    const password = document.getElementById('newPassword').value;
    const strengthBar = document.getElementById('passwordStrength');
    
    let strength = 0;
    let color = '#dc2626'; // red
    
    if (password.length >= 6) strength += 25;
    if (password.match(/[a-z]/)) strength += 25;
    if (password.match(/[A-Z]/)) strength += 25;
    if (password.match(/[0-9]/)) strength += 25;
    
    if (strength >= 75) color = '#10b981'; // green
    else if (strength >= 50) color = '#f59e0b'; // yellow
    else if (strength >= 25) color = '#f97316'; // orange
    
    strengthBar.style.width = strength + '%';
    strengthBar.style.background = color;
    
    checkPasswordMatch();
}

function checkPasswordMatch() {
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const matchIndicator = document.getElementById('passwordMatch');
    
    if (confirmPassword) {
        if (newPassword === confirmPassword) {
            matchIndicator.innerHTML = '<div class="text-xs text-green-600"><i class="fas fa-check mr-1"></i>Passwords match</div>';
        } else {
            matchIndicator.innerHTML = '<div class="text-xs text-red-600"><i class="fas fa-times mr-1"></i>Passwords do not match</div>';
        }
    } else {
        matchIndicator.innerHTML = '';
    }
}

function clearPasswordFields() {
    document.getElementById('currentPassword').value = '';
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
    document.getElementById('passwordStrength').style.width = '0%';
    document.getElementById('passwordMatch').innerHTML = '';
}

async function changePassword() {
    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    // Validation
    if (!currentPassword || !newPassword || !confirmPassword) {
        showNotification('Please fill in all password fields', 'error');
        return;
    }
    
    if (newPassword.length < 6) {
        showNotification('New password must be at least 6 characters long', 'error');
        return;
    }
    
    if (newPassword !== confirmPassword) {
        showNotification('New passwords do not match', 'error');
        return;
    }
    
    try {
        console.log('Attempting to change password...');
        
        const requestData = {
            action: 'change_password',
            current_password: currentPassword,
            new_password: newPassword,
            confirm_password: confirmPassword
        };
        
        console.log('Request data:', { action: requestData.action }); // Don't log passwords
        
        const response = await fetch('../backend/api/testUpdateProfile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(requestData)
        });
        
        console.log('Response status:', response.status);
        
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
            throw new Error('Invalid JSON response from server');
        }
        
        console.log('Parsed result:', result);
        
        if (result.success) {
            showNotification('Password changed successfully!', 'success');
            clearPasswordFields();
        } else {
            showNotification(result.error || result.message || 'Failed to change password', 'error');
        }
    } catch (error) {
        console.error('Error changing password:', error);
        showNotification('Error: ' + error.message, 'error');
    }
}

// Initialize profile completion on load
updateProfileCompletion();
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>

<?php include 'includes/footer.php'; ?>