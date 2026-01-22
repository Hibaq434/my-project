<?php
require_once '../backend/utils/session.php';
require_once '../backend/config/db.php';

// Require admin authentication
requireAdmin();

$pageTitle = "System Settings";

// Initialize the settings table if it doesn't exist
try {
    $db = getDB();
    
    // Check if settings table exists
    $stmt = $db->query("SHOW TABLES LIKE 'settings'");
    if ($stmt->rowCount() == 0) {
        // Create the settings table
        $sql = file_get_contents(__DIR__ . '/../database/settings_table.sql');
        $db->exec($sql);
    }
} catch (Exception $e) {
    error_log("Settings table initialization error: " . $e->getMessage());
}

include 'includes/header.php';
?>

<style>
/* Enhanced Settings Page Animations */
@keyframes settingsLoad {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes cardHover {
    from { transform: translateY(0) scale(1); }
    to { transform: translateY(-4px) scale(1.02); }
}

@keyframes settingsSave {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

@keyframes pulseSuccess {
    0%, 100% { background-color: rgba(16, 185, 129, 0.1); }
    50% { background-color: rgba(16, 185, 129, 0.2); }
}

@keyframes slideInRight {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

.settings-container {
    animation: settingsLoad 0.6s ease-out;
}

.settings-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    transform-origin: center;
}

.settings-card:hover {
    animation: cardHover 0.3s ease-out forwards;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
}

.setting-item {
    transition: all 0.3s ease;
    border-radius: 12px;
}

.setting-item:hover {
    background-color: rgba(59, 130, 246, 0.05);
    transform: translateX(8px);
}

.save-button-animate {
    animation: settingsSave 0.4s ease;
}

.success-pulse {
    animation: pulseSuccess 1s ease-in-out;
}

.notification-slide-in {
    animation: slideInRight 0.5s ease-out;
}

.stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    transition: all 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-5px) rotateX(5deg);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
}

