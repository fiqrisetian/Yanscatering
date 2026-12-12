<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Dibatasi | {{ config('app.name', 'Yans Catering') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 text-stone-800 antialiased min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white rounded-2xl border border-stone-200 shadow-sm p-8 text-center space-y-5">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-red-50 text-red-600 grid place-items-center">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>

        <div class="space-y-2">
            <div class="text-xs font-bold uppercase tracking-wider text-red-600">403 · Akses Ditolak</div>
            <h1 class="text-xl font-bold text-stone-900">Menu Tidak Diizinkan</h1>
            <p class="text-sm text-stone-500 leading-relaxed">
                {{ $exception->getMessage() ?: 'Akun divisi Anda belum diberikan hak akses untuk membuka halaman ini. Hubungi Admin jika memerlukan izin tambahan.' }}
            </p>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5 justify-center pt-2">
            @auth
                <a href="{{ route(auth()->user()->defaultRouteName()) }}"
                   class="rounded-xl bg-orange-600 hover:bg-orange-700 text-white px-5 py-2.5 text-sm font-semibold transition">
                    Kembali ke Menu Tersedia
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full sm:w-auto rounded-xl border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 px-5 py-2.5 text-sm font-semibold transition">
                        Keluar
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}"
                   class="rounded-xl bg-orange-600 hover:bg-orange-700 text-white px-5 py-2.5 text-sm font-semibold transition">
                    Masuk ke Sistem
                </a>
            @endauth
        </div>
    </div>
</body>
</html>
