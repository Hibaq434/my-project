    </main>

    <!-- Footer -->
    <footer class="text-white mt-auto" style="background: linear-gradient(135deg, #4ecb4a 0%, #45af2a 50%, #2d7a1c 100%);">
        <!-- Main Footer Content -->
        <div class="container mx-auto px-4 py-12">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- About Section -->
                <div class="space-y-4 animate-fade-in-up">
                    <div class="logo flex items-center space-x-2 text-white">
                        <i class="fas fa-leaf text-2xl animate-float"></i>
                        <span class="text-xl font-bold">EcoTracker</span>
                    </div>
                    <p class="text-primary-light text-sm leading-relaxed">
                        Track your eco-friendly habits, join challenges, and make a positive impact on our planet. 
                        Every small action counts towards a sustainable future.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 transform hover:scale-110">
                            <i class="fab fa-facebook-f text-lg"></i>
                        </a>
                        <a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 transform hover:scale-110">
                            <i class="fab fa-twitter text-lg"></i>
                        </a>
                        <a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 transform hover:scale-110">
                            <i class="fab fa-instagram text-lg"></i>
                        </a>
                        <a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 transform hover:scale-110">
                            <i class="fab fa-linkedin-in text-lg"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="space-y-4 animate-fade-in-up" style="animation-delay: 0.1s;">
                    <h3 class="font-semibold text-lg text-white">Quick Links</h3>
                    <ul class="space-y-2">
                        <?php if ($isLoggedIn): ?>
                            <li><a href="dashboard.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Dashboard</a></li>
                            <li><a href="habits.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">My Habits</a></li>
                            <li><a href="challenges.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Challenges</a></li>
                            <li><a href="community.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Community</a></li>
                            <li><a href="profile.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">My Profile</a></li>
                        <?php else: ?>
                            <li><a href="index.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Home</a></li>
                            <li><a href="about.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">About Us</a></li>
                            <li><a href="contact.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Contact</a></li>
                            <li><a href="login.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Login</a></li>
                            <li><a href="register.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Get Started</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Account & Settings -->
                <div class="space-y-4 animate-fade-in-up" style="animation-delay: 0.2s;">
                    <h3 class="font-semibold text-lg text-white"><?php echo $isLoggedIn ? 'Account' : 'Features'; ?></h3>
                    <ul class="space-y-2">
                        <?php if ($isLoggedIn): ?>
                            <li><a href="edit-profile.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Edit Profile</a></li>
                            <li><a href="settings.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Settings</a></li>
                            <li><a href="../backend/auth/logout.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Logout</a></li>
                        <?php else: ?>
                            <li><a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Habit Tracking</a></li>
                            <li><a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Community Challenges</a></li>
                            <li><a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Impact Analytics</a></li>
                            <li><a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Eco Education</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Contact & Support -->
                <div class="space-y-4 animate-fade-in-up" style="animation-delay: 0.3s;">
                    <h3 class="font-semibold text-lg text-white">Support</h3>
                    <ul class="space-y-2">
                        <li><a href="contact.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Contact Us</a></li>
                        <li><a href="about.php" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">About Us</a></li>
                        <li><a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Help Center</a></li>
                        <li><a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Privacy Policy</a></li>
                        <li><a href="#" class="text-primary-light hover:text-secondary transition-colors duration-300 text-sm">Terms of Service</a></li>
                    </ul>
                    
                    <!-- Newsletter Signup -->
                    <div class="mt-6">
                        <h4 class="font-medium text-white mb-2">Stay Updated</h4>
                        <form class="flex flex-col sm:flex-row gap-2" onsubmit="subscribeNewsletter(event)">
                            <input 
                                type="email" 
                                placeholder="Your email" 
                                class="flex-1 px-3 py-2 bg-primary text-white placeholder-primary-light rounded-lg border border-primary-light focus:outline-none focus:ring-2 focus:ring-secondary text-sm"
                                required
                            >
                            <button 
                                type="submit" 
                                class="bg-secondary text-primary-dark px-4 py-2 rounded-lg hover:bg-white hover:text-primary transition-all duration-300 transform hover:scale-105 font-medium text-sm"
                            >
                                Subscribe
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Environmental Impact Section -->
        <div class="border-t border-white/20" style="background: rgba(0, 0, 0, 0.1);">
            <div class="container mx-auto px-4 py-6">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                    <div class="animate-fade-in-up">
                        <div class="text-2xl md:text-3xl font-bold text-secondary" id="co2Saved">2.3k</div>
                        <div class="text-xs md:text-sm text-primary-light">kg CO₂ Saved</div>
                    </div>
                    <div class="animate-fade-in-up" style="animation-delay: 0.1s;">
                        <div class="text-2xl md:text-3xl font-bold text-secondary" id="usersCount">1.2k</div>
                        <div class="text-xs md:text-sm text-primary-light">Active Users</div>
                    </div>
                    <div class="animate-fade-in-up" style="animation-delay: 0.2s;">
                        <div class="text-2xl md:text-3xl font-bold text-secondary" id="habitsCompleted">45.6k</div>
                        <div class="text-xs md:text-sm text-primary-light">Habits Completed</div>
                    </div>
                    <div class="animate-fade-in-up" style="animation-delay: 0.3s;">
                        <div class="text-2xl md:text-3xl font-bold text-secondary" id="treesPlanted">890</div>
                        <div class="text-xs md:text-sm text-primary-light">Trees Planted</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Footer -->
        <div class="border-t border-white/20" style="background: rgba(0, 0, 0, 0.2);">
            <div class="container mx-auto px-4 py-4">
                <div class="flex flex-col md:flex-row justify-between items-center text-sm text-primary-light">
                    <div class="mb-2 md:mb-0">
                        © <?php echo date('Y'); ?> EcoTracker. All rights reserved. Made with 
                        <i class="fas fa-heart text-red-400 animate-pulse-eco"></i> for our planet.
                    </div>
                    <div class="flex items-center space-x-4">
                        <span class="flex items-center space-x-1">
                            <i class="fas fa-leaf text-secondary animate-float"></i>
                            <span>Carbon Neutral Website</span>
                        </span>
                        <div class="flex items-center space-x-1">
                            <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                            <span>Server Status: Online</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scroll to Top Button -->
    <button 
        id="scrollToTop" 
        class="fixed bottom-6 right-6 bg-primary hover:bg-primary-dark text-white p-3 rounded-full shadow-lg opacity-0 invisible transition-all duration-300 transform translate-y-4 hover:scale-110 z-50"
        onclick="scrollToTop()"
    >
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Custom JS -->
    <script src="assets/js/app.js"></script>
    
    <!-- Global Functions -->
    <script>
        // Deprecated: mobile menu toggle relocated to header. Keep stub for legacy calls.
        if (!window.toggleMobileMenu) {
            window.toggleMobileMenu = function(){ /* no-op stub to avoid errors */ };
        }

        // Newsletter subscription
        function subscribeNewsletter(event) {
            event.preventDefault();
            const email = event.target.querySelector('input[type="email"]').value;
            
            // Show success message (you can implement actual newsletter signup here)
            const button = event.target.querySelector('button');
            const originalText = button.textContent;
            button.textContent = 'Subscribed!';
            button.classList.add('animate-pulse');
            
            setTimeout(() => {
                button.textContent = originalText;
                button.classList.remove('animate-pulse');
                event.target.reset();
            }, 2000);
        }

        // Scroll to top functionality
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Show/hide scroll to top button
        window.addEventListener('scroll', function() {
            const scrollToTopBtn = document.getElementById('scrollToTop');
            if (window.pageYOffset > 300) {
                scrollToTopBtn.classList.remove('opacity-0', 'invisible', 'translate-y-4');
                scrollToTopBtn.classList.add('opacity-100', 'visible', 'translate-y-0');
            } else {
                scrollToTopBtn.classList.remove('opacity-100', 'visible', 'translate-y-0');
                scrollToTopBtn.classList.add('opacity-0', 'invisible', 'translate-y-4');
            }
        });

        // Animate numbers on scroll
        function animateCounters() {
            const counters = document.querySelectorAll('#co2Saved, #usersCount, #habitsCompleted, #treesPlanted');
            
            counters.forEach(counter => {
                const target = parseFloat(counter.textContent.replace('k', ''));
                const isK = counter.textContent.includes('k');
                let current = 0;
                const increment = target / 50;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    
                    if (isK) {
                        counter.textContent = current.toFixed(1) + 'k';
                    } else {
                        counter.textContent = Math.floor(current);
                    }
                }, 50);
            });
        }

        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (entry.target.querySelector('#co2Saved')) {
                        animateCounters();
                        observer.unobserve(entry.target);
                    }
                }
            });
        }, observerOptions);

        // Observe the impact section
        document.addEventListener('DOMContentLoaded', function() {
            const impactSection = document.querySelector('#co2Saved')?.closest('.container');
            if (impactSection) {
                observer.observe(impactSection);
            }
        });
    </script>

    <?php if(isset($additionalFooter)) echo $additionalFooter; ?>
</body>
</html>