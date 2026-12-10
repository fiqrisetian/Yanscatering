@extends('layouts.admin')

@section('title', 'Persiapan Wedding')

@section('content')
@php
    $order = $weddingEvent->order;
    $paymentStatus = $order->payment_status;
@endphp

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
                <button type="submit" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50">Simpan nama pasangan</button>
            </form>
            <div class="mt-4 border-t border-stone-100 pt-4 text-sm">
                <p class="text-stone-500">Status pembayaran</p>
                <p class="mt-1 font-semibold text-stone-900">{{ $paymentStatus }} · Rp {{ number_format($order->paid_amount, 0, ',', '.') }} terbayar</p>
            </div>
        </article>
    </section>

    <section class="rounded-xl border border-stone-200 bg-white shadow-xs">
        <div class="border-b border-stone-200 px-5 py-4">
            <h2 class="font-bold text-stone-900">Leader dan divisi</h2>
            <p class="mt-1 text-sm text-stone-500">Catat PIC, nomor yang bisa dihubungi, dan tanggung jawab setiap divisi acara.</p>
        </div>
        <div class="p-5">
            <form method="POST" action="{{ route('weddings.divisions.store', $weddingEvent) }}" class="grid grid-cols-1 gap-3 rounded-lg bg-stone-50 p-4 md:grid-cols-2 xl:grid-cols-5">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Nama divisi</label>
                    <input type="text" name="name" maxlength="100" placeholder="Contoh: Catering" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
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
                    <textarea name="responsibilities" rows="2" maxlength="2000" placeholder="Contoh: koordinasi hidangan" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm"></textarea>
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
                <p class="mt-1 text-sm text-stone-500">Daftar awal bisa diubah sesuai kebutuhan acara. Hubungkan tugas dengan divisi agar PIC jelas.</p>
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
</div>
@endsection
