<?php
$pageTitle = "Contact Us";
$additionalHead = '
    <style>
        .contact-hero {
            background: linear-gradient(135deg, #4ecb4a 0%, #45af2a 50%, #2d7a1c 100%);
            position: relative;
            overflow: hidden;
        }
        .contact-hero::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width=\"40\" height=\"40\" viewBox=\"0 0 40 40\" xmlns=\"http://www.w3.org/2000/svg\"%3E%3Cg fill=\"%23ffffff\" fill-opacity=\"0.1\"%3E%3Cpath d=\"M20 20L0 0h40v40L20 20z\"/%3E%3C/g%3E%3C/svg%3E") repeat;
            animation: float 15s ease-in-out infinite;
        }
        .contact-form {
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: all 0.3s ease;
        }
        .contact-form:hover {
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.1);
            transform: translateY(-5px);
        }
        .form-group {
            position: relative;
            transition: all 0.3s ease;
        }
        .form-group:focus-within {
            transform: translateY(-2px);
        }
        .form-input {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .form-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
        }
        .floating-label {
            position: absolute;
            top: 12px;
            left: 16px;
            color: #6b7280;
            transition: all 0.3s ease;
            pointer-events: none;
            background: white;
            padding: 0 4px;
        }
        .form-input:focus + .floating-label,
        .form-input:not(:placeholder-shown) + .floating-label {
            top: -8px;
            left: 12px;
            font-size: 0.75rem;
            color: var(--primary);
            font-weight: 500;
        }
        .contact-card {
            background: linear-gradient(145deg, #ffffff, #f1f5f9);
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }
        .contact-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transition: left 0.5s ease;
        }
        .contact-card:hover::before {
            left: 0;
        }
        .contact-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 15px 35px rgba(16, 185, 129, 0.15);
        }
        .contact-icon {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            transition: all 0.3s ease;
        }
        .contact-card:hover .contact-icon {
            transform: rotateY(180deg);
        }
        .faq-item {
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: all 0.3s ease;
        }
        .faq-item:hover {
            border-color: var(--primary);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.1);
        }
        .faq-toggle {
            transition: transform 0.3s ease;
        }
        .faq-toggle.active {
            transform: rotate(180deg);
        }
        .send-button {
            background: linear-gradient(135deg, var(--primary, #4ecb4a), var(--secondary, #abf62d));
            position: relative;
            overflow: hidden;
            color: #000000 !important;
        }
        .send-button::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }
        .send-button:hover::before {
            left: 100%;
        }
        .office-card {
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .office-card:hover {
            transform: translateY(-10px) rotateX(5deg);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.1);
        }
        .response-time {
            background: linear-gradient(135deg, #fef3c7, #fbbf24);
            animation: pulse 2s ease-in-out infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }
    </style>
';
include 'includes/header.php';
?>

<div class="min-h-screen">
    <!-- Hero Section -->
    <div class="contact-hero text-white py-16 animate-fade-in-up">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto text-center">
                <div class="relative z-10">
                    <h1 class="text-5xl font-bold mb-6">Get In Touch</h1>
                    <p class="text-xl opacity-90 mb-8">Have questions about your eco journey? We're here to help you make a positive impact on our planet.</p>
                    <div class="response-time inline-block px-6 py-3 bg-white bg-opacity-20 backdrop-blur-sm rounded-full text-sm font-medium">
                        <i class="fas fa-clock mr-2"></i>We typically respond within 24 hours
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mx-auto px-4 py-16">
        <!-- Message Tracking Notice -->
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-2xl p-8 mb-12 -mt-8 relative z-10 animate-fade-in-up">
            <div class="flex items-start space-x-4">
                <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-bell text-white text-2xl"></i>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-blue-900 mb-3">Track Your Messages & Get Responses</h3>
                    <p class="text-blue-700 mb-4 leading-relaxed">
                        After sending your message, you can track its status and view admin responses in your personal support dashboard. 
                        We'll notify you when we respond, and you can even start a live chat conversation with our support team!
                    </p>
                    <div class="flex flex-wrap gap-4">
                        <a href="support.php" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 shadow-lg">
                            <i class="fas fa-comments mr-2"></i>View My Messages
                        </a>
                        <button onclick="showTrackingInfo()" class="bg-white text-blue-600 border border-blue-600 hover:bg-blue-50 px-6 py-3 rounded-lg font-semibold transition-all duration-300">
                            <i class="fas fa-question-circle mr-2"></i>How It Works
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Methods -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-16 relative z-10">
            <div class="contact-card p-8 rounded-xl text-center animate-slide-in-left stagger-animation" style="--i: 1;">
                <div class="contact-icon w-16 h-16 rounded-full flex items-center justify-center text-white mx-auto mb-6">
                    <i class="fas fa-envelope text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Email Support</h3>
                <p class="text-gray-600 mb-4">Get detailed help via email with our eco experts</p>
                <a href="mailto:support@ecotracker.com" class="text-primary hover:text-primary-dark font-semibold transition-colors">
                    support@ecotracker.com
                </a>
            </div>

            <div class="contact-card p-8 rounded-xl text-center animate-slide-in-left stagger-animation" style="--i: 3;">
                <div class="contact-icon w-16 h-16 rounded-full flex items-center justify-center text-white mx-auto mb-6">
                    <i class="fas fa-users text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Community</h3>
                <p class="text-gray-600 mb-4">Connect with other eco-warriors in our forum</p>
                <a href="community.php" class="text-primary hover:text-primary-dark font-semibold transition-colors">
                    Join Community
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
            <!-- Contact Form -->
            <div class="animate-slide-in-left">
                <div class="contact-form p-8 rounded-2xl">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Send us a message</h2>
                    
                    <form id="contactForm" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="form-group">
                                <input type="text" name="name" class="form-input w-full px-4 py-4 rounded-lg bg-white placeholder-transparent" placeholder="Your Name" value="<?php echo isset($userName) && $userName !== 'User' ? htmlspecialchars($userName) : ''; ?>" required>
                                <label class="floating-label">Your Name</label>
                            </div>
                            
                            <div class="form-group">
                                <input type="email" name="email" class="form-input w-full px-4 py-4 rounded-lg bg-white placeholder-transparent" placeholder="Your Email" value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>" required>
                                <label class="floating-label">Your Email</label>
                            </div>
                        </div>

                        <div class="form-group">
                            <select name="subject" class="form-input w-full px-4 py-4 rounded-lg bg-white" required>
                                <option value="">Select a topic</option>
                                <option value="general">General Inquiry</option>
                                <option value="habits">Habit Tracking Help</option>
                                <option value="challenges">Challenge Support</option>
                                <option value="technical">Technical Issue</option>
                                <option value="feedback">Feedback & Suggestions</option>
                                <option value="partnership">Partnership Opportunities</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <textarea name="message" rows="6" class="form-input w-full px-4 py-4 rounded-lg bg-white placeholder-transparent" placeholder="Your Message" required></textarea>
                            <label class="floating-label">Your Message</label>
                        </div>

                        <div class="flex items-center space-x-3">
                            <input type="checkbox" id="newsletter" name="newsletter" class="w-4 h-4 text-primary bg-gray-100 border-gray-300 rounded focus:ring-primary">
                            <label for="newsletter" class="text-sm text-gray-600">
                                Subscribe to our eco tips newsletter
                            </label>
                        </div>

                        <button type="submit" class="send-button w-full py-4 text-black rounded-lg font-semibold text-lg transition-all duration-300 transform hover:scale-105 shadow-lg">
                            <i class="fas fa-paper-plane mr-2"></i>Send Message
                        </button>
                        
                        <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <i class="fas fa-info-circle text-blue-600"></i>
                                <div class="text-sm text-blue-700">
                                    <strong>After sending:</strong> You'll be redirected to your support dashboard where you can track your message status and see admin responses in real-time.
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Support Information -->
            <div class="animate-slide-in-right">
                <!-- FAQ Section -->
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Frequently Asked Questions</h2>
                    
                    <div class="space-y-4" id="faqList">
                        <div class="faq-item bg-white p-6 rounded-lg">
                            <button onclick="toggleFAQ(this)" class="w-full flex items-center justify-between text-left">
                                <h4 class="font-semibold text-gray-900">How do I track my daily habits?</h4>
                                <i class="fas fa-chevron-down faq-toggle text-primary"></i>
                            </button>
                            <div class="faq-content hidden mt-4 text-gray-600">
                                <p>You can track your daily habits by going to the Habits page and clicking "Mark Complete" next to each habit you've accomplished. Your progress will be automatically saved and counted towards your eco score.</p>
                            </div>
                        </div>

                        <div class="faq-item bg-white p-6 rounded-lg">
                            <button onclick="toggleFAQ(this)" class="w-full flex items-center justify-between text-left">
                                <h4 class="font-semibold text-gray-900">How are eco points calculated?</h4>
                                <i class="fas fa-chevron-down faq-toggle text-primary"></i>
                            </button>
                            <div class="faq-content hidden mt-4 text-gray-600">
                                <p>Eco points are awarded based on the environmental impact of your actions. Larger impact activities like using public transport earn more points than smaller actions like turning off lights. Points range from 5-50 per activity.</p>
                            </div>
                        </div>

                        <div class="faq-item bg-white p-6 rounded-lg">
                            <button onclick="toggleFAQ(this)" class="w-full flex items-center justify-between text-left">
                                <h4 class="font-semibold text-gray-900">Can I create custom challenges?</h4>
                                <i class="fas fa-chevron-down faq-toggle text-primary"></i>
                            </button>
                            <div class="faq-content hidden mt-4 text-gray-600">
                                <p>Yes! You can create your own eco challenges for yourself or invite others to join. Go to the Challenges page and click "Create Challenge" to get started.</p>
                            </div>
                        </div>

                        <div class="faq-item bg-white p-6 rounded-lg">
                            <button onclick="toggleFAQ(this)" class="w-full flex items-center justify-between text-left">
                                <h4 class="font-semibold text-gray-900">Is my data private and secure?</h4>
                                <i class="fas fa-chevron-down faq-toggle text-primary"></i>
                            </button>
                            <div class="faq-content hidden mt-4 text-gray-600">
                                <p>Absolutely! We take your privacy seriously. Your personal data is encrypted and never shared with third parties. You can control your privacy settings and data sharing preferences in the Settings page.</p>
                            </div>
                        </div>

                        <div class="faq-item bg-white p-6 rounded-lg">
                            <button onclick="toggleFAQ(this)" class="w-full flex items-center justify-between text-left">
                                <h4 class="font-semibold text-gray-900">How can I reset my password?</h4>
                                <i class="fas fa-chevron-down faq-toggle text-primary"></i>
                            </button>
                            <div class="faq-content hidden mt-4 text-gray-600">
                                <p>You can reset your password by clicking "Forgot Password" on the login page, or by going to Settings > Account > Change Password if you're already logged in.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Office Information -->
                <div class="office-card bg-white p-8 rounded-2xl shadow-sm">
                    <h3 class="text-xl font-bold text-gray-900 mb-6">Our Office</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-start space-x-4">
                            <div class="w-10 h-10 bg-primary-light rounded-full flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-map-marker-alt text-primary"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900">Address</h4>
                                <p class="text-gray-600">123 Green Street<br>Eco City, EC 12345<br>United States</p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-4">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-phone text-green-600"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900">Phone</h4>
                                <p class="text-gray-600">+1 (555) 123-4567</p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-4">
                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-clock text-blue-600"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900">Business Hours</h4>
                                <p class="text-gray-600">Monday - Friday: 9:00 AM - 6:00 PM<br>Saturday: 10:00 AM - 4:00 PM<br>Sunday: Closed</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 pt-6 border-t border-gray-100">
                        <h4 class="font-semibold text-gray-900 mb-4">Follow Us</h4>
                        <div class="flex space-x-4">
                            <a href="#" class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center text-white hover:bg-blue-700 transition-colors">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="w-10 h-10 bg-blue-400 rounded-full flex items-center justify-center text-white hover:bg-blue-500 transition-colors">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="w-10 h-10 bg-green-600 rounded-full flex items-center justify-center text-white hover:bg-green-700 transition-colors">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" class="w-10 h-10 bg-blue-800 rounded-full flex items-center justify-center text-white hover:bg-blue-900 transition-colors">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

       
    </div>
</div>

<!-- Message Tracking Info Modal -->
<div id="trackingInfoModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden p-4">
    <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] shadow-2xl transform scale-95 transition-all duration-300 overflow-hidden" id="trackingModalContent">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-500 to-indigo-500 text-white p-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                        <i class="fas fa-route text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold">How Message Tracking Works</h3>
                </div>
                <button onclick="closeTrackingInfo()" class="w-10 h-10 bg-white/20 hover:bg-white/30 rounded-xl flex items-center justify-center transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <!-- Content -->
        <div class="p-6 overflow-y-auto max-h-[calc(90vh-5rem)]">
            <div class="space-y-6">
                <!-- Step 1 -->
                <div class="flex items-start space-x-4">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-green-600 font-bold">1</span>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-2">Submit Your Message</h4>
                        <p class="text-gray-600">Fill out the contact form below with your question or concern. Your message will be instantly saved in our system.</p>
                    </div>
                </div>
                
                <!-- Step 2 -->
                <div class="flex items-start space-x-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-blue-600 font-bold">2</span>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-2">Track Message Status</h4>
                        <p class="text-gray-600">Your message goes through different status stages:</p>
                        <div class="mt-2 space-y-2">
                            <div class="flex items-center space-x-2">
                                <span class="w-3 h-3 bg-red-400 rounded-full"></span>
                                <span class="text-sm text-gray-600"><strong>New:</strong> Just submitted, awaiting review</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-3 h-3 bg-blue-400 rounded-full"></span>
                                <span class="text-sm text-gray-600"><strong>Read:</strong> Our team has seen your message</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-3 h-3 bg-purple-400 rounded-full"></span>
                                <span class="text-sm text-gray-600"><strong>Replied:</strong> We've sent you a response!</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-3 h-3 bg-green-400 rounded-full"></span>
                                <span class="text-sm text-gray-600"><strong>Resolved:</strong> Issue solved</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Step 3 -->
                <div class="flex items-start space-x-4">
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-purple-600 font-bold">3</span>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-2">Get Admin Responses</h4>
                        <p class="text-gray-600">When our team responds to your message, you'll see:</p>
                        <ul class="mt-2 text-sm text-gray-600 space-y-1">
                            <li>• Detailed written responses from our support team</li>
                            <li>• The name of the team member who helped you</li>
                            <li>• Timestamps showing when responses were sent</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Step 4 -->
                <div class="flex items-start space-x-4">
                    <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-orange-600 font-bold">4</span>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 mb-2">Live Chat Option</h4>
                        <p class="text-gray-600">For immediate help, you can also:</p>
                        <ul class="mt-2 text-sm text-gray-600 space-y-1">
                            <li>• Start a live chat conversation</li>
                            <li>• Get real-time responses from our team</li>
                            <li>• Have back-and-forth discussions about your issue</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="mt-8 p-4 bg-gray-50 rounded-xl">
                <h5 class="font-bold text-gray-900 mb-3">Ready to get started?</h5>
                <div class="flex flex-wrap gap-3">
                    <a href="support.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-comments mr-2"></i>View My Messages
                    </a>
                    <button onclick="closeTrackingInfo(); document.getElementById('contactForm').scrollIntoView({behavior: 'smooth'});" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-paper-plane mr-2"></i>Send Message Now
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showTrackingInfo() {
    const modal = document.getElementById('trackingInfoModal');
    const content = document.getElementById('trackingModalContent');
    modal.classList.remove('hidden');
    
    setTimeout(() => {
        content.classList.remove('scale-95');
        content.classList.add('scale-100');
    }, 10);
}

function closeTrackingInfo() {
    const modal = document.getElementById('trackingInfoModal');
    const content = document.getElementById('trackingModalContent');
    
    content.classList.remove('scale-100');
    content.classList.add('scale-95');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Contact page functionality
document.addEventListener('DOMContentLoaded', function() {
    setupFormValidation();
    setupFloatingLabels();
});

function setupFormValidation() {
    const form = document.getElementById('contactForm');
    const inputs = form.querySelectorAll('input, textarea, select');
    
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateField(this);
        });
        
        input.addEventListener('input', function() {
            if (this.classList.contains('error')) {
                validateField(this);
            }
        });
    });
}

