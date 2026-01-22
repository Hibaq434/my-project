<?php
/**
 * Optimized Header Component
 * Performance-optimized with cached queries and better error handling
 */

// Session management
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// User authentication state
$isLoggedIn = isset($_SESSION['user_id']);
$userId = $_SESSION['user_id'] ?? null;
$userName = 'User';
$userAvatarUrl = null;
$userInitials = 'U';

// Fetch user data efficiently (single optimized query)
if ($isLoggedIn && $userId) {
    try {
        require_once __DIR__ . '/../../backend/config/db.php';
        $db = getDB();
        $stmt = $db->prepare("SELECT avatar_url, first_name, last_name, username FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        
        if ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $userAvatarUrl = $user['avatar_url'];
            $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            $userName = !empty($fullName) && $fullName !== ' ' ? $fullName : $user['username'];
            
            // Generate initials efficiently
            $firstInitial = substr($user['first_name'] ?? $user['username'] ?? 'U', 0, 1);
            $lastInitial = substr($user['last_name'] ?? '', 0, 1);
            $userInitials = strtoupper($firstInitial . $lastInitial);
        }
    } catch (Exception $e) {
        error_log("Header user fetch error: " . $e->getMessage());
        $userInitials = strtoupper(substr($userName, 0, 2));
    }
}

