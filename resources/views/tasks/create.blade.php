@extends('layouts.admin')

@section('title', 'Beri Tugas ke Divisi')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Beri Tugas Baru ke Divisi</h1>
            <p class="text-sm text-stone-500">Tugas yang dibuat akan langsung muncul pada akun login divisi yang dipilih</p>
        </div>
        <a href="{{ route('tasks.index') }}" class="text-sm text-stone-600 hover:text-stone-900">
            &larr; Kembali ke daftar tugas
        </a>
    </div>

    @if ($divisionAccounts->isEmpty())
        <div class="rounded-xl bg-amber-50 border border-amber-200 p-6 text-center space-y-3">
            <div class="font-bold text-amber-900">Belum Ada Akun Login Divisi</div>
            <p class="text-sm text-amber-800">Buat akun divisi terlebih dahulu (misalnya Divisi Peralatan atau Dapur) agar Anda bisa menugaskan pekerjaan kepada mereka.</p>
            <a href="{{ route('divisions.create') }}" class="inline-flex rounded-lg bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 text-sm font-semibold">
                + Buat Akun Login Divisi
            </a>
        </div>
    @else
        <form method="POST" action="{{ route('tasks.store') }}" class="space-y-6">
            @csrf

            <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
                <div>
                    <label for="assigned_user_id" class="block text-xs font-semibold text-stone-700 mb-1">
                        Pilih Divisi Tujuan <span class="text-red-500">*</span>
                    </label>
                    <select id="assigned_user_id" name="assigned_user_id" required
                            class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 font-medium focus:ring-2 focus:ring-orange-500">
                        <option value="">-- Pilih Divisi yang Ditugaskan --</option>
                        @foreach ($divisionAccounts as $divAcc)
                            <option value="{{ $divAcc->id }}"
                                    data-has-tasks="{{ $divAcc->hasAccess('tasks') ? '1' : '0' }}"
                                    @selected((int) old('assigned_user_id', $selectedDivisionId) === $divAcc->id)>
                                {{ $divAcc->division_name }} — {{ $divAcc->name }} ({{ $divAcc->email }})
                                {{ $divAcc->is_active ? '' : ' [Nonaktif]' }}
                            </option>
                        @endforeach
                    </select>
                    <p id="tasksAccessWarning" class="hidden mt-1.5 text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                        Catatan: Akun divisi ini belum diberi izin menu "Tugas Divisi". Aktifkan izin "Tugas Divisi" di menu Akun &amp; Akses Divisi agar mereka bisa melihat tugas ini.
                    </p>
                    @error('assigned_user_id')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="order_id" class="block text-xs font-semibold text-stone-700 mb-1">
                            Kaitkan dengan Pesanan / Acara (Opsional)
                        </label>
                        <select id="order_id" name="order_id"
                                class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                            <option value="">-- Tugas Umum / Tidak Terikat Pesanan --</option>
                            @foreach ($orders as $order)
                                <option value="{{ $order->id }}" @selected((int) old('order_id', $selectedOrderId) === $order->id)>
                                    {{ $order->order_number }} · {{ $order->customer->name }} ({{ $order->event_date->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="due_date" class="block text-xs font-semibold text-stone-700 mb-1">
                            Tenggat Persiapan (Opsional)
                        </label>
                        <input type="date" id="due_date" name="due_date" value="{{ old('due_date') }}"
                               class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-xs font-semibold text-stone-700 mb-1">
                        Judul Tugas <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" required
                           placeholder="Contoh: Siapkan Peralatan Prasmanan & Meja Buffet Acara Gedung"
                           class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-stone-700 mb-1">
                        Instruksi / Detail Tugas untuk Divisi
                    </label>
                    <textarea id="description" name="description" rows="3"
                              placeholder="Jelaskan arahan khusus, jam muat barang, atau hal yang perlu diperhatikan..."
                              class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="items_text" class="block text-xs font-semibold text-stone-700 mb-1">
                        Daftar Barang / Poin yang Harus Disiapkan (Checklist)
                    </label>
                    <textarea id="items_text" name="items_text" rows="6"
                              placeholder="Chafing dish besar, 8 unit&#10;Piring makan keramik, 300 pcs&#10;Sendok &amp; garpu, 300 pasang&#10;Taplak meja buffet putih, 6 lembar, Pastikan sudah disetrika"
                              class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 font-mono">{{ old('items_text') }}</textarea>
                    <p class="text-xs text-stone-500 mt-1">
                        Tulis 1 item per baris dengan format: <span class="font-semibold">Nama Item, Jumlah, Catatan</span> (jumlah dan catatan opsional). Pemisah <span class="font-semibold">/</span>, koma, atau tab juga didukung.
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('tasks.index') }}" class="px-5 py-2.5 rounded-lg border border-stone-300 bg-white text-stone-700 text-sm font-medium hover:bg-stone-50">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold shadow-xs">
                    Kirim Tugas ke Divisi
                </button>
            </div>
        </form>
    @endif
</div>

@push('scripts')
<script>
    const divSelect = document.getElementById('assigned_user_id');
    const warning = document.getElementById('tasksAccessWarning');
    if (divSelect && warning) {
        const updateWarning = () => {
            const opt = divSelect.options[divSelect.selectedIndex];
            if (opt && opt.value && opt.dataset.hasTasks === '0') {
                warning.classList.remove('hidden');
            } else {
                warning.classList.add('hidden');
            }
        };
        divSelect.addEventListener('change', updateWarning);
        updateWarning();
    }
</script>
@endpush
@endsection
