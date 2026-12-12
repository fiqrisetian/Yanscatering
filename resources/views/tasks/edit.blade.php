@extends('layouts.admin')

@section('title', 'Edit Tugas Divisi')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Edit Tugas Divisi</h1>
            <p class="text-sm text-stone-500">Perbarui tugas, divisi penerima, atau tenggat waktu</p>
        </div>
        <a href="{{ route('tasks.show', $task) }}" class="text-sm text-stone-600 hover:text-stone-900">
            &larr; Kembali ke detail tugas
        </a>
    </div>

    <form method="POST" action="{{ route('tasks.update', $task) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="assigned_user_id" class="block text-xs font-semibold text-stone-700 mb-1">
                        Divisi Tujuan <span class="text-red-500">*</span>
                    </label>
                    <select id="assigned_user_id" name="assigned_user_id" required
                            class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                        @foreach ($divisionAccounts as $divAcc)
                            <option value="{{ $divAcc->id }}" @selected((int) old('assigned_user_id', $task->assigned_user_id) === $divAcc->id)>
                                {{ $divAcc->division_name }} — {{ $divAcc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-stone-700 mb-1">
                        Status Tugas <span class="text-red-500">*</span>
                    </label>
                    <select id="status" name="status" required
                            class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                        @foreach ($statuses as $stKey => $stLabel)
                            <option value="{{ $stKey }}" @selected(old('status', $task->status) === $stKey)>
                                {{ $stLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="order_id" class="block text-xs font-semibold text-stone-700 mb-1">
                        Kaitkan dengan Pesanan (Opsional)
                    </label>
                    <select id="order_id" name="order_id"
                            class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                        <option value="">-- Tugas Umum --</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->id }}" @selected((int) old('order_id', $task->order_id) === $order->id)>
                                {{ $order->order_number }} · {{ $order->customer->name }} ({{ $order->event_date->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="due_date" class="block text-xs font-semibold text-stone-700 mb-1">
                        Tenggat Persiapan
                    </label>
                    <input type="date" id="due_date" name="due_date" value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
            </div>

            <div>
                <label for="title" class="block text-xs font-semibold text-stone-700 mb-1">
                    Judul Tugas <span class="text-red-500">*</span>
                </label>
                <input type="text" id="title" name="title" value="{{ old('title', $task->title) }}" required
                       class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold text-stone-700 mb-1">
                    Instruksi / Detail Tugas
                </label>
                <textarea id="description" name="description" rows="3"
                          class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">{{ old('description', $task->description) }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('tasks.show', $task) }}" class="px-5 py-2.5 rounded-lg border border-stone-300 bg-white text-stone-700 text-sm font-medium hover:bg-stone-50">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold shadow-xs">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
