@extends('layouts.admin')

@section('title', $isAdmin ? 'Monitoring Tugas Divisi' : 'Tugas Divisi')

@section('content')
@php
    $statusBadge = [
        \App\Models\DivisionTask::STATUS_NOT_STARTED => 'bg-stone-200 text-stone-700',
        \App\Models\DivisionTask::STATUS_IN_PROGRESS => 'bg-sky-100 text-sky-800',
        \App\Models\DivisionTask::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-800',
    ];
@endphp

<header class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">
            {{ $isAdmin ? 'Tugas & Monitoring Persiapan Divisi' : 'Tugas Divisi: ' . (auth()->user()->division_name ?: auth()->user()->name) }}
        </h1>
        <p class="text-sm text-stone-500">
            {{ $isAdmin
                ? 'Berikan tugas ke divisi tertentu dan pantau item apa saja yang sudah disiapkan'
                : 'Daftar tugas dan barang persiapan yang ditugaskan oleh Admin kepada divisi Anda' }}
        </p>
    </div>

    @if ($isAdmin)
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('divisions.index') }}"
               class="rounded-lg border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 px-3.5 py-2 text-sm font-semibold shadow-xs transition">
                Kelola Akun Divisi
            </a>
            <a href="{{ route('tasks.create') }}"
               class="rounded-lg bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 text-sm font-semibold shadow-xs flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Beri Tugas ke Divisi
            </a>
        </div>
    @endif
</header>

{{-- Ringkasan Status Tugas --}}
<section class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="rounded-xl bg-white border border-stone-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Total Tugas</div>
        <div class="text-2xl font-bold text-stone-900 mt-1">{{ $stats['total'] }}</div>
    </div>
    <div class="rounded-xl bg-stone-50 border border-stone-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-stone-600 uppercase tracking-wide">Belum Dimulai</div>
        <div class="text-2xl font-bold text-stone-800 mt-1">{{ $stats['belum_mulai'] }}</div>
    </div>
    <div class="rounded-xl bg-sky-50 border border-sky-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-sky-800 uppercase tracking-wide">Sedang Dikerjakan</div>
        <div class="text-2xl font-bold text-sky-950 mt-1">{{ $stats['berjalan'] }}</div>
    </div>
    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 shadow-xs">
        <div class="text-xs font-semibold text-emerald-800 uppercase tracking-wide">Selesai</div>
        <div class="text-2xl font-bold text-emerald-950 mt-1">{{ $stats['selesai'] }}</div>
    </div>
</section>

