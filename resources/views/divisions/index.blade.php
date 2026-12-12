@extends('layouts.admin')

@section('title', 'Akun & Akses Divisi')

@section('content')
<header class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Akun & Akses Divisi</h1>
        <p class="text-sm text-stone-500">Buat akun login untuk setiap divisi dan tentukan menu mana saja yang boleh diakses</p>
    </div>
    <a href="{{ route('divisions.create') }}" class="rounded-lg bg-orange-600 hover:bg-orange-700 transition text-white px-4 py-2 text-sm font-semibold shadow-xs flex items-center gap-1.5">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Tambah Login Divisi
    </a>
</header>

{{-- Ringkasan Akun --}}
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div class="rounded-xl bg-white border border-stone-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Total Akun Divisi</div>
        <div class="text-2xl font-bold text-stone-900 mt-1">{{ $stats['total'] }}</div>
        <div class="text-xs text-stone-400 mt-0.5">Login khusus per divisi kerja</div>
    </div>
    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-emerald-800 uppercase tracking-wide">Akun Aktif</div>
        <div class="text-2xl font-bold text-emerald-950 mt-1">{{ $stats['active'] }}</div>
        <div class="text-xs text-emerald-700 mt-0.5">Dapat masuk ke sistem</div>
    </div>
    <div class="rounded-xl bg-stone-50 border border-stone-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Akun Nonaktif</div>
        <div class="text-2xl font-bold text-stone-700 mt-1">{{ $stats['inactive'] }}</div>
        <div class="text-xs text-stone-400 mt-0.5">Akses login dibekukan</div>
    </div>
    <div class="rounded-xl bg-orange-50 border border-orange-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-orange-800 uppercase tracking-wide">Administrator Utama</div>
        <div class="text-2xl font-bold text-orange-950 mt-1">{{ $adminCount }}</div>
        <div class="text-xs text-orange-700 mt-0.5">Akses penuh semua menu & divisi</div>
    </div>
    <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-amber-800 uppercase tracking-wide">Menunggu Persetujuan</div>
        <div class="text-2xl font-bold text-amber-950 mt-1">{{ $stats['pending'] }}</div>
        <div class="text-xs text-amber-700 mt-0.5">Permohonan registrasi divisi</div>
    </div>
</section>

{{-- Filter & Pencarian --}}
<div class="rounded-xl bg-white border border-stone-200 p-4 shadow-xs mb-6">
    <form method="GET" action="{{ route('divisions.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="flex-1 min-w-[240px]">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari nama petugas, nama divisi, atau email/ID login..."
                   class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 placeholder-stone-400 focus:ring-2 focus:ring-orange-500">
        </div>

        <select name="module" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-700">
            <option value="">Semua Hak Akses Menu</option>
            @foreach ($modules as $key => $module)
                <option value="{{ $key }}" @selected($selectedModule === $key)>Akses: {{ $module['label'] }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-700">
            <option value="">Semua Status</option>
            <option value="active" @selected($selectedStatus === 'active')>Aktif</option>
            <option value="inactive" @selected($selectedStatus === 'inactive')>Nonaktif</option>
            <option value="pending" @selected($selectedStatus === 'pending')>Menunggu Persetujuan</option>
            <option value="rejected" @selected($selectedStatus === 'rejected')>Ditolak</option>
        </select>

        <button type="submit" class="rounded-lg bg-stone-800 hover:bg-stone-900 text-white px-4 py-2 text-sm font-medium transition">
            Terapkan
        </button>

        @if (request()->hasAny(['q', 'status', 'module']))
            <a href="{{ route('divisions.index') }}" class="text-xs text-red-600 hover:underline self-center">Reset Filter</a>
        @endif
    </form>
</div>

{{-- Tabel Akun Divisi --}}
<div class="rounded-xl bg-white border border-stone-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[820px]">
            <thead class="text-left text-xs font-semibold text-stone-500 bg-stone-50 border-b border-stone-200">
                <tr>
                    <th class="py-3 px-4">Divisi & Petugas</th>
                    <th class="py-3 px-3">Email / ID Login</th>
                    <th class="py-3 px-3">Menu yang Diizinkan</th>
                    <th class="py-3 px-3 text-center">Status</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($divisions as $division)
                    @php
                        $granted = $division->permissions ?? [];
                    @endphp
                    <tr class="hover:bg-stone-50/70 transition-colors">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-stone-900">{{ $division->division_name }}</div>
                            <div class="text-xs text-stone-500 mt-0.5">PIC: {{ $division->name }}</div>
                        </td>
                        <td class="py-3.5 px-3">
                            <span class="font-mono text-xs bg-stone-100 text-stone-800 px-2.5 py-1 rounded-md border border-stone-200">
                                {{ $division->email }}
                            </span>
                        </td>
                        <td class="py-3.5 px-3">
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($granted as $permKey)
                                    @if (isset($modules[$permKey]))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-orange-50 text-orange-800 border border-orange-200">
                                            {{ $modules[$permKey]['label'] }}
                                        </span>
                                    @endif
                                @empty
                                    <span class="text-xs text-stone-400 italic">Belum ada akses</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="py-3.5 px-3 text-center">
                            @if ($division->registration_status === \App\Models\User::REGISTRATION_PENDING)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                    Menunggu
                                </span>
                            @elseif ($division->registration_status === \App\Models\User::REGISTRATION_REJECTED)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                    Ditolak
                                </span>
                            @elseif ($division->is_active)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    Aktif
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-stone-200 text-stone-600">
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-2">
                                @if ($division->registration_status === \App\Models\User::REGISTRATION_PENDING)
                                    <form method="POST" action="{{ route('divisions.approve', $division) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 px-2.5 py-1 text-xs font-semibold transition">
                                            Setujui
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('divisions.reject', $division) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 px-2.5 py-1 text-xs font-semibold transition">
                                            Tolak
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('divisions.edit', $division) }}"
                                   class="inline-flex items-center gap-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1 text-xs font-semibold transition">
                                    Atur Akses & Edit
                                </a>

                                <form method="POST" action="{{ route('divisions.toggle-status', $division) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="rounded-lg px-2.5 py-1 text-xs font-semibold border transition {{ $division->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200' }}">
                                        {{ $division->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('divisions.destroy', $division) }}"
                                      onsubmit="return confirm('Hapus akun login divisi {{ $division->division_name }} ({{ $division->email }})?')"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 px-2.5 py-1 text-xs font-semibold transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center">
                            <div class="text-stone-500 font-medium">Belum ada akun login divisi yang dibuat.</div>
                            <p class="text-xs text-stone-400 mt-1 mb-4">Buat akun divisi agar setiap bagian tim bisa login hanya ke menu yang Anda izinkan.</p>
                            <a href="{{ route('divisions.create') }}"
                               class="inline-flex items-center gap-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 text-xs font-semibold transition">
                                + Tambah Login Divisi Pertama
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($divisions->hasPages())
        <div class="px-4 py-3 border-t border-stone-200">
            {{ $divisions->links() }}
        </div>
    @endif
</div>
@endsection
