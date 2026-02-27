<x-guest-layout>
    <div class="relative z-10 w-full sm:max-w-md">

        <!-- Animated background -->
        <canvas id="backgroundCanvas" class="absolute inset-0 w-full h-full"></canvas>

        <div
            class="absolute -inset-1 rounded-3xl 
                   bg-gradient-to-r from-blue-500 via-cyan-400 to-emerald-400 
                   opacity-30 blur-2xl">
        </div>

        <!-- Register Card -->
        <div class="relative z-10 w-full sm:max-w-md bg-white rounded-2xl shadow-xl px-8 py-8">

            <!-- Logo -->
            <div class="flex justify-center mb-6">
                <div
                    class="w-12 h-12 bg-blue-600 text-white flex items-center justify-center rounded-xl shadow-md text-2xl font-bold">
                    $
                </div>
            </div>

            <!-- Title -->
            <h2 class="text-center text-2xl font-bold text-gray-800">
                Create Account
            </h2>
            <p class="mt-2 text-center text-gray-500 text-sm">
                Already have an account?
                <a href="{{ route('login') }}" class="text-blue-600 font-medium hover:underline">Login</a>
            </p>

            <!-- Form -->
            <form id="registerForm" method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
                @csrf

                <!-- Name -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-600">Name</label>
                    <x-text-input id="name" name="name" type="text"
                        class="block mt-1 w-full px-3 py-2 rounded-lg border-gray-300 shadow-sm" placeholder="Name"
                        :value="old('name')" required autofocus autocomplete="name" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-600">Email</label>
                    <x-text-input id="email" name="email" type="email"
                        class="block mt-1 w-full px-3 py-2 rounded-lg border-gray-300 shadow-sm" placeholder="Email"
                        :value="old('email')" required autocomplete="username" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Password -->
                <div class="relative">
                    <label for="password" class="block text-sm font-medium text-gray-600">Password</label>
                    <div class="relative mt-1">
                        <input id="password" name="password" type="password"
                            class="block w-full rounded-lg border-gray-300 shadow-sm px-3 py-2 pr-10"
                            placeholder="••••••••" required autocomplete="new-password" />
                        <button type="button" onclick="togglePasswordVisibility()"
                            class="absolute top-1/2 right-0 p-3 mr-1 transform -translate-y-1/2 text-gray-500">
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="relative">
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-600">Confirm
                        Password</label>
                    <div class="relative mt-1">
                        <input id="password_confirmation" name="password_confirmation" type="password"
                            class="block w-full rounded-lg border-gray-300 shadow-sm px-3 py-2 pr-10"
                            placeholder="••••••••" required autocomplete="new-password" />
                        <button type="button" onclick="toggleConfirmPasswordVisibility()"
                            class="absolute top-1/2 right-0 p-3 mr-1 transform -translate-y-1/2 text-gray-500">
                            <svg id="confirmEyeIcon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit" id="submitBtn"
                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition duration-200 flex items-center justify-center">
                        <span id="btnText">{{ __('Register') }}</span>
                        <svg id="loadingIcon" class="hidden animate-spin h-5 w-5 ml-2 text-white"
                            xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                    </button>
                </div>
            </form>
        </div>

    </div>

    <!-- Scripts -->
    <script>
        // Particles Background
        const canvas = document.getElementById('backgroundCanvas');
        const ctx = canvas.getContext('2d');
        let particles = [];

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();
        class Particle {
            constructor() {
                this.reset();
            }
            reset() {
                this.x = Math.random() * canvas.width;
                this.y = Math.random() * canvas.height;
                this.radius = Math.random() * 3 + 1;
                this.speedX = (Math.random() - 0.5) * 0.5;
                this.speedY = (Math.random() - 0.5) * 0.5;
                this.opacity = Math.random() * 0.3 + 0.1;
            }
            update() {
                this.x += this.speedX;
                this.y += this.speedY;
                if (this.x < 0 || this.x > canvas.width || this.y < 0 || this.y > canvas.height) this.reset();
            }
            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(59, 130, 246, ${this.opacity})`;
                ctx.fill();
            }
        }

        function initParticles() {
            for (let i = 0; i < 120; i++) particles.push(new Particle());
        }
        initParticles();

        function animate() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            particles.forEach(p => {
                p.update();
                p.draw()
            });
            requestAnimationFrame(animate);
        }
        animate();

        // Form loading
        const form = document.getElementById('registerForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const loadingIcon = document.getElementById('loadingIcon');

        form.addEventListener('submit', () => {
            btnText.textContent = 'Registering...';
            loadingIcon.classList.remove('hidden');
            submitBtn.disabled = true;
        });

        // Toggle Password
        function togglePasswordVisibility() {
            const input = document.getElementById("password");
            const icon = document.getElementById("eyeIcon");
            input.type = input.type === "password" ? "text" : "password";
            icon.classList.toggle("text-blue-600");
        }

        function toggleConfirmPasswordVisibility() {
            const input = document.getElementById("password_confirmation");
            const icon = document.getElementById("confirmEyeIcon");
            input.type = input.type === "password" ? "text" : "password";
            icon.classList.toggle("text-blue-600");
        }
    </script>
</x-guest-layout>