{{-- Panel Cepat Monitoring Per Divisi (Khusus Admin) --}}
@if ($isAdmin && $divisionAccounts->isNotEmpty())
    <section class="mb-6">
        <div class="flex items-center justify-between mb-2.5">
            <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">Pantau Berdasarkan Divisi</h2>
            @if ($selectedDivisionId)
                <a href="{{ route('tasks.index') }}" class="text-xs font-semibold text-orange-700 hover:underline">Tampilkan semua divisi</a>
            @endif
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ($divisionAccounts as $divAcc)
                <a href="{{ route('tasks.index', ['division_id' => $divAcc->id]) }}"
                   class="rounded-xl border p-3.5 transition shadow-xs {{ $selectedDivisionId === $divAcc->id ? 'bg-orange-50 border-orange-400' : 'bg-white border-stone-200 hover:border-orange-300' }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm text-stone-900 truncate">{{ $divAcc->division_name }}</span>
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $divAcc->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600' }}">
                            {{ $divAcc->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="text-xs text-stone-500 mt-0.5 truncate">PIC: {{ $divAcc->name }}</div>
                    <div class="mt-2.5 flex items-center justify-between text-xs">
                        <span class="text-stone-600 font-medium">{{ $divAcc->assigned_tasks_count }} tugas</span>
                        <span class="font-semibold text-emerald-700">{{ $divAcc->completed_tasks_count }} selesai</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif

{{-- Filter & Pencarian --}}
<div class="rounded-xl bg-white border border-stone-200 p-4 shadow-xs mb-6">
    <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="flex-1 min-w-[220px]">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari judul tugas, instruksi, no pesanan, atau nama pelanggan..."
                   class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 placeholder-stone-400 focus:ring-2 focus:ring-orange-500">
        </div>

        @if ($isAdmin)
            <select name="division_id" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-700">
                <option value="">Semua Divisi</option>
                @foreach ($divisionAccounts as $divAcc)
                    <option value="{{ $divAcc->id }}" @selected($selectedDivisionId === $divAcc->id)>
                        {{ $divAcc->division_name }} ({{ $divAcc->name }})
                    </option>
                @endforeach
            </select>
        @endif

        <select name="status" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-700">
            <option value="">Semua Status</option>
            @foreach ($statuses as $stKey => $stLabel)
                <option value="{{ $stKey }}" @selected($selectedStatus === $stKey)>{{ $stLabel }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-lg bg-stone-800 hover:bg-stone-900 text-white px-4 py-2 text-sm font-medium transition">
            Terapkan
        </button>

        @if (request()->hasAny(['q', 'status', 'division_id']))
            <a href="{{ route('tasks.index') }}" class="text-xs text-red-600 hover:underline self-center">Reset</a>
        @endif
    </form>
</div>

{{-- Daftar Tugas Divisi --}}
<section class="space-y-4">
    @forelse ($tasks as $task)
        @php
            $percent = $task->preparedPercentage();
            $totalItems = $task->items_count;
            $preparedItems = $task->prepared_items_count;
        @endphp
        <article data-task-card-id="{{ $task->id }}" class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs hover:border-stone-300 transition">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1.5 min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-800">
                            Divisi: {{ $task->assignedUser?->division_name ?? $task->assignedUser?->name }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusBadge[$task->status] ?? 'bg-stone-200 text-stone-700' }}">
                            {{ $statuses[$task->status] ?? $task->status }}
                        </span>
                        <span data-task-pending-badge class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                            Perubahan Offline · Menunggu Sinkron
                        </span>
                        @if ($task->due_date)
                            <span class="text-xs font-medium {{ $task->status !== \App\Models\DivisionTask::STATUS_COMPLETED && $task->due_date->isPast() ? 'text-red-600 font-semibold' : 'text-stone-500' }}">
                                Tenggat: {{ $task->due_date->translatedFormat('d M Y') }}
                            </span>
                        @endif
                    </div>

                    <h3 class="text-lg font-bold text-stone-900">
                        <a href="{{ route('tasks.show', $task) }}" class="hover:text-orange-700 transition">
                            {{ $task->title }}
                        </a>
                    </h3>

                    @if ($task->order)
                        <div class="text-xs text-stone-600">
                            Pesanan: <span class="font-semibold text-stone-800">{{ $task->order->order_number }}</span>
                            · {{ $task->order->customer->name }}
                            · Acara {{ $task->order->event_date->translatedFormat('d M Y') }}
                            ({{ $task->order->event_location }})
                        </div>
                    @endif

                    @if ($task->description)
                        <p class="text-sm text-stone-600 leading-relaxed">{{ $task->description }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('tasks.show', $task) }}"
                       class="rounded-lg bg-orange-600 hover:bg-orange-700 text-white px-3.5 py-2 text-xs font-semibold shadow-xs transition">
                        {{ $isAdmin ? 'Pantau Kesiapan' : 'Kerjakan & Ceklis' }} &rarr;
                    </a>
                    @if ($isAdmin)
                        <a href="{{ route('tasks.edit', $task) }}"
                           class="rounded-lg border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 px-3 py-2 text-xs font-semibold transition">
                            Edit
                        </a>
                        <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Hapus tugas ini?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 px-3 py-2 text-xs font-semibold transition">
                                Hapus
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Progress Kesiapan & Preview Apa Saja yang Sudah Disiapkan --}}
            @if ($totalItems > 0 || $task->division_notes)
                <div class="mt-4 pt-4 border-t border-stone-100 space-y-3">
                    @if ($totalItems > 0)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-stone-700">
                                    Kesiapan Barang / Persiapan: {{ $preparedItems }} dari {{ $totalItems }} item sudah disiapkan
                                </span>
                                <span class="font-bold {{ $percent === 100 ? 'text-emerald-700' : 'text-orange-700' }}">
                                    {{ $percent }}%
                                </span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-stone-100 overflow-hidden">
                                <div class="h-full rounded-full transition-all {{ $percent === 100 ? 'bg-emerald-500' : 'bg-orange-500' }}"
                                     style="width: {{ $percent }}%"></div>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @foreach ($task->items->take(8) as $item)
                                <span class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs {{ $item->is_prepared ? 'bg-emerald-50 border-emerald-200 text-emerald-900 font-medium' : 'bg-stone-50 border-stone-200 text-stone-600' }}">
                                    <span>{{ $item->is_prepared ? '✓' : '○' }}</span>
                                    <span>{{ $item->item_name }}</span>
                                    @if ($item->quantity)
                                        <span class="text-[11px] opacity-75">({{ $item->quantity }})</span>
                                    @endif
                                </span>
                            @endforeach
                            @if ($task->items->count() > 8)
                                <a href="{{ route('tasks.show', $task) }}" class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-orange-700 hover:underline">
                                    +{{ $task->items->count() - 8 }} item lainnya
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($task->division_notes)
                        <div class="rounded-lg bg-sky-50/70 border border-sky-200 px-3.5 py-2.5 text-xs text-sky-950">
                            <span class="font-bold">Laporan Divisi:</span> {{ $task->division_notes }}
                            @if ($task->updater)
                                <span class="text-sky-700 ml-1">({{ $task->updater->name }} · {{ $task->updated_at->diffForHumans() }})</span>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </article>
    @empty
        <div class="rounded-xl bg-white border border-dashed border-stone-300 p-10 text-center">
            <div class="font-semibold text-stone-700">
                {{ $isAdmin ? 'Belum ada tugas divisi yang dibuat.' : 'Belum ada tugas khusus yang diberikan Admin untuk divisi Anda.' }}
            </div>
            @if ($isAdmin)
                <p class="text-xs text-stone-500 mt-1 mb-4">Klik tombol di bawah untuk menugaskan divisi (misal Divisi Peralatan) dan memantau kesiapannya.</p>
                <a href="{{ route('tasks.create') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 text-xs font-semibold transition">
                    + Beri Tugas Pertama ke Divisi
                </a>
            @endif
        </div>
    @endforelse

    @if ($tasks->hasPages())
        <div class="pt-2">
            {{ $tasks->links() }}
        </div>
    @endif