// Page detection
$isLandingPage = strpos($_SERVER['REQUEST_URI'], '/landing/') !== false;
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Navigation items configuration
$navItems = [
    'dashboard' => ['icon' => 'tachometer-alt', 'label' => 'Dashboard'],
    'habits' => ['icon' => 'list-check', 'label' => 'Habits'],
    'challenges' => ['icon' => 'trophy', 'label' => 'Challenges'],
    'community' => ['icon' => 'users', 'label' => 'Community']
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo $pageDescription ?? 'Track your eco-friendly habits and make a positive impact with EcoTracker - Join thousands of eco-warriors worldwide'; ?>">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - EcoTracker' : 'EcoTracker - Track Your Eco Journey'; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌱</text></svg>">
    
    <!-- Preconnect for better performance -->
    <link rel="preconnect" href="https://cdn.tailwindcss.com">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    
    <!-- TailwindCSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $isLandingPage ? '../public' : ''; ?>/assets/css/style.css">
    
    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'primary': '#4ecb4a',
                        'primary-dark': '#45af2a',
                        'primary-light': '#dffac0',
                        'secondary': '#abf62d',
                        'accent': '#abf62d'
                    },
                    animation: {
                        'slide-down': 'slideDown 0.3s ease-out',
                        'slide-up': 'slideUp 0.3s ease-out',
                        'fade-in': 'fadeIn 0.3s ease-out',
                        'scale-in': 'scaleIn 0.2s ease-out',
                        'shimmer': 'shimmer 2s infinite'
                    },
                    keyframes: {
                        slideDown: {
                            '0%': { transform: 'translateY(-100%)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' }
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(0)', opacity: '1' },
                            '100%': { transform: 'translateY(-100%)', opacity: '0' }
                        },
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' }
                        },
                        scaleIn: {
                            '0%': { transform: 'scale(0.95)', opacity: '0' },
                            '100%': { transform: 'scale(1)', opacity: '1' }
                        },
                        shimmer: {
                            '0%': { backgroundPosition: '-200% 0' },
                            '100%': { backgroundPosition: '200% 0' }
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        /* Modern Header Styles with Animated Selector */
        .glass-effect {
            background: linear-gradient(135deg, #4ecb4a 0%, #45af2a 50%, #2d7a1c 100%);
            box-shadow: 0 2px 8px rgba(69, 175, 42, 0.3);
        }
        
        .navbar-mainbg {
            position: relative;
        }
        
        /* Navigation Container */
        .nav-container {
            position: relative;
        }
        
        /* Horizontal Animated Selector */
        .hori-selector {
            display: inline-block;
            position: absolute;
            height: 100%;
            top: 0;
            left: 0;
            transition: all 0.4s ease;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .hori-selector .left,
        .hori-selector .right {
            position: absolute;
            width: 25px;
            height: 25px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
        }
        
        .hori-selector .left {
            bottom: -12px;
            left: -12px;
            border-bottom-right-radius: 50%;
        }
        
        .hori-selector .right {
            bottom: -12px;
            right: -12px;
            border-bottom-left-radius: 50%;
        }
        
        /* Navigation Links */
        .nav-link {
            position: relative;
            color: rgba(255, 255, 255, 0.8) !important;
            font-weight: 500;
            padding: 0.75rem 1.5rem !important;
            transition: all 0.3s ease;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .nav-link:hover {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .nav-link.active {
            color: #ffffff !important;
            font-weight: 600;
        }
        
        .nav-link i {
            font-size: 1rem;
            transition: transform 0.3s ease;
        }
        
        .nav-link:hover i {
            transform: scale(1.2) translateY(-2px);
        }
        
        /* User Avatar */
        .user-avatar {
            position: relative;
            overflow: hidden;
        }
        
        /* Removed shimmer animation for performance */
        
        /* Dropdown Menu */
        .dropdown-menu {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 
                        0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        /* Mobile Menu */
        .mobile-menu {
            background: linear-gradient(135deg, #4ecb4a 0%, #45af2a 100%);
        }

        /* Mobile Menu container behavior */
        #mobileMenu {
            max-height: 0;
            display: none;
        }
        #mobileMenu.open {
            display: block;
            max-height: 1000px; /* large enough for contents */
        }
        
        /* Logo */
        .logo-text {
            color: #ffffff;
            font-weight: 700;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        
        .logo-icon {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        /* Guest Links */
        .guest-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
            border-radius: 8px;
        }
        
        .guest-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff !important;
        }
        
        .btn-get-started {
            background: rgba(255, 255, 255, 0.95) !important;
            color: #45af2a !important;
            font-weight: 600;
            padding: 0.6rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .btn-get-started:hover {
            background: #ffffff !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }
        
        @media (max-width: 768px) {
            .glass-effect {
                background: linear-gradient(135deg, #4ecb4a 0%, #45af2a 100%);
            }
            
            .hori-selector {
                display: none;
            }
        }
    </style>
    
    <?php if(isset($additionalHead)) echo $additionalHead; ?>
</head>
<body class="bg-gray-50 app-eco-gradient">
    <!-- Modern Animated Header Navigation -->
    <header id="mainHeader" class="glass-effect navbar-mainbg sticky top-0 z-50 transition-all duration-500">
        <nav class="container mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <a href="../landing/index.php" 
                   class="flex items-center space-x-3 group">
                    <div class="relative">
                        <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center transform group-hover:scale-110 group-hover:rotate-6 transition-all duration-300">
                            <i class="fas fa-leaf text-white text-lg"></i>
                        </div>
                    </div>
                    <span class="text-2xl font-bold logo-text hidden sm:block">EcoTracker</span>
                </a>

                <!-- Desktop Navigation with Animated Selector -->
                <div class="hidden md:flex items-center space-x-1 nav-container">
                    <?php if ($isLoggedIn): ?>
                        <ul class="flex items-center space-x-1 relative" id="navList">
                            <!-- Animated Horizontal Selector -->
                            <div class="hori-selector">
                                <div class="left"></div>
                                <div class="right"></div>
                            </div>
                            
                            <?php foreach ($navItems as $page => $item):
                                $isActive = $currentPage === $page;
                            ?>
                                <li class="nav-item <?php echo $isActive ? 'active' : ''; ?>">
                                    <a href="<?php echo $isLandingPage ? '../public/' : ''; ?><?php echo $page; ?>.php" 
                                       class="nav-link <?php echo $isActive ? 'active' : ''; ?>">
                                        <i class="fas fa-<?php echo $item['icon']; ?>"></i>
                                        <span><?php echo $item['label']; ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        </ul>
                        
                        <!-- User Dropdown -->
                        <div class="relative ml-4" x-data="{ open: false }">
                            <button @click="open = !open" 
                                    @click.away="open = false"
                                    class="flex items-center space-x-2 px-3 py-2 rounded-xl hover:bg-white/10 transition-all duration-300 focus:outline-none">
                                <div class="user-avatar w-10 h-10 bg-gradient-to-br from-white/30 to-white/10 rounded-full flex items-center justify-center overflow-hidden border-2 border-white/50 shadow-lg">
                                    <?php if ($userAvatarUrl): ?>
                                        <img src="<?php echo htmlspecialchars($userAvatarUrl); ?>" 
                                             alt="<?php echo htmlspecialchars($userName); ?>" 
                                             class="w-full h-full object-cover" 
                                             loading="lazy">
                                    <?php else: ?>
                                        <span class="text-sm font-bold text-white"><?php echo htmlspecialchars($userInitials); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="hidden lg:block text-left">
                                    <p class="text-sm font-semibold text-white"><?php echo htmlspecialchars($userName); ?></p>
                                    <p class="text-xs text-white/70">View Profile</p>
                                </div>
                                <i class="fas fa-chevron-down text-xs text-white/70 transition-transform duration-300" 
                                   :class="{ 'rotate-180': open }"></i>
                            </button>
                            
                            <!-- Dropdown Menu -->
                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="dropdown-menu absolute right-0 mt-2 w-56 rounded-2xl overflow-hidden z-50"
                                 style="display: none;">
                                <div class="py-2">
                                    <?php
                                    $dropdownItems = [
                                        ['href' => 'profile.php', 'icon' => 'user', 'label' => 'My Profile', 'color' => 'text-primary'],
                                        ['href' => 'edit-profile.php', 'icon' => 'user-edit', 'label' => 'Edit Profile', 'color' => 'text-secondary'],
                                        ['href' => 'settings.php', 'icon' => 'cog', 'label' => 'Settings', 'color' => 'text-accent'],
                                        'divider',
                                        ['href' => 'about.php', 'icon' => 'info-circle', 'label' => 'About Us', 'color' => 'text-gray-700'],
                                        ['href' => 'contact.php', 'icon' => 'envelope', 'label' => 'Contact', 'color' => 'text-gray-700'],
                                        'divider',
                                        ['href' => '../backend/auth/logout.php', 'icon' => 'sign-out-alt', 'label' => 'Logout', 'color' => 'text-red-600', 'class' => 'hover:bg-red-50']
                                    ];
                                    
                                    foreach ($dropdownItems as $item):
                                        if ($item === 'divider'):
                                    ?>
                                        <div class="my-2 border-t border-gray-100"></div>
                                    <?php else: ?>
                                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?><?php echo $item['href']; ?>" 
                                           class="flex items-center space-x-3 px-4 py-3 <?php echo $item['class'] ?? 'hover:bg-gray-50'; ?> transition-all duration-200 group">
                                            <div class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-100 group-hover:bg-white transition-colors duration-200">
                                                <i class="fas fa-<?php echo $item['icon']; ?> <?php echo $item['color']; ?> text-sm"></i>
                                            </div>
                                    <span class="text-sm font-medium text-gray-900 group-hover:text-primary transition-colors duration-200"><?php echo $item['label']; ?></span>
                                        </a>
                                    <?php endif; endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>index.php" 
                           class="guest-link">Home</a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>about.php" 
                           class="guest-link">About</a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>contact.php" 
                           class="guest-link">Contact</a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>login.php" 
                           class="guest-link">Login</a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>register.php" 
                           class="btn-get-started">Get Started</a>
                    <?php endif; ?>
                </div>

                <!-- Mobile Menu Button -->
                <button id="mobileMenuToggle"
                        class="md:hidden relative w-10 h-10 flex items-center justify-center rounded-lg hover:bg-white/10 transition-all duration-300 focus:outline-none"
                        aria-label="Toggle navigation menu" aria-controls="mobileMenu" aria-expanded="false">
                    <div class="space-y-1.5">
                        <span class="block w-6 h-0.5 bg-white transition-all duration-300" id="menuLine1"></span>
                        <span class="block w-6 h-0.5 bg-white transition-all duration-300" id="menuLine2"></span>
                        <span class="block w-6 h-0.5 bg-white transition-all duration-300" id="menuLine3"></span>
                    </div>
                </button>
            </div>

            <!-- Mobile Navigation -->
            <div id="mobileMenu" class="overflow-hidden transition-all duration-500 ease-in-out">
                <div class="rounded-2xl mt-4 mb-4 p-4 space-y-2 md:hidden" role="navigation" aria-label="Mobile" style="background: linear-gradient(135deg, #4ecb4a 0%, #45af2a 50%, #2d7a1c 100%);">
                    <?php if ($isLoggedIn): 
                        foreach ($navItems as $page => $item):
                    ?>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?><?php echo $page; ?>.php" 
                           class="flex items-center space-x-3 px-4 py-3 text-white hover:bg-white/10 rounded-xl transition-all duration-300 backdrop-blur-sm">
                            <i class="fas fa-<?php echo $item['icon']; ?> w-5"></i>
                            <span class="font-medium"><?php echo $item['label']; ?></span>
                        </a>
                    <?php endforeach; ?>
                        <div class="my-2 border-t border-white/20"></div>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>profile.php" 
                           class="flex items-center space-x-3 px-4 py-3 text-white hover:bg-white/10 rounded-xl transition-all duration-300">
                            <i class="fas fa-user w-5"></i>
                            <span class="font-medium">My Profile</span>
                        </a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>settings.php" 
                           class="flex items-center space-x-3 px-4 py-3 text-white hover:bg-white/10 rounded-xl transition-all duration-300">
                            <i class="fas fa-cog w-5"></i>
                            <span class="font-medium">Settings</span>
                        </a>
                        <div class="my-2 border-t border-white/20"></div>
                        <a href="<?php echo $isLandingPage ? '../' : '../'; ?>backend/auth/logout.php" 
                           class="flex items-center space-x-3 px-4 py-3 text-white hover:bg-red-500/20 rounded-xl transition-all duration-300">
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span class="font-medium">Logout</span>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>index.php" 
                           class="block px-4 py-3 text-white hover:bg-white/10 rounded-xl transition-all duration-300 font-medium">
                            Home
                        </a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>about.php" 
                           class="block px-4 py-3 text-white hover:bg-white/10 rounded-xl transition-all duration-300 font-medium">
                            About
                        </a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>contact.php" 
                           class="block px-4 py-3 text-white hover:bg-white/10 rounded-xl transition-all duration-300 font-medium">
                            Contact
                        </a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>login.php" 
                           class="block px-4 py-3 text-white hover:bg-white/10 rounded-xl transition-all duration-300 font-medium">
                            Login
                        </a>
                        <a href="<?php echo $isLandingPage ? '../public/' : ''; ?>register.php" 
                           class="block px-4 py-3 bg-white hover:bg-white/90 rounded-xl transition-all duration-300 font-semibold text-center" style="color: #45af2a;">
                            Get Started
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content Area -->
    <main class="min-h-screen">

    <!-- Modern JavaScript with Alpine.js and Animated Selector -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Mobile Menu Toggle (early definition) -->
    <script>
      let mobileMenuOpen = false;
      function toggleMobileMenu(){
        const menu = document.getElementById('mobileMenu');
        const btn = document.getElementById('mobileMenuToggle');
        const l1 = document.getElementById('menuLine1');
        const l2 = document.getElementById('menuLine2');
        const l3 = document.getElementById('menuLine3');
        if(!menu || !btn){ return; }
        mobileMenuOpen = !mobileMenuOpen;
        // Apply class toggle
        if(mobileMenuOpen){
            menu.classList.add('open');
            btn.setAttribute('aria-expanded','true');
            // Animate hamburger
            if(l1) l1.style.transform='rotate(45deg) translateY(7px)';
            if(l2) l2.style.opacity='0';
            if(l3) l3.style.transform='rotate(-45deg) translateY(-7px)';
        } else {
            menu.classList.remove('open');
            btn.setAttribute('aria-expanded','false');
            if(l1) l1.style.transform='';
            if(l2) l2.style.opacity='1';
            if(l3) l3.style.transform='';
        }
      }
            // Ensure global reference for any inline onclick usage
            window.toggleMobileMenu = toggleMobileMenu;
    </script>
    
    <script>
        (() => {
            'use strict';
            
            // State management
            const state = {
                lastScrollY: 0,
                scrollTicking: false
            };
            
            // Cache DOM elements
            const dom = {
                header: null,
                init() {
                    this.header = document.getElementById('mainHeader');
                }
            };
            
            // Animated Horizontal Selector (Desktop only)
            function initAnimatedSelector() {
                // Only run on desktop
                if (window.innerWidth < 768) return;
                
                const $navList = $('#navList');
                if ($navList.length === 0) return;
                
                const $horiSelector = $navList.find('.hori-selector');
                const $navItems = $navList.find('.nav-item');
                
                if ($navItems.length === 0 || $horiSelector.length === 0) return;
                
                // Function to position selector
                function moveSelector($item) {
                    if (!$item || $item.length === 0) return;
                    
                    const itemPos = $item.position();
                    const itemWidth = $item.outerWidth();
                    const itemHeight = $item.outerHeight();
                    
                    $horiSelector.css({
                        'left': itemPos.left + 'px',
                        'width': itemWidth + 'px',
                        'height': itemHeight + 'px'
                    });
                }
                
                // Initialize position on active item
                const $activeItem = $navItems.filter('.active');
                if ($activeItem.length > 0) {
                    setTimeout(() => moveSelector($activeItem), 50);
                } else {
                    setTimeout(() => moveSelector($navItems.first()), 50);
                }
                
                // Move selector on hover
                $navItems.on('mouseenter', function() {
                    moveSelector($(this));
                });
                
                // Return to active item on mouse leave
                $navList.on('mouseleave', function() {
                    const $active = $navItems.filter('.active');
                    if ($active.length > 0) {
                        moveSelector($active);
                    }
                });
                
                // Recalculate on window resize (desktop only)
                let resizeTimeout;
                $(window).on('resize', function() {
                    clearTimeout(resizeTimeout);
                    resizeTimeout = setTimeout(() => {
                        if (window.innerWidth >= 768) {
                            const $active = $navItems.filter('.active');
                            if ($active.length > 0) {
                                moveSelector($active);
                            } else {
                                moveSelector($navItems.first());
                            }
                        }
                    }, 150);
                });
            }
            
            // Optimized scroll handler
            const handleScroll = () => {
                if (!state.scrollTicking) {
                    requestAnimationFrame(() => {
                        try {
                            const currentScrollY = window.scrollY;
                            const header = document.getElementById('mainHeader');
                            
                            if (header) {
                                if (currentScrollY > 50) {
                                    header.classList.add('shadow-xl');
                                } else {
                                    header.classList.remove('shadow-xl');
                                }
                            }
                            
                            state.lastScrollY = currentScrollY;
                        } catch (error) {
                            console.error('Scroll handler error:', error);
                        }
                        state.scrollTicking = false;
                    });
                    state.scrollTicking = true;
                }
            };
            
            // Initialize on DOM ready
            const init = () => {
                dom.init();
                
                // Only initialize animated selector on desktop
                if (window.innerWidth >= 768) {
                    // Wait for jQuery to be ready
                    if (typeof jQuery !== 'undefined') {
                        initAnimatedSelector();
                    }
                }
                
                // Add passive scroll listener for better performance
                window.addEventListener('scroll', handleScroll, { passive: true });
                
                // Attach event listener to hamburger (no inline onclick needed)
                const toggleBtn = document.getElementById('mobileMenuToggle');
                if(toggleBtn){
                    toggleBtn.addEventListener('click', toggleMobileMenu);
                }
                
                // Close on resize to desktop
                window.addEventListener('resize', () => {
                    if(window.innerWidth >= 768 && mobileMenuOpen){
                        toggleMobileMenu();
                    }
                }, { passive: true });
                
                // Outside click close
                document.addEventListener('click', (e) => {
                    const menu = document.getElementById('mobileMenu');
                    const toggleBtn = document.getElementById('mobileMenuToggle');
                    if(mobileMenuOpen && menu && toggleBtn && !menu.contains(e.target) && e.target !== toggleBtn && !toggleBtn.contains(e.target)){
                        toggleMobileMenu();
                    }
                });
            };
            
            // Wait for DOM and jQuery
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                // Small delay to ensure jQuery is loaded
                setTimeout(init, 50);
            }
        })();
    </script>