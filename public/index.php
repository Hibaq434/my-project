<?php
$pageTitle = "";  // Empty for home page to show default title
$additionalHead = '
    <style>
        .hero-bg {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 50%, var(--secondary) 100%);
        }
    </style>
';
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-bg text-white min-h-screen flex items-center">
    <div class="container mx-auto px-4 py-20">
        <div class="text-center">
            <h1 class="text-4xl md:text-6xl font-bold mb-6 animate-fade-in-up">
                Track Your <span class="text-yellow-300 animate-pulse-eco">Eco Impact</span>
            </h1>
            <p class="text-xl md:text-2xl mb-8 opacity-90 animate-fade-in-up animation-delay-200">
                Join thousands of eco-warriors making a difference. Track habits, join challenges, and build a sustainable future together.
            </p>
            <div class="flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-6 animate-fade-in-up animation-delay-300">
                <a href="register.php" class="bg-secondary text-primary-dark px-8 py-4 rounded-lg font-semibold text-lg hover:bg-white hover:text-primary transition-all duration-300 transform hover:scale-105 shadow-lg">
                    <i class="fas fa-rocket mr-2"></i>
                    Start Your Journey
                </a>
                <a href="#features" class="border-2 border-white text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-white hover:text-primary transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-play mr-2"></i>
                    Learn More
                </a>
            </div>
            
            <!-- Environmental Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mt-16 animate-fade-in-up animation-delay-500">
                <div class="text-center">
                    <div class="text-3xl font-bold text-secondary animate-pulse-eco">2.5k+</div>
                    <div class="text-sm opacity-80">Active Users</div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold text-secondary animate-pulse-eco">50k+</div>
                    <div class="text-sm opacity-80">Habits Completed</div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold text-secondary animate-pulse-eco">12.3k</div>
                    <div class="text-sm opacity-80">kg CO₂ Saved</div>
                </div>
                <div class="text-center">
                    <div class="text-3xl font-bold text-secondary animate-pulse-eco">1.8k</div>
                    <div class="text-sm opacity-80">Trees Planted</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Floating eco icons -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-20 left-10 text-4xl opacity-20 animate-float">🌱</div>
        <div class="absolute top-40 right-20 text-3xl opacity-30 animate-float" style="animation-delay: 1s;">♻️</div>
        <div class="absolute bottom-40 left-20 text-3xl opacity-25 animate-float" style="animation-delay: 2s;">🌍</div>
        <div class="absolute bottom-20 right-10 text-4xl opacity-20 animate-float" style="animation-delay: 1.5s;">💧</div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="py-20 bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16 animate-fade-in-up">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                Why Choose <span class="text-primary">EcoTracker</span>?
            </h2>
            <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                Our platform makes it easy and fun to adopt sustainable habits and track your environmental impact.
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- Feature 1 -->
            <div class="eco-card p-8 text-center animate-slide-in-left">
                <div class="w-16 h-16 bg-primary-light rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-chart-line text-primary text-2xl animate-bounce-gentle"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Track Your Progress</h3>
                <p class="text-gray-600">
                    Monitor your eco-friendly habits with beautiful charts and insights. See your positive impact grow over time.
                </p>
            </div>
            
            <!-- Feature 2 -->
            <div class="eco-card p-8 text-center animate-fade-in-up animation-delay-200">
                <div class="w-16 h-16 bg-secondary rounded-full flex items-center justify-center mx-auto mb-6 opacity-90">
                    <i class="fas fa-users text-white text-2xl animate-pulse-eco"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Join Community</h3>
                <p class="text-gray-600">
                    Connect with like-minded individuals. Share tips, participate in challenges, and motivate each other.
                </p>
            </div>
            
            <!-- Feature 3 -->
            <div class="eco-card p-8 text-center animate-slide-in-right">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-trophy text-secondary text-2xl animate-float"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Earn Rewards</h3>
                <p class="text-gray-600">
                    Complete challenges, maintain streaks, and earn eco-points. Turn sustainability into an engaging game.
                </p>
            </div>
            
            <!-- Feature 4 -->
            <div class="eco-card p-8 text-center animate-slide-in-left animation-delay-300">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-mobile-alt text-primary-dark text-2xl animate-bounce-gentle"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Mobile Friendly</h3>
                <p class="text-gray-600">
                    Access your eco-dashboard anywhere. Our responsive design works perfectly on all your devices.
                </p>
            </div>
            
            <!-- Feature 5 -->
            <div class="eco-card p-8 text-center animate-fade-in-up animation-delay-400">
                <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-lightbulb text-yellow-600 text-2xl animate-pulse-eco"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Smart Insights</h3>
                <p class="text-gray-600">
                    Get personalized tips and recommendations based on your habits and environmental impact data.
                </p>
            </div>
            
            <!-- Feature 6 -->
            <div class="eco-card p-8 text-center animate-slide-in-right animation-delay-500">
                <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-seedling text-purple-600 text-2xl animate-float"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Real Impact</h3>
                <p class="text-gray-600">
                    See how your actions translate to real environmental benefits. Every habit counts towards a better planet.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section id="how-it-works" class="py-20 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16 animate-fade-in-up">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                How <span class="text-primary">It Works</span>
            </h2>
            <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                Getting started with your eco-journey is simple. Follow these three easy steps.
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Step 1 -->
            <div class="text-center animate-slide-in-left">
                <div class="relative">
                    <div class="w-20 h-20 bg-primary rounded-full flex items-center justify-center mx-auto mb-6 text-white text-2xl font-bold">
                        1
                    </div>
                    <div class="hidden md:block absolute top-10 left-full w-full h-0.5 bg-primary-light"></div>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Sign Up & Set Goals</h3>
                <p class="text-gray-600">
                    Create your account and choose from our curated list of eco-friendly habits that match your lifestyle.
                </p>
            </div>
            
            <!-- Step 2 -->
            <div class="text-center animate-fade-in-up animation-delay-200">
                <div class="relative">
                    <div class="w-20 h-20 bg-secondary rounded-full flex items-center justify-center mx-auto mb-6 text-white text-2xl font-bold">
                        2
                    </div>
                    <div class="hidden md:block absolute top-10 left-full w-full h-0.5 bg-primary-light"></div>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Track Daily Actions</h3>
                <p class="text-gray-600">
                    Log your eco-friendly actions daily. Our intuitive interface makes tracking simple and enjoyable.
                </p>
            </div>
            
            <!-- Step 3 -->
            <div class="text-center animate-slide-in-right animation-delay-300">
                <div class="w-20 h-20 bg-primary-dark rounded-full flex items-center justify-center mx-auto mb-6 text-white text-2xl font-bold">
                    3
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-4">See Your Impact</h3>
                <p class="text-gray-600">
                    Watch your environmental impact grow with detailed analytics, achievements, and community recognition.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-20 bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16 animate-fade-in-up">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                What Our <span class="text-primary">Community</span> Says
            </h2>
            <p class="text-xl text-gray-600">
                Join thousands of eco-warriors making a real difference
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Testimonial 1 -->
            <div class="eco-card p-6 animate-slide-in-left">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-primary rounded-full flex items-center justify-center text-white font-bold mr-4">
                        E
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900">Emma Green</h4>
                        <p class="text-gray-600 text-sm">Environmental Enthusiast</p>
                    </div>
                </div>
                <p class="text-gray-600 italic">
                    "EcoTracker has transformed how I think about sustainability. The community challenges keep me motivated!"
                </p>
                <div class="flex text-yellow-400 mt-4">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
            </div>
            
            <!-- Testimonial 2 -->
            <div class="eco-card p-6 animate-fade-in-up animation-delay-200">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-secondary rounded-full flex items-center justify-center text-white font-bold mr-4">
                        A
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900">Alex Chen</h4>
                        <p class="text-gray-600 text-sm">Sustainability Advocate</p>
                    </div>
                </div>
                <p class="text-gray-600 italic">
                    "Love seeing my carbon footprint decrease over time. The visual progress tracking is incredibly motivating."
                </p>
                <div class="flex text-yellow-400 mt-4">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
            </div>
            
            <!-- Testimonial 3 -->
            <div class="eco-card p-6 animate-slide-in-right animation-delay-300">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-primary-dark rounded-full flex items-center justify-center text-white font-bold mr-4">
                        M
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-900">Maya Forest</h4>
                        <p class="text-gray-600 text-sm">Green Living Expert</p>
                    </div>
                </div>
                <p class="text-gray-600 italic">
                    "The habit tracking features are fantastic. I've built a 60-day streak and saved hundreds of pounds of CO₂!"
                </p>
                <div class="flex text-yellow-400 mt-4">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-20 bg-gradient-to-r from-primary to-secondary">
    <div class="container mx-auto px-4 text-center">
        <div class="animate-fade-in-up">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">
                Ready to Make a <span class="text-yellow-300">Difference</span>?
            </h2>
            <p class="text-xl text-white mb-8 opacity-90 max-w-2xl mx-auto">
                Join our growing community of environmental heroes. Start tracking your eco-habits today and watch your positive impact grow.
            </p>
            <div class="flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-6">
                <a href="register.php" class="bg-white text-primary px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-100 transition-all duration-300 transform hover:scale-105 shadow-lg">
                    <i class="fas fa-leaf mr-2"></i>
                    Join Free Today
                </a>
                <a href="login.php" class="border-2 border-white text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-white hover:text-primary transition-all duration-300 transform hover:scale-105">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Sign In
                </a>
            </div>
        </div>
    </div>
</section>

<script>
// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Animate elements on scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('animate-fade-in-up');
        }
    });
}, observerOptions);

// Observe all sections
document.addEventListener('DOMContentLoaded', function() {
    const sections = document.querySelectorAll('section');
    sections.forEach(section => {
        observer.observe(section);
    });
});
</script>

<?php include 'includes/footer.php'; ?>