</section>

{{-- Bagian Otomatis dari Event Wedding untuk Login Divisi --}}
@if (! $isAdmin && ($weddingTasks->isNotEmpty() || $weddingInventoryGroups->isNotEmpty()))
    <section class="mt-8 space-y-6">
        @if ($weddingTasks->isNotEmpty())
            <div class="rounded-xl bg-white border border-stone-200 shadow-xs overflow-hidden">
                <div class="border-b border-stone-200 px-5 py-4 bg-stone-50">
                    <h2 class="font-bold text-stone-900">Tugas Event Wedding untuk Divisi Anda</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Otomatis muncul dari pembagian tugas Event Wedding yang ditugaskan ke divisi Anda.</p>
                </div>
                <div class="divide-y divide-stone-100">
                    @foreach ($weddingTasks as $wTask)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-0.5">
                                <div class="font-bold text-sm text-stone-900">{{ $wTask->title }}</div>
                                <div class="text-xs text-stone-500">
                                    Wedding: <span class="font-semibold text-stone-700">{{ $wTask->weddingEvent->bride_name }} &amp; {{ $wTask->weddingEvent->groom_name }}</span>
                                    · Acara {{ $wTask->weddingEvent->order->event_date->translatedFormat('d M Y') }}
                                    @if ($wTask->due_date)
                                        · Tenggat {{ $wTask->due_date->translatedFormat('d M Y') }}
                                    @endif
                                </div>
                                @if ($wTask->notes)
                                    <div class="text-xs text-stone-600">{{ $wTask->notes }}</div>
                                @endif
                            </div>

                            <form method="POST"
                                  action="{{ route('tasks.wedding-task.toggle', $wTask) }}"
                                  data-offline-form="wedding_task_status"
                                  data-wedding-task-id="{{ $wTask->id }}"
                                  data-task-title="{{ $wTask->title }}"
                                  class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="status" onchange="this.form.requestSubmit()" class="rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-stone-800">
                                    @foreach (\App\Models\WeddingTask::STATUSES as $wKey => $wLabel)
                                        <option value="{{ $wKey }}" @selected($wTask->status === $wKey)>{{ $wLabel }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($weddingInventoryGroups->isNotEmpty())
            <div class="rounded-xl bg-white border border-stone-200 shadow-xs overflow-hidden">
                <div class="border-b border-stone-200 px-5 py-4 bg-stone-50">
                    <h2 class="font-bold text-stone-900">Checklist Barang Event Wedding untuk Divisi Anda</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Centang barang yang sudah disiapkan/dibawa oleh divisi Anda agar Admin bisa langsung memantaunya.</p>
                </div>

                <form method="POST"
                      action="{{ route('tasks.wedding-inventory.batch') }}"
                      data-offline-form="wedding_inventory_batch"
                      class="p-5 space-y-6">
                    @csrf
                    @method('PATCH')

                    @foreach ($weddingInventoryGroups as $groupItems)
                        @php
                            $first = $groupItems->first();
                            $event = $first->weddingEvent;
                        @endphp
                        <div>
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-bold text-sm text-stone-900">
                                    {{ $event->bride_name }} &amp; {{ $event->groom_name }} ({{ $event->order->event_date->translatedFormat('d M Y') }}) — {{ $first->section_name }}
                                </h3>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm border border-stone-200 rounded-lg">
                                    <thead class="bg-stone-50 text-left text-xs font-semibold text-stone-500">
                                        <tr>
                                            <th class="p-2.5 border-b border-stone-200">Barang</th>
                                            <th class="p-2.5 border-b border-stone-200">Kebutuhan</th>
                                            <th class="p-2.5 border-b border-stone-200">Catatan Divisi</th>
                                            <th class="p-2.5 border-b border-stone-200 text-center">Sudah Disiapkan / Dibawa</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-stone-100">
                                        @foreach ($groupItems as $invItem)
                                            <tr>
                                                <td class="p-2.5 font-medium text-stone-900">
                                                    <input type="hidden" name="items[{{ $invItem->id }}][id]" value="{{ $invItem->id }}">
                                                    {{ $invItem->item_name }}
                                                </td>
                                                <td class="p-2.5 text-xs text-stone-600">{{ $invItem->required_quantity ?: $invItem->quantity }}</td>
                                                <td class="p-2.5">
                                                    <input type="text" name="items[{{ $invItem->id }}][notes]" value="{{ $invItem->notes }}"
                                                           placeholder="Catatan kesiapan..."
                                                           class="w-full rounded border border-stone-300 px-2 py-1 text-xs">
                                                </td>
                                                <td class="p-2.5 text-center">
                                                    <input type="hidden" name="items[{{ $invItem->id }}][is_brought]" value="0">
                                                    <input type="checkbox" name="items[{{ $invItem->id }}][is_brought]" value="1"
                                                           @checked($invItem->is_brought)
                                                           class="size-4 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach

                    <div class="flex justify-end border-t border-stone-100 pt-4">
                        <button type="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 text-sm font-semibold transition">
                            Simpan Kesiapan Barang Wedding
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </section>
@endif
@endsection
