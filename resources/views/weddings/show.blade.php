@extends('layouts.admin')

@section('title', 'Persiapan Wedding')

@section('content')
@php
    $order = $weddingEvent->order;
    $paymentStatus = $order->payment_status;
    $executionDayName = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ][$order->event_date->dayOfWeekIso];
    $inventoryModalShouldOpen = old('groups') !== null;
    $inventoryGroupFormValues = old('groups') ?: [[
        'name' => '',
        'description' => '',
        'division_assignment_id' => '',
        'items_text' => '',
    ]];
    $inventoryPrintGroups = $weddingEvent->inventoryItems->groupBy(
        fn ($item) => ($item->division?->name ?? 'Divisi belum ditentukan').'|'.$item->section_name
    );
@endphp

<style>
    .inventory-screen-control {
        display: flex;
    }

    .inventory-print-state,
    .inventory-print-value {
        display: none;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        body * {
            visibility: hidden !important;
        }

        #inventory-print,
        #inventory-print * {
            visibility: visible !important;
        }

        #inventory-print {
            position: absolute;
            top: 0;
            left: 0;
            display: block !important;
            width: 100%;
            color: #111;
            font-family: Arial, sans-serif;
            font-size: 10pt;
        }

        .inventory-screen-control,
        .inventory-edit-control,
        .inventory-save-controls {
            display: none !important;
        }

        .inventory-print-state {
            display: inline-flex !important;
        }

        .inventory-print-value {
            display: inline !important;
        }

        #inventory-print table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto;
        }

        #inventory-print th,
        #inventory-print td {
            border: 1px solid #222;
            padding: 4px 5px;
            text-align: left;
            vertical-align: middle;
        }

        #inventory-print th {
            background: #e5e7eb !important;
            print-color-adjust: exact;
        }

        #inventory-print tr {
            page-break-inside: avoid;
        }

        .inventory-print-box {
            display: inline-flex;
            width: 13px;
            height: 13px;
            align-items: center;
            justify-content: center;
            border: 1px solid #222;
            font-size: 10pt;
            line-height: 1;
        }
    }
</style>

