<?php
$pageTitle = "Register";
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
    
    <!-- Registration Form -->
    <div class="relative z-10 max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-2xl p-8 animate-fade-in-up">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="logo flex justify-center items-center space-x-2 text-primary mb-4">
                    <i class="fas fa-leaf text-4xl animate-float"></i>
                    <span class="text-2xl font-bold">EcoTracker</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">Join the Movement!</h1>
                <p class="text-gray-600">Start your eco-friendly journey today</p>
            </div>

            <!-- Registration Form -->
            <form id="registerForm" class="space-y-6">
                <!-- Name Fields -->
                <div class="grid grid-cols-2 gap-4 animate-slide-in-left">
                    <div>
                        <label for="firstName" class="block text-sm font-medium text-gray-700 mb-2">
                            First Name
                        </label>
                        <input 
                            type="text" 
                            id="firstName" 
                            name="firstName" 
                            required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200"
                            placeholder="John"
                        >
                    </div>
                    <div>
                        <label for="lastName" class="block text-sm font-medium text-gray-700 mb-2">
                            Last Name
                        </label>
                        <input 
                            type="text" 
                            id="lastName" 
                            name="lastName" 
                            required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200"
                            placeholder="Doe"
                        >
                    </div>
                </div>

                <!-- Username Field -->
                <div class="animate-slide-in-right">
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                        Username
                    </label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required 
                        minlength="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200"
                        placeholder="Choose a unique username"
                    >
                    <p class="text-xs text-gray-500 mt-1">At least 3 characters, no spaces</p>
                </div>

                <!-- Email Field -->
                <div class="animate-slide-in-left">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        Email Address
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200"
                        placeholder="your.email@example.com"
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
                            minlength="6"
                            class="w-full px-3 py-2 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200"
                            placeholder="Create a secure password"
                        >
                        <button 
                            type="button" 
                            onclick="togglePassword('password', 'passwordToggle')" 
                            id="passwordToggle"
                            class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors duration-200"
                        >
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="passwordStrength" class="mt-2 text-sm"></div>
                </div>

                <!-- Confirm Password Field -->
                <div class="animate-slide-in-left">
                    <label for="confirmPassword" class="block text-sm font-medium text-gray-700 mb-2">
                        Confirm Password
                    </label>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="confirmPassword" 
                            name="confirmPassword" 
                            required 
                            class="w-full px-3 py-2 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200"
                            placeholder="Confirm your password"
                        >
                        <button 
                            type="button" 
                            onclick="togglePassword('confirmPassword', 'confirmPasswordToggle')" 
                            id="confirmPasswordToggle"
                            class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors duration-200"
                        >
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="passwordMatch" class="mt-2 text-sm"></div>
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

                <!-- Terms and Conditions -->
                <div class="flex items-center animate-fade-in-up">
                    <input 
                        type="checkbox" 
                        id="terms" 
                        name="terms" 
                        required 
                        class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary"
                    >
                    <label for="terms" class="ml-2 text-sm text-gray-600">
                        I agree to the 
                        <a href="terms.php" class="text-primary hover:text-primary-dark">Terms of Service</a> 
                        and 
                        <a href="privacy.php" class="text-primary hover:text-primary-dark">Privacy Policy</a>
                    </label>
                </div>

                <!-- Register Button -->
                <button 
                    type="submit" 
                    id="registerButton"
                    class="w-full bg-primary text-white py-3 px-4 rounded-lg font-semibold hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-all duration-200 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed animate-fade-in-up"
                >
                    <span id="registerButtonText">
                        <i class="fas fa-user-plus mr-2"></i>
                        Create Account
                    </span>
                    <span id="registerSpinner" class="hidden">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        Creating Account...
                    </span>
                </button>
            </form>

            <!-- Social Registration Divider -->
            <div class="mt-6 animate-fade-in-up">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">Or register with</span>
                    </div>
                </div>
            </div>

            <!-- Social Registration Buttons -->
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

            <!-- Sign In Link -->
            <div class="mt-8 text-center animate-fade-in-up">
                <p class="text-gray-600">
                    Already have an account? 
                    <a href="login.php" class="font-medium text-primary hover:text-primary-dark transition-colors duration-200">
                        Sign in <i class="fas fa-arrow-right ml-1"></i>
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
function togglePassword(inputId, toggleId) {
    const passwordInput = document.getElementById(inputId);
    const passwordToggle = document.getElementById(toggleId);
    const icon = passwordToggle.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        passwordInput.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

// Check password strength
function checkPasswordStrength(password) {
    const strengthDiv = document.getElementById('passwordStrength');
    let strength = 0;
    let message = '';
    let color = '';

    if (password.length >= 6) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;

    switch (strength) {
        case 0:
        case 1:
            message = '❌ Weak password';
            color = 'text-red-500';
            break;
        case 2:
            message = '⚠️ Fair password';
            color = 'text-yellow-500';
            break;
        case 3:
            message = '✅ Good password';
            color = 'text-blue-500';
            break;
        case 4:
            message = '💪 Strong password';
            color = 'text-green-500';
            break;
        case 5:
            message = '🔒 Very strong password';
            color = 'text-green-600';
            break;
    }

    strengthDiv.textContent = message;
    strengthDiv.className = `mt-2 text-sm ${color}`;
}

// Check password match
function checkPasswordMatch() {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const matchDiv = document.getElementById('passwordMatch');

    if (confirmPassword === '') {
        matchDiv.textContent = '';
        return;
    }

    if (password === confirmPassword) {
        matchDiv.textContent = '✅ Passwords match';
        matchDiv.className = 'mt-2 text-sm text-green-500';
    } else {
        matchDiv.textContent = '❌ Passwords do not match';
        matchDiv.className = 'mt-2 text-sm text-red-500';
    }
}

// Event listeners for real-time validation
document.getElementById('password').addEventListener('input', function() {
    checkPasswordStrength(this.value);
    checkPasswordMatch();
});

document.getElementById('confirmPassword').addEventListener('input', checkPasswordMatch);

// Handle form submission
document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const registerButton = document.getElementById('registerButton');
    const registerButtonText = document.getElementById('registerButtonText');
    const registerSpinner = document.getElementById('registerSpinner');
    const errorMessage = document.getElementById('errorMessage');
    const successMessage = document.getElementById('successMessage');
    
    // Show loading state
    registerButton.disabled = true;
    registerButtonText.classList.add('hidden');
    registerSpinner.classList.remove('hidden');
    errorMessage.classList.add('hidden');
    successMessage.classList.add('hidden');
    
    try {
        const formData = new FormData(e.target);
        const registerData = {
            firstName: formData.get('firstName'),
            lastName: formData.get('lastName'),
            username: formData.get('username'),
            email: formData.get('email'),
            password: formData.get('password'),
            confirmPassword: formData.get('confirmPassword')
        };
        
        const response = await fetch('../backend/auth/register.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(registerData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('successText').textContent = result.message;
            successMessage.classList.remove('hidden');
            
            // Redirect to login page after success
            setTimeout(() => {
                window.location.href = 'login.php?message=registration_success';
            }, 2000);
        } else {
            document.getElementById('errorText').textContent = result.error || 'Registration failed. Please try again.';
            errorMessage.classList.remove('hidden');
        }
    } catch (error) {
        console.error('Registration error:', error);
        document.getElementById('errorText').textContent = 'Network error. Please check your connection and try again.';
        errorMessage.classList.remove('hidden');
    } finally {
        // Reset loading state
        registerButton.disabled = false;
        registerButtonText.classList.remove('hidden');
        registerSpinner.classList.add('hidden');
    }
});

// Add smooth animations for inputs
document.addEventListener('DOMContentLoaded', function() {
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
    document.getElementById('firstName').focus();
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