function validateField(field) {
    const value = field.value.trim();
    const fieldName = field.name;
    
    // Remove existing error state
    field.classList.remove('error', 'border-red-500');
    const existingError = field.parentElement.querySelector('.error-message');
    if (existingError) {
        existingError.remove();
    }
    
    let isValid = true;
    let errorMessage = '';
    
    // Validation rules
    if (field.hasAttribute('required') && !value) {
        isValid = false;
        errorMessage = 'This field is required';
    } else if (fieldName === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            isValid = false;
            errorMessage = 'Please enter a valid email address';
        }
    } else if (fieldName === 'message' && value.length < 10) {
        isValid = false;
        errorMessage = 'Message must be at least 10 characters long';
    }
    
    if (!isValid) {
        field.classList.add('error', 'border-red-500');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message text-red-500 text-sm mt-1';
        errorDiv.textContent = errorMessage;
        field.parentElement.appendChild(errorDiv);
    }
    
    return isValid;
}

function setupFloatingLabels() {
    const inputs = document.querySelectorAll('.form-input');
    
    inputs.forEach(input => {
        // Check if input has value on page load
        if (input.value) {
            const label = input.nextElementSibling;
            if (label && label.classList.contains('floating-label')) {
                label.style.top = '-8px';
                label.style.fontSize = '0.75rem';
                label.style.color = 'var(--primary)';
            }
        }
    });
}

