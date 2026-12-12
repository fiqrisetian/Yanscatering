<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3a2015">
    <title>Daftar Akun | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-[#fff8f1] text-[#2b211c] antialiased" style="font-family:'DM Sans',sans-serif;">
    <main class="grid min-h-screen lg:grid-cols-[0.92fr_1.08fr]">
        <section class="relative hidden overflow-hidden bg-[#3a2015] lg:flex lg:flex-col lg:justify-between lg:p-14 xl:p-16">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_15%,rgba(246,180,105,.24),transparent_28%),radial-gradient(circle_at_80%_80%,rgba(174,82,43,.30),transparent_34%)]"></div>
            <div class="relative flex items-center gap-3">
                <img src="{{ asset('images/logo.webp') }}" alt="Logo {{ config('app.name') }}" class="h-12 w-12 rounded-full border border-white/20 bg-white object-cover">
                <div>
                    <p class="font-['DM_Serif_Display'] text-xl text-white">{{ config('app.name') }}</p>
                    <p class="mt-1 text-xs font-semibold tracking-[0.18em] text-orange-100/70 uppercase">Pendaftaran Divisi</p>
                </div>
            </div>
            <div class="relative max-w-lg">
                <p class="mb-5 text-sm font-bold tracking-[0.22em] text-[#efba73] uppercase">Mulai bergabung</p>
                <h1 class="font-['DM_Serif_Display'] text-5xl leading-[1.06] text-white xl:text-6xl">Satu tim, satu pelayanan terbaik.</h1>
                <p class="mt-6 max-w-md text-base leading-7 text-orange-50/70">Daftarkan akun Anda. Admin akan meninjau data dan menentukan hak akses divisi sebelum akun dapat digunakan.</p>
            </div>
            <p class="relative text-xs text-orange-100/50">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </section>

        <section class="flex min-h-screen items-center justify-center px-5 py-8 sm:px-8 lg:px-12">
            <div class="w-full max-w-[470px]">
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <img src="{{ asset('images/logo.webp') }}" alt="Logo {{ config('app.name') }}" class="h-11 w-11 rounded-full border border-orange-100 bg-white object-cover">
                    <p class="font-['DM_Serif_Display'] text-lg">{{ config('app.name') }}</p>
                </div>

                <div class="rounded-[28px] border border-white/80 bg-white px-6 py-8 shadow-[0_24px_70px_-32px_rgba(90,45,22,.25)] sm:px-9">
                    <header class="mb-7">
                        <p class="mb-2 text-sm font-semibold text-[#c85d28]">Pendaftaran akun</p>
                        <h1 class="font-['DM_Serif_Display'] text-[38px] leading-tight">Buat akun divisi</h1>
                        <p class="mt-2 text-sm leading-6 text-[#80736a]">Lengkapi data untuk dikirim ke Admin.</p>
                    </header>

                    <form method="POST" action="{{ route('register') }}" class="grid gap-4">
                        @csrf
                        <div class="grid gap-2">
                            <label for="name" class="text-sm font-semibold text-[#5b4a40]">Nama Lengkap</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                                   placeholder="Nama Anda"
                                   class="h-12 w-full rounded-xl border border-[#eadfd5] bg-[#fffcf8] px-4 text-sm outline-none transition focus:border-[#c85d28] focus:bg-white focus:ring-4 focus:ring-orange-500/10">
                            @error('name') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-2">
                            <label for="division_name" class="text-sm font-semibold text-[#5b4a40]">Nama Divisi</label>
                            <input id="division_name" name="division_name" type="text" value="{{ old('division_name') }}" required
                                   placeholder="Contoh: Dapur atau Logistik"
                                   class="h-12 w-full rounded-xl border border-[#eadfd5] bg-[#fffcf8] px-4 text-sm outline-none transition focus:border-[#c85d28] focus:bg-white focus:ring-4 focus:ring-orange-500/10">
                            @error('division_name') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-2">
                            <label for="email" class="text-sm font-semibold text-[#5b4a40]">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                                   autocomplete="email" placeholder="nama@email.com"
                                   class="h-12 w-full rounded-xl border border-[#eadfd5] bg-[#fffcf8] px-4 text-sm outline-none transition focus:border-[#c85d28] focus:bg-white focus:ring-4 focus:ring-orange-500/10">
                            @error('email') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-2 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <label for="password" class="text-sm font-semibold text-[#5b4a40]">Password</label>
                                <input id="password" name="password" type="password" required minlength="8"
                                       autocomplete="new-password" placeholder="Minimal 8 karakter"
                                       class="h-12 w-full rounded-xl border border-[#eadfd5] bg-[#fffcf8] px-4 text-sm outline-none transition focus:border-[#c85d28] focus:bg-white focus:ring-4 focus:ring-orange-500/10">
                            </div>
                            <div class="grid gap-2">
                                <label for="password_confirmation" class="text-sm font-semibold text-[#5b4a40]">Konfirmasi</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                                       autocomplete="new-password" placeholder="Ulangi password"
                                       class="h-12 w-full rounded-xl border border-[#eadfd5] bg-[#fffcf8] px-4 text-sm outline-none transition focus:border-[#c85d28] focus:bg-white focus:ring-4 focus:ring-orange-500/10">
                            </div>
                            @error('password') <p class="text-xs text-red-600 sm:col-span-2">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" class="mt-2 h-12 w-full rounded-xl bg-[#c85d28] text-sm font-bold text-white shadow-[0_12px_24px_-12px_rgba(200,93,40,.75)] transition hover:-translate-y-0.5 hover:bg-[#a9451d] focus:outline-none focus:ring-4 focus:ring-orange-500/20">
                            Kirim Permohonan Pendaftaran
                        </button>
                    </form>

                    <p class="mt-5 text-center text-sm text-[#80736a]">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="font-bold text-[#c85d28] hover:underline">Masuk</a>
                    </p>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
