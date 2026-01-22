<?php
$pageTitle = "Forgot Password";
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
    
    <!-- Forgot Password Form -->
    <div class="relative z-10 max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-2xl p-8 animate-fade-in-up">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="logo flex justify-center items-center space-x-2 text-primary mb-4">
                    <i class="fas fa-leaf text-4xl animate-float"></i>
                    <span class="text-2xl font-bold">EcoTracker</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">Forgot Password?</h1>
                <p class="text-gray-600">No worries! We'll send you reset instructions.</p>
            </div>

            <!-- Forgot Password Form -->
            <form id="forgotPasswordForm" class="space-y-6">
                <!-- Email Field -->
                <div class="animate-slide-in-left">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-1"></i> Email Address
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200 transform hover:scale-105"
                        placeholder="Enter your email address"
                    >
                    <p class="text-xs text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i> 
                        Enter the email you used to register
                    </p>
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

                <!-- Info Message -->
                <div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg">
                    <i class="fas fa-shield-alt mr-2"></i>
                    <span class="text-sm">For security, password reset links expire in 1 hour.</span>
                </div>

                <!-- Submit Button -->
                <button 
                    type="submit" 
                    id="resetButton"
                    class="w-full bg-primary text-white py-3 px-4 rounded-lg font-semibold hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-all duration-200 transform hover:scale-105 animate-fade-in-up"
                >
                    <span id="resetButtonText">
                        <i class="fas fa-paper-plane mr-2"></i>
                        Send Reset Link
                    </span>
                    <span id="resetSpinner" class="hidden">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        Sending...
                    </span>
                </button>
            </form>

            <!-- Back to Login -->
            <div class="mt-8 text-center animate-fade-in-up">
                <p class="text-gray-600">
                    Remember your password? 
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
// Handle form submission
document.getElementById('forgotPasswordForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const resetButton = document.getElementById('resetButton');
    const resetButtonText = document.getElementById('resetButtonText');
    const resetSpinner = document.getElementById('resetSpinner');
    const errorMessage = document.getElementById('errorMessage');
    const successMessage = document.getElementById('successMessage');
    const emailInput = document.getElementById('email');
    
    // Show loading state
    resetButton.disabled = true;
    resetButtonText.classList.add('hidden');
    resetSpinner.classList.remove('hidden');
    errorMessage.classList.add('hidden');
    successMessage.classList.add('hidden');
    
    try {
        const formData = new FormData(e.target);
        const resetData = {
            email: formData.get('email')
        };
        
        const response = await fetch('../backend/auth/forgot-password.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(resetData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('successText').textContent = result.message;
            successMessage.classList.remove('hidden');
            
            // Clear the form
            emailInput.value = '';
            
            // Optionally redirect to login after a delay
            setTimeout(() => {
                window.location.href = 'login.php?message=reset_email_sent';
            }, 5000);
        } else {
            document.getElementById('errorText').textContent = result.error || 'Failed to send reset link. Please try again.';
            errorMessage.classList.remove('hidden');
        }
    } catch (error) {
        console.error('Forgot password error:', error);
        document.getElementById('errorText').textContent = 'Network error. Please check your connection and try again.';
        errorMessage.classList.remove('hidden');
    } finally {
        // Reset loading state
        resetButton.disabled = false;
        resetButtonText.classList.remove('hidden');
        resetSpinner.classList.add('hidden');
    }
});

// Add smooth animations on input focus
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('email');
    
    input.addEventListener('focus', function() {
        this.parentElement.classList.add('transform', 'scale-105');
    });
    
    input.addEventListener('blur', function() {
        this.parentElement.classList.remove('transform', 'scale-105');
    });
    
    // Auto-focus email input
    input.focus();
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
