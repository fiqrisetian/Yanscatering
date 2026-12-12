<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Login | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-[#fff8f1] text-[#2b211c] antialiased" style="font-family:'DM Sans',sans-serif;">
    <main class="flex min-h-screen items-center justify-center px-5 py-8">
        <div class="w-full max-w-[430px]">
            <div class="mb-6 flex items-center justify-center gap-3">
                <img src="{{ asset('images/logo.webp') }}" alt="Logo {{ config('app.name') }}" class="h-12 w-12 rounded-full border border-[#dde4df] bg-white object-cover">
                <p class="font-['DM_Serif_Display'] text-xl">{{ config('app.name') }}</p>
            </div>

            <div class="rounded-[28px] border border-white/80 bg-white px-6 py-8 shadow-[0_24px_70px_-32px_rgba(23,42,33,.32)] sm:px-9 sm:py-10">
                <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#edf3ef] text-[#315842]">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>
                <header class="mb-7 text-center">
                    <h1 class="font-['DM_Serif_Display'] text-[34px] leading-tight">Verifikasi Login</h1>
                    <p class="mt-2 text-sm leading-6 text-[#748078]">
                        Masukkan kode 6 digit yang dikirim ke<br><strong class="text-[#34483d]">{{ $email }}</strong>
                    </p>
                </header>

                @if (session('status'))
                    <p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-center text-sm text-green-700">{{ session('status') }}</p>
                @endif

                @if (app()->isLocal() && $developmentCode)
                    <div class="mb-4 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-center">
                        <p class="text-xs font-semibold text-orange-700">Kode untuk development</p>
                        <p class="mt-1 text-2xl font-bold tracking-[0.25em] text-[#c85d28]">{{ $developmentCode }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.verify.store') }}" class="grid gap-4">
                    @csrf
                    <label for="code" class="text-center text-sm font-semibold text-[#34483d]">Kode Verifikasi</label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                           pattern="[0-9]{6}" required autofocus
                           class="h-14 w-full rounded-xl border border-[#dde4df] bg-[#fafbf9] px-4 text-center text-2xl font-bold tracking-[0.35em] text-[#172a21] outline-none transition focus:border-[#547660] focus:bg-white focus:ring-4 focus:ring-[#547660]/10">
                    @error('code')
                        <p class="text-center text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="h-12 w-full rounded-xl bg-[#315842] text-sm font-bold text-white shadow-[0_12px_24px_-12px_rgba(49,88,66,.75)] transition hover:bg-[#264936] focus:outline-none focus:ring-4 focus:ring-[#547660]/20">
                        Verifikasi dan Masuk
                    </button>
                </form>

                <form method="POST" action="{{ route('login.verify.resend') }}" class="mt-5 text-center">
                    @csrf
                    <button type="submit" class="text-sm font-semibold text-[#315842] underline-offset-4 hover:underline">
                        Kirim ulang kode
                    </button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
