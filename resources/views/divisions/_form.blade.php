@php
    $isEdit = isset($division);
    $selectedPermissions = old('permissions', $isEdit ? ($division->permissions ?? []) : ['tasks']);
    $isActive = old('is_active', $isEdit ? $division->is_active : true);
    $divisionSuggestions = [
        'Peralatan',
        'Dapur & Produksi',
        'Event Wedding',
        'Kasir & Keuangan',
        'Logistik & Perlengkapan',
        'Pelayanan & CS',
    ];
@endphp

<div class="space-y-6">
    {{-- 1. Identitas & Kredensial Login Divisi --}}
    <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
        <div class="border-b border-stone-100 pb-3">
            <h2 class="font-bold text-stone-900 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-700 text-xs font-bold grid place-items-center">1</span>
                Identitas & Kredensial Login Divisi
            </h2>
            <p class="text-xs text-stone-500 mt-1">Akun ini digunakan oleh tim divisi saat masuk di halaman login.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="division_name" class="block text-xs font-semibold text-stone-700 mb-1">
                    Nama Divisi <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="division_name"
                       name="division_name"
                       value="{{ old('division_name', $isEdit ? $division->division_name : '') }}"
                       placeholder="Contoh: Dapur & Produksi"
                       required
                       class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:ring-2 focus:ring-orange-500">
                <div class="flex flex-wrap gap-1.5 mt-2">
                    @foreach ($divisionSuggestions as $suggestion)
                        <button type="button"
                                onclick="document.getElementById('division_name').value='{{ $suggestion }}'"
                                class="text-[11px] rounded-md bg-stone-100 hover:bg-orange-50 hover:text-orange-700 text-stone-600 px-2 py-0.5 transition">
                            {{ $suggestion }}
                        </button>
                    @endforeach
                </div>
                @error('division_name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="name" class="block text-xs font-semibold text-stone-700 mb-1">
                    Nama Petugas / PIC <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="name"
                       name="name"
                       value="{{ old('name', $isEdit ? $division->name : '') }}"
                       placeholder="Contoh: Kepala Dapur / Budi Santoso"
                       required
                       class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:ring-2 focus:ring-orange-500">
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="email" class="block text-xs font-semibold text-stone-700 mb-1">
                    Email / ID Login <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="email"
                       name="email"
                       value="{{ old('email', $isEdit ? $division->email : '') }}"
                       placeholder="Contoh: dapur@yanscateringgroup"
                       required
                       class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:ring-2 focus:ring-orange-500">
                <p class="text-[11px] text-stone-400 mt-1">Bisa berupa email atau ID login divisi.</p>
                @error('email')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-stone-700 mb-1">
                    Password {{ $isEdit ? '(Opsional)' : '*' }}
                </label>
                <input type="password"
                       id="password"
                       name="password"
                       placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 6 karakter' }}"
                       {{ $isEdit ? '' : 'required' }}
                       class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:ring-2 focus:ring-orange-500">
                @error('password')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-stone-700 mb-1">
                    Konfirmasi Password {{ $isEdit ? '(Opsional)' : '*' }}
                </label>
                <input type="password"
                       id="password_confirmation"
                       name="password_confirmation"
                       placeholder="Ulangi password"
                       {{ $isEdit ? '' : 'required' }}
                       class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm text-stone-800 focus:ring-2 focus:ring-orange-500">
            </div>
        </div>

        <div class="pt-2 border-t border-stone-100">
            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox"
                       name="is_active"
                       value="1"
                       @checked($isActive)
                       class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500">
                <span class="text-sm font-semibold text-stone-800">Akun Aktif (Diizinkan Login)</span>
            </label>
        </div>
    </div>

    {{-- 2. Pengaturan Hak Akses Menu --}}
    <div class="rounded-xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-3">
            <div>
                <h2 class="font-bold text-stone-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-700 text-xs font-bold grid place-items-center">2</span>
                    Pengaturan Akses Menu yang Diperbolehkan
                </h2>
                <p class="text-xs text-stone-500 mt-1">Centang menu mana saja yang boleh dilihat dan dibuka oleh divisi ini. Pengaturan "Akun Divisi" tetap khusus Admin.</p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" onclick="selectAllPermissions(true)" class="text-xs font-semibold bg-stone-100 hover:bg-stone-200 text-stone-700 px-2.5 py-1 rounded-lg transition">
                    Pilih Semua
                </button>
                <button type="button" onclick="selectAllPermissions(false)" class="text-xs font-semibold bg-stone-100 hover:bg-stone-200 text-stone-700 px-2.5 py-1 rounded-lg transition">
                    Kosongkan
                </button>
            </div>
        </div>

        {{-- Preset Akses Cepat --}}
        <div class="bg-stone-50 rounded-xl p-3 border border-stone-200/80">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 mb-2">Template Akses Cepat:</div>
            <div class="flex flex-wrap gap-2">
                @foreach ($presets as $presetKey => $preset)
                    <button type="button"
                            onclick='applyPreset(@json($preset["permissions"]))'
                            class="text-xs font-medium bg-white hover:bg-orange-50 hover:text-orange-700 hover:border-orange-300 text-stone-700 border border-stone-200 px-3 py-1.5 rounded-lg transition">
                        {{ $preset['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        @error('permissions')
            <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-xs font-semibold text-red-700">
                {{ $message }}
            </div>
        @enderror

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($modules as $key => $module)
                <label class="permission-card flex items-start gap-3 p-3.5 rounded-xl border border-stone-200 hover:border-orange-300 hover:bg-orange-50/30 cursor-pointer transition">
                    <input type="checkbox"
                           name="permissions[]"
                           value="{{ $key }}"
                           @checked(in_array($key, $selectedPermissions, true))
                           class="permission-checkbox mt-0.5 w-4 h-4 rounded text-orange-600 focus:ring-orange-500 shrink-0">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-stone-900">{{ $module['label'] }}</div>
                        <div class="text-xs text-stone-500 mt-0.5 leading-relaxed">{{ $module['description'] }}</div>
                    </div>
                </label>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
    function selectAllPermissions(checked) {
        document.querySelectorAll('.permission-checkbox').forEach((checkbox) => {
            checkbox.checked = checked;
        });
    }

    function applyPreset(allowedKeys) {
        document.querySelectorAll('.permission-checkbox').forEach((checkbox) => {
            checkbox.checked = allowedKeys.includes(checkbox.value);
        });
    }
</script>
@endpush