.tab-indicator {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.form-input {
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.form-input:focus {
    border-color: #3B82F6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    transform: scale(1.02);
}

.toggle-switch {
    transition: all 0.3s ease;
}

.toggle-switch:checked {
    background: linear-gradient(135deg, #10B981, #059669);
}

.category-header {
    position: relative;
    overflow: hidden;
}

.category-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.6s ease;
}

.category-header:hover::before {
    left: 100%;
}

.spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.fade-in {
    animation: fadeIn 0.5s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.slide-up {
    animation: slideUp 0.4s ease-out;
}

@keyframes slideUp {
    from { transform: translateY(20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
</style>

<div class="settings-container space-y-6">
    <!-- Header Section -->
    <div class="bg-gradient-to-r from-indigo-600 via-purple-600 to-blue-600 rounded-2xl p-8 text-white relative overflow-hidden">
        <div class="absolute inset-0 bg-black bg-opacity-20"></div>
        <div class="relative z-10">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h1 class="text-3xl font-bold mb-2 flex items-center">
                        <i class="fas fa-cogs mr-3 text-yellow-300"></i>
                        System Settings
                    </h1>
                    <p class="text-indigo-100 text-lg">Configure and manage your Eco Tracker platform</p>
                </div>
                <div class="mt-4 lg:mt-0 flex flex-wrap gap-3">
                    <button onclick="exportSettings()" class="px-6 py-3 bg-white bg-opacity-20 hover:bg-opacity-30 rounded-xl transition-all duration-300 backdrop-blur-sm border border-white border-opacity-20">
                        <i class="fas fa-download mr-2"></i>
                        Export Settings
                    </button>
                    <button onclick="clearCache()" class="px-6 py-3 bg-yellow-500 hover:bg-yellow-600 rounded-xl transition-all duration-300 text-yellow-900 font-medium">
                        <i class="fas fa-broom mr-2"></i>
                        Clear Cache
                    </button>
                    <button onclick="resetToDefaults()" class="px-6 py-3 bg-red-500 hover:bg-red-600 rounded-xl transition-all duration-300 font-medium">
                        <i class="fas fa-undo mr-2"></i>
                        Reset to Defaults
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Decorative elements -->
        <div class="absolute top-0 right-0 w-32 h-32 bg-white bg-opacity-10 rounded-full -mr-16 -mt-16"></div>
        <div class="absolute bottom-0 left-0 w-24 h-24 bg-purple-300 bg-opacity-20 rounded-full -ml-12 -mb-12"></div>
    </div>
    
    <!-- System Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6" id="systemStats">
        <!-- Stats will be loaded here -->
    </div>
    
    <!-- Settings Form -->
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <!-- Tab Navigation -->
        <div class="bg-gray-50 border-b border-gray-200">
            <nav class="flex space-x-0 overflow-x-auto" id="settingsTabs">
                <!-- Tabs will be generated dynamically -->
            </nav>
        </div>
        
        <!-- Settings Content -->
        <div class="p-8">
            <form id="settingsForm" class="space-y-8">
                <div id="settingsContent">
                    <!-- Settings content will be loaded here -->
                </div>
                
                <!-- Save Buttons -->
                <div class="flex flex-col sm:flex-row gap-4 pt-8 border-t border-gray-200">
                    <button type="submit" class="flex-1 px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold rounded-xl transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg" id="saveButton">
                        <i class="fas fa-save mr-3"></i>
                        Save All Settings
                    </button>
                    <button type="button" onclick="location.reload()" class="px-8 py-4 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-xl transition-all duration-300">
                        <i class="fas fa-undo mr-3"></i>
                        Reset Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Success/Error Notifications -->
<div id="notifications" class="fixed top-4 right-4 z-50 space-y-2"></div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-2xl p-8 flex items-center space-x-4">
        <div class="spinner w-8 h-8 border-4 border-blue-200 border-t-blue-600 rounded-full"></div>
        <span class="text-lg font-medium text-gray-700">Processing...</span>
    </div>
</div>

<!-- Confirmation Modal -->
<div id="confirmModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full mx-4 p-6 transform scale-90 opacity-0 transition-all duration-300" id="confirmModalContent">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2" id="confirmTitle">Confirm Action</h3>
            <p class="text-gray-600 mb-6" id="confirmMessage">Are you sure you want to proceed?</p>
            <div class="flex space-x-3">
                <button onclick="closeConfirmModal()" class="flex-1 px-4 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl transition-colors">
                    Cancel
                </button>
                <button onclick="confirmAction()" class="flex-1 px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-xl transition-colors" id="confirmButton">
                    Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentSettings = {};
let pendingAction = null;

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    loadSettings();
    
    // Form submission
    document.getElementById('settingsForm').addEventListener('submit', function(e) {
        e.preventDefault();
        saveSettings();
    });
});

async function loadSettings() {
    showLoading();
    
    try {
        const response = await fetch('../backend/api/adminSettings.php');
        const result = await response.json();
        
        if (result.success) {
            currentSettings = result.data.settings;
            displaySystemStats(result.data.stats);
            renderSettingsTabs();
            hideLoading();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        console.error('Error loading settings:', error);
        showNotification('Failed to load settings: ' + error.message, 'error');
        hideLoading();
    }
}

function displaySystemStats(stats) {
    const statsContainer = document.getElementById('systemStats');
    
    const statsCards = [
        {
            title: 'Total Users',
            value: stats.total_users,
            icon: 'fas fa-users',
            color: 'from-blue-500 to-blue-600',
            textColor: 'text-blue-600'
        },
        {
            title: 'Active Habits',
            value: stats.total_habits,
            icon: 'fas fa-seedling',
            color: 'from-green-500 to-green-600',
            textColor: 'text-green-600'
        },
        {
            title: 'Total Challenges',
            value: stats.total_challenges,
            icon: 'fas fa-trophy',
            color: 'from-yellow-500 to-yellow-600',
            textColor: 'text-yellow-600'
        },
        {
            title: 'Eco Points Earned',
            value: stats.total_eco_points.toLocaleString(),
            icon: 'fas fa-leaf',
            color: 'from-emerald-500 to-emerald-600',
            textColor: 'text-emerald-600'
        }
    ];
    
    statsContainer.innerHTML = statsCards.map((stat, index) => `
        <div class="stats-card p-6 rounded-2xl text-white transform hover:scale-105 transition-all duration-300" style="animation-delay: ${index * 0.1}s">
            <div class="flex items-center justify-between mb-4">
                <div class="p-3 bg-white bg-opacity-20 rounded-xl">
                    <i class="${stat.icon} text-2xl"></i>
                </div>
                <div class="text-right">
                    <div class="text-3xl font-bold">${stat.value}</div>
                    <div class="text-sm opacity-80">${stat.title}</div>
                </div>
            </div>
            <div class="w-full bg-white bg-opacity-20 rounded-full h-2">
                <div class="bg-white h-2 rounded-full transition-all duration-1000" style="width: ${Math.min(100, (stat.value / 1000) * 100)}%"></div>
            </div>
        </div>
    `).join('');
}

function renderSettingsTabs() {
    const tabsContainer = document.getElementById('settingsTabs');
    const categories = Object.keys(currentSettings);
    
    const categoryIcons = {
        'general': 'fas fa-cog',
        'gamification': 'fas fa-gamepad',
        'notifications': 'fas fa-bell',
        'contact': 'fas fa-envelope',
        'social': 'fas fa-share-alt',
        'system': 'fas fa-server',
        'security': 'fas fa-shield-alt',
        'api': 'fas fa-code',
        'legal': 'fas fa-gavel'
    };
    
    tabsContainer.innerHTML = categories.map((category, index) => `
        <button 
            type="button"
            onclick="switchTab('${category}')"
            class="tab-item px-6 py-4 font-medium transition-all duration-300 whitespace-nowrap ${index === 0 ? 'active' : ''}"
            data-category="${category}"
        >
            <i class="${categoryIcons[category] || 'fas fa-cog'} mr-2"></i>
            ${category.charAt(0).toUpperCase() + category.slice(1)}
        </button>
    `).join('');
    
    // Show first category by default
    if (categories.length > 0) {
        switchTab(categories[0]);
    }
}

function switchTab(category) {
    // Update tab styles
    document.querySelectorAll('.tab-item').forEach(tab => {
        tab.classList.remove('active');
        if (tab.dataset.category === category) {
            tab.classList.add('active');
        }
    });
    
    // Render settings for this category
    renderCategorySettings(category);
}

function renderCategorySettings(category) {
    const contentContainer = document.getElementById('settingsContent');
    const settings = currentSettings[category] || [];
    
    const categoryDescriptions = {
        'general': 'Basic site configuration and general settings',
        'gamification': 'Scoring, points, and gaming elements',
        'notifications': 'Email and push notification preferences',
        'contact': 'Contact information and support details',
        'social': 'Social media links and integrations',
        'system': 'System maintenance and performance settings',
        'security': 'Security policies and authentication settings',
        'api': 'API configuration and rate limiting',
        'legal': 'Legal pages and compliance settings'
    };
    
    contentContainer.innerHTML = `
        <div class="category-header bg-gradient-to-r from-gray-50 to-blue-50 p-6 rounded-xl mb-8 border border-gray-200">
            <h2 class="text-2xl font-bold text-gray-900 mb-2 flex items-center">
                <i class="fas fa-${getCategoryIcon(category)} mr-3 text-blue-600"></i>
                ${category.charAt(0).toUpperCase() + category.slice(1)} Settings
            </h2>
            <p class="text-gray-600">${categoryDescriptions[category] || 'Configure these settings to customize your platform.'}</p>
        </div>
        
        <div class="grid gap-6">
            ${settings.map((setting, index) => renderSettingItem(setting, index)).join('')}
        </div>
    `;
}

function renderSettingItem(setting, index) {
    const inputId = `setting_${setting.setting_key}`;
    let inputHTML = '';
    
    switch (setting.setting_type) {
        case 'boolean':
            inputHTML = `
                <label class="flex items-center cursor-pointer">
                    <input 
                        type="checkbox" 
                        id="${inputId}"
                        name="${setting.setting_key}"
                        class="sr-only"
                        ${setting.setting_value === '1' ? 'checked' : ''}
                        onchange="updateSetting('${setting.setting_key}', this.checked)"
                    >
                    <div class="toggle-switch relative w-12 h-6 bg-gray-300 rounded-full transition-colors ${setting.setting_value === '1' ? 'bg-green-500' : ''}">
                        <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full transition-transform ${setting.setting_value === '1' ? 'translate-x-6' : ''}"></div>
                    </div>
                    <span class="ml-3 text-sm font-medium text-gray-700">
                        ${setting.setting_value === '1' ? 'Enabled' : 'Disabled'}
                    </span>
                </label>
            `;
            break;
            
        case 'number':
            inputHTML = `
                <input 
                    type="number" 
                    id="${inputId}"
                    name="${setting.setting_key}"
                    value="${setting.setting_value}"
                    class="form-input w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none"
                    onchange="updateSetting('${setting.setting_key}', this.value)"
                >
            `;
            break;
            
        case 'email':
            inputHTML = `
                <input 
                    type="email" 
                    id="${inputId}"
                    name="${setting.setting_key}"
                    value="${setting.setting_value}"
                    class="form-input w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none"
                    onchange="updateSetting('${setting.setting_key}', this.value)"
                >
            `;
            break;
            
        case 'url':
            inputHTML = `
                <input 
                    type="url" 
                    id="${inputId}"
                    name="${setting.setting_key}"
                    value="${setting.setting_value}"
                    class="form-input w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none"
                    onchange="updateSetting('${setting.setting_key}', this.value)"
                    placeholder="https://"
                >
            `;
            break;
            
        case 'select':
            const options = getSelectOptions(setting.setting_key);
            inputHTML = `
                <select 
                    id="${inputId}"
                    name="${setting.setting_key}"
                    class="form-input w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none"
                    onchange="updateSetting('${setting.setting_key}', this.value)"
                >
                    ${options.map(option => `
                        <option value="${option.value}" ${option.value === setting.setting_value ? 'selected' : ''}>
                            ${option.label}
                        </option>
                    `).join('')}
                </select>
            `;
            break;
            
        case 'textarea':
            inputHTML = `
                <textarea 
                    id="${inputId}"
                    name="${setting.setting_key}"
                    rows="4"
                    class="form-input w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none resize-vertical"
                    onchange="updateSetting('${setting.setting_key}', this.value)"
                >${setting.setting_value}</textarea>
            `;
            break;
            
        default: // text
            inputHTML = `
                <input 
                    type="text" 
                    id="${inputId}"
                    name="${setting.setting_key}"
                    value="${setting.setting_value}"
                    class="form-input w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none"
                    onchange="updateSetting('${setting.setting_key}', this.value)"
                >
            `;
    }
    
    return `
        <div class="setting-item p-6 bg-gray-50 hover:bg-blue-50 border border-gray-200 transition-all duration-300" style="animation-delay: ${index * 0.05}s">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex-1">
                    <label for="${inputId}" class="text-lg font-semibold text-gray-900 block mb-2">
                        ${formatSettingName(setting.setting_key)}
                    </label>
                    <p class="text-gray-600 text-sm">${setting.description || 'No description available'}</p>
                </div>
                <div class="lg:w-80">
                    ${inputHTML}
                </div>
            </div>
        </div>
    `;
}

function formatSettingName(key) {
    return key.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
}

function getCategoryIcon(category) {
    const icons = {
        'general': 'cog',
        'gamification': 'gamepad',
        'notifications': 'bell',
        'contact': 'envelope',
        'social': 'share-alt',
        'system': 'server',
        'security': 'shield-alt',
        'api': 'code',
        'legal': 'gavel'
    };
    return icons[category] || 'cog';
}

function getSelectOptions(key) {
    const options = {
        'backup_frequency': [
            { value: 'hourly', label: 'Every Hour' },
            { value: 'daily', label: 'Daily' },
            { value: 'weekly', label: 'Weekly' },
            { value: 'monthly', label: 'Monthly' }
        ]
    };
    
    return options[key] || [{ value: '', label: 'No options available' }];
}

function updateSetting(key, value) {
    // Update the current settings object
    for (let category in currentSettings) {
        const setting = currentSettings[category].find(s => s.setting_key === key);
        if (setting) {
            setting.setting_value = value;
            break;
        }
    }
    
    // Visual feedback
    const element = document.querySelector(`[name="${key}"]`);
    if (element) {
        element.classList.add('success-pulse');
        setTimeout(() => element.classList.remove('success-pulse'), 1000);
    }
}

async function saveSettings() {
    const saveButton = document.getElementById('saveButton');
    const originalText = saveButton.innerHTML;
    
    saveButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-3"></i>Saving...';
    saveButton.disabled = true;
    saveButton.classList.add('save-button-animate');
    
    try {
        // Collect all settings
        const settingsData = {};
        
        for (let category in currentSettings) {
            for (let setting of currentSettings[category]) {
                settingsData[setting.setting_key] = setting.setting_value;
            }
        }
        
        const response = await fetch('../backend/api/adminSettings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: 'update_settings',
                settings: settingsData
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(`Successfully updated ${result.data.updated_count} settings!`, 'success');
            saveButton.classList.add('success-pulse');
        } else {
            throw new Error(result.message);
        }
        
    } catch (error) {
        console.error('Error saving settings:', error);
        showNotification('Failed to save settings: ' + error.message, 'error');
    } finally {
        saveButton.innerHTML = originalText;
        saveButton.disabled = false;
        setTimeout(() => {
            saveButton.classList.remove('save-button-animate', 'success-pulse');
        }, 1000);
    }
}

function showConfirmModal(title, message, action, buttonText = 'Confirm', buttonClass = 'bg-red-600 hover:bg-red-700') {
    const modal = document.getElementById('confirmModal');
    const content = document.getElementById('confirmModalContent');
    const titleEl = document.getElementById('confirmTitle');
    const messageEl = document.getElementById('confirmMessage');
    const button = document.getElementById('confirmButton');
    
    titleEl.textContent = title;
    messageEl.textContent = message;
    button.textContent = buttonText;
    button.className = `flex-1 px-4 py-3 text-white rounded-xl transition-colors ${buttonClass}`;
    
    pendingAction = action;
    
    modal.classList.remove('hidden');
    setTimeout(() => {
        content.classList.remove('scale-90', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeConfirmModal() {
    const modal = document.getElementById('confirmModal');
    const content = document.getElementById('confirmModalContent');
    
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-90', 'opacity-0');
    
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

async function resetToDefaults() {
    showConfirmModal(
        'Reset to Defaults',
        'This will reset all settings to their default values. This action cannot be undone.',
        async () => {
            showLoading();
            try {
                const response = await fetch('../backend/api/adminSettings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'reset_to_defaults' })
                });
                
                const result = await response.json();
                if (result.success) {
                    showNotification('Settings reset to defaults successfully!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                showNotification('Failed to reset settings: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        },
        'Reset Settings',
        'bg-red-600 hover:bg-red-700'
    );
}

async function clearCache() {
    showLoading();
    try {
        const response = await fetch('../backend/api/adminSettings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'clear_cache' })
        });
        
        const result = await response.json();
        if (result.success) {
            showNotification('Cache cleared successfully!', 'success');
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showNotification('Failed to clear cache: ' + error.message, 'error');
    } finally {
        hideLoading();
    }
}

async function exportSettings() {
    showLoading();
    try {
        const response = await fetch('../backend/api/adminSettings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'export_settings' })
        });
        
        const result = await response.json();
        if (result.success) {
            // Download as JSON file
            const blob = new Blob([JSON.stringify(result.data, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `eco-tracker-settings-${new Date().toISOString().split('T')[0]}.json`;
            a.click();
            URL.revokeObjectURL(url);
            
            showNotification('Settings exported successfully!', 'success');
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showNotification('Failed to export settings: ' + error.message, 'error');
    } finally {
        hideLoading();
    }
}

function showNotification(message, type = 'info') {
    const notificationsContainer = document.getElementById('notifications');
    const notification = document.createElement('div');
    
    const colors = {
        'success': 'from-green-500 to-emerald-600',
        'error': 'from-red-500 to-red-600',
        'warning': 'from-yellow-500 to-orange-600',
        'info': 'from-blue-500 to-indigo-600'
    };
    
    const icons = {
        'success': 'fas fa-check-circle',
        'error': 'fas fa-exclamation-circle',
        'warning': 'fas fa-exclamation-triangle',
        'info': 'fas fa-info-circle'
    };
    
    notification.className = `notification-slide-in bg-gradient-to-r ${colors[type]} text-white p-4 rounded-xl shadow-lg max-w-sm relative overflow-hidden`;
    notification.innerHTML = `
        <div class="flex items-center space-x-3">
            <i class="${icons[type]} text-xl"></i>
            <span class="font-medium">${message}</span>
            <button onclick="this.parentElement.parentElement.remove()" class="ml-auto text-white hover:text-gray-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    notificationsContainer.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

function showLoading() {
    document.getElementById('loadingOverlay').classList.remove('hidden');
}

function hideLoading() {
    document.getElementById('loadingOverlay').classList.add('hidden');
}

// Update tab styles with CSS
const style = document.createElement('style');
style.textContent = `
    .tab-item {
        border-bottom: 3px solid transparent;
        color: #6B7280;
    }
    
    .tab-item.active {
        color: #3B82F6;
        border-bottom-color: #3B82F6;
        background-color: rgba(59, 130, 246, 0.05);
    }
    
    .tab-item:hover:not(.active) {
        color: #374151;
        background-color: rgba(107, 114, 128, 0.05);
    }
`;
document.head.appendChild(style);
</script>

<?php include 'includes/footer.php'; ?>