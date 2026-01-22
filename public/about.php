<?php
$pageTitle = "About Us";
$additionalHead = '
    <style>
        .hero-section {
            background: linear-gradient(135deg, #4ecb4a 0%, #45af2a 50%, #2d7a1c 100%);
            position: relative;
            overflow: hidden;
        }
        .hero-section::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width=\"60\" height=\"60\" viewBox=\"0 0 60 60\" xmlns=\"http://www.w3.org/2000/svg\"%3E%3Cg fill=\"none\" fill-rule=\"evenodd\"%3E%3Cg fill=\"%23ffffff\" fill-opacity=\"0.1\"%3E%3Ccircle cx=\"30\" cy=\"30\" r=\"4\"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
            animation: float 20s ease-in-out infinite;
        }
        .floating-element {
            animation: floatUpDown 6s ease-in-out infinite;
        }
        .floating-element:nth-child(even) {
            animation-delay: 3s;
        }
        @keyframes floatUpDown {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .mission-card {
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        .mission-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transform: scaleX(0);
            transition: transform 0.5s ease;
        }
        .mission-card:hover::before {
            transform: scaleX(1);
        }
        .mission-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.15);
        }
        .team-card {
            background: linear-gradient(145deg, #ffffff, #f1f5f9);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }
        .team-card::after {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(16, 185, 129, 0.1), transparent);
            transition: left 0.6s ease;
        }
        .team-card:hover::after {
            left: 100%;
        }
        .team-card:hover {
            transform: translateY(-8px) rotateY(5deg);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        .team-avatar {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            transition: all 0.3s ease;
        }
        .team-card:hover .team-avatar {
            transform: scale(1.1);
        }
        .stats-counter {
            font-family: system-ui, sans-serif;
            font-weight: 700;
            color: var(--primary);
            text-shadow: 0 2px 4px rgba(16, 185, 129, 0.1);
        }
        .value-icon {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            transition: all 0.4s ease;
        }
        .value-card:hover .value-icon {
            transform: rotateY(180deg) scale(1.1);
        }
        .timeline-item {
            position: relative;
            transition: all 0.3s ease;
        }
        .timeline-item::before {
            content: "";
            position: absolute;
            left: -30px;
            top: 20px;
            width: 12px;
            height: 12px;
            background: var(--primary);
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 0 0 4px var(--primary-light);
            z-index: 2;
        }
        .timeline-item:hover {
            transform: translateX(10px);
        }
        .timeline-line {
            position: absolute;
            left: -24px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
        }
        .impact-meter {
            background: linear-gradient(90deg, #fbbf24, #10b981, #059669);
            height: 20px;
            border-radius: 10px;
            position: relative;
            overflow: hidden;
        }
        .impact-progress {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: progress-flow 2s ease-in-out infinite;
        }
        @keyframes progress-flow {
            0% { left: -100%; width: 50%; }
            100% { left: 100%; width: 50%; }
        }
        .globe-animation {
            animation: rotateGlobe 20s linear infinite;
        }
        @keyframes rotateGlobe {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .commitment-card {
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            border: 1px solid rgba(16, 185, 129, 0.1);
            transition: all 0.3s ease;
        }
        .commitment-card:hover {
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.15);
            transform: translateY(-5px);
        }
    </style>
';
include 'includes/header.php';
?>

<div class="min-h-screen">
    <!-- Hero Section -->
    <div class="hero-section text-white py-20 animate-fade-in-up">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto text-center">
                <div class="relative z-10">
                    <div class="floating-element inline-block text-6xl mb-6">🌍</div>
                    <h1 class="text-5xl font-bold mb-6">Building a Sustainable Future Together</h1>
                    <p class="text-xl opacity-90 mb-8 max-w-3xl mx-auto">
                        Eco Tracker empowers individuals and communities to make meaningful environmental impact through 
                        habit tracking, challenges, and collective action for our planet.
                    </p>
                    <div class="flex flex-wrap justify-center gap-4">
                        <div class="floating-element bg-white bg-opacity-20 backdrop-blur-sm px-6 py-3 rounded-full">
                            <span class="font-semibold">🌱 50,000+ Users</span>
                        </div>
                        <div class="floating-element bg-white bg-opacity-20 backdrop-blur-sm px-6 py-3 rounded-full">
                            <span class="font-semibold">♻️ 1M+ Actions Tracked</span>
                        </div>
                        <div class="floating-element bg-white bg-opacity-20 backdrop-blur-sm px-6 py-3 rounded-full">
                            <span class="font-semibold">🌍 500 Tons CO₂ Saved</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mx-auto px-4 py-16">
        <!-- Mission Statement -->
        <div class="text-center mb-16 animate-fade-in-up">
            <h2 class="text-3xl font-bold text-gray-900 mb-6">Our Mission</h2>
            <p class="text-xl text-gray-600 max-w-4xl mx-auto leading-relaxed">
                To create a global community of environmentally conscious individuals who take daily action 
                to protect our planet, one habit at a time. We believe that small, consistent actions can 
                lead to extraordinary environmental impact when multiplied across millions of people.
            </p>
        </div>

        <!-- Core Values -->
        <div class="mb-16">
            <h2 class="text-3xl font-bold text-gray-900 text-center mb-12 animate-fade-in-up">Our Values</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="value-card mission-card p-8 rounded-2xl text-center animate-slide-in-left stagger-animation" style="--i: 1;">
                    <div class="value-icon w-16 h-16 rounded-full flex items-center justify-center text-white mx-auto mb-6">
                        <i class="fas fa-heart text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Sustainability First</h3>
                    <p class="text-gray-600 leading-relaxed">
                        Every decision we make prioritizes long-term environmental health over short-term gains. 
                        We're committed to practices that ensure a thriving planet for future generations.
                    </p>
                </div>

                <div class="value-card mission-card p-8 rounded-2xl text-center animate-slide-in-left stagger-animation" style="--i: 2;">
                    <div class="value-icon w-16 h-16 rounded-full flex items-center justify-center text-white mx-auto mb-6">
                        <i class="fas fa-users text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Community Power</h3>
                    <p class="text-gray-600 leading-relaxed">
                        We believe in the collective power of communities to drive change. Together, we can 
                        achieve environmental goals that seemed impossible when acting alone.
                    </p>
                </div>

                <div class="value-card mission-card p-8 rounded-2xl text-center animate-slide-in-left stagger-animation" style="--i: 3;">
                    <div class="value-icon w-16 h-16 rounded-full flex items-center justify-center text-white mx-auto mb-6">
                        <i class="fas fa-lightbulb text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-4">Innovation & Education</h3>
                    <p class="text-gray-600 leading-relaxed">
                        We continuously innovate to make environmental action accessible, engaging, and 
                        educational, empowering users with knowledge and tools for sustainable living.
                    </p>
                </div>
            </div>
        </div>

        <!-- Impact Statistics -->
        <div class="mb-16 animate-fade-in-up">
            <div class="bg-gradient-to-r from-primary to-secondary text-white p-12 rounded-2xl">
                <h2 class="text-3xl font-bold text-center mb-12">Our Global Impact</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                    <div class="text-center">
                        <div class="stats-counter text-4xl font-bold mb-2" data-target="52847">0</div>
                        <p class="text-lg opacity-90">Active Users</p>
                    </div>
                    <div class="text-center">
                        <div class="stats-counter text-4xl font-bold mb-2" data-target="1247832">0</div>
                        <p class="text-lg opacity-90">Eco Actions Completed</p>
                    </div>
                    <div class="text-center">
                        <div class="stats-counter text-4xl font-bold mb-2" data-target="523">0</div>
                        <p class="text-lg opacity-90">Tons CO₂ Saved</p>
                    </div>
                    <div class="text-center">
                        <div class="stats-counter text-4xl font-bold mb-2" data-target="847">0</div>
                        <p class="text-lg opacity-90">Communities Joined</p>
                    </div>
                </div>

                <div class="mt-8">
                    <h4 class="text-lg font-semibold mb-4 text-center">Environmental Impact Progress</h4>
                    <div class="impact-meter mx-auto max-w-md">
                        <div class="impact-progress"></div>
                    </div>
                    <p class="text-center text-sm opacity-80 mt-2">Working towards 1,000 tons CO₂ reduction goal</p>
                </div>
            </div>
        </div>

        <!-- Team Section -->
        <div class="mb-16">
            <h2 class="text-3xl font-bold text-gray-900 text-center mb-12 animate-fade-in-up">Meet Our Team</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="team-card p-6 rounded-2xl text-center animate-slide-in-left stagger-animation" style="--i: 1;">
                    <div class="team-avatar w-24 h-24 rounded-full flex items-center justify-center text-white mx-auto mb-4 text-2xl font-bold">
                        AS
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Alex Sullivan</h3>
                    <p class="text-primary font-medium mb-3">Founder & CEO</p>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Environmental scientist with 10+ years of experience in sustainable technology and community engagement.
                    </p>
                    <div class="flex justify-center space-x-3 mt-4">
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors">
                            <i class="fab fa-linkedin"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>

                <div class="team-card p-6 rounded-2xl text-center animate-slide-in-left stagger-animation" style="--i: 2;">
                    <div class="team-avatar w-24 h-24 rounded-full flex items-center justify-center text-white mx-auto mb-4 text-2xl font-bold">
                        JC
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Jordan Chen</h3>
                    <p class="text-primary font-medium mb-3">CTO</p>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Full-stack developer passionate about using technology to solve environmental challenges at scale.
                    </p>
                    <div class="flex justify-center space-x-3 mt-4">
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors">
                            <i class="fab fa-github"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors">
                            <i class="fab fa-linkedin"></i>
                        </a>
                    </div>
                </div>

                <div class="team-card p-6 rounded-2xl text-center animate-slide-in-left stagger-animation" style="--i: 3;">
                    <div class="team-avatar w-24 h-24 rounded-full flex items-center justify-center text-white mx-auto mb-4 text-2xl font-bold">
                        MR
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Maya Rodriguez</h3>
                    <p class="text-primary font-medium mb-3">Head of Community</p>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Community builder with expertise in environmental education and sustainable behavior change.
                    </p>
                    <div class="flex justify-center space-x-3 mt-4">
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors">
                            <i class="fab fa-linkedin"></i>
                        </a>
                    </div>
                </div>

                <div class="team-card p-6 rounded-2xl text-center animate-slide-in-left stagger-animation" style="--i: 4;">
                    <div class="team-avatar w-24 h-24 rounded-full flex items-center justify-center text-white mx-auto mb-4 text-2xl font-bold">
                        DK
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">David Kim</h3>
                    <p class="text-primary font-medium mb-3">Data Scientist</p>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Environmental data analyst focused on measuring and optimizing the impact of sustainable actions.
                    </p>
                    <div class="flex justify-center space-x-3 mt-4">
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors">
                            <i class="fab fa-linkedin"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-primary transition-colors">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Company Timeline -->
        <div class="mb-16">
            <h2 class="text-3xl font-bold text-gray-900 text-center mb-12 animate-fade-in-up">Our Journey</h2>
            
            <div class="max-w-4xl mx-auto">
                <div class="relative">
                    <div class="timeline-line"></div>
                    
                    <div class="space-y-12 ml-8">
                        <div class="timeline-item animate-slide-in-left stagger-animation" style="--i: 1;">
                            <div class="bg-white p-6 rounded-lg shadow-sm">
                                <div class="text-sm text-primary font-semibold mb-1">2022</div>
                                <h4 class="text-lg font-bold text-gray-900 mb-2">The Idea is Born</h4>
                                <p class="text-gray-600">
                                    Alex Sullivan, frustrated by the lack of accessible tools for environmental action, 
                                    begins developing the concept for Eco Tracker while studying climate data.
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item animate-slide-in-left stagger-animation" style="--i: 2;">
                            <div class="bg-white p-6 rounded-lg shadow-sm">
                                <div class="text-sm text-primary font-semibold mb-1">Early 2023</div>
                                <h4 class="text-lg font-bold text-gray-900 mb-2">Team Formation</h4>
                                <p class="text-gray-600">
                                    Jordan Chen joins as CTO, and together they build the first prototype. 
                                    Early beta testing begins with a small group of environmental enthusiasts.
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item animate-slide-in-left stagger-animation" style="--i: 3;">
                            <div class="bg-white p-6 rounded-lg shadow-sm">
                                <div class="text-sm text-primary font-semibold mb-1">Mid 2023</div>
                                <h4 class="text-lg font-bold text-gray-900 mb-2">Public Launch</h4>
                                <p class="text-gray-600">
                                    Eco Tracker officially launches to the public. Within the first month, 
                                    1,000 users join and complete over 10,000 eco-friendly actions.
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item animate-slide-in-left stagger-animation" style="--i: 4;">
                            <div class="bg-white p-6 rounded-lg shadow-sm">
                                <div class="text-sm text-primary font-semibold mb-1">Late 2023</div>
                                <h4 class="text-lg font-bold text-gray-900 mb-2">Community Growth</h4>
                                <p class="text-gray-600">
                                    Maya Rodriguez joins to lead community initiatives. The platform reaches 
                                    10,000 users and introduces challenges and community features.
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item animate-slide-in-left stagger-animation" style="--i: 5;">
                            <div class="bg-white p-6 rounded-lg shadow-sm">
                                <div class="text-sm text-primary font-semibold mb-1">2024</div>
                                <h4 class="text-lg font-bold text-gray-900 mb-2">Impact Milestones</h4>
                                <p class="text-gray-600">
                                    David Kim joins as Data Scientist. The platform reaches 50,000+ users and 
                                    achieves 500 tons of CO₂ savings through collective environmental actions.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Environmental Commitments -->
        <div class="mb-16">
            <h2 class="text-3xl font-bold text-gray-900 text-center mb-12 animate-fade-in-up">Our Environmental Commitments</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="commitment-card p-8 rounded-xl">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-leaf text-green-600 text-xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900">Carbon Neutral Operations</h3>
                    </div>
                    <p class="text-gray-600 leading-relaxed">
                        We offset 100% of our company's carbon footprint through verified carbon reduction projects 
                        and renewable energy usage across all our operations.
                    </p>
                </div>

                <div class="commitment-card p-8 rounded-xl">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-recycle text-blue-600 text-xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900">Zero Waste Goal</h3>
                    </div>
                    <p class="text-gray-600 leading-relaxed">
                        Our office operations aim for zero waste through comprehensive recycling, composting, 
                        and sustainable purchasing practices.
                    </p>
                </div>

                <div class="commitment-card p-8 rounded-xl">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-seedling text-purple-600 text-xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900">Reforestation Support</h3>
                    </div>
                    <p class="text-gray-600 leading-relaxed">
                        For every 1,000 users who join our platform, we plant 100 trees through partnerships 
                        with verified reforestation organizations worldwide.
                    </p>
                </div>

                <div class="commitment-card p-8 rounded-xl">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center mr-4">
                            <i class="fas fa-graduation-cap text-yellow-600 text-xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900">Environmental Education</h3>
                    </div>
                    <p class="text-gray-600 leading-relaxed">
                        We donate 1% of our revenue to environmental education programs and provide free 
                        access to schools and non-profit organizations.
                    </p>
                </div>
            </div>
        </div>

        <!-- Call to Action -->
        <div class="text-center animate-fade-in-up">
            <div class="bg-gradient-to-r from-primary to-secondary text-white p-12 rounded-2xl">
                <div class="globe-animation inline-block text-6xl mb-6">🌍</div>
                <h2 class="text-3xl font-bold mb-6">Join Our Mission</h2>
                <p class="text-xl opacity-90 mb-8 max-w-2xl mx-auto">
                    Ready to be part of the solution? Join thousands of eco-warriors making a real difference 
                    for our planet, one sustainable action at a time.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="register.php" class="bg-white text-primary px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-100 transition-all duration-300 transform hover:scale-105">
                        Start Your Eco Journey
                    </a>
                    <a href="contact.php" class="bg-white bg-opacity-20 backdrop-blur-sm text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-opacity-30 transition-all duration-300 transform hover:scale-105">
                        Partner With Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// About page functionality
document.addEventListener('DOMContentLoaded', function() {
    animateCounters();
    setupScrollAnimations();
});

function animateCounters() {
    const counters = document.querySelectorAll('.stats-counter');
    const options = {
        threshold: 0.7,
        rootMargin: '0px 0px -100px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const counter = entry.target;
                const target = parseInt(counter.getAttribute('data-target'));
                animateCounter(counter, target);
                observer.unobserve(counter);
            }
        });
    }, options);

    counters.forEach(counter => observer.observe(counter));
}