function toggleFAQ(button) {
    const content = button.nextElementSibling;
    const toggle = button.querySelector('.faq-toggle');
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        toggle.classList.add('active');
        
        // Smooth height animation
        content.style.height = '0px';
        setTimeout(() => {
            content.style.height = content.scrollHeight + 'px';
        }, 10);
        
        setTimeout(() => {
            content.style.height = 'auto';
        }, 300);
    } else {
        content.style.height = content.scrollHeight + 'px';
        setTimeout(() => {
            content.style.height = '0px';
        }, 10);
        
        setTimeout(() => {
            content.classList.add('hidden');
            toggle.classList.remove('active');
        }, 300);
    }
}

function reportBug() {
    // Pre-fill form for bug report
    document.querySelector('select[name="subject"]').value = 'technical';
    document.querySelector('textarea[name="message"]').value = 'Bug Report:\n\nSteps to reproduce:\n1. \n2. \n3. \n\nExpected behavior:\n\nActual behavior:\n\nBrowser and version:\n\nAdditional details:';
    
    // Scroll to form
    document.getElementById('contactForm').scrollIntoView({ behavior: 'smooth' });
    showNotification('Form pre-filled for bug report. Please complete the details.', 'info');
}

function requestFeature() {
    // Pre-fill form for feature request
    document.querySelector('select[name="subject"]').value = 'feedback';
    document.querySelector('textarea[name="message"]').value = 'Feature Request:\n\nFeature description:\n\nWhy this feature would be helpful:\n\nAdditional details:';
    
    // Scroll to form
    document.getElementById('contactForm').scrollIntoView({ behavior: 'smooth' });
    showNotification('Form pre-filled for feature request. Please describe your idea.', 'info');
}

