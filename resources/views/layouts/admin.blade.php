<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name', 'Yans Catering') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 text-stone-800 antialiased">
@php
    $currentUser = auth()->user();
    $nav = $currentUser ? array_values($currentUser->accessibleModules()) : [];
    $hasTasksAccess = $currentUser && $currentUser->hasAccess('tasks');
@endphp
<div id="overlay" class="fixed inset-0 z-30 bg-black/40 hidden lg:hidden"></div>

@if ($hasTasksAccess)
    <div id="offline-sync-config"
         data-user-id="{{ $currentUser->id }}"
         data-has-tasks="1"
         data-snapshot-url="{{ route('tasks.offline-snapshot') }}"
         data-sync-url="{{ route('tasks.offline-sync') }}"
         class="hidden"></div>
@endif

<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full overflow-y-auto lg:translate-x-0 transition-transform bg-white border-r border-stone-200 flex flex-col p-4 shadow-sm lg:shadow-none">
    <div class="flex items-center gap-3 px-2 py-3 mb-4 border-b border-stone-100 pb-4">
        <img src="{{ asset('images/logo.webp') }}"
             alt="Logo"
             style="width: 80px; height: 80px;"
             class="rounded-full object-cover shrink-0">
        <div>
            <div class="font-bold text-stone-900 leading-tight">{{ config('app.name', 'Yans Catering') }}</div>
            <div class="text-xs text-stone-500">Manajemen Catering Yans Catering</div>
        </div>
    </div>

    <nav class="space-y-1 text-sm flex-1">
        @foreach ($nav as $item)
            <a href="{{ route($item['route']) }}"
               class="flex items-center justify-between rounded-lg px-3 py-2.5 transition-colors {{ request()->routeIs($item['active']) ? 'bg-orange-50 text-orange-700 font-semibold shadow-xs' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                <span>{{ $item['label'] }}</span>
                @if (request()->routeIs($item['active']))
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-600"></span>
                @endif
            </a>
        @endforeach

        @if ($currentUser && $currentUser->isAdmin())
            <div class="pt-4 mt-4 border-t border-stone-100">
                <div class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-stone-400">
                    Pengaturan Admin
                </div>
                <a href="{{ route('divisions.index') }}"
                   class="flex items-center justify-between rounded-lg px-3 py-2.5 transition-colors {{ request()->routeIs('divisions*') ? 'bg-orange-50 text-orange-700 font-semibold shadow-xs' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                    <span>Akun & Akses Divisi</span>
                    @if (request()->routeIs('divisions*'))
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-600"></span>
                    @endif
                </a>
            </div>
        @endif
    </nav>

    <div class="border-t border-stone-200 pt-3 text-sm">
        <div class="px-2 mb-2.5 space-y-1">
            <div class="flex items-center justify-between gap-2">
                <div class="font-medium truncate text-stone-900">{{ $currentUser->name }}</div>
                @if ($currentUser->isAdmin())
                    <span class="shrink-0 rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-semibold text-orange-800">
                        Admin
                    </span>
                @else
                    <span class="shrink-0 rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-semibold text-sky-800">
                        Divisi
                    </span>
                @endif
            </div>
            @if ($currentUser->isDivision() && $currentUser->division_name)
                <div class="text-xs font-medium text-sky-700 truncate">Divisi: {{ $currentUser->division_name }}</div>
            @endif
            <div class="text-xs text-stone-500 truncate">{{ $currentUser->email }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="w-full text-left rounded-lg px-3 py-2 text-stone-600 hover:bg-red-50 hover:text-red-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Keluar
            </button>
        </form>
    </div>
</aside>

<div class="lg:pl-64 min-h-screen">
    <div class="lg:hidden sticky top-0 z-20 flex items-center gap-3 bg-white border-b border-stone-200 px-4 py-3 shadow-xs">
        <button id="menuBtn" class="p-1 -ml-1 text-stone-700 hover:text-stone-900" aria-label="Buka menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span class="font-bold text-stone-900">{{ config('app.name', 'Yans Catering') }}</span>
    </div>

    <main class="p-4 sm:p-6 lg:p-8">
        @if ($hasTasksAccess)
            <div id="offline-status-banner" class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs shadow-xs">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span data-status-dot class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span data-status-title class="font-bold text-stone-900">Online · Siap Mode Offline</span>
                            <span data-pending-badge class="hidden rounded-full bg-amber-200 px-2 py-0.5 text-[10px] font-bold text-amber-950"></span>
                        </div>
                        <p data-status-subtitle class="text-stone-600 mt-0.5">
                            Data tersinkron dengan database. Aktifkan Mode Offline jika berada di lokasi susah sinyal.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <button type="button" data-sync-now-btn class="hidden rounded-lg bg-orange-600 hover:bg-orange-700 text-white px-3 py-1.5 text-xs font-semibold shadow-xs transition">
                        Sinkronkan Sekarang
                    </button>
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 font-semibold text-stone-700">
                        <input type="checkbox" data-offline-toggle class="w-3.5 h-3.5 rounded text-orange-600 focus:ring-orange-500">
                        <span>Mode Offline</span>
                    </label>
                </div>
            </div>
            <div id="offline-toast-container"></div>
        @endif

        {{-- Flash Alerts --}}
        @if (session('success'))
            <div class="mb-5 flex items-center justify-between rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 flex items-center justify-between rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-900">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 shadow-xs">
                <div class="font-semibold mb-1">Terdapat kesalahan pada input formulir:</div>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
    const sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    const toggle = () => { sb.classList.toggle('-translate-x-full'); ov.classList.toggle('hidden'); };
    document.getElementById('menuBtn').addEventListener('click', toggle);
    ov.addEventListener('click', toggle);
</script>
@stack('scripts')
</body>
</html>