<div class="space-y-6">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('weddings.index') }}" class="text-sm font-medium text-stone-500 hover:text-stone-800">&larr; Semua wedding</a>
            <h1 class="mt-2 text-2xl font-bold text-stone-900">{{ $weddingEvent->bride_name }} &amp; {{ $weddingEvent->groom_name }}</h1>
            <p class="mt-1 text-sm text-stone-500">Order {{ $order->order_number }} · {{ $order->event_date->format('d M Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('orders.show', $order) }}" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50">
                Detail order &amp; pembayaran
            </a>
            <a href="{{ route('orders.edit', $order) }}" class="rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-700">
                Ubah detail order
            </a>
        </div>
    </header>

    <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <article class="rounded-xl border border-stone-200 bg-white p-5 shadow-xs lg:col-span-2">
            <h2 class="font-bold text-stone-900">Informasi acara</h2>
            <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Tanggal acara</dt>
                    <dd class="mt-1 text-sm text-stone-900">{{ $order->event_date->format('d M Y') }}@if ($order->event_end_date) - {{ $order->event_end_date->format('d M Y') }}@endif</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Waktu / rundown</dt>
                    <dd class="mt-1 text-sm text-stone-900">{{ $order->event_schedule ?: 'Belum diisi' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Lokasi</dt>
                    <dd class="mt-1 text-sm text-stone-900">{{ $order->event_location }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Perkiraan tamu</dt>
                    <dd class="mt-1 text-sm text-stone-900">{{ $order->participant_count ? number_format($order->participant_count).' orang' : 'Belum diisi' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Pemesan</dt>
                    <dd class="mt-1 text-sm text-stone-900">{{ $order->customer->name }} · {{ $order->customer->phone ?: 'Tanpa nomor telepon' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total order</dt>
                    <dd class="mt-1 text-sm font-semibold text-stone-900">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                </div>
            </dl>
            @if ($order->notes)
                <div class="mt-4 rounded-lg bg-stone-50 p-3">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500">Catatan order</h3>
                    <p class="mt-1 whitespace-pre-line text-sm text-stone-700">{{ $order->notes }}</p>
                </div>
            @endif
        </article>

        <article class="rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
            <h2 class="font-bold text-stone-900">Pasangan &amp; pembayaran</h2>
            <form method="POST" action="{{ route('weddings.update', $weddingEvent) }}" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Mempelai wanita</label>
                    <input type="text" name="bride_name" value="{{ $weddingEvent->bride_name }}" maxlength="100" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Mempelai pria</label>
                    <input type="text" name="groom_name" value="{{ $weddingEvent->groom_name }}" maxlength="100" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Persiapan loading</label>
                    <input type="text" name="loading_schedule" value="{{ $weddingEvent->loading_schedule }}" maxlength="100" placeholder="Contoh: Jumat siang - sore" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50">Simpan info acara</button>
            </form>
            <div class="mt-4 border-t border-stone-100 pt-4 text-sm">
                <p class="text-stone-500">Status pembayaran</p>
                <p class="mt-1 font-semibold text-stone-900">{{ $paymentStatus }} · Rp {{ number_format($order->paid_amount, 0, ',', '.') }} terbayar</p>
            </div>
        </article>
    </section>

    <section id="wedding-divisions" class="rounded-xl border border-stone-200 bg-white shadow-xs">
        <div class="border-b border-stone-200 px-5 py-4">
            <h2 class="font-bold text-stone-900">Leader dan divisi</h2>
            <p class="mt-1 text-sm text-stone-500">Catat PIC, nomor yang bisa dihubungi, dan tanggung jawab setiap divisi acara.</p>
        </div>
        <div class="p-5">
            <form method="POST" action="{{ route('weddings.divisions.store', $weddingEvent) }}" class="grid grid-cols-1 gap-3 rounded-lg bg-stone-50 p-4 md:grid-cols-2 xl:grid-cols-6">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Akun login divisi (opsional)</label>
                    <select name="user_id"
                            onchange="const opt = this.options[this.selectedIndex]; if (opt && opt.value) { const form = this.closest('form'); const nameInput = form.querySelector('[name=name]'); const leaderInput = form.querySelector('[name=leader_name]'); if (!nameInput.value) nameInput.value = opt.dataset.division || ''; if (!leaderInput.value) leaderInput.value = opt.dataset.leader || ''; }"
                            class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                        <option value="">Tidak dihubungkan</option>
                        @foreach ($divisionAccounts as $account)
                            <option value="{{ $account->id }}" data-division="{{ $account->division_name }}" data-leader="{{ $account->name }}">
                                {{ $account->division_name }} — {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Nama divisi</label>
                    <input type="text" name="name" maxlength="100" placeholder="Contoh: Peralatan" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Nama leader</label>
                    <input type="text" name="leader_name" maxlength="100" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Nomor telepon</label>
                    <input type="text" name="leader_phone" maxlength="30" placeholder="Opsional" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Tanggung jawab</label>
                    <textarea name="responsibilities" rows="2" maxlength="2000" placeholder="Contoh: koordinasi peralatan" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-700">Tambah leader</button>
                </div>
            </form>

            @if ($weddingEvent->divisions->isEmpty())
                <p class="mt-4 rounded-lg border border-dashed border-stone-300 p-5 text-center text-sm text-stone-500">Belum ada leader divisi. Tambahkan PIC agar koordinasi acara lebih jelas.</p>
            @else
                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @foreach ($weddingEvent->divisions as $division)
                        <article class="rounded-lg border border-stone-200 p-4">
                            <form method="POST" action="{{ route('weddings.divisions.update', [$weddingEvent, $division]) }}" class="space-y-3">
                                @csrf
                                @method('PUT')
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-semibold text-stone-600">Akun login divisi (otomatis terima tugas &amp; barang)</label>
                                        <select name="user_id" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                            <option value="">Tidak dihubungkan</option>
                                            @foreach ($divisionAccounts as $account)
                                                <option value="{{ $account->id }}" @selected($division->user_id === $account->id)>
                                                    {{ $account->division_name }} — {{ $account->name }} ({{ $account->email }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-stone-600">Nama divisi</label>
                                        <input type="text" name="name" value="{{ $division->name }}" maxlength="100" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-stone-600">Nama leader</label>
                                        <input type="text" name="leader_name" value="{{ $division->leader_name }}" maxlength="100" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-stone-600">Nomor telepon</label>
                                        <input type="text" name="leader_phone" value="{{ $division->leader_phone }}" maxlength="30" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-stone-600">Tanggung jawab</label>
                                        <textarea name="responsibilities" rows="2" maxlength="2000" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">{{ $division->responsibilities }}</textarea>
                                    </div>
                                </div>
                                <div class="flex flex-wrap justify-between gap-2">
                                    <button type="submit" class="rounded-lg border border-stone-300 px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">Simpan perubahan</button>
                            </form>
                                    <form method="POST" action="{{ route('weddings.divisions.destroy', [$weddingEvent, $division]) }}" onsubmit="return confirm('Hapus leader divisi ini? Tugas terkait akan menjadi tanpa divisi.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                                    </form>
                                </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="rounded-xl border border-stone-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-200 px-5 py-4">
            <div>
                <h2 class="font-bold text-stone-900">Checklist persiapan</h2>
                <p class="mt-1 text-sm text-stone-500">Admin dapat membagikan tugas ke PIC divisi, lalu tandai selesai dari checklist setiap persiapan.</p>
            </div>
            <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ $weddingEvent->tasks->where('status', '!=', \App\Models\WeddingTask::STATUS_COMPLETED)->count() }} belum selesai</span>
        </div>
        <div class="p-5">
            <form method="POST" action="{{ route('weddings.tasks.store', $weddingEvent) }}" class="grid grid-cols-1 gap-3 rounded-lg bg-stone-50 p-4 md:grid-cols-2 xl:grid-cols-5">
                @csrf
                <div class="xl:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Persiapan</label>
                    <input type="text" name="title" maxlength="255" required placeholder="Contoh: Konfirmasi jumlah tamu" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">PIC divisi</label>
                    <select name="division_assignment_id" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                        <option value="">Belum ditentukan</option>
                        @foreach ($weddingEvent->divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }} — {{ $division->leader_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Tenggat</label>
                    <input type="date" name="due_date" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="flex items-end">
                    <input type="hidden" name="status" value="{{ \App\Models\WeddingTask::STATUS_NOT_STARTED }}">
                    <button type="submit" class="w-full rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-700">Tambah persiapan</button>
                </div>
                <div class="md:col-span-2 xl:col-span-5">
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Catatan</label>
                    <textarea name="notes" rows="2" maxlength="2000" placeholder="Catatan tambahan, kebutuhan, atau detail koordinasi" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm"></textarea>
                </div>
            </form>

            @if ($weddingEvent->tasks->isEmpty())
                <p class="mt-4 rounded-lg border border-dashed border-stone-300 p-5 text-center text-sm text-stone-500">Belum ada persiapan untuk acara ini.</p>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($weddingEvent->tasks as $task)
                        <article class="rounded-lg border border-stone-200 p-4">
                            <form method="POST" action="{{ route('weddings.tasks.checklist', [$weddingEvent, $task]) }}" class="mb-3 flex items-center justify-between gap-3">
                                @csrf
                                @method('PATCH')
                                <label class="flex items-center gap-2 text-sm font-semibold text-stone-700">
                                    <input type="hidden" name="is_completed" value="0">
                                    <input type="checkbox" name="is_completed" value="1" @checked($task->status === \App\Models\WeddingTask::STATUS_COMPLETED) onchange="this.form.submit()" class="size-4 rounded border-stone-300 text-orange-600 focus:ring-orange-500" aria-label="Tandai persiapan selesai: {{ $task->title }}">
                                    <span>{{ $task->status === \App\Models\WeddingTask::STATUS_COMPLETED ? 'Persiapan selesai' : 'Tandai persiapan selesai' }}</span>
                                </label>
                                <span class="text-xs text-stone-500">{{ $task->division?->name ?? 'Belum ada divisi' }}</span>
                            </form>
                            <form method="POST" action="{{ route('weddings.tasks.update', [$weddingEvent, $task]) }}" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                                @csrf
                                @method('PUT')
                                <div class="xl:col-span-2">
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Persiapan</label>
                                    <input type="text" name="title" value="{{ $task->title }}" maxlength="255" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">PIC divisi</label>
                                    <select name="division_assignment_id" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                        <option value="">Belum ditentukan</option>
                                        @foreach ($weddingEvent->divisions as $division)
                                            <option value="{{ $division->id }}" @selected($task->division_assignment_id === $division->id)>{{ $division->name }} — {{ $division->leader_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Tenggat</label>
                                    <input type="date" name="due_date" value="{{ $task->due_date?->format('Y-m-d') }}" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Status</label>
                                    <select name="status" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                        @foreach ($taskStatuses as $statusValue => $statusLabel)
                                            <option value="{{ $statusValue }}" @selected($task->status === $statusValue)>{{ $statusLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-2 xl:col-span-4">
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Catatan</label>
                                    <textarea name="notes" rows="2" maxlength="2000" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">{{ $task->notes }}</textarea>
                                </div>
                                <div class="flex items-end gap-2">
                                    <button type="submit" class="rounded-lg border border-stone-300 px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">Simpan</button>
                            </form>
                                    <form method="POST" action="{{ route('weddings.tasks.destroy', [$weddingEvent, $task]) }}" onsubmit="return confirm('Hapus persiapan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                                    </form>
                                </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="rounded-xl border border-stone-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-200 px-5 py-4">
            <div>
                <h2 class="font-bold text-stone-900">Barang dibawa &amp; pemeriksaan kembali</h2>
                <p class="mt-1 text-sm text-stone-500">Tambahkan daftar barang per kelompok, lalu ceklis barang yang dibawa dan periksa saat closing.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">{{ $weddingEvent->inventoryItems->where('is_brought', true)->count() }} sudah dibawa</span>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ $weddingEvent->inventoryItems->where('return_status', 'belum_diperiksa')->count() }} belum diperiksa</span>
                @if ($weddingEvent->divisions->isNotEmpty())
                    <button type="button" id="openInventoryModal" class="rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-700">+ Tambah Kelompok Barang</button>
                @else
                    <a href="#wedding-divisions" class="rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-700">Tambah divisi dulu</a>
                @endif
                <button type="button" onclick="window.print()" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50">Cetak Checklist</button>
            </div>
        </div>
        <div class="p-5">
            @if ($weddingEvent->divisions->isEmpty())
                <p class="rounded-lg border border-dashed border-stone-300 p-5 text-center text-sm text-stone-500">
                    Belum ada divisi untuk menerima checklist barang. Tambahkan PIC seperti Dapur atau Service pada bagian
                    <a href="#wedding-divisions" class="font-semibold text-orange-700 underline">Leader dan divisi</a> terlebih dahulu.
                </p>
            @endif

            @if ($weddingEvent->inventoryItems->isEmpty())
                <p class="mt-4 rounded-lg border border-dashed border-stone-300 p-5 text-center text-sm text-stone-500">Belum ada barang dalam checklist acara ini.</p>
            @endif
        </div>
    </section>

    @if ($weddingEvent->divisions->isNotEmpty())
        <div id="inventoryModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 {{ $inventoryModalShouldOpen ? '' : 'hidden' }}">
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-stone-900">Tambah Kelompok Barang</h2>
                        <p class="mt-1 text-sm text-stone-500">Tempel daftar perlengkapan berdasarkan kelompok, seperti daftar menu paket.</p>
                    </div>
                    <button type="button" data-close-inventory-modal class="text-xl text-stone-400 hover:text-stone-700" aria-label="Tutup">&times;</button>
                </div>

                <form method="POST" action="{{ route('weddings.inventory-items.store', $weddingEvent) }}" class="space-y-4">
                    @csrf
                    <div id="inventoryGroups" class="space-y-3">
                        @foreach ($inventoryGroupFormValues as $groupIndex => $group)
                            <div class="rounded-lg border border-stone-200 p-4" data-inventory-group data-group-index="{{ $groupIndex }}">
                                <div class="mb-3 flex items-center justify-between gap-3">
                                    <h3 class="text-sm font-bold text-stone-800">Kelompok <span data-group-number>{{ $loop->iteration }}</span></h3>
                                    <button type="button" data-remove-inventory-group class="text-xs font-semibold text-red-600 hover:text-red-700">Hapus kelompok</button>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Nama kelompok</label>
                                    <input type="text" name="groups[{{ $groupIndex }}][name]" value="{{ $group['name'] ?? '' }}" maxlength="100" required placeholder="Contoh: A. Kebutuhan Plastik & Consumable" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                    @if ($errors->has("groups.$groupIndex.name"))
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $errors->first("groups.$groupIndex.name") }}</p>
                                    @endif
                                </div>
                                <div class="mt-3">
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Keterangan kelompok (opsional)</label>
                                    <input type="text" name="groups[{{ $groupIndex }}][description]" value="{{ $group['description'] ?? '' }}" maxlength="1000" placeholder="Contoh: Bahan habis pakai untuk operasional wedding" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                </div>
                                <div class="mt-3">
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Divisi penanggung jawab</label>
                                    <select name="groups[{{ $groupIndex }}][division_assignment_id]" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                        <option value="">Pilih divisi</option>
                                        @foreach ($weddingEvent->divisions as $division)
                                            <option value="{{ $division->id }}" @selected((string) ($group['division_assignment_id'] ?? '') === (string) $division->id)>{{ $division->name }} — {{ $division->leader_name }}</option>
                                        @endforeach
                                    </select>
                                    @if ($errors->has("groups.$groupIndex.division_assignment_id"))
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $errors->first("groups.$groupIndex.division_assignment_id") }}</p>
                                    @endif
                                </div>
                                <div class="mt-3">
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Daftar barang</label>
                                    <textarea name="groups[{{ $groupIndex }}][items_text]" rows="5" maxlength="20000" required placeholder="Tisu Joli, 8&#10;Trash bag sampah, 1 pax&#10;Plastik bening besar, 10 lembar, Cadangan antisipasi hujan" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">{{ $group['items_text'] ?? '' }}</textarea>
                                    <p class="mt-1 text-xs text-stone-500">Satu barang per baris: Nama, Kebutuhan, Keterangan. Pemisah /, koma, |, atau tab juga didukung. Tanpa kebutuhan, otomatis “Secukupnya”.</p>
                                    @if ($errors->has("groups.$groupIndex.items_text"))
                                        @foreach ($errors->get("groups.$groupIndex.items_text") as $error)
                                            <p class="mt-1 text-xs font-medium text-red-600">{{ $error }}</p>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($errors->has('groups'))
                        <p class="text-xs font-medium text-red-600">{{ $errors->first('groups') }}</p>
                    @endif

                    <div class="flex flex-wrap justify-between gap-3 border-t border-stone-100 pt-4">
                        <button type="button" id="addInventoryGroup" class="rounded-lg border border-orange-300 px-3 py-2 text-sm font-semibold text-orange-700 hover:bg-orange-50">+ Tambah Kelompok Barang</button>
                        <div class="flex gap-2">
                            <button type="button" data-close-inventory-modal class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50">Batal</button>
                            <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Checklist</button>
                        </div>
                    </div>
                    <p class="text-xs text-stone-500">Maksimal 10 kelompok dan 100 barang dalam satu kali simpan.</p>
                </form>

                <template id="inventoryGroupTemplate">
                    <div class="rounded-lg border border-stone-200 p-4" data-inventory-group data-group-index="__INDEX__">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-stone-800">Kelompok <span data-group-number></span></h3>
                            <button type="button" data-remove-inventory-group class="text-xs font-semibold text-red-600 hover:text-red-700">Hapus kelompok</button>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-stone-600">Nama kelompok</label>
                            <input type="text" name="groups[__INDEX__][name]" maxlength="100" required placeholder="Contoh: B. Peralatan Dapur" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div class="mt-3">
                            <label class="mb-1 block text-xs font-semibold text-stone-600">Keterangan kelompok (opsional)</label>
                            <input type="text" name="groups[__INDEX__][description]" maxlength="1000" placeholder="Contoh: Peralatan pendukung acara" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div class="mt-3">
                            <label class="mb-1 block text-xs font-semibold text-stone-600">Divisi penanggung jawab</label>
                            <select name="groups[__INDEX__][division_assignment_id]" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                <option value="">Pilih divisi</option>
                                @foreach ($weddingEvent->divisions as $division)
                                    <option value="{{ $division->id }}">{{ $division->name }} — {{ $division->leader_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mt-3">
                            <label class="mb-1 block text-xs font-semibold text-stone-600">Daftar barang</label>
                            <textarea name="groups[__INDEX__][items_text]" rows="5" maxlength="20000" required placeholder="Nama barang, kebutuhan, keterangan" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm"></textarea>
                            <p class="mt-1 text-xs text-stone-500">Satu barang per baris; kolom bisa dipisah dengan koma, /, |, atau tab.</p>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    @endif

    <div id="inventory-print" class="space-y-4 rounded-xl border border-stone-200 bg-white p-5 shadow-xs">
        <header class="border-b border-stone-200 pb-4">
            <h1 class="text-xl font-bold text-stone-900">Checklist Persiapan Wedding</h1>
            <p class="mt-1 text-sm text-stone-700"><strong>Mempelai:</strong> {{ $weddingEvent->bride_name }} &amp; {{ $weddingEvent->groom_name }}</p>
            <p class="mt-1 text-sm text-stone-700"><strong>Hari/Tanggal:</strong> {{ $executionDayName }}, {{ $order->event_date->format('d M Y') }}@if ($order->event_end_date) - {{ $order->event_end_date->format('d M Y') }}@endif</p>
            <p class="mt-1 text-sm text-stone-700"><strong>Venue:</strong> {{ $order->event_location }}</p>
            <p class="mt-1 text-sm text-stone-700"><strong>Rundown / Waktu:</strong> {{ $order->event_schedule ?: '-' }}</p>
            <p class="mt-1 text-sm text-stone-700"><strong>Persiapan loading:</strong> {{ $weddingEvent->loading_schedule ?: '-' }}</p>
            <p class="mt-1 text-sm text-stone-700"><strong>Tim:</strong> {{ $weddingEvent->divisions->map(fn ($division) => $division->name)->implode(', ') ?: '-' }}</p>
            <div class="mt-3 rounded-lg bg-stone-50 p-3 text-sm text-stone-700">
                <strong>Petunjuk:</strong> Pilih checklist yang diperlukan, isi nama, kebutuhan, dan catatan. Klik “Simpan Semua Perubahan” di bagian bawah untuk menyimpan sekaligus.
            </div>
        </header>

        <form method="POST" action="{{ route('weddings.inventory-items.checklist.batch', $weddingEvent) }}" class="space-y-4">
            @csrf
            @method('PATCH')
            @if ($errors->has('items'))
                <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first('items') }}</p>
            @endif

        @php
            $printItemNumber = 0;
        @endphp
        @forelse ($inventoryPrintGroups as $groupItems)
            @php
                $firstItem = $groupItems->first();
            @endphp
            <section>
                <h2 class="mb-1 text-base font-bold text-stone-900">{{ $firstItem->division?->name ?? 'Divisi belum ditentukan' }} — {{ $firstItem->section_name }}</h2>
                @if ($firstItem->section_description)
                    <p class="mb-2 text-sm text-stone-600">{{ $firstItem->section_description }}</p>
                @endif
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] border-collapse text-sm">
                        <thead class="bg-stone-100 text-stone-800">
                            <tr>
                                <th class="w-[5%] border border-stone-300 px-2 py-2 text-left">No.</th>
                                <th class="w-[27%] border border-stone-300 px-2 py-2 text-left">Nama Barang</th>
                                <th class="w-[17%] border border-stone-300 px-2 py-2 text-left">Kebutuhan</th>
                                <th class="w-[31%] border border-stone-300 px-2 py-2 text-left">Keterangan</th>
                                <th class="w-[10%] border border-stone-300 px-2 py-2 text-center">Dibawa</th>
                                <th class="w-[10%] border border-stone-300 px-2 py-2 text-center">Closing</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($groupItems as $inventoryItem)
                                @php
                                    $printItemNumber++;
                                    $inventoryItemId = $inventoryItem->id;
                                    $itemName = old("items.$inventoryItemId.item_name", $inventoryItem->item_name);
                                    $itemQuantity = old("items.$inventoryItemId.required_quantity", $inventoryItem->required_quantity ?: $inventoryItem->quantity);
                                    $itemNotes = old("items.$inventoryItemId.notes", $inventoryItem->notes);
                                    $itemBrought = (bool) old("items.$inventoryItemId.is_brought", $inventoryItem->is_brought);
                                    $itemReturnStatus = old("items.$inventoryItemId.return_status", $inventoryItem->return_status);
                                @endphp
                                <tr class="even:bg-stone-50">
                                    <td class="border border-stone-300 px-2 py-2">{{ $printItemNumber }}</td>
                                    <td class="border border-stone-300 px-2 py-2">
                                        <input type="hidden" name="items[{{ $inventoryItemId }}][id]" value="{{ $inventoryItemId }}">
                                        <input type="text" name="items[{{ $inventoryItemId }}][item_name]" value="{{ $itemName }}" maxlength="150" required aria-label="Nama barang" class="inventory-edit-control w-full min-w-32 rounded border border-stone-300 bg-white px-2 py-1">
                                        <span class="inventory-print-value">{{ $itemName }}</span>
                                        @if ($errors->has("items.$inventoryItemId.item_name"))
                                            <span class="mt-1 block text-xs text-red-700 print:hidden">{{ $errors->first("items.$inventoryItemId.item_name") }}</span>
                                        @endif
                                    </td>
                                    <td class="border border-stone-300 px-2 py-2">
                                        <input type="text" name="items[{{ $inventoryItemId }}][required_quantity]" value="{{ $itemQuantity }}" maxlength="100" required aria-label="Kebutuhan barang" class="inventory-edit-control w-full min-w-24 rounded border border-stone-300 bg-white px-2 py-1">
                                        <span class="inventory-print-value">{{ $itemQuantity }}</span>
                                        @if ($errors->has("items.$inventoryItemId.required_quantity"))
                                            <span class="mt-1 block text-xs text-red-700 print:hidden">{{ $errors->first("items.$inventoryItemId.required_quantity") }}</span>
                                        @endif
                                    </td>
                                    <td class="border border-stone-300 px-2 py-2">
                                        <textarea name="items[{{ $inventoryItemId }}][notes]" rows="2" maxlength="2000" aria-label="Catatan barang" class="inventory-edit-control w-full min-w-40 rounded border border-stone-300 bg-white px-2 py-1">{{ $itemNotes }}</textarea>
                                        <span class="inventory-print-value whitespace-pre-line">{{ $itemNotes }}</span>
                                        @if ($errors->has("items.$inventoryItemId.notes"))
                                            <span class="mt-1 block text-xs text-red-700 print:hidden">{{ $errors->first("items.$inventoryItemId.notes") }}</span>
                                        @endif
                                    </td>
                                    <td class="border border-stone-300 px-2 py-2 text-center">
                                        <input type="hidden" name="items[{{ $inventoryItemId }}][is_brought]" value="0">
                                        <input type="checkbox" name="items[{{ $inventoryItemId }}][is_brought]" value="1" @checked($itemBrought) aria-label="Barang {{ $itemName }} sudah dibawa" class="inventory-edit-control mx-auto size-5 rounded border-stone-400 text-orange-600 focus:ring-orange-500"
                                            onchange="this.closest('td').querySelector('[data-brought-label]').textContent = this.checked ? 'Sudah' : 'Belum';">
                                        <span class="inventory-screen-control justify-center text-xs text-stone-600" data-brought-label>{{ $itemBrought ? 'Sudah' : 'Belum' }}</span>
                                        <span class="inventory-print-state inventory-print-box">{{ $itemBrought ? '✓' : '' }}</span>
                                    </td>
                                    <td class="border border-stone-300 px-2 py-2 text-center">
                                        <input type="hidden" name="items[{{ $inventoryItemId }}][return_status]" value="{{ $itemReturnStatus }}" data-return-status>
                                        <input type="checkbox" @checked($itemReturnStatus === 'lengkap') aria-label="Barang {{ $itemName }} kembali lengkap" data-closing-checkbox class="inventory-edit-control mx-auto size-5 rounded border-stone-400 text-orange-600 focus:ring-orange-500"
                                            onchange="const cell = this.closest('td'); const status = this.checked ? 'lengkap' : 'tidak_lengkap'; cell.querySelector('[data-return-status]').value = status; cell.querySelector('[data-closing-label]').textContent = this.checked ? 'Lengkap' : 'Tidak lengkap';">
                                        <span class="inventory-screen-control justify-center text-xs text-stone-600" data-closing-label>
                                            {{ $itemReturnStatus === 'lengkap' ? 'Lengkap' : ($itemReturnStatus === 'tidak_lengkap' ? 'Tidak lengkap' : 'Belum diperiksa') }}
                                        </span>
                                        @if ($itemReturnStatus === 'belum_diperiksa')
                                            <button type="button" class="inventory-screen-control mx-auto text-xs font-medium text-red-700 underline"
                                                onclick="const cell = this.closest('td'); cell.querySelector('[data-return-status]').value = 'tidak_lengkap'; cell.querySelector('[data-closing-checkbox]').checked = false; cell.querySelector('[data-closing-label]').textContent = 'Tidak lengkap';">Tandai tidak lengkap</button>
                                        @else
                                            <button type="button" class="inventory-screen-control mx-auto text-xs font-medium text-stone-600 underline"
                                                onclick="const cell = this.closest('td'); cell.querySelector('[data-return-status]').value = 'belum_diperiksa'; cell.querySelector('[data-closing-checkbox]').checked = false; cell.querySelector('[data-closing-label]').textContent = 'Belum diperiksa';">Reset pemeriksaan</button>
                                        @endif
                                        <span class="inventory-print-state items-center gap-1">
                                            <span class="inventory-print-box">{{ $itemReturnStatus === 'lengkap' ? '✓' : '' }}</span>
                                            <small>{{ $itemReturnStatus === 'tidak_lengkap' ? 'Tidak lengkap' : ($itemReturnStatus === 'belum_diperiksa' ? 'Belum diperiksa' : '') }}</small>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <p class="rounded-lg border border-dashed border-stone-300 p-5 text-center text-sm text-stone-500">Belum ada barang dalam checklist acara ini. Gunakan “Tambah Kelompok Barang” untuk mulai membuat checklist.</p>
        @endforelse
            @if ($weddingEvent->inventoryItems->isNotEmpty())
                <div class="inventory-save-controls flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-4 print:hidden">
                    <p class="text-sm text-stone-500">Semua perubahan akan disimpan sekaligus.</p>
                    <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">Simpan Semua Perubahan</button>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection

@if ($weddingEvent->divisions->isNotEmpty())
    @push('scripts')
        <script>
            const inventoryModal = document.getElementById('inventoryModal');
            const inventoryGroups = document.getElementById('inventoryGroups');
            const inventoryGroupTemplate = document.getElementById('inventoryGroupTemplate');
            const existingInventoryGroupIndexes = Array.from(inventoryGroups.querySelectorAll('[data-group-index]'))
                .map((group) => Number(group.dataset.groupIndex));
            let nextInventoryGroupIndex = existingInventoryGroupIndexes.length > 0
                ? Math.max(...existingInventoryGroupIndexes) + 1
                : 0;

            document.getElementById('openInventoryModal').addEventListener('click', () => {
                inventoryModal.classList.remove('hidden');
            });

            inventoryModal.querySelectorAll('[data-close-inventory-modal]').forEach((button) => {
                button.addEventListener('click', () => inventoryModal.classList.add('hidden'));
            });

            inventoryModal.addEventListener('click', (event) => {
                if (event.target === inventoryModal) {
                    inventoryModal.classList.add('hidden');
                }
            });

            document.getElementById('addInventoryGroup').addEventListener('click', () => {
                const html = inventoryGroupTemplate.innerHTML.replace(/__INDEX__/g, String(nextInventoryGroupIndex++));
                inventoryGroups.insertAdjacentHTML('beforeend', html);
                updateInventoryGroupNumbers();
            });

            inventoryGroups.addEventListener('click', (event) => {
                const removeButton = event.target.closest('[data-remove-inventory-group]');

                if (!removeButton) {
                    return;
                }

                const group = removeButton.closest('[data-inventory-group]');
                const currentGroups = inventoryGroups.querySelectorAll('[data-inventory-group]');

                if (currentGroups.length === 1) {
                    group.querySelectorAll('input, textarea').forEach((field) => {
                        field.value = '';
                    });
                } else {
                    group.remove();
                    updateInventoryGroupNumbers();
                }
            });

            function updateInventoryGroupNumbers() {
                inventoryGroups.querySelectorAll('[data-group-number]').forEach((number, index) => {
                    number.textContent = String(index + 1);
                });
            }

            @if ($inventoryModalShouldOpen)
                inventoryModal.classList.remove('hidden');
            @endif
        </script>
    @endpush
@endif