function animateCounter(element, target) {
    const duration = 2000;
    const start = 0;
    const startTime = Date.now();
    
    function update() {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // Easing function for smooth animation
        const easeOutCubic = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(start + (target - start) * easeOutCubic);
        
        element.textContent = current.toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            element.textContent = target.toLocaleString();
        }
    }
    
    update();
}

function setupScrollAnimations() {
    const animatedElements = document.querySelectorAll('.animate-slide-in-left, .animate-slide-in-right, .animate-fade-in-up');
    const options = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateX(0) translateY(0)';
                
                // Add stagger effect for elements with stagger-animation class
                if (entry.target.classList.contains('stagger-animation')) {
                    const delay = parseFloat(getComputedStyle(entry.target).getPropertyValue('--i')) * 100;
                    entry.target.style.transitionDelay = delay + 'ms';
                }
                
                observer.unobserve(entry.target);
            }
        });
    }, options);

    animatedElements.forEach(element => {
        // Set initial state
        element.style.opacity = '0';
        element.style.transition = 'all 0.6s ease';
        
        if (element.classList.contains('animate-slide-in-left')) {
            element.style.transform = 'translateX(-50px)';
        } else if (element.classList.contains('animate-slide-in-right')) {
            element.style.transform = 'translateX(50px)';
        } else if (element.classList.contains('animate-fade-in-up')) {
            element.style.transform = 'translateY(30px)';
        }
        
        observer.observe(element);
    });
}

// Add dynamic hover effects for team cards
document.addEventListener('DOMContentLoaded', function() {
    const teamCards = document.querySelectorAll('.team-card');
    
    teamCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) rotateY(5deg) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) rotateY(0) scale(1)';
        });
    });
});

// Parallax effect for floating elements
window.addEventListener('scroll', function() {
    const scrolled = window.pageYOffset;
    const rate = scrolled * -0.5;
    
    const floatingElements = document.querySelectorAll('.floating-element');
    floatingElements.forEach((element, index) => {
        const speed = (index + 1) * 0.1;
        element.style.transform = `translateY(${rate * speed}px)`;
    });
});

// Add CSS for smooth animations
const style = document.createElement('style');
style.textContent = `
    .animate-slide-in-left {
        transition: all 0.6s ease;
    }
    .animate-slide-in-right {
        transition: all 0.6s ease;
    }
    .animate-fade-in-up {
        transition: all 0.6s ease;
    }
    .stagger-animation {
        transition-delay: calc(var(--i) * 100ms);
    }
`;
document.head.appendChild(style);
</script>

<?php include 'includes/footer.php'; ?>