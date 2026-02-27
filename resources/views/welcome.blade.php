<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Misadaku School</title>
    <link rel="icon" type="image/png" href="{{ asset('storage/images/misadaku.png') }}">
    <meta name="description"
        content="Streamline your school's financial management with School Finance Manager. Track income, manage expenses, create budgets, and generate reports with 99.9% accuracy. Trusted by 500+ schools.">
    <meta name="keywords"
        content="school finance, educational finance management, school budget tracking, expense management, financial reports">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Configure Tailwind -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'inter': ['Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: '#1e40af',
                        secondary: '#059669',
                        accent: '#dc2626',
                        surface: '#f8fafc',
                        'text-primary': '#0f172a',
                        'text-secondary': '#64748b',
                        'border-custom': '#e2e8f0'
                    }
                }
            }
        }
    </script>

    <style>
        html {
            scroll-behavior: smooth;
        }

        .fade-in {
            animation: fadeIn 0.6s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hover-lift {
            transition: all 0.3s ease;
        }

        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .gradient-bg {
            background: linear-gradient(135deg, #1e40af 0%, #059669 100%);
        }

        .accordion-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-in-out;
        }

        .accordion-content.active {
            max-height: 200px;
        }

        .mobile-menu {
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
        }

        .mobile-menu.active {
            transform: translateX(0);
        }
    </style>
</head>

<body class="font-inter bg-white text-text-primary gradient-bg bg-no-repeat
 ">
    <!-- Header/Navbar -->
    <nav class="bg-white shadow-lg fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <img class="w-12 h-12" src="{{ asset('storage/images/misadaku.png') }}" alt="">
                        <span class="ml-2 text-xl font-bold text-text-primary">Misadaku Dashboard</span>
                    </div>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center space-x-8">
                    @if (Route::has('login'))
                        <nav class="flex items-center justify-end gap-3 md:gap-4 font-medium">
                            @auth
                                <a href="{{ url('/dashboard') }}"
                                    class="inline-block px-5 py-1.5 rounded-md border border-transparent bg-gradient-to-r from-[#f5f5f5] to-[#e8e8e8] text-[#1b1b18] shadow-sm hover:shadow-md hover:scale-[1.02] transition-all duration-200 dark:from-[#2c2c2a] dark:to-[#3e3e3a] dark:text-white">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                    class="inline-block px-5 py-1.5 rounded-md border border-[#19140035] bg-gradient-to-r from-[#ffffff] to-[#f7f7f7] hover:border-[#1915014a] hover:shadow-md transition-all duration-200 dark:border-[#3E3E3A] dark:from-[#2c2c2a] dark:to-[#3e3e3a] dark:hover:border-[#62605b] dark:text-white">
                                    Log in
                                </a>

                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}"
                                        class="inline-block px-5 py-1.5 rounded-md border border-[#19140035] bg-gradient-to-r from-[#ffffff] to-[#f7f7f7] hover:border-[#1915014a] hover:shadow-md transition-all duration-200 dark:border-[#3E3E3A] dark:from-[#2c2c2a] dark:to-[#3e3e3a] dark:hover:border-[#62605b] dark:text-white">
                                        Register
                                    </a>
                                @endif
                            @endauth
                        </nav>
                    @endif

                </div>

                <!-- Mobile menu button -->
                <div class="md:hidden flex items-center">
                    <button id="mobile-menu-btn" class="text-text-secondary hover:text-primary">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Navigation -->
        <div id="mobile-menu" class="mobile-menu fixed inset-y-0 left-0 w-64 bg-white shadow-xl md:hidden z-50">
            <div class="flex items-center justify-between p-4 border-b border-border-custom">
                <span class="text-lg font-bold">Menu</span>
                <button id="close-menu-btn" class="text-text-secondary">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>
            <nav class="mt-8">
                <div class="border-t border-border-custom mt-4 pt-4 px-4 space-y-3">
                    @if (Route::has('login'))
                        <nav class="flex items-center justify-end gap-3 md:gap-4 font-medium">
                            @auth
                                <a href="{{ url('/dashboard') }}"
                                    class="inline-block px-5 py-1.5 rounded-md border border-transparent bg-gradient-to-r from-[#f5f5f5] to-[#e8e8e8] text-[#1b1b18] shadow-sm hover:shadow-md hover:scale-[1.02] transition-all duration-200 dark:from-[#2c2c2a] dark:to-[#3e3e3a] dark:text-white">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                    class="inline-block px-5 py-1.5 rounded-md border border-[#19140035] bg-gradient-to-r from-[#ffffff] to-[#f7f7f7] hover:border-[#1915014a] hover:shadow-md transition-all duration-200 dark:border-[#3E3E3A] dark:from-[#2c2c2a] dark:to-[#3e3e3a] dark:hover:border-[#62605b] dark:text-white">
                                    Log in
                                </a>

                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}"
                                        class="inline-block px-5 py-1.5 rounded-md border border-[#19140035] bg-gradient-to-r from-[#ffffff] to-[#f7f7f7] hover:border-[#1915014a] hover:shadow-md transition-all duration-200 dark:border-[#3E3E3A] dark:from-[#2c2c2a] dark:to-[#3e3e3a] dark:hover:border-[#62605b] dark:text-white">
                                        Register
                                    </a>
                                @endif
                            @endauth
                        </nav>
                    @endif

                </div>
            </nav>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="pt-24 pb-16 h-screen flex items-center justify-center ">
        <div class="max-w-7xl mx-auto my-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-12 items-center">
                <div class="fade-in">
                    <h1 class="text-4xl md:text-5xl lg:text-9xl   font-bold text-white leading-tight">
                        Misadaku Dashboard
                    </h1>
                    <p class="text-xl text-blue-100 mt-6 leading-relaxed lg:text-2xl">
