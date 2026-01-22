<?php
$pageTitle = "Login";
$additionalHead = '
    <style>
        body {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%);
        }
        main {
            display: block !important;
            background: transparent;
        }
    </style>
';
include 'includes/header.php';
?>

<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="absolute inset-0 bg-black opacity-10"></div>
    
    <!-- Login Form -->
    <div class="relative z-10 max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-2xl p-8 animate-fade-in-up">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="logo flex justify-center items-center space-x-2 text-primary mb-4">
                    <i class="fas fa-leaf text-4xl animate-float"></i>
                    <span class="text-2xl font-bold">EcoTracker</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">Welcome Back!</h1>
                <p class="text-gray-600">Sign in to continue your eco journey</p>
            </div>

            <!-- Login Form -->
            <form id="loginForm" class="space-y-6">
                <!-- Success Message for logout -->
                <div id="logoutMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg animate-fade-in-up">
                    <i class="fas fa-check-circle mr-2"></i>
                    <span>You have been successfully logged out.</span>
                </div>

                <!-- Info Message for already logged out -->
                <div id="alreadyLoggedOutMessage" class="hidden bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg animate-fade-in-up">
                    <i class="fas fa-info-circle mr-2"></i>
                    <span>You are already logged out.</span>
                </div>

                <!-- Email/Username Field -->
                <div class="animate-slide-in-left">
                    <label for="login" class="block text-sm font-medium text-gray-700 mb-2">
                        Email or Username
                    </label>
                    <input 
                        type="text" 
                        id="login" 
                        name="login" 
                        required 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200 transform hover:scale-105"
                        placeholder="Enter your email or username"
                    >
                </div>

                <!-- Password Field -->
                <div class="animate-slide-in-right">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        Password
                    </label>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required 
                            class="w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200 transform hover:scale-105"
                            placeholder="Enter your password"
                        >
                        <button 
                            type="button" 
                            onclick="togglePassword()" 
                            id="passwordToggle"
                            class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors duration-200"
                        >
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Error Message -->
                <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg animate-fade-in-up">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span id="errorText"></span>
                </div>

                <!-- Success Message -->
                <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg animate-fade-in-up">
                    <i class="fas fa-check-circle mr-2"></i>
                    <span id="successText"></span>
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between animate-fade-in-up">
                    <label class="flex items-center">
                        <input type="checkbox" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
                        <span class="ml-2 text-sm text-gray-600">Remember me</span>
                    </label>
                    <a href="forgot-password.php" class="text-sm text-primary hover:text-primary-dark transition-colors duration-200">
                        Forgot password?
                    </a>
                </div>

                <!-- Login Button -->
                <button 
                    type="submit" 
                    id="loginButton"
                    class="w-full bg-primary text-white py-3 px-4 rounded-lg font-semibold hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-all duration-200 transform hover:scale-105 animate-fade-in-up"
                >
                    <span id="loginButtonText">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Sign In
                    </span>
                    <span id="loginSpinner" class="hidden">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        Signing In...
                    </span>
                </button>
            </form>

            <!-- Social Login Divider -->
            <div class="mt-6 animate-fade-in-up">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">Or continue with</span>
                    </div>
                </div>
            </div>

            <!-- Social Login Buttons -->
            <div class="mt-6 grid grid-cols-2 gap-3 animate-fade-in-up">
                <button class="w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-lg shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 transition-all duration-200 transform hover:scale-105">
                    <i class="fab fa-google text-lg mr-2"></i>
                    Google
                </button>

                <button class="w-full inline-flex justify-center py-2 px-4 border border-gray-300 rounded-lg shadow-sm bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 transition-all duration-200 transform hover:scale-105">
                    <i class="fab fa-github text-lg mr-2"></i>
                    GitHub
                </button>
            </div>

            <!-- Sign Up Link -->
            <div class="mt-8 text-center animate-fade-in-up">
                <p class="text-gray-600">
                    Don't have an account? 
                    <a href="register.php" class="font-medium text-primary hover:text-primary-dark transition-colors duration-200">
                        Join the movement <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </p>
            </div>

            <!-- Back to Home -->
            <div class="mt-4 text-center animate-fade-in-up">
                <a href="index.php" class="text-sm text-gray-500 hover:text-gray-700 transition-colors duration-200">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Home
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle password visibility
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('passwordToggle');
    const icon = passwordToggle.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        passwordInput.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

// Handle form submission
document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const loginButton = document.getElementById('loginButton');
    const loginButtonText = document.getElementById('loginButtonText');
    const loginSpinner = document.getElementById('loginSpinner');
    const errorMessage = document.getElementById('errorMessage');
    const successMessage = document.getElementById('successMessage');
    
    // Show loading state
    loginButton.disabled = true;
    loginButtonText.classList.add('hidden');
    loginSpinner.classList.remove('hidden');
    errorMessage.classList.add('hidden');
    successMessage.classList.add('hidden');
    
    try {
        const formData = new FormData(e.target);
        const loginData = {
            login: formData.get('login'),
            password: formData.get('password')
        };
        
        const response = await fetch('../backend/auth/login.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(loginData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('successText').textContent = result.message;
            successMessage.classList.remove('hidden');
            
            // Redirect based on user role using the redirect_url from server
            setTimeout(() => {
                const redirectUrl = result.data?.redirect_url || 'dashboard.php';
                window.location.href = redirectUrl;
            }, 1000);
        } else {
            document.getElementById('errorText').textContent = result.error || 'Login failed. Please try again.';
            errorMessage.classList.remove('hidden');
        }
    } catch (error) {
        console.error('Login error:', error);
        document.getElementById('errorText').textContent = 'Network error. Please check your connection and try again.';
        errorMessage.classList.remove('hidden');
    } finally {
        // Reset loading state
        loginButton.disabled = false;
        loginButtonText.classList.remove('hidden');
        loginSpinner.classList.add('hidden');
    }
});

// Add some smooth animations on input focus
document.addEventListener('DOMContentLoaded', function() {
    // Check for URL parameters and show messages
    const urlParams = new URLSearchParams(window.location.search);
    const message = urlParams.get('message');
    const error = urlParams.get('error');
    
    if (message === 'logout_success') {
        document.getElementById('logoutMessage').classList.remove('hidden');
        // Clear URL parameters after showing message
        setTimeout(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 100);
    } else if (message === 'already_logged_out') {
        document.getElementById('alreadyLoggedOutMessage').classList.remove('hidden');
        setTimeout(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 100);
    } else if (error === 'logout_failed') {
        document.getElementById('errorText').textContent = 'Logout failed. Please try again.';
        document.getElementById('errorMessage').classList.remove('hidden');
        setTimeout(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 100);
    }
    
    const inputs = document.querySelectorAll('input');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('transform', 'scale-105');
        });
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('transform', 'scale-105');
        });
    });
    
    // Auto-focus first input
    document.getElementById('login').focus();
});
</script>

<?php
$additionalFooter = '
<style>
    footer { margin-top: 0; }
</style>
';
include 'includes/footer.php'; 
?>