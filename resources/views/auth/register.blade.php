<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        :root{ --primary:#065f46; --primary-2:#16a34a; --muted:#bbf7d0; --muted-2:#dcfce7; }
        .login-page input:focus { border-color: var(--primary) !important; box-shadow: none !important; }
        .login-page .btn-primary { background-color: var(--primary); }
        .login-page .btn-primary:hover { background-color: var(--primary-2); }
        .login-page .link-primary { color: var(--primary); }
        .login-page .link-primary:hover { color: var(--primary-2); }
        .auth-glass-card {
            background: rgba(255, 255, 255, 0.72);
            border-color: rgba(255, 255, 255, 0.65);
            -webkit-backdrop-filter: blur(20px) saturate(145%);
            backdrop-filter: blur(20px) saturate(145%);
            box-shadow: 0 22px 50px rgba(2, 20, 15, 0.32), inset 0 1px 0 rgba(255, 255, 255, 0.7);
            transition: background-color 300ms ease, box-shadow 300ms ease, transform 300ms ease;
        }
        .signup-background-image {
            filter: blur(2px);
            transform: scale(1.06);
        }
        @media (max-width: 639px) {
            .signup-background-image {
                filter: blur(3px);
                object-position: 15% center;
                transform: scale(1.14);
            }
        }
        @media (hover: hover) and (pointer: fine) {
            .auth-glass-card:hover {
                background: rgba(255, 255, 255, 0.78);
                box-shadow: 0 30px 65px rgba(2, 20, 15, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.75);
                transform: perspective(1000px) rotateX(1deg) translateY(-4px);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .auth-glass-card { transition: none; }
            .auth-glass-card:hover { transform: none; }
        }
    </style>
</head>
<body class="bg-gray-50 antialiased">
    <div class="login-page relative isolate flex min-h-screen flex-col items-center justify-center overflow-x-hidden bg-emerald-950 px-3 py-6 sm:p-4">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <img src="{{ asset('images/login-fruit-background.png') }}" alt=""
                 class="signup-background-image absolute inset-0 h-full w-full object-cover object-center">
            <div class="absolute inset-0 bg-emerald-950/60 sm:bg-gradient-to-r sm:from-emerald-950/90 sm:via-emerald-900/75 sm:to-emerald-950/50"></div>
        </div>
        <div class="relative z-10 w-full">
            <div class="mb-4 text-center sm:mb-6">
                <div class="mb-2 flex justify-center sm:mb-3">
                    <img src="{{ asset('ORNOSFARM_LOGOS.png') }}" alt="FruitExpress" class="h-28 w-auto object-contain sm:h-40 md:h-48">
                </div>
                <p class="mt-1 text-white drop-shadow">Create your account</p>
            </div>

            <div class="auth-glass-card mx-auto w-full max-w-xs rounded-xl border p-3 sm:max-w-sm sm:p-6">
                <h2 class="mb-1 text-lg font-semibold text-gray-800 sm:text-xl">Sign up</h2>
                <p class="mb-4 text-xs text-gray-500 sm:mb-5 sm:text-sm">Create an account to get started with FruitExpress.</p>
                @if(session('signup_success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                        {{ session('signup_success') }}
                    </div>
                @endif

                @if(session('account_not_found'))
                    <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded-lg mb-4 text-sm" role="alert">
                        {{ session('account_not_found') }}
                    </div>
                @endif

                <div class="mb-6">
                    <div id="role-tabs" class="flex bg-gray-100 rounded-full p-1">
                        <button type="button" data-role="customer" class="flex-1 py-2 rounded-full text-sm font-semibold text-emerald-600 bg-white shadow-sm">Customer</button>
                        <button type="button" data-role="driver" class="flex-1 py-2 rounded-full text-sm font-semibold text-emerald-600/70">Driver</button>
                    </div>
                </div>

                <form method="POST" action="{{ route('register') }}" id="register-form">
                    @csrf
                    <input type="hidden" name="role" id="role-input" value="customer">

                    <div class="mb-4">
                        <label for="name" class="block text-sm font-medium text-gray-700">Full name</label>
                        <input id="name" name="name" type="text" required value="{{ old('name') }}" autofocus
                               class="mt-1 block w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="mb-4">
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}"
                               class="mt-1 block w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                        @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="mb-2">
                        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                        <div class="relative mt-1">
                            <input id="password" name="password" type="password" required autocomplete="new-password"
                                   class="block w-full px-4 py-2 pr-12 border border-gray-200 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                            <button type="button" data-password-toggle="password" class="absolute inset-y-0 right-0 px-3 text-gray-500 hover:text-emerald-700" aria-label="Show password">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('password') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <p id="driver-note" class="text-xs text-gray-400 mb-4 hidden">Minimum 8 characters for driver accounts</p>

                    <div class="mb-6">
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                        <div class="relative mt-1">
                            <input id="password_confirmation" name="password_confirmation" type="password" required
                                   class="block w-full px-4 py-2 pr-12 border border-gray-200 rounded-lg focus:ring-emerald-500 focus:border-emerald-500">
                            <button type="button" data-password-toggle="password_confirmation" class="absolute inset-y-0 right-0 px-3 text-gray-500 hover:text-emerald-700" aria-label="Show password confirmation">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" id="submit-btn" class="w-full py-2.5 bg-emerald-600 text-white rounded-lg font-semibold hover:bg-emerald-700">
                        Create Customer Account
                    </button>
                </form>

                <p class="mt-4 text-center text-sm text-gray-500">Already have an account? <a href="{{ route('login') }}" class="text-emerald-600 font-medium">Login</a></p>
            </div>
        </div>
    </div>

    <script>
        (function(){
            const tabs = document.querySelectorAll('#role-tabs button');
            const roleInput = document.getElementById('role-input');
            const submitBtn = document.getElementById('submit-btn');
            const driverNote = document.getElementById('driver-note');

            document.querySelectorAll('[data-password-toggle]').forEach(toggle => {
                toggle.addEventListener('click', () => {
                    const input = document.getElementById(toggle.dataset.passwordToggle);
                    const icon = toggle.querySelector('i');
                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    toggle.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                    icon.classList.toggle('fa-eye', !isHidden);
                    icon.classList.toggle('fa-eye-slash', isHidden);
                });
            });

            function setRole(role){
                roleInput.value = role;
                tabs.forEach(btn => {
                    if(btn.dataset.role === role){
                        btn.classList.add('bg-white','shadow-sm');
                        btn.classList.remove('text-emerald-600/70');
                        btn.classList.add('text-emerald-700');
                    } else {
                        btn.classList.remove('bg-white','shadow-sm','text-emerald-700');
                        btn.classList.add('text-emerald-600/70');
                    }
                });
                if(role === 'driver'){
                    submitBtn.textContent = 'Create Driver Account';
                    driverNote.classList.remove('hidden');
                } else {
                    submitBtn.textContent = 'Create Customer Account';
                    driverNote.classList.add('hidden');
                }
            }

            tabs.forEach(btn => btn.addEventListener('click', (e) => setRole(e.currentTarget.dataset.role)));
            // initialize
            setRole('customer');
        })();
    </script>
</body>
</html>