Akses cepat informasi keuangan siswa dengan satu sentuhan layar, dimana dan kapan saja. Semua teratur dan ditata oleh sistem.
                    </p>
                    <div class="mt-8 flex flex-col sm:flex-row gap-4">
                        @auth
                            <button
                                class="bg-white text-primary px-8 py-4 rounded-lg font-semibold hover:bg-gray-100 transition duration-200 text-lg">
                                Kunjungi Dashboard Pribadi
                            </button>
                        @endauth

                        <button
                            class="border-2 border-white text-white px-8 py-4 rounded-lg font-semibold hover:bg-white hover:text-primary transition duration-200 text-lg">
                            Request Akun
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </section>




    <!-- JavaScript -->
    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        const closeMenuBtn = document.getElementById('close-menu-btn');
        const mobileNavLinks = document.querySelectorAll('.mobile-nav-link');

        function toggleMobileMenu() {
            mobileMenu.classList.toggle('active');
        }

        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
        closeMenuBtn.addEventListener('click', toggleMobileMenu);

        // Close mobile menu when clicking on navigation links
        mobileNavLinks.forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.remove('active');
            });
        });

        // Close mobile menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!mobileMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                mobileMenu.classList.remove('active');
            }
        });

        // FAQ accordion functionality
        const faqToggles = document.querySelectorAll('.faq-toggle');

        faqToggles.forEach(toggle => {
            toggle.addEventListener('click', () => {
                const target = document.getElementById(toggle.getAttribute('data-target'));
                const icon = toggle.querySelector('svg');

                // Close all other accordions
                faqToggles.forEach(otherToggle => {
                    if (otherToggle !== toggle) {
                        const otherTarget = document.getElementById(otherToggle.getAttribute(
                            'data-target'));
                        const otherIcon = otherToggle.querySelector('svg');
                        otherTarget.classList.remove('active');
                        otherIcon.style.transform = 'rotate(0deg)';
                    }
                });

                // Toggle current accordion
                target.classList.toggle('active');
                if (target.classList.contains('active')) {
                    icon.style.transform = 'rotate(180deg)';
                } else {
                    icon.style.transform = 'rotate(0deg)';
                }
            });
        });

        // Contact form validation and submission
        const contactForm = document.getElementById('contact-form');

        contactForm.addEventListener('submit', (e) => {
            e.preventDefault();

            // Get form data
            const formData = new FormData(contactForm);
            const firstName = formData.get('first-name');
            const lastName = formData.get('last-name');
            const email = formData.get('email');
            const schoolName = formData.get('school-name');
            const message = formData.get('message');

            // Basic validation
            if (!firstName || !lastName || !email || !schoolName) {
                alert('Please fill in all required fields.');
                return;
            }

            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Please enter a valid email address.');
                return;
            }

            // Simulate form submission
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Sending...';
            submitBtn.disabled = true;

            setTimeout(() => {
                alert('Thank you for your message! We\'ll get back to you within 24 hours.');
                contactForm.reset();
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }, 2000);
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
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

        // Add scroll effect to navbar
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('nav');
            if (window.scrollY > 100) {
                navbar.classList.add('shadow-xl');
            } else {
                navbar.classList.remove('shadow-xl');
            }
        });

        // Animate elements on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);

        // Observe all sections
        document.querySelectorAll('section').forEach(section => {
            observer.observe(section);
        });
    </script>
</body>

</html>