// Handle form submission
document.getElementById('contactForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    // Validate all fields
    const inputs = this.querySelectorAll('input[required], textarea[required], select[required]');
    let isFormValid = true;
    
    inputs.forEach(input => {
        if (!validateField(input)) {
            isFormValid = false;
        }
    });
    
    if (!isFormValid) {
        showNotification('Please fix the errors in the form before submitting.', 'error');
        return;
    }
    
    const submitButton = this.querySelector('button[type="submit"]');
    const originalText = submitButton.innerHTML;
    
    submitButton.disabled = true;
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
    
    try {
        const formData = new FormData(this);
        const contactData = {
            action: 'send_message',
            name: formData.get('name'),
            email: formData.get('email'),
            subject: formData.get('subject'),
            message: formData.get('message'),
            newsletter: formData.get('newsletter') ? true : false
        };
        
        // Send to backend API
        const response = await fetch('../backend/api/contact.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(contactData)
        });
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const responseText = await response.text();
            console.error('Non-JSON response received:', responseText);
            throw new Error('Server returned an invalid response format');
        }
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message || 'Thank you! Your message has been sent successfully.', 'success');
            this.reset();
            
            // Reset floating labels
            setupFloatingLabels();
            
            // If newsletter was subscribed, show additional message
            if (result.data && result.data.newsletter_subscribed) {
                setTimeout(() => {
                    showNotification('You have also been subscribed to our eco tips newsletter!', 'info');
                }, 2000);
            }
            
            // Show message tracking information and redirect
            setTimeout(() => {
                showNotification('🎉 Message sent! Redirecting to your support dashboard where you can track responses...', 'success');
                
                setTimeout(() => {
                    window.location.href = 'support.php?new_message=1';
                }, 2500);
            }, 1500);
        } else {
            throw new Error(result.message || 'Failed to send message');
        }
        
    } catch (error) {
        console.error('Error sending message:', error);
        console.error('Response status:', response?.status);
        
        let errorMessage = 'Sorry, there was an error sending your message. Please try again.';
        
        if (error.message.includes('JSON')) {
            errorMessage = 'Server error: Invalid response format. Please check browser console for details.';
        } else if (error.message) {
            errorMessage = error.message;
        }
        
        showNotification(errorMessage, 'error');
    } finally {
        submitButton.disabled = false;
        submitButton.innerHTML = originalText;
    }
});

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 animate-slide-in-right ${type === 'success' ? 'bg-primary' : type === 'error' ? 'bg-red-500' : 'bg-blue-500'}`;
    notification.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check' : type === 'error' ? 'fa-exclamation-triangle' : 'fa-info'} mr-2"></i>${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('animate-slide-out-right');
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

// Add custom styles for form validation
const style = document.createElement('style');
style.textContent = `
    .form-input.error {
        border-color: #ef4444 !important;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1) !important;
    }
    .faq-content {
        transition: height 0.3s ease;
        overflow: hidden;
    }
`;
document.head.appendChild(style);

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('trackingInfoModal');
    if (event.target === modal) {
        closeTrackingInfo();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeTrackingInfo();
    }
});
</script>

<?php include 'includes/footer.php'; ?>