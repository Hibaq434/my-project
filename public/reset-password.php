<?php
$pageTitle = "Reset Password";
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

// Get token from URL
$token = $_GET['token'] ?? '';
?>

<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="absolute inset-0 bg-black opacity-10"></div>
    
    <!-- Reset Password Form -->
    <div class="relative z-10 max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-2xl p-8 animate-fade-in-up">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="logo flex justify-center items-center space-x-2 text-primary mb-4">
                    <i class="fas fa-leaf text-4xl animate-float"></i>
                    <span class="text-2xl font-bold">EcoTracker</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">Reset Password</h1>
                <p class="text-gray-600">Enter your new password below.</p>
            </div>

            <?php if (empty($token)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    Invalid or missing reset token. Please request a new link.
                </div>
                <div class="text-center">
                    <a href="forgot-password.php" class="text-primary hover:underline font-medium">
                        Request Reset Link
                    </a>
                </div>
            <?php else: ?>
                <!-- Reset Password Form -->
                <form id="resetPasswordForm" class="space-y-6">
                    <input type="hidden" id="token" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <!-- New Password Field -->
                    <div class="animate-slide-in-left">
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-lock mr-1"></i> New Password
                        </label>
                        <div class="relative">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                required 
                                minlength="8"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200"
                                placeholder="Min. 8 characters"
                            >
                            <button type="button" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600 toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Confirm Password Field -->
                    <div class="animate-slide-in-right">
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-check-double mr-1"></i> Confirm Password
                        </label>
                        <div class="relative">
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200"
                                placeholder="Repeat new password"
                            >
                            <button type="button" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600 toggle-password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Error Message -->
                    <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <span id="errorText"></span>
                    </div>

                    <!-- Success Message -->
                    <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                        <i class="fas fa-check-circle mr-2"></i>
                        <span id="successText"></span>
                    </div>

                    <!-- Submit Button -->
                    <button 
                        type="submit" 
                        id="resetButton"
                        class="w-full bg-primary text-white py-3 px-4 rounded-lg font-semibold hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-all duration-200 transform hover:scale-105"
                    >
                        <span id="resetButtonText">
                            <i class="fas fa-key mr-2"></i>
                            Update Password
                        </span>
                        <span id="resetSpinner" class="hidden">
                            <i class="fas fa-spinner fa-spin mr-2"></i>
                            Updating...
                        </span>
                    </button>
                </form>
            <?php endif; ?>

            <!-- Back to Login -->
            <div class="mt-8 text-center">
                <p class="text-gray-600">
                    Suddenly remembered? 
                    <a href="login.php" class="font-medium text-primary hover:text-primary-dark transition-colors duration-200">
                        Sign in <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const resetPasswordForm = document.getElementById('resetPasswordForm');
    const errorMessage = document.getElementById('errorMessage');
    const errorText = document.getElementById('errorText');
    const successMessage = document.getElementById('successMessage');
    const successText = document.getElementById('successText');
    const resetButton = document.getElementById('resetButton');
    const resetButtonText = document.getElementById('resetButtonText');
    const resetSpinner = document.getElementById('resetSpinner');

    // Toggle Password Visibility
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', () => {
            const input = button.parentElement.querySelector('input');
            const icon = button.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    });

    if (resetPasswordForm) {
        resetPasswordForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const token = document.getElementById('token').value;

            // Client-side validation
            if (password !== confirmPassword) {
                showError('Passwords do not match');
                return;
            }

            if (password.length < 8) {
                showError('Password must be at least 8 characters long');
                return;
            }

            setLoading(true);
            hideMessages();

            try {
                const response = await fetch('../backend/auth/reset-password.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ token, password })
                });

                const data = await response.json();

                if (data.success) {
                    showSuccess(data.message || 'Password reset successfully! Redirecting to login...');
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 3000);
                } else {
                    showError(data.message || 'Failed to reset password');
                }
            } catch (error) {
                console.error('Error:', error);
                showError('An error occurred. Please try again later.');
            } finally {
                setLoading(false);
            }
        });
    }

    function showError(message) {
        errorText.textContent = message;
        errorMessage.classList.remove('hidden');
        successMessage.classList.add('hidden');
    }

    function showSuccess(message) {
        successText.textContent = message;
        successMessage.classList.remove('hidden');
        errorMessage.classList.add('hidden');
        resetPasswordForm.reset();
    }

    function hideMessages() {
        errorMessage.classList.add('hidden');
        successMessage.classList.add('hidden');
    }

    function setLoading(isLoading) {
        resetButton.disabled = isLoading;
        if (isLoading) {
            resetButtonText.classList.add('hidden');
            resetSpinner.classList.remove('hidden');
        } else {
            resetButtonText.classList.remove('hidden');
            resetSpinner.classList.add('hidden');
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
