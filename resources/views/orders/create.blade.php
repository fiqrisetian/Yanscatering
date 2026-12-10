@extends('layouts.admin')

@section('title', $isWedding ? 'Order Wedding Baru' : 'Input Pesanan Baru')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">{{ $isWedding ? 'Order Wedding Baru' : 'Input Pesanan Baru' }}</h1>
            <p class="text-sm text-stone-500">{{ $isWedding ? 'Buat pesanan catering wedding, lalu atur leader divisi dan persiapannya.' : 'Formulir pemesanan catering cepat (diutamakan pesanan offline / datang langsung)' }}</p>
        </div>
        <a href="{{ route($isWedding ? 'weddings.index' : 'orders.index') }}" class="text-sm text-stone-600 hover:text-stone-900 flex items-center gap-1">
            &larr; Kembali ke daftar
        </a>
    </div>

    <form method="POST" action="{{ route('orders.store') }}" id="orderForm" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if ($isWedding)
            <input type="hidden" name="is_wedding" value="1">

            <div class="rounded-xl border border-orange-200 bg-orange-50 p-5 shadow-xs">
                <h2 class="mb-3 font-bold text-stone-900">Data pasangan</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-stone-700">Nama mempelai wanita <span class="text-red-500">*</span></label>
                        <input type="text" name="bride_name" value="{{ old('bride_name') }}" maxlength="100" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-stone-700">Nama mempelai pria <span class="text-red-500">*</span></label>
                        <input type="text" name="groom_name" value="{{ old('groom_name') }}" maxlength="100" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                    </div>
                </div>
            </div>
        @endif

        {{-- 1. Data Pelanggan --}}
        <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h2 class="font-bold text-stone-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-700 text-xs font-bold grid place-items-center">1</span>
                    Data Pelanggan
                </h2>
                <div class="flex items-center gap-4 text-sm">
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="customer_mode" value="existing" id="modeExisting" checked class="text-orange-600 focus:ring-orange-500">
                        <span>Pilih Pelanggan Terdaftar</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="radio" name="customer_mode" value="new" id="modeNew" class="text-orange-600 focus:ring-orange-500">
                        <span class="font-medium text-orange-700">+ Pelanggan Baru / Walk-In</span>
                    </label>
                </div>
            </div>

            {{-- Mode: Pelanggan Lama --}}
            <div id="existingCustomerSection">
                <label class="block text-xs font-semibold text-stone-600 mb-1">Pilih Pelanggan <span class="text-red-500">*</span></label>
                <select name="customer_id" id="customerId" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    <option value="">-- Pilih Pelanggan --</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>
                            {{ $c->name }} ({{ ucfirst($c->type) }}) - {{ $c->phone ?? 'Tanpa HP' }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Mode: Pelanggan Baru --}}
            <div id="newCustomerSection" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4 bg-orange-50/50 p-4 rounded-lg border border-orange-100">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Lengkap / Instansi <span class="text-red-500">*</span></label>
                    <input type="text" name="new_customer_name" value="{{ old('new_customer_name') }}" placeholder="Contoh: Ibu Rina / PT Citra Mandiri" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Nomor WhatsApp / HP</label>
                    <input type="text" name="new_customer_phone" value="{{ old('new_customer_phone') }}" placeholder="08123456789" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Tipe Pelanggan</label>
                    <select name="new_customer_type" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                        <option value="perorangan">Perorangan</option>
                        <option value="instansi">Instansi / Kantor / Perusahaan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Alamat Pelanggan</label>
                    <input type="text" name="new_customer_address" value="{{ old('new_customer_address') }}" placeholder="Alamat tinggal / kantor" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
            </div>
        </div>

        {{-- 2. Detail Pesanan & Acara --}}
        <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
            <h2 class="font-bold text-stone-900 border-b border-stone-100 pb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-700 text-xs font-bold grid place-items-center">2</span>
                Informasi Acara & Sumber Pesanan
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Sumber Pesanan <span class="text-red-500">*</span></label>
                    <select name="source" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 font-medium">
                        @foreach ($sources as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('source', 'datang_langsung') === $k)>
                                {{ $lbl }}
                            </option>
                        @endforeach
                    </select>
                    <span class="text-[11px] text-stone-400 mt-1 block">Default: Datang Langsung (Offline)</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Tanggal Pesan <span class="text-red-500">*</span></label>
                    <input type="date" name="order_date" value="{{ old('order_date', date('Y-m-d')) }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Tanggal Acara / Pengiriman <span class="text-red-500">*</span></label>
                    <input type="date" name="event_date" value="{{ old('event_date', date('Y-m-d', strtotime($isWedding ? '+30 days' : '+3 days'))) }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Tanggal Selesai Acara</label>
                    <input type="date" name="event_end_date" value="{{ old('event_end_date') }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600 mb-1">Lokasi Acara / Pengantaran <span class="text-red-500">*</span></label>
                <input type="text" name="event_location" id="eventLocation" value="{{ old('event_location') }}" placeholder="Contoh: Gedung Balai Sartika / Rumah Jl. Buah Batu No. 12" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                <div class="flex items-center gap-2 mt-2">
                    <span class="text-xs text-stone-400">Pilihan cepat:</span>
                    <button type="button" onclick="document.getElementById('eventLocation').value='Ambil Sendiri di Outlet Yans Catering'" class="text-xs bg-stone-100 hover:bg-stone-200 text-stone-700 px-2 py-0.5 rounded">
                        Ambil di Outlet (Offline)
                    </button>
                    <button type="button" onclick="document.getElementById('eventLocation').value='Diantar ke Alamat Pemesan'" class="text-xs bg-stone-100 hover:bg-stone-200 text-stone-700 px-2 py-0.5 rounded">
                        Antar ke Alamat Pemesan
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Jumlah Peserta</label>
                    <input type="number" name="participant_count" value="{{ old('participant_count') }}" min="1" placeholder="Contoh: 400" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Waktu dan Acara</label>
                    <input type="text" name="event_schedule" value="{{ old('event_schedule') }}" placeholder="Contoh: Sabtu siang - Minggu pagi" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600 mb-1">Catatan Khusus Pesanan</label>
                <textarea name="notes" rows="2" placeholder="Contoh: Request pedas sedang, include sendok & tisu, antar jam 10 pagi..." class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">{{ old('notes') }}</textarea>
            </div>
        </div>

        {{-- 3. Pilih Menu & Paket Catering --}}
        <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
            <div class="flex flex-col gap-3 border-b border-stone-100 pb-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="font-bold text-stone-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-700 text-xs font-bold grid place-items-center">3</span>
                    Rincian Item Menu / Paket Catering
                </h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="addItemBtn" class="text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200 px-3 py-1.5 rounded-lg hover:bg-orange-100 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Tambah Item Menu / Paket
                    </button>
                </div>
            </div>
            <div class="rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-xs leading-relaxed text-sky-900">
                <p class="font-semibold">Satu item untuk satu menu/paket, tanggal, dan jam sajian.</p>
                <p class="mt-1">Contoh: tanggal yang sama pukul 07.00 dan 15.00 dibuat sebagai dua item dengan tanggal sama dan jam berbeda. Jumlah dan harga setiap item dihitung sendiri.</p>
            </div>

            <div id="itemsBody" class="space-y-4">
                <article class="item-row rounded-xl border border-stone-200 bg-stone-50/60 p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3 border-b border-stone-200 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="item-number rounded-full bg-orange-100 px-2.5 py-1 text-xs font-bold text-orange-800">Item 1</span>
                            <span class="text-xs text-stone-500">Menu dan jadwal sajian</span>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-stone-600">Jenis item</label>
                            <select class="item-type-select w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                                <option value="menu">Menu satuan</option>
                                <option value="package">Paket catering</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-stone-600">Pilih menu / paket</label>
                            <div class="flex gap-2">
                                <select class="item-id-select min-w-0 flex-1 rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                                    <option value="">-- Pilih menu --</option>
                                    @foreach ($menus as $m)
                                        <option value="{{ $m->id }}" data-price="{{ $m->price }}" data-type="menu">
                                            {{ $m->name }} (Rp {{ number_format($m->price, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                                <button type="button" class="edit-menu-btn hidden shrink-0 rounded-lg border border-stone-300 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">
                                    Edit Menu
                                </button>
                                <button type="button" class="edit-package-btn hidden shrink-0 rounded-lg border border-stone-300 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">
                                    Edit Paket
                                </button>
                            </div>
                            <input type="hidden" name="items[0][type]" value="menu" class="hidden-item-type">
                            <input type="hidden" name="items[0][id]" value="" class="hidden-item-id">
                        </div>
                        <div class="package-menu-options hidden grid grid-cols-1 gap-2 rounded-lg border border-orange-200 bg-orange-50/60 p-3 sm:grid-cols-2 md:col-span-2"></div>
                    </div>

                    <div class="mt-5 border-t border-stone-200 pt-4">
                        <h3 class="text-xs font-bold uppercase tracking-wide text-stone-600">Jadwal sajian</h3>
                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Tanggal</label>
                                <input type="date" name="items[0][service_date]" value="{{ old('items.0.service_date', old('event_date', date('Y-m-d', strtotime('+3 days')))) }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Jam sajian</label>
                                <input type="time" name="items[0][service_time]" value="" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Nama sesi (opsional)</label>
                                <input type="text" name="items[0][service_label]" value="" placeholder="Contoh: Sarapan / makan siang" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Jumlah porsi</label>
                                <input type="number" name="items[0][qty]" value="1" min="1" class="item-qty w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 border-t border-stone-200 pt-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-stone-600">Harga satuan</label>
                            <input type="number" name="items[0][price]" value="0" class="item-price w-full rounded-lg border border-stone-200 bg-stone-100 px-3 py-2 text-sm font-semibold text-stone-700" readonly>
                            <p class="mt-1 text-[11px] text-stone-400">Harga diambil otomatis dari menu atau paket.</p>
                        </div>
                        <div class="flex items-center justify-between rounded-lg border border-orange-100 bg-orange-50 px-4 py-3">
                            <span class="text-xs font-semibold text-stone-600">Subtotal item</span>
                            <span class="item-subtotal text-base font-bold text-orange-800">Rp 0</span>
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end">
                        <button type="button" class="remove-item-btn inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 hover:text-red-700" aria-label="Hapus item">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 7h12m-10 0V5h8v2m-9 0 1 13h8l1-13M10 11v5m4-5v5"/></svg>
                            Hapus
                        </button>
                    </div>
                </article>
            </div>

            <div class="flex justify-start border-t border-stone-100 pt-4">
                <button type="button" id="addAnotherItemBtn" class="text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200 px-3 py-1.5 rounded-lg hover:bg-orange-100">
                    + Tambah Item Menu / Paket
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 border-t border-stone-100 pt-4 sm:grid-cols-2">
                <div>
                    <label for="feeAmount" class="mb-1 block text-xs font-semibold text-stone-600">Potongan Fee (Rp)</label>
                    <input type="number" name="fee_amount" id="feeAmount" value="{{ old('fee_amount', 0) }}" min="0" step="1" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    <p class="mt-1 text-[11px] text-stone-400">Nominal ini mengurangi tagihan. Isi 0 jika tidak ada potongan.</p>
                </div>
                <div>
                    <label for="ongkirAmount" class="mb-1 block text-xs font-semibold text-stone-600">Tambahan Ongkir (Rp)</label>
                    <input type="number" name="ongkir_amount" id="ongkirAmount" value="{{ old('ongkir_amount', 0) }}" min="0" step="1" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    <p class="mt-1 text-[11px] text-stone-400">Nominal ini menambah tagihan. Isi 0 jika tidak ada ongkir.</p>
                </div>
            </div>

            <div class="flex justify-end border-t border-stone-100 pt-4">
                <div class="w-full space-y-1 rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 sm:w-96">
                    <div class="flex items-center justify-between gap-4 text-xs text-stone-600">
                        <span>Subtotal item</span>
                        <span id="itemsSubtotalDisplay">Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 text-xs text-stone-600">
                        <span>Potongan fee</span>
                        <span id="feeDeductionDisplay">- Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 text-xs text-stone-600">
                        <span>Ongkir</span>
                        <span id="ongkirAdditionDisplay">+ Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-stone-200 pt-2">
                        <span class="text-sm font-semibold text-stone-600">Total tagihan</span>
                        <span class="text-xl font-bold text-stone-900" id="grandTotalDisplay">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Pembayaran Langsung (DP / Uang Muka di Tempat) --}}
        <div class="rounded-xl bg-emerald-50/60 border border-emerald-200 p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-emerald-100 pb-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="record_payment" id="recordPayment" value="1" @checked(old('record_payment', true)) class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                    <span class="font-bold text-stone-900 text-sm">Catat Pembayaran Langsung / DP di Tempat (Kasir / Outlet)</span>
                </label>
            </div>

            <div id="paymentFields" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Nominal Pembayaran (Rp)</label>
                    <input type="number" name="payment_amount" id="paymentAmount" value="{{ old('payment_amount') }}" min="1" placeholder="0" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-semibold text-stone-900">
                    <div class="flex gap-1.5 mt-1.5">
                        <button type="button" id="btnDp30" class="text-[11px] bg-white border border-stone-300 hover:bg-stone-50 px-2 py-0.5 rounded text-stone-700">DP 30%</button>
                        <button type="button" id="btnDp50" class="text-[11px] bg-white border border-stone-300 hover:bg-stone-50 px-2 py-0.5 rounded text-stone-700">DP 50%</button>
                        <button type="button" id="btnLunas" class="text-[11px] bg-emerald-100 text-emerald-800 font-semibold px-2 py-0.5 rounded">Lunas (100%)</button>
                    </div>
                    <span class="text-[11px] text-stone-400 mt-1 block">Kosongkan jika pembayaran belum diterima.</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Metode Pembayaran</label>
                    <select name="payment_method" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                        @foreach ($paymentMethods as $pm => $pmlabel)
                            <option value="{{ $pm }}" @selected(old('payment_method', 'tunai') === $pm)>{{ $pmlabel }}</option>
                        @endforeach
                    </select>
                    <span class="text-[11px] text-stone-400 mt-1 block">Tunai untuk pembayaran di tempat / outlet.</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Catatan Pembayaran</label>
                    <input type="text" name="payment_notes" value="{{ old('payment_notes') }}" maxlength="255" placeholder="Contoh: dibayar tunai di outlet" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Upload Bukti Pembayaran</label>
                    <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    <span class="text-[11px] text-stone-400 mt-1 block">Opsional: PDF, JPG, atau PNG (maks. 5 MB)</span>
                </div>
            </div>
        </div>

        {{-- Submit Buttons --}}
        <div class="flex items-center justify-end gap-3 pt-3">
            <a href="{{ route('orders.index') }}" class="px-5 py-2.5 rounded-lg border border-stone-300 bg-white text-stone-700 text-sm font-medium hover:bg-stone-50">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold shadow-xs flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Simpan & Terbitkan Pesanan
            </button>
        </div>
    </form>

    <dialog id="editMenuDialog" data-update-url="{{ route('menus.update', ['menu' => '__MENU_ID__']) }}" class="w-full max-w-md rounded-xl border border-stone-200 p-0 shadow-xl backdrop:bg-stone-900/40">
        <form id="editMenuForm" class="space-y-4 p-5">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Edit Menu</h2>
                <p class="mt-1 text-sm text-stone-500">Perubahan disimpan ke daftar menu tanpa menghapus item lain di form ini.</p>
            </div>
            <div>
                <label for="editMenuName" class="mb-1 block text-xs font-semibold text-stone-600">Nama menu <span class="text-red-500">*</span></label>
                <input id="editMenuName" name="name" type="text" maxlength="255" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm text-stone-800">
            </div>
            <div>
                <label for="editMenuCategory" class="mb-1 block text-xs font-semibold text-stone-600">Kategori</label>
                <input id="editMenuCategory" name="category" type="text" maxlength="100" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm text-stone-800">
            </div>
            <div>
                <label for="editMenuPrice" class="mb-1 block text-xs font-semibold text-stone-600">Harga satuan (Rp) <span class="text-red-500">*</span></label>
                <input id="editMenuPrice" name="price" type="number" min="0" step="1" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm text-stone-800">
            </div>
            <input type="hidden" name="is_active" value="1">
            <p id="editMenuFeedback" class="hidden text-sm text-red-600" role="status"></p>
            <div class="flex justify-end gap-2 border-t border-stone-100 pt-4">
                <button type="button" id="cancelEditMenuBtn" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50">Batal</button>
                <button type="submit" id="saveEditedMenuBtn" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    <dialog id="editPackageDialog" data-update-url="{{ route('packages.update', ['package' => '__PACKAGE_ID__']) }}" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-stone-200 p-0 shadow-xl backdrop:bg-stone-900/40">
        <form id="editPackageForm" class="space-y-4 p-5">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Edit Paket Catering</h2>
                <p class="mt-1 text-sm text-stone-500">Pilihan menu yang masih ada akan tetap tercentang setelah perubahan disimpan.</p>
            </div>
            <div>
                <label for="editPackageName" class="mb-1 block text-xs font-semibold text-stone-600">Nama paket <span class="text-red-500">*</span></label>
                <input id="editPackageName" name="name" type="text" maxlength="255" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm text-stone-800">
            </div>
            <div>
                <label for="editPackageDescription" class="mb-1 block text-xs font-semibold text-stone-600">Keterangan paket (opsional)</label>
                <textarea id="editPackageDescription" name="description" rows="2" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm text-stone-800"></textarea>
            </div>
            <div>
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <label class="text-xs font-semibold text-stone-600">Kelompok menu paket</label>
                    <button type="button" id="addEditPackageGroup" class="rounded-lg border border-orange-200 bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700 hover:bg-orange-100">+ Tambah Kelompok Menu</button>
                </div>
                <div id="editPackageGroups" class="space-y-3"></div>
                <p class="mt-1 text-[11px] text-stone-500">Masukkan satu menu per baris dan persentase untuk setiap kelompok.</p>
            </div>
            <div>
                <label for="editPackagePrice" class="mb-1 block text-xs font-semibold text-stone-600">Harga paket (Rp) <span class="text-red-500">*</span></label>
                <input id="editPackagePrice" name="price" type="number" min="0" step="1" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm text-stone-800">
            </div>
            <input type="hidden" name="is_active" value="1">
            <p id="editPackageFeedback" class="hidden text-sm text-red-600" role="status"></p>
            <div class="flex justify-end gap-2 border-t border-stone-100 pt-4">
                <button type="button" id="cancelEditPackageBtn" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50">Batal</button>
                <button type="submit" id="saveEditedPackageBtn" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>
</div>

{{-- Data JSON untuk dynamic selection --}}
<script>
    const menus = @json($menus);
    const packages = @json($packages);

    // Customer mode toggle
    const modeExisting = document.getElementById('modeExisting');
    const modeNew = document.getElementById('modeNew');
    const existingSection = document.getElementById('existingCustomerSection');
    const newSection = document.getElementById('newCustomerSection');

    modeExisting.addEventListener('change', () => {
        if (modeExisting.checked) {
            existingSection.classList.remove('hidden');
            newSection.classList.add('hidden');
        }
    });

    modeNew.addEventListener('change', () => {
        if (modeNew.checked) {
            existingSection.classList.add('hidden');
            newSection.classList.remove('hidden');
        }
    });

    // Payment toggle
    const recordPayment = document.getElementById('recordPayment');
    const paymentFields = document.getElementById('paymentFields');
    recordPayment.addEventListener('change', () => {
        paymentFields.style.opacity = recordPayment.checked ? '1' : '0.4';
        paymentFields.style.pointerEvents = recordPayment.checked ? 'auto' : 'none';
    });

    // Dynamic Items Table
    let rowIndex = 0;
    const itemsBody = document.getElementById('itemsBody');
    const addItemBtn = document.getElementById('addItemBtn');
    const addAnotherItemBtn = document.getElementById('addAnotherItemBtn');
    let grandTotal = 0;

    function formatRp(n) {
        return 'Rp ' + Number(n).toLocaleString('id-ID');
    }

    function calculateTotal() {
        let itemsSubtotal = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            const price = Number(row.querySelector('.item-price').value) || 0;
            const qty = Number(row.querySelector('.item-qty').value) || 0;
            const sub = price * qty;
            row.querySelector('.item-subtotal').textContent = formatRp(sub);
            itemsSubtotal += sub;
        });

        const feeInput = document.getElementById('feeAmount');
        const feeAmount = Number(feeInput.value) || 0;
        const ongkirAmount = Number(document.getElementById('ongkirAmount').value) || 0;
        grandTotal = itemsSubtotal - feeAmount + ongkirAmount;
        feeInput.max = itemsSubtotal;
        feeInput.setCustomValidity(feeAmount > itemsSubtotal
            ? 'Potongan fee tidak boleh melebihi subtotal item.'
            : '');
        document.getElementById('itemsSubtotalDisplay').textContent = formatRp(itemsSubtotal);
        document.getElementById('feeDeductionDisplay').textContent = `- ${formatRp(feeAmount)}`;
        document.getElementById('ongkirAdditionDisplay').textContent = `+ ${formatRp(ongkirAmount)}`;
        document.getElementById('grandTotalDisplay').textContent = formatRp(grandTotal);
    }

    document.getElementById('feeAmount').addEventListener('input', calculateTotal);
    document.getElementById('ongkirAmount').addEventListener('input', calculateTotal);

    function populateOptions(selectEl, type) {
        selectEl.innerHTML = '<option value="">-- Pilih ' + (type === 'menu' ? 'Menu' : 'Paket') + ' --</option>';
        const list = type === 'menu' ? menus : packages;
        list.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.id;
            opt.dataset.price = item.price;
            opt.dataset.type = type;
            opt.textContent = item.name + ' (' + formatRp(item.price) + ')';
            selectEl.appendChild(opt);
        });
    }

    function renderPackageMenuOptions(row, index) {
        const container = row.querySelector('.package-menu-options');
        const type = row.querySelector('.item-type-select').value;
        const packageId = row.querySelector('.item-id-select').value;
        container.replaceChildren();

        const packageKey = `${type}:${packageId}`;
        if (row.dataset.packageMenuKey !== packageKey) {
            row.dataset.packageMenuKey = packageKey;
            row.selectedMenuOptionOrder = [];
        }

        if (type !== 'package') {
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');
        const selectedPackage = packages.find(item => String(item.id) === packageId);
        const heading = document.createElement('p');
        heading.className = 'text-xs font-semibold text-stone-700 sm:col-span-2';
        heading.textContent = 'Pilih menu yang tersedia di paket ini:';
        container.appendChild(heading);

        const menuOptions = selectedPackage?.menu_options || [];
        const configuredGroups = (selectedPackage?.normalized_menu_groups || selectedPackage?.menu_groups || [])
            .filter(group => Array.isArray(group.menus) && group.menus.length > 0);

        if (!selectedPackage || menuOptions.length === 0) {
            const message = document.createElement('p');
            message.className = 'text-xs text-stone-500 sm:col-span-2';
            message.textContent = selectedPackage
                ? 'Belum ada opsi menu untuk paket ini.'
                : 'Pilih paket terlebih dahulu.';
            container.appendChild(message);
            return;
        }

        const menuGroups = configuredGroups.length > 0
            ? configuredGroups
            : [{ name: 'Pilihan Menu', percentage: null, menus: menuOptions }];

        if (configuredGroups.length > 0 && row.selectedMenuOptionOrder.length === 0) {
            row.selectedMenuOptionOrder = configuredGroups.flatMap(group => group.menus);
        }

        menuGroups.forEach(group => {
            const groupContainer = document.createElement('div');
            groupContainer.className = 'rounded-lg border border-orange-100 bg-white p-3 sm:col-span-2';

            const groupHeading = document.createElement('p');
            groupHeading.className = 'mb-2 text-xs font-bold text-stone-700';
            groupHeading.textContent = group.percentage === null
                ? group.name
                : `${group.name} (${group.percentage}%)`;
            groupContainer.appendChild(groupHeading);

            group.menus.forEach(menuOption => {
                const label = document.createElement('label');
                label.className = 'mb-2 mr-2 inline-flex items-center gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700';

                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.value = menuOption;
                checkbox.checked = row.selectedMenuOptionOrder.includes(menuOption);
                checkbox.className = 'rounded border-stone-300 text-orange-600 focus:ring-orange-500';

                checkbox.addEventListener('change', () => {
                    if (checkbox.checked) {
                        if (!row.selectedMenuOptionOrder.includes(menuOption)) {
                            row.selectedMenuOptionOrder.push(menuOption);
                        }
                    } else {
                        row.selectedMenuOptionOrder = row.selectedMenuOptionOrder.filter(option => option !== menuOption);
                    }

                    syncPackageMenuOptionOrder(row, index, container);
                });

                label.append(checkbox, document.createTextNode(menuOption));
                groupContainer.appendChild(label);
            });

            container.appendChild(groupContainer);
        });

        syncPackageMenuOptionOrder(row, index, container);
    }

    function syncPackageMenuOptionOrder(row, index, container) {
        container.querySelectorAll('.selected-menu-option-order').forEach(input => input.remove());

        row.selectedMenuOptionOrder.forEach(menuOption => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `items[${index}][menu_options][]`;
            input.value = menuOption;
            input.className = 'selected-menu-option-order';
            container.appendChild(input);
        });
    }

    function bindRowEvents(row, idx) {
        const typeSelect = row.querySelector('.item-type-select');
        const idSelect = row.querySelector('.item-id-select');
        const editMenuButton = row.querySelector('.edit-menu-btn');
        const editPackageButton = row.querySelector('.edit-package-btn');
        const hiddenType = row.querySelector('.hidden-item-type');
        const hiddenId = row.querySelector('.hidden-item-id');
        const priceInput = row.querySelector('.item-price');
        const qtyInput = row.querySelector('.item-qty');
        const removeBtn = row.querySelector('.remove-item-btn');

        typeSelect.addEventListener('change', () => {
            const type = typeSelect.value;
            hiddenType.value = type;
            populateOptions(idSelect, type);
            editMenuButton.classList.add('hidden');
            editPackageButton.classList.add('hidden');
            renderPackageMenuOptions(row, idx);
            priceInput.value = 0;
            calculateTotal();
        });

        idSelect.addEventListener('change', () => {
            const selectedOpt = idSelect.options[idSelect.selectedIndex];
            if (selectedOpt && selectedOpt.value) {
                hiddenId.value = selectedOpt.value;
                priceInput.value = selectedOpt.dataset.price || 0;
            } else {
                hiddenId.value = '';
                priceInput.value = 0;
            }
            editMenuButton.classList.toggle('hidden', typeSelect.value !== 'menu' || !idSelect.value);
            editPackageButton.classList.toggle('hidden', typeSelect.value !== 'package' || !idSelect.value);
            renderPackageMenuOptions(row, idx);
            calculateTotal();
        });

        editMenuButton.addEventListener('click', () => openMenuEditor(row));
        editPackageButton.addEventListener('click', () => openPackageEditor(row));

        qtyInput.addEventListener('input', calculateTotal);

        removeBtn.addEventListener('click', () => {
            if (document.querySelectorAll('.item-row').length > 1) {
                row.remove();
                updateItemNumbers();
                calculateTotal();
            } else {
                alert('Minimal harus ada 1 item pesanan.');
            }
        });
    }

    // Bind first row
    const firstRow = itemsBody.querySelector('.item-row');
    bindRowEvents(firstRow, 0);

    function updateItemNumbers() {
        itemsBody.querySelectorAll('.item-number').forEach((element, index) => {
            element.textContent = `Item ${index + 1}`;
        });
    }

    function addItem(menuId = null) {
        rowIndex++;
        const newRow = document.createElement('article');
        newRow.className = 'item-row rounded-xl border border-stone-200 bg-stone-50/60 p-4 sm:p-5';
        const eventDate = document.querySelector('[name="event_date"]').value;
        newRow.innerHTML = `
            <div class="flex items-start justify-between gap-3 border-b border-stone-200 pb-3">
                <div class="flex items-center gap-2">
                    <span class="item-number rounded-full bg-orange-100 px-2.5 py-1 text-xs font-bold text-orange-800">Item ${rowIndex + 1}</span>
                    <span class="text-xs text-stone-500">Menu dan jadwal sajian</span>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Jenis item</label>
                    <select class="item-type-select w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                        <option value="menu">Menu satuan</option>
                        <option value="package">Paket catering</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Pilih menu / paket</label>
                    <div class="flex gap-2">
                        <select class="item-id-select min-w-0 flex-1 rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                            <option value="">-- Pilih menu --</option>
                        </select>
                        <button type="button" class="edit-menu-btn hidden shrink-0 rounded-lg border border-stone-300 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">
                            Edit Menu
                        </button>
                        <button type="button" class="edit-package-btn hidden shrink-0 rounded-lg border border-stone-300 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">
                            Edit Paket
                        </button>
                    </div>
                    <input type="hidden" name="items[${rowIndex}][type]" value="menu" class="hidden-item-type">
                    <input type="hidden" name="items[${rowIndex}][id]" value="" class="hidden-item-id">
                </div>
                <div class="package-menu-options hidden grid grid-cols-1 gap-2 rounded-lg border border-orange-200 bg-orange-50/60 p-3 sm:grid-cols-2 md:col-span-2"></div>
            </div>
            <div class="mt-5 border-t border-stone-200 pt-4">
                <h3 class="text-xs font-bold uppercase tracking-wide text-stone-600">Jadwal sajian</h3>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-stone-600">Tanggal</label>
                        <input type="date" name="items[${rowIndex}][service_date]" value="${eventDate}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-stone-600">Jam sajian</label>
                        <input type="time" name="items[${rowIndex}][service_time]" value="" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-stone-600">Nama sesi (opsional)</label>
                        <input type="text" name="items[${rowIndex}][service_label]" value="" placeholder="Contoh: Sarapan / makan siang" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-stone-600">Jumlah porsi</label>
                        <input type="number" name="items[${rowIndex}][qty]" value="1" min="1" class="item-qty w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                    </div>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-3 border-t border-stone-200 pt-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Harga satuan</label>
                    <input type="number" name="items[${rowIndex}][price]" value="0" class="item-price w-full rounded-lg border border-stone-200 bg-stone-100 px-3 py-2 text-sm font-semibold text-stone-700" readonly>
                    <p class="mt-1 text-[11px] text-stone-400">Harga diambil otomatis dari menu atau paket.</p>
                </div>
                <div class="flex items-center justify-between rounded-lg border border-orange-100 bg-orange-50 px-4 py-3">
                    <span class="text-xs font-semibold text-stone-600">Subtotal item</span>
                    <span class="item-subtotal text-base font-bold text-orange-800">Rp 0</span>
                </div>
            </div>
            <div class="mt-3 flex justify-end">
                <button type="button" class="remove-item-btn inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 hover:text-red-700" aria-label="Hapus item">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 7h12m-10 0V5h8v2m-9 0 1 13h8l1-13M10 11v5m4-5v5"/></svg>
                    Hapus
                </button>
            </div>
        `;
        itemsBody.appendChild(newRow);
        populateOptions(newRow.querySelector('.item-id-select'), 'menu');
        bindRowEvents(newRow, rowIndex);
        updateItemNumbers();

        if (menuId !== null) {
            const menuSelect = newRow.querySelector('.item-id-select');
            menuSelect.value = String(menuId);
            menuSelect.dispatchEvent(new Event('change'));
        }
    }

    addItemBtn.addEventListener('click', () => addItem());
    addAnotherItemBtn.addEventListener('click', () => addItem());

    const editMenuDialog = document.getElementById('editMenuDialog');
    const editMenuForm = document.getElementById('editMenuForm');
    const editMenuFeedback = document.getElementById('editMenuFeedback');
    const saveEditedMenuBtn = document.getElementById('saveEditedMenuBtn');
    const editPackageDialog = document.getElementById('editPackageDialog');
    const editPackageForm = document.getElementById('editPackageForm');
    const editPackageFeedback = document.getElementById('editPackageFeedback');
    const saveEditedPackageBtn = document.getElementById('saveEditedPackageBtn');
    const editPackageGroups = document.getElementById('editPackageGroups');
    let editPackageGroupIndex = 0;
    let editingMenuId = null;
    let editingPackageId = null;

    function appendEditPackageGroup(group = {}) {
        const index = editPackageGroupIndex++;
        const section = document.createElement('section');
        section.className = 'rounded-lg border border-stone-200 bg-stone-50 p-3';
        section.innerHTML = `
            <div class="mb-3 flex items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-stone-700">Kelompok Menu</h3>
                <button type="button" class="remove-edit-package-group text-xs font-semibold text-red-600 hover:underline">Hapus Kelompok</button>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Nama kelompok</label>
                    <input type="text" maxlength="100" required class="edit-package-group-name w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm" placeholder="Contoh: Menu Buffet">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Persentase</label>
                    <div class="flex items-center gap-2">
                        <input type="number" min="0" max="100" step="1" required class="edit-package-group-percentage w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm" placeholder="100">
                        <span class="text-sm text-stone-500">%</span>
                    </div>
                </div>
                <div class="sm:col-span-3">
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Daftar menu (satu menu per baris)</label>
                    <textarea rows="4" required class="edit-package-group-menus w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm" placeholder="Nasi putih&#10;Soup kimlo&#10;Sapi lada hitam"></textarea>
                </div>
            </div>
        `;

        section.querySelector('.edit-package-group-name').name = `menu_groups[${index}][name]`;
        section.querySelector('.edit-package-group-name').value = group.name || '';
        section.querySelector('.edit-package-group-percentage').name = `menu_groups[${index}][percentage]`;
        section.querySelector('.edit-package-group-percentage').value = group.percentage ?? '';
        section.querySelector('.edit-package-group-menus').name = `menu_groups[${index}][menus]`;
        section.querySelector('.edit-package-group-menus').value = Array.isArray(group.menus) ? group.menus.join('\n') : '';
        section.querySelector('.remove-edit-package-group').addEventListener('click', () => section.remove());
        editPackageGroups.appendChild(section);
    }

    document.getElementById('addEditPackageGroup').addEventListener('click', () => appendEditPackageGroup());

    function openMenuEditor(row) {
        editingMenuId = row.querySelector('.item-id-select').value;
        const selectedMenu = menus.find(menu => String(menu.id) === editingMenuId);

        if (!selectedMenu) {
            return;
        }

        document.getElementById('editMenuName').value = selectedMenu.name;
        document.getElementById('editMenuCategory').value = selectedMenu.category || '';
        document.getElementById('editMenuPrice').value = selectedMenu.price;
        editMenuFeedback.textContent = '';
        editMenuFeedback.classList.add('hidden');
        editMenuDialog.showModal();
        document.getElementById('editMenuName').focus();
    }

    function updateMenuInForm(updatedMenu) {
        const menuIndex = menus.findIndex(menu => String(menu.id) === String(updatedMenu.id));
        menus[menuIndex] = { ...menus[menuIndex], ...updatedMenu };

        document.querySelectorAll('.item-row').forEach(row => {
            if (row.querySelector('.item-type-select').value !== 'menu') {
                return;
            }

            const menuSelect = row.querySelector('.item-id-select');
            const option = Array.from(menuSelect.options)
                .find(item => item.value === String(updatedMenu.id));

            if (!option) {
                return;
            }

            option.dataset.price = updatedMenu.price;
            option.textContent = `${updatedMenu.name} (${formatRp(updatedMenu.price)})`;

            if (menuSelect.value === String(updatedMenu.id)) {
                row.querySelector('.item-price').value = updatedMenu.price;
            }
        });

        calculateTotal();
    }

    function openPackageEditor(row) {
        editingPackageId = row.querySelector('.item-id-select').value;
        const selectedPackage = packages.find(item => String(item.id) === editingPackageId);

        if (!selectedPackage) {
            return;
        }

        document.getElementById('editPackageName').value = selectedPackage.name;
        document.getElementById('editPackageDescription').value = selectedPackage.description || '';
        document.getElementById('editPackagePrice').value = selectedPackage.price;
        editPackageGroups.replaceChildren();
        editPackageGroupIndex = 0;
        (selectedPackage.normalized_menu_groups || selectedPackage.menu_groups || []).forEach(group => appendEditPackageGroup(group));
        editPackageFeedback.textContent = '';
        editPackageFeedback.classList.add('hidden');
        editPackageDialog.showModal();
        document.getElementById('editPackageName').focus();
    }

    function updatePackageInForm(updatedPackage) {
        const packageIndex = packages.findIndex(item => String(item.id) === String(updatedPackage.id));
        packages[packageIndex] = { ...packages[packageIndex], ...updatedPackage };

        document.querySelectorAll('.item-row').forEach((row, index) => {
            if (row.querySelector('.item-type-select').value !== 'package') {
                return;
            }

            const packageSelect = row.querySelector('.item-id-select');
            const option = Array.from(packageSelect.options)
                .find(item => item.value === String(updatedPackage.id));

            if (!option) {
                return;
            }

            option.dataset.price = updatedPackage.price;
            option.textContent = `${updatedPackage.name} (${formatRp(updatedPackage.price)})`;

            if (packageSelect.value === String(updatedPackage.id)) {
                row.querySelector('.item-price').value = updatedPackage.price;
                row.selectedMenuOptionOrder = row.selectedMenuOptionOrder
                    .filter(menuOption => updatedPackage.menu_options.includes(menuOption));
                renderPackageMenuOptions(row, index);
            }
        });

        calculateTotal();
    }

    async function saveCatalogEdit(event, form, dialog, feedback, saveButton, itemId, placeholder, responseKey, updateForm) {
        event.preventDefault();
        feedback.textContent = '';
        feedback.classList.add('hidden');
        saveButton.disabled = true;

        try {
            const formData = new FormData(form);
            formData.append('_method', 'PUT');
            const updateUrl = dialog.dataset.updateUrl.replace(placeholder, encodeURIComponent(itemId));
            const response = await fetch(updateUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: formData,
            });
            const result = await response.json();

            if (!response.ok) {
                feedback.textContent = Object.values(result.errors || {})
                    .map(messages => messages.join(' '))
                    .join(' ') || 'Perubahan gagal disimpan. Periksa isian dan coba lagi.';
                feedback.classList.remove('hidden');
                return;
            }

            updateForm(result[responseKey]);
            dialog.close();
        } catch (error) {
            feedback.textContent = 'Perubahan tidak dapat disimpan. Periksa koneksi dan coba lagi.';
            feedback.classList.remove('hidden');
        } finally {
            saveButton.disabled = false;
        }
    }

    document.getElementById('cancelEditMenuBtn').addEventListener('click', () => editMenuDialog.close());
    document.getElementById('cancelEditPackageBtn').addEventListener('click', () => editPackageDialog.close());

    editMenuForm.addEventListener('submit', event => saveCatalogEdit(
        event,
        editMenuForm,
        editMenuDialog,
        editMenuFeedback,
        saveEditedMenuBtn,
        editingMenuId,
        '__MENU_ID__',
        'menu',
        updateMenuInForm,
    ));

    editPackageForm.addEventListener('submit', event => saveCatalogEdit(
        event,
        editPackageForm,
        editPackageDialog,
        editPackageFeedback,
        saveEditedPackageBtn,
        editingPackageId,
        '__PACKAGE_ID__',
        'package',
        updatePackageInForm,
    ));

    // Quick DP buttons
    document.getElementById('btnDp30').addEventListener('click', () => {
        document.getElementById('paymentAmount').value = Math.round(grandTotal * 0.3);
    });
    document.getElementById('btnDp50').addEventListener('click', () => {
        document.getElementById('paymentAmount').value = Math.round(grandTotal * 0.5);
    });
    document.getElementById('btnLunas').addEventListener('click', () => {
        document.getElementById('paymentAmount').value = grandTotal;
    });
</script>
@endsection
