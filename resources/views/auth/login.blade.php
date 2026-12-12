<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172a21">
    <title>Masuk | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-[#fff8f1] text-[#2b211c] antialiased">
    <main class="grid min-h-screen lg:grid-cols-[1.08fr_0.92fr]">
        <section class="relative hidden overflow-hidden bg-[#3a2015] lg:block">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_15%,rgba(210,180,118,.18),transparent_28%),radial-gradient(circle_at_80%_80%,rgba(86,126,96,.28),transparent_30%)]"></div>
            <div class="absolute inset-0 opacity-[0.08]" style="background-image:url(&quot;data:image/svg+xml,%3Csvg width='64' height='64' viewBox='0 0 64 64' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23fff' stroke-width='1'%3E%3Cpath d='M32 4v56M4 32h56M14 14l36 36M50 14L14 50'/%3E%3C/g%3E%3C/svg%3E&quot;)"></div>

            <div class="relative flex h-full flex-col justify-between p-12 xl:p-16">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo.webp') }}" alt="Logo {{ config('app.name') }}" class="h-12 w-12 rounded-full border border-white/20 bg-white object-cover">
                    <div>
                        <p class="font-['DM_Serif_Display'] text-xl leading-none text-white">{{ config('app.name', 'Yans Catering') }}</p>
                        <p class="mt-1 text-xs font-medium tracking-[0.18em] text-[#d6dfd8] uppercase">Admin Portal</p>
                    </div>
                </div>

                <div class="max-w-xl pb-6">
                    <p class="mb-5 text-sm font-semibold tracking-[0.22em] text-[#d4b776] uppercase">Kelola dengan tenang</p>
                    <h2 class="font-['DM_Serif_Display'] text-5xl leading-[1.08] text-white xl:text-6xl">
                        Setiap acara, tertata dari awal hingga selesai.
                    </h2>
                    <p class="mt-6 max-w-lg text-base leading-7 text-[#cbd5ce]">
                        Pantau pesanan, pembayaran, divisi lapangan, dan jadwal catering dalam satu ruang kerja yang terintegrasi.
                    </p>
                </div>

                <p class="text-xs text-[#aebbb2]">&copy; {{ date('Y') }} {{ config('app.name') }}. Seluruh hak cipta dilindungi.</p>
            </div>
        </section>

        <section class="flex min-h-screen items-center justify-center px-5 py-8 sm:px-8 lg:px-12">
            <div class="w-full max-w-[430px]">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <img src="{{ asset('images/logo.webp') }}" alt="Logo {{ config('app.name') }}" class="h-11 w-11 rounded-full border border-[#dfe5df] bg-white object-cover">
                    <div>
                        <p class="font-['DM_Serif_Display'] text-lg leading-none">{{ config('app.name', 'Yans Catering') }}</p>
                        <p class="mt-1 text-[10px] font-bold tracking-[0.16em] text-[#718078] uppercase">Admin Portal</p>
                    </div>
                </div>

                <div class="rounded-[28px] border border-white/80 bg-white px-6 py-8 shadow-[0_24px_70px_-32px_rgba(23,42,33,.32)] sm:px-9 sm:py-10">
                    @if (session('registration_success'))
                        <div class="mb-6 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm font-medium text-orange-800">
                            {{ session('registration_success') }}
                        </div>
                    @endif

                    <header class="mb-8">
                        <p class="mb-2 text-sm font-semibold text-[#b08a3e]">Selamat datang kembali</p>
                        <h1 class="font-['DM_Serif_Display'] text-[38px] leading-tight text-[#172a21]">Masuk ke akun</h1>
                        <p class="mt-2 text-sm leading-6 text-[#748078]">Gunakan akun admin atau akun divisi Anda.</p>
                    </header>

                    <form method="POST" action="{{ route('login') }}" class="grid gap-5">
                        @csrf

                        <div class="grid gap-2">
                            <label for="email" class="text-sm font-semibold text-[#34483d]">Email / ID Admin</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-[#94a096]">
                                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="20" height="16" x="2" y="4" rx="2"/>
                                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                                    </svg>
                                </span>
                                <input id="email" 
                                       name="email" 
                                       type="text"
                                       autocomplete="username"
                                       value="{{ old('email') }}"
                                       required
                                       autofocus
                                       placeholder="nama@yanscatering.com"
                                       class="h-12 w-full rounded-xl border border-[#dde4df] bg-[#fafbf9] pl-11 pr-4 text-sm text-[#172a21] outline-none transition placeholder:text-[#adb6af] focus:border-[#547660] focus:bg-white focus:ring-4 focus:ring-[#547660]/10">
                            </div>
                            @error('email')
                                <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-2">
                            <label for="password" class="text-sm font-semibold text-[#34483d]">Password</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-[#94a096]">
                                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                    </svg>
                                </span>
                                <input id="password"
                                       name="password"
                                       type="password"
                                       autocomplete="current-password"
                                       required
                                       placeholder="Masukkan password"
                                       class="h-12 w-full rounded-xl border border-[#dde4df] bg-[#fafbf9] pl-11 pr-12 text-sm text-[#172a21] outline-none transition placeholder:text-[#adb6af] focus:border-[#547660] focus:bg-white focus:ring-4 focus:ring-[#547660]/10">
                                <button type="button" class="absolute inset-y-0 right-3 flex items-center px-1 text-[#87958c] transition hover:text-[#172a21]" onclick="togglePassword()" aria-label="Tampilkan password">
                                    <svg id="eye-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex w-fit items-center gap-2.5 text-sm text-[#66766d]">
                            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-[#ccd5cf] text-[#315842] focus:ring-[#547660]/30">
                            <span>Ingat saya</span>
                        </label>

                        <button type="submit" class="mt-1 h-12 w-full rounded-xl bg-[#c85d28] text-sm font-bold text-white shadow-[0_12px_24px_-12px_rgba(200,93,40,.75)] transition hover:-translate-y-0.5 hover:bg-[#a9451d] focus:outline-none focus:ring-4 focus:ring-orange-500/20 active:translate-y-0">
                            Masuk ke Dashboard
                        </button>
                    </form>

                    <div class="my-6 flex items-center gap-3">
                        <div class="h-px grow bg-[#edf0ed]"></div>
                        <span class="text-xs font-medium text-[#9aa49d]">atau lanjutkan dengan</span>
                        <div class="h-px grow bg-[#edf0ed]"></div>
                    </div>

                    <a href="{{ route('auth.redirect') }}" class="flex h-12 w-full items-center justify-center gap-3 rounded-xl border border-[#dde4df] bg-white text-sm font-semibold text-[#34483d] transition hover:border-[#bcc7bf] hover:bg-[#fafbf9] hover:shadow-sm">
                        <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true">
                            <path fill="#4285F4" d="M17.64 9.205c0-.638-.057-1.252-.164-1.841H9v3.482h4.844a4.14 4.14 0 0 1-1.797 2.714v2.259h2.909c1.701-1.566 2.684-3.875 2.684-6.614Z"/>
                            <path fill="#34A853" d="M9 18c2.43 0 4.468-.805 5.956-2.181l-2.909-2.259c-.805.54-1.835.86-3.047.86-2.344 0-4.328-1.584-5.037-3.71H.957v2.332A9 9 0 0 0 9 18Z"/>
                            <path fill="#FBBC05" d="M3.963 10.71A5.41 5.41 0 0 1 3.682 9c0-.593.102-1.17.281-1.71V4.958H.957A9 9 0 0 0 0 9c0 1.452.347 2.827.957 4.042l3.006-2.332Z"/>
                            <path fill="#EA4335" d="M9 3.58c1.321 0 2.507.454 3.441 1.345l2.582-2.582C13.464.891 11.426 0 9 0A9 9 0 0 0 .957 4.958L3.963 7.29C4.672 5.164 6.656 3.58 9 3.58Z"/>
                        </svg>
                        Masuk dengan Google
                    </a>
                    <p class="mt-5 text-center text-sm text-[#7b6f66]">
                        Belum punya akun?
                        <a href="{{ route('register') }}" class="font-bold text-[#c85d28] underline-offset-4 hover:underline">Daftar sekarang</a>
                    </p>
                </div>

                <p class="mt-6 text-center text-xs text-[#8a968f] lg:hidden">&copy; {{ date('Y') }} {{ config('app.name') }}.</p>
            </div>
        </section>
    </main>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.innerHTML = '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>';
            } else {
                input.type = 'password';
                icon.innerHTML = '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>';
            }
        }
    </script>
</body>
</html>
