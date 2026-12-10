@extends('layouts.admin')

@section('title', 'Edit Pesanan ' . $order->order_number)

@section('content')
@php
    $submittedItems = old('items', $items);
    $editItems = is_array($submittedItems)
        ? array_values(array_filter($submittedItems, 'is_array'))
        : $items;
    $editItems = $editItems !== [] ? $editItems : $items;
@endphp

<div class="max-w-5xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Edit Pesanan: {{ $order->order_number }}</h1>
            <p class="text-sm text-stone-500">Ubah data pesanan dan rincian menu tanpa membuat pesanan ulang</p>
        </div>
        <a href="{{ route('orders.index') }}" class="text-sm text-stone-600 hover:text-stone-900 flex items-center gap-1">
            &larr; Kembali ke daftar pesanan
        </a>
    </div>

    <form method="POST" action="{{ route('orders.update', $order) }}" class="space-y-6">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
            <div>
                <label class="block text-xs font-semibold text-stone-600 mb-1">Pelanggan <span class="text-red-500">*</span></label>
                <select name="customer_id" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('customer_id', $order->customer_id) == $c->id)>
                            {{ $c->name }} ({{ ucfirst($c->type) }}) - {{ $c->phone ?? 'Tanpa HP' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Sumber Pesanan <span class="text-red-500">*</span></label>
                    <select name="source" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                        @foreach ($sources as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('source', $order->source) === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Status Pesanan <span class="text-red-500">*</span></label>
                    <select name="status" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                        @foreach ($statuses as $sk => $slbl)
                            <option value="{{ $sk }}" @selected(old('status', $order->status) === $sk)>{{ $slbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Tanggal Pesan Dibuat <span class="text-red-500">*</span></label>
                    <input type="date" name="order_date" value="{{ old('order_date', $order->order_date->format('Y-m-d')) }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Tanggal Acara / Pengiriman <span class="text-red-500">*</span></label>
                    <input type="date" name="event_date" value="{{ old('event_date', $order->event_date->format('Y-m-d')) }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Tanggal Selesai Acara</label>
                    <input type="date" name="event_end_date" value="{{ old('event_end_date', $order->event_end_date?->format('Y-m-d')) }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600 mb-1">Lokasi Acara / Pengantaran <span class="text-red-500">*</span></label>
                <input type="text" name="event_location" value="{{ old('event_location', $order->event_location) }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800" required>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Jumlah Peserta</label>
                    <input type="number" name="participant_count" value="{{ old('participant_count', $order->participant_count) }}" min="1" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-600 mb-1">Waktu dan Acara</label>
                    <input type="text" name="event_schedule" value="{{ old('event_schedule', $order->event_schedule) }}" maxlength="2000" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600 mb-1">Catatan Tambahan</label>
                <textarea name="notes" rows="3" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">{{ old('notes', $order->notes) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600 mb-1">Catatan Pembayaran</label>
                <input type="text" name="payment_notes" value="{{ old('payment_notes', $order->payment_notes) }}" maxlength="255" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
            <div class="border-b border-stone-100 pb-3">
                <h2 class="font-bold text-stone-900">Rincian Menu / Paket Pesanan</h2>
                <p class="mt-1 text-xs text-stone-500">Edit nama, harga, porsi, menu paket, dan jadwal sajian. Pembayaran yang sudah tercatat tidak berubah.</p>
            </div>

            <div id="editItemsBody" class="space-y-4">
                @foreach ($editItems as $index => $line)
                    @php
                        $lineItemId = isset($line['item_id']) && is_scalar($line['item_id']) ? (string) $line['item_id'] : '';
                        $lineType = in_array($line['type'] ?? null, ['menu', 'package', 'custom'], true) ? $line['type'] : 'menu';
                        $lineCatalogId = isset($line['id']) && is_scalar($line['id']) ? $line['id'] : '';
                        $lineMenuOptions = is_array($line['menu_options'] ?? null) ? $line['menu_options'] : [];
                        $originalItem = $originalItems[$lineItemId] ?? [];
                    @endphp
                    <article
                        class="edit-item-row rounded-xl border border-stone-200 bg-stone-50/60 p-4"
                        data-type="{{ $lineType }}"
                        data-catalog-id="{{ $lineCatalogId }}"
                        data-selected-menu-options="{{ json_encode($lineMenuOptions, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) }}"
                        data-original-package-id="{{ $originalItem['package_id'] ?? '' }}"
                        data-original-menu-options="{{ json_encode($originalItem['menu_options'] ?? [], JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) }}"
                    >
                        <div class="mb-4 flex items-center justify-between border-b border-stone-200 pb-3">
                            <span class="edit-item-number rounded-full bg-orange-100 px-2.5 py-1 text-xs font-bold text-orange-800">Item {{ $index + 1 }}</span>
                            <input type="hidden" name="items[{{ $index }}][item_id]" value="{{ $lineItemId }}">
                            <button type="button" class="remove-edit-item rounded-lg px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50">Hapus item</button>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Jenis item</label>
                                <select name="items[{{ $index }}][type]" class="edit-item-type w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                                    <option value="menu" @selected($lineType === 'menu')>Menu satuan</option>
                                    <option value="package" @selected($lineType === 'package')>Paket catering</option>
                                    <option value="custom" @selected($lineType === 'custom')>Item manual</option>
                                </select>
                            </div>
                            <div class="catalog-selection">
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Pilih menu / paket</label>
                                <select name="items[{{ $index }}][id]" class="edit-item-catalog w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800"></select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Nama menu / item <span class="text-red-500">*</span></label>
                                <input type="text" name="items[{{ $index }}][item_name]" value="{{ $line['item_name'] ?? '' }}" maxlength="255" required class="edit-item-name w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Harga satuan (Rp) <span class="text-red-500">*</span></label>
                                <input type="number" name="items[{{ $index }}][unit_price]" value="{{ $line['unit_price'] ?? 0 }}" min="0" step="1" required class="edit-item-price w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                            </div>
                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-stone-600">Keterangan item</label>
                                <textarea name="items[{{ $index }}][item_description]" rows="2" class="edit-item-description w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">{{ $line['item_description'] ?? '' }}</textarea>
                            </div>
                            <div class="edit-package-options hidden md:col-span-2 rounded-lg border border-orange-200 bg-orange-50/60 p-3"></div>
                        </div>

                        <div class="mt-4 border-t border-stone-200 pt-4">
                            <h3 class="text-xs font-bold uppercase tracking-wide text-stone-600">Jadwal sajian</h3>
                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Tanggal</label>
                                    <input type="date" name="items[{{ $index }}][service_date]" value="{{ $line['service_date'] ?? '' }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Jam sajian</label>
                                    <input type="time" name="items[{{ $index }}][service_time]" value="{{ $line['service_time'] ?? '' }}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Nama sesi</label>
                                    <input type="text" name="items[{{ $index }}][service_label]" value="{{ $line['service_label'] ?? '' }}" maxlength="100" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-stone-600">Jumlah porsi</label>
                                    <input type="number" name="items[{{ $index }}][qty]" value="{{ $line['qty'] ?? 1 }}" min="1" required class="edit-item-qty w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end border-t border-stone-200 pt-3">
                            <span class="text-sm font-bold text-orange-800">Subtotal: <span class="edit-item-subtotal">Rp 0</span></span>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-4">
                <button type="button" id="addEditItem" class="rounded-lg border border-orange-200 bg-orange-50 px-3 py-2 text-xs font-semibold text-orange-700 hover:bg-orange-100">
                    + Tambah item
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 border-t border-stone-100 pt-4 sm:grid-cols-2">
                <div>
                    <label for="feeAmount" class="mb-1 block text-xs font-semibold text-stone-600">Potongan Fee (Rp)</label>
                    <input type="number" name="fee_amount" id="feeAmount" value="{{ old('fee_amount', $order->fee_amount) }}" min="0" step="1" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    <p class="mt-1 text-[11px] text-stone-400">Nominal ini mengurangi tagihan.</p>
                </div>
                <div>
                    <label for="ongkirAmount" class="mb-1 block text-xs font-semibold text-stone-600">Tambahan Ongkir (Rp)</label>
                    <input type="number" name="ongkir_amount" id="ongkirAmount" value="{{ old('ongkir_amount', $order->ongkir_amount) }}" min="0" step="1" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                    <p class="mt-1 text-[11px] text-stone-400">Nominal ini menambah tagihan.</p>
                </div>
            </div>

            <div class="flex justify-end border-t border-stone-100 pt-4">
                <div class="w-full space-y-1 rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 sm:w-96">
                    <div class="flex items-center justify-between gap-4 text-xs text-stone-600">
                        <span>Subtotal item</span>
                        <span id="editItemsSubtotal">Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 text-xs text-stone-600">
                        <span>Potongan fee</span>
                        <span id="editFeeDeduction">- Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 text-xs text-stone-600">
                        <span>Ongkir</span>
                        <span id="editOngkirAddition">+ Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-stone-200 pt-2">
                        <span class="text-sm font-semibold text-stone-600">Total pesanan</span>
                        <span id="editOrderTotal" class="text-lg font-bold text-stone-900">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('orders.index') }}" class="px-5 py-2.5 rounded-lg border border-stone-300 bg-white text-stone-700 text-sm font-medium hover:bg-stone-50">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold shadow-xs">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<script>
    const editMenus = @json($menus);
    const editPackages = @json($packages);
    const editItemsBody = document.getElementById('editItemsBody');
    let nextEditItemIndex = editItemsBody.querySelectorAll('.edit-item-row').length;

    function editFormatRp(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function updateEditTotal() {
        let itemsSubtotal = 0;

        editItemsBody.querySelectorAll('.edit-item-row').forEach(row => {
            const price = Number(row.querySelector('.edit-item-price').value) || 0;
            const quantity = Number(row.querySelector('.edit-item-qty').value) || 0;
            const subtotal = price * quantity;
            row.querySelector('.edit-item-subtotal').textContent = editFormatRp(subtotal);
            itemsSubtotal += subtotal;
        });

        const feeInput = document.getElementById('feeAmount');
        const feeAmount = Number(feeInput.value) || 0;
        const ongkirAmount = Number(document.getElementById('ongkirAmount').value) || 0;
        const total = itemsSubtotal - feeAmount + ongkirAmount;
        feeInput.max = itemsSubtotal;
        feeInput.setCustomValidity(feeAmount > itemsSubtotal
            ? 'Potongan fee tidak boleh melebihi subtotal item.'
            : '');
        document.getElementById('editItemsSubtotal').textContent = editFormatRp(itemsSubtotal);
        document.getElementById('editFeeDeduction').textContent = `- ${editFormatRp(feeAmount)}`;
        document.getElementById('editOngkirAddition').textContent = `+ ${editFormatRp(ongkirAmount)}`;
        document.getElementById('editOrderTotal').textContent = editFormatRp(total);
    }

    function populateEditCatalog(row, type, selectedId = '') {
        const select = row.querySelector('.edit-item-catalog');
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = type === 'menu' ? '-- Pilih menu --' : '-- Pilih paket --';
        select.replaceChildren(placeholder);

        const catalog = type === 'menu' ? editMenus : editPackages;
        catalog.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = `${item.name} (${editFormatRp(item.price)})`;
            option.disabled = !item.is_active && String(item.id) !== String(selectedId);
            select.appendChild(option);
        });

        select.value = String(selectedId || '');
    }

    function renderEditPackageOptions(row, index) {
        const container = row.querySelector('.edit-package-options');
        container.replaceChildren();

        const type = row.querySelector('.edit-item-type').value;
        const packageId = row.querySelector('.edit-item-catalog').value;
        if (type !== 'package') {
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');
        const selectedPackage = editPackages.find(item => String(item.id) === packageId);
        if (!selectedPackage) {
            container.textContent = 'Pilih paket untuk melihat isi menunya.';
            return;
        }

        const originalPackageId = row.dataset.originalPackageId;
        const configuredGroups = (selectedPackage.normalized_menu_groups || selectedPackage.menu_groups || [])
            .filter(group => Array.isArray(group.menus) && group.menus.length > 0);
        const originalOptions = String(selectedPackage.id) === originalPackageId
            ? JSON.parse(row.dataset.originalMenuOptions || '[]')
            : [];
        const configuredOptions = configuredGroups.length > 0
            ? configuredGroups.flatMap(group => group.menus)
            : (selectedPackage.menu_options || []);
        const extraOptions = originalOptions.filter(option => !configuredOptions.includes(option));

        if (configuredOptions.length === 0 && extraOptions.length === 0) {
            container.textContent = 'Paket ini belum memiliki pilihan menu.';
            return;
        }

        const menuGroups = configuredGroups.length > 0
            ? [...configuredGroups]
            : [{ name: 'Pilihan Menu', percentage: null, menus: configuredOptions }];

        if (configuredGroups.length > 0 && row.selectedMenuOptionOrder.length === 0) {
            row.selectedMenuOptionOrder = configuredGroups.flatMap(group => group.menus);
        }

        if (extraOptions.length > 0) {
            menuGroups.push({ name: 'Menu dari pilihan sebelumnya', percentage: null, menus: extraOptions });
        }

        const heading = document.createElement('p');
        heading.className = 'mb-2 text-xs font-semibold text-stone-700';
        heading.textContent = 'Menu dalam paket (semua menu pada kelompok terisi otomatis):';
        container.appendChild(heading);

        menuGroups.forEach(group => {
            const groupContainer = document.createElement('div');
            groupContainer.className = 'mb-3 rounded-lg border border-orange-100 bg-white p-3';
            const groupHeading = document.createElement('p');
            groupHeading.className = 'mb-2 text-xs font-bold text-stone-700';
            groupHeading.textContent = group.percentage === null
                ? group.name
                : `${group.name} (${group.percentage}%)`;
            groupContainer.appendChild(groupHeading);

            group.menus.forEach(option => {
                const label = document.createElement('label');
                label.className = 'mb-2 mr-3 inline-flex items-center gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.name = `items[${index}][menu_options][]`;
                checkbox.value = option;
                checkbox.checked = row.selectedMenuOptionOrder.includes(option);
                checkbox.className = 'rounded border-stone-300 text-orange-600 focus:ring-orange-500';
                checkbox.addEventListener('change', () => {
                    row.selectedMenuOptionOrder = Array.from(container.querySelectorAll('input[type="checkbox"]:checked'))
                        .map(input => input.value);
                });
                label.append(checkbox, document.createTextNode(option));
                groupContainer.appendChild(label);
            });

            container.appendChild(groupContainer);
        });
    }

    function bindEditItem(row, index, isNew = false) {
        const typeSelect = row.querySelector('.edit-item-type');
        const catalogSelect = row.querySelector('.edit-item-catalog');
        const catalogSelection = row.querySelector('.catalog-selection');
        const itemName = row.querySelector('.edit-item-name');
        const itemDescription = row.querySelector('.edit-item-description');
        const itemPrice = row.querySelector('.edit-item-price');

        row.selectedMenuOptionOrder = JSON.parse(row.dataset.selectedMenuOptions || '[]');
        row.originalMenuOptions = JSON.parse(row.dataset.originalMenuOptions || '[]');
        typeSelect.value = row.dataset.type || 'menu';
        const selectedId = row.dataset.catalogId || '';
        populateEditCatalog(row, typeSelect.value, selectedId);
        catalogSelect.disabled = typeSelect.value === 'custom';
        catalogSelect.required = typeSelect.value !== 'custom';
        catalogSelection.classList.toggle('hidden', typeSelect.value === 'custom');
        row.dataset.packageMenuKey = `${typeSelect.value}:${selectedId}`;
        renderEditPackageOptions(row, index);

        typeSelect.addEventListener('change', () => {
            const type = typeSelect.value;
            populateEditCatalog(row, type);
            catalogSelect.disabled = type === 'custom';
            catalogSelect.required = type !== 'custom';
            catalogSelection.classList.toggle('hidden', type === 'custom');
            row.selectedMenuOptionOrder = [];
            row.dataset.packageMenuKey = `${type}:`;
            renderEditPackageOptions(row, index);
        });

        catalogSelect.addEventListener('change', () => {
            const type = typeSelect.value;
            const selectedId = catalogSelect.value;
            const packageKey = `${type}:${selectedId}`;
            if (row.dataset.packageMenuKey !== packageKey) {
                row.dataset.packageMenuKey = packageKey;
                row.selectedMenuOptionOrder = type === 'package' && selectedId === row.dataset.originalPackageId
                    ? [...row.originalMenuOptions]
                    : [];
            }

            const catalog = type === 'menu' ? editMenus : editPackages;
            const selectedItem = catalog.find(item => String(item.id) === selectedId);
            if (selectedItem) {
                itemName.value = selectedItem.name;
                itemPrice.value = selectedItem.price;
                itemDescription.value = type === 'menu'
                    ? (selectedItem.category || '')
                    : (selectedItem.description || '');
            }

            renderEditPackageOptions(row, index);
            updateEditTotal();
        });

        itemName.addEventListener('input', updateEditTotal);
        itemPrice.addEventListener('input', updateEditTotal);
        row.querySelector('.edit-item-qty').addEventListener('input', updateEditTotal);
        row.querySelector('.remove-edit-item').addEventListener('click', () => {
            if (editItemsBody.querySelectorAll('.edit-item-row').length === 1) {
                alert('Minimal harus ada 1 item pesanan.');
                return;
            }

            row.remove();
            updateEditItemNumbers();
            updateEditTotal();
        });

        if (isNew) {
            catalogSelect.value = '';
        }
    }

    function updateEditItemNumbers() {
        editItemsBody.querySelectorAll('.edit-item-number').forEach((number, index) => {
            number.textContent = `Item ${index + 1}`;
        });
    }

    editItemsBody.querySelectorAll('.edit-item-row').forEach((row, index) => bindEditItem(row, index));

    document.getElementById('addEditItem').addEventListener('click', () => {
        const index = nextEditItemIndex++;
        const row = document.createElement('article');
        row.className = 'edit-item-row rounded-xl border border-stone-200 bg-stone-50/60 p-4';
        row.dataset.type = 'menu';
        row.dataset.catalogId = '';
        row.dataset.selectedMenuOptions = '[]';
        row.dataset.originalPackageId = '';
        row.dataset.originalMenuOptions = '[]';
        row.innerHTML = `
            <div class="mb-4 flex items-center justify-between border-b border-stone-200 pb-3">
                <span class="edit-item-number rounded-full bg-orange-100 px-2.5 py-1 text-xs font-bold text-orange-800"></span>
                <input type="hidden" name="items[${index}][item_id]" value="">
                <button type="button" class="remove-edit-item rounded-lg px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50">Hapus item</button>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Jenis item</label>
                    <select name="items[${index}][type]" class="edit-item-type w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                        <option value="menu">Menu satuan</option>
                        <option value="package">Paket catering</option>
                        <option value="custom">Item manual</option>
                    </select>
                </div>
                <div class="catalog-selection">
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Pilih menu / paket</label>
                    <select name="items[${index}][id]" class="edit-item-catalog w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800"></select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Nama menu / item <span class="text-red-500">*</span></label>
                    <input type="text" name="items[${index}][item_name]" maxlength="255" required class="edit-item-name w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Harga satuan (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" name="items[${index}][unit_price]" value="0" min="0" step="1" required class="edit-item-price w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-stone-600">Keterangan item</label>
                    <textarea name="items[${index}][item_description]" rows="2" class="edit-item-description w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800"></textarea>
                </div>
                <div class="edit-package-options hidden md:col-span-2 rounded-lg border border-orange-200 bg-orange-50/60 p-3"></div>
            </div>
            <div class="mt-4 border-t border-stone-200 pt-4">
                <h3 class="text-xs font-bold uppercase tracking-wide text-stone-600">Jadwal sajian</h3>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div><label class="mb-1 block text-xs font-semibold text-stone-600">Tanggal</label><input type="date" name="items[${index}][service_date]" value="${document.querySelector('[name=event_date]').value}" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800"></div>
                    <div><label class="mb-1 block text-xs font-semibold text-stone-600">Jam sajian</label><input type="time" name="items[${index}][service_time]" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800"></div>
                    <div><label class="mb-1 block text-xs font-semibold text-stone-600">Nama sesi</label><input type="text" name="items[${index}][service_label]" maxlength="100" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800"></div>
                    <div><label class="mb-1 block text-xs font-semibold text-stone-600">Jumlah porsi</label><input type="number" name="items[${index}][qty]" value="1" min="1" required class="edit-item-qty w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800"></div>
                </div>
            </div>
            <div class="mt-4 flex justify-end border-t border-stone-200 pt-3">
                <span class="text-sm font-bold text-orange-800">Subtotal: <span class="edit-item-subtotal">Rp 0</span></span>
            </div>
        `;

        editItemsBody.appendChild(row);
        bindEditItem(row, index, true);
        updateEditItemNumbers();
        updateEditTotal();
    });

    document.getElementById('feeAmount').addEventListener('input', updateEditTotal);
    document.getElementById('ongkirAmount').addEventListener('input', updateEditTotal);
    updateEditTotal();
</script>
@endsection
