@extends('layouts.admin')

@section('title', $task->title)

@section('content')
@php
    $statusBadge = [
        \App\Models\DivisionTask::STATUS_NOT_STARTED => 'bg-stone-200 text-stone-700',
        \App\Models\DivisionTask::STATUS_IN_PROGRESS => 'bg-sky-100 text-sky-800',
        \App\Models\DivisionTask::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-800',
    ];
    $totalItems = $task->items->count();
    $preparedCount = $task->items->where('is_prepared', true)->count();
    $percent = $task->preparedPercentage();
@endphp

<header class="flex flex-wrap items-start justify-between gap-3 mb-6">
    <div class="space-y-1">
        <a href="{{ route('tasks.index') }}" class="text-sm font-medium text-stone-500 hover:text-stone-800">
            &larr; Semua tugas divisi
        </a>
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-800">
                Divisi: {{ $task->assignedUser?->division_name ?? $task->assignedUser?->name }}
            </span>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusBadge[$task->status] ?? 'bg-stone-200 text-stone-700' }}">
                {{ $statuses[$task->status] ?? $task->status }}
            </span>
        </div>
        <h1 class="text-2xl font-bold text-stone-900">{{ $task->title }}</h1>
        <p class="text-xs text-stone-500">
            Ditugaskan oleh {{ $task->creator?->name ?? 'Admin' }} · {{ $task->created_at->translatedFormat('d M Y H:i') }}
            @if ($task->due_date)
                · Tenggat: <span class="font-semibold text-stone-700">{{ $task->due_date->translatedFormat('d M Y') }}</span>
            @endif
        </p>
    </div>

    @if ($isAdmin)
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('tasks.edit', $task) }}" class="rounded-lg border border-stone-300 bg-white hover:bg-stone-50 px-3.5 py-2 text-sm font-semibold text-stone-700">
                Edit Tugas
            </a>
            <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Hapus tugas ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 px-3.5 py-2 text-sm font-semibold text-red-700">
                    Hapus
                </button>
            </form>
        </div>
    @endif
