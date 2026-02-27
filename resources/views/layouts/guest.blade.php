<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Misadaku School</title>
    <link rel="icon" type="image/png" href="{{ asset('storage/images/misadaku.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes floatSlow {

            0%,
            100% {
                transform: translateY(0) translateX(0);
            }

            50% {
                transform: translateY(30px) translateX(20px);
            }
        }

        @keyframes floatSlowReverse {

            0%,
            100% {
                transform: translateY(0) translateX(0);
            }

            50% {
                transform: translateY(-25px) translateX(-20px);
            }
        }

        .animate-floatSlow {
            animation: floatSlow 6s ease-in-out infinite;
        }

        .animate-floatSlowReverse {
            animation: floatSlowReverse 8s ease-in-out infinite;
        }
    </style>
</head>

<body class="font-sans antialiased relative overflow-hidden">

    <!-- background animation -->
    <div class="absolute inset-0 bg-gradient-to-br from-slate-100 via-blue-50 to-slate-200">
        <div
            class="absolute w-[500px] h-[500px] bg-blue-200/40 rounded-full 
                    top-[-150px] left-[-150px] animate-floatSlow">
        </div>

        <div
            class="absolute w-[400px] h-[400px] bg-indigo-200/30 rounded-full 
                    bottom-[-120px] right-[-120px] animate-floatSlowReverse">
        </div>
    </div>

    <!-- content -->
    <div class="relative z-10 min-h-screen flex items-center justify-center px-4">
        {{ $slot }}
    </div>

</body>

<script>
    function togglePasswordVisibility() {
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 
                    0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.219 
                    6.219A9.955 9.955 0 0112 5c4.477 0 8.268 
                    2.943 9.542 7a9.958 9.958 0 01-4.243 
                    5.132M15 12a3 3 0 11-6 0 3 3 0 016 0zM3 
                    3l18 18" />`;
        } else {
            passwordInput.type = 'password';
            eyeIcon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M2.458 12C3.732 7.943 7.523 5 12 
                    5c4.477 0 8.268 2.943 9.542 7-1.274 
                    4.057-5.065 7-9.542 7-4.477 
                    0-8.268-2.943-9.542-7z" />`;
        }
    }

    function toggleConfirmPasswordVisibility() {
        const passwordInput = document.getElementById('password_confirmation');
        const eyeIcon = document.getElementById('confirmEyeIcon');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 
                    0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.219 
                    6.219A9.955 9.955 0 0112 5c4.477 0 8.268 
                    2.943 9.542 7a9.958 9.958 0 01-4.243 
                    5.132M15 12a3 3 0 11-6 0 3 3 0 016 0zM3 
                    3l18 18" />`;
        } else {
            passwordInput.type = 'password';
            eyeIcon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M2.458 12C3.732 7.943 7.523 5 12 
                    5c4.477 0 8.268 2.943 9.542 7-1.274 
                    4.057-5.065 7-9.542 7-4.477 
                    0-8.268-2.943-9.542-7z" />`;
        }
    }

    // loading button
    document.querySelector('form').addEventListener('submit', function() {
        const button = document.getElementById('loginButton');
        const spinner = document.getElementById('loginSpinner');
        const text = document.getElementById('loginText');

        button.disabled = true;
        spinner.classList.remove('hidden');
        text.textContent = 'Logging in...';

    });
</script>

</html>