</header>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kolom Utama: Form Ceklis Barang & Laporan Persiapan --}}
    <div class="lg:col-span-2 space-y-6">
        @if ($task->description)
            <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs">
                <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-2">Instruksi Admin</h2>
                <p class="text-sm text-stone-800 whitespace-pre-line leading-relaxed">{{ $task->description }}</p>
            </div>
        @endif

        <form method="POST"
              action="{{ route('tasks.progress', $task) }}"
              data-offline-form="division_task_progress"
              data-task-id="{{ $task->id }}"
              data-task-title="{{ $task->title }}"
              class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-5">
            @csrf
            @method('PATCH')

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                <div>
                    <h2 class="font-bold text-stone-900">Checklist Persiapan & Laporan Divisi</h2>
                    <p class="text-xs text-stone-500 mt-0.5">
                        {{ $isAdmin
                            ? 'Pantau barang apa saja yang sudah dicentang siap oleh divisi atau bantu perbarui progres.'
                            : 'Centang barang yang sudah disiapkan, tulis catatan bila ada kekurangan, lalu simpan laporan.' }}
                    </p>
                </div>
                @if ($totalItems > 0)
                    <div class="text-right">
                        <div data-task-progress-summary class="text-sm font-bold {{ $percent === 100 ? 'text-emerald-700' : 'text-orange-700' }}">
                            {{ $preparedCount }} / {{ $totalItems }} siap ({{ $percent }}%)
                        </div>
                    </div>
                @endif
            </div>

            @if ($totalItems > 0)
                <div class="w-full h-2.5 rounded-full bg-stone-100 overflow-hidden">
                    <div data-task-progress-bar
                         class="h-full rounded-full transition-all {{ $percent === 100 ? 'bg-emerald-500' : 'bg-orange-500' }}"
                         style="width: {{ $percent }}%"></div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm border border-stone-200 rounded-lg">
                        <thead class="bg-stone-50 text-left text-xs font-semibold text-stone-500">
                            <tr>
                                <th class="p-3 border-b border-stone-200 text-center w-16">Siap</th>
                                <th class="p-3 border-b border-stone-200">Item / Persiapan</th>
                                <th class="p-3 border-b border-stone-200 w-28">Jumlah</th>
                                <th class="p-3 border-b border-stone-200">Catatan Persiapan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($task->items as $item)
                                <tr class="{{ $item->is_prepared ? 'bg-emerald-50/40' : '' }}">
                                    <td class="p-3 text-center">
                                        <input type="hidden" name="items[{{ $item->id }}][id]" value="{{ $item->id }}">
                                        <input type="hidden" name="items[{{ $item->id }}][is_prepared]" value="0">
                                        <input type="checkbox"
                                               name="items[{{ $item->id }}][is_prepared]"
                                               value="1"
                                               @checked($item->is_prepared)
                                               aria-label="Tandai {{ $item->item_name }} sudah disiapkan"
                                               class="size-5 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                    </td>
                                    <td class="p-3">
                                        <div class="font-semibold {{ $item->is_prepared ? 'text-emerald-950' : 'text-stone-900' }}">
                                            {{ $item->item_name }}
                                        </div>
                                        @if ($item->is_prepared && $item->prepared_at)
                                            <div class="text-[11px] text-emerald-700 mt-0.5">
                                                Disiapkan {{ $item->preparedByUser?->name ? 'oleh ' . $item->preparedByUser->name : '' }} · {{ $item->prepared_at->translatedFormat('d M Y H:i') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="p-3 text-xs font-medium text-stone-700">
                                        {{ $item->quantity ?: 'Secukupnya' }}
                                    </td>
                                    <td class="p-3">
                                        <input type="text"
                                               name="items[{{ $item->id }}][notes]"
                                               value="{{ old("items.{$item->id}.notes", $item->notes) }}"
                                               placeholder="Misal: sudah di mobil / kurang 2"
                                               class="w-full rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-xs text-stone-800">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="rounded-lg border border-dashed border-stone-300 p-4 text-center text-sm text-stone-500">
                    Belum ada rincian checklist item pada tugas ini.
                </p>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-stone-100">
                <div>
                    <label for="status" class="block text-xs font-semibold text-stone-700 mb-1">Status Pengerjaan</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-semibold text-stone-800">
                        @foreach ($statuses as $stKey => $stLabel)
                            <option value="{{ $stKey }}" @selected(old('status', $task->status) === $stKey)>
                                {{ $stLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="division_notes" class="block text-xs font-semibold text-stone-700 mb-1">
                        Laporan / Catatan Kesiapan Divisi untuk Admin
                    </label>
                    <textarea id="division_notes" name="division_notes" rows="2"
                              placeholder="Tulis laporan progress persiapan, barang yang sudah siap, atau kendala..."
                              class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">{{ old('division_notes', $task->division_notes) }}</textarea>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 text-sm font-semibold shadow-xs transition">
                    Simpan Laporan Persiapan
                </button>
            </div>
        </form>

        {{-- Tambah / Hapus Item Checklist (Khusus Admin) --}}
        @if ($isAdmin)
            <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
                <h3 class="font-bold text-stone-900 text-sm">Tambah Item Baru ke Checklist Tugas</h3>
                <form method="POST" action="{{ route('tasks.items.store', $task) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    @csrf
                    <div class="sm:col-span-2">
                        <input type="text" name="item_name" required placeholder="Nama barang / tugas (misal: Meja VIP)"
                               class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <input type="text" name="quantity" placeholder="Jumlah (misal: 4 unit)"
                               class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <button type="submit" class="w-full rounded-lg bg-stone-800 hover:bg-stone-900 text-white px-3 py-2 text-sm font-semibold transition">
                            + Tambah Item
                        </button>
                    </div>
                </form>

                @if ($task->items->isNotEmpty())
                    <div class="pt-2 border-t border-stone-100">
                        <div class="text-xs font-semibold text-stone-500 mb-2">Hapus item yang tidak diperlukan:</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($task->items as $item)
                                <form method="POST" action="{{ route('tasks.items.destroy', [$task, $item]) }}"
                                      onsubmit="return confirm('Hapus item {{ $item->item_name }}?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-stone-200 bg-stone-50 hover:bg-red-50 hover:border-red-200 hover:text-red-700 px-2.5 py-1 text-xs text-stone-600 transition">
                                        <span>{{ $item->item_name }}</span>
                                        <span class="font-bold">&times;</span>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Kolom Kanan: Info Divisi, Pesanan, & Riwayat Update --}}
    <div class="space-y-6">
        <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-3 text-sm">
            <h2 class="font-bold text-stone-900 border-b border-stone-100 pb-2">Divisi Bertugas</h2>
            <div>
                <div class="text-xs text-stone-400">Nama Divisi</div>
                <div class="font-bold text-stone-900">{{ $task->assignedUser?->division_name ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs text-stone-400">PIC / Akun Login</div>
                <div class="font-medium text-stone-800">{{ $task->assignedUser?->name }}</div>
                <div class="text-xs text-stone-500">{{ $task->assignedUser?->email }}</div>
            </div>
            @if ($task->updater)
                <div class="pt-2 border-t border-stone-100">
                    <div class="text-xs text-stone-400">Update Terakhir</div>
                    <div class="text-xs font-medium text-stone-700">
                        {{ $task->updater->name }} · {{ $task->updated_at->translatedFormat('d M Y H:i') }}
                    </div>
                </div>
            @endif
            @if ($task->completed_at)
                <div>
                    <div class="text-xs text-stone-400">Diselesaikan Pada</div>
                    <div class="text-xs font-semibold text-emerald-700">
                        {{ $task->completed_at->translatedFormat('d M Y H:i') }}
                    </div>
                </div>
            @endif
        </div>

        @if ($task->order)
            <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-3 text-sm">
                <h2 class="font-bold text-stone-900 border-b border-stone-100 pb-2">Detail Acara / Pesanan</h2>
                <div>
                    <div class="text-xs text-stone-400">Nomor Pesanan</div>
                    <div class="font-bold text-orange-700">{{ $task->order->order_number }}</div>
                </div>
                <div>
                    <div class="text-xs text-stone-400">Pemesan</div>
                    <div class="font-medium text-stone-900">{{ $task->order->customer->name }}</div>
                </div>
                <div>
                    <div class="text-xs text-stone-400">Tanggal Acara</div>
                    <div class="font-semibold text-stone-900">{{ $task->order->event_date->translatedFormat('l, d F Y') }}</div>
                </div>
                <div>
                    <div class="text-xs text-stone-400">Lokasi Acara</div>
                    <div class="text-stone-700">{{ $task->order->event_location }}</div>
                </div>
                @if (auth()->user()->hasAccess('orders'))
                    <div class="pt-2 border-t border-stone-100">
                        <a href="{{ route('orders.show', $task->order) }}" class="text-xs font-semibold text-orange-600 hover:underline">
                            Lihat Detail Pesanan &rarr;
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
