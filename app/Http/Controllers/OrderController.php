<?php

namespace App\Http\Controllers;

use App\Exports\OrderSpreadsheetExport;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Package;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $channel = $request->string('channel')->toString();
        $source = $request->string('source')->toString();
        $status = $request->string('status')->toString();
        $orders = $this->filteredOrders($request)->paginate(15)->withQueryString();

        // Payment status filter in-memory if requested (since it's a computed property)
        $payFilter = $request->string('pay')->toString();
        if (in_array($payFilter, ['lunas', 'dp', 'belum_bayar'], true)) {
            // Note: could also be filtered at DB level if needed
        }

        // Quick stats
        $totalOrders = Order::active()->count();
        $offlineCount = Order::active()->whereIn('source', ['datang_langsung', 'telepon', 'pelanggan_tetap'])->count();
        $onlineCount = Order::active()->whereIn('source', ['whatsapp', 'lainnya'])->count();
        $activePending = Order::active()->where('status', '!=', 'selesai')->count();

        return view('orders.index', [
            'orders' => $orders,
            'channel' => $channel,
            'source' => $source,
            'status' => $status,
            'sources' => Order::SOURCES,
            'statuses' => Order::STATUSES,
            'totalOrders' => $totalOrders,
            'offlineCount' => $offlineCount,
            'onlineCount' => $onlineCount,
            'activePending' => $activePending,
        ]);
    }

    public function exportXlsx(Request $request, OrderSpreadsheetExport $spreadsheetExport): StreamedResponse
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $orders = $this->filteredOrders($request)
            ->with(['items', 'payments'])
            ->get();

        $from = $request->string('from')->toString() ?: 'semua';
        $to = $request->string('to')->toString() ?: 'semua';
        $periodDescription = "Periode tanggal acara: {$from} s/d {$to}";

        return $spreadsheetExport->download(
            $orders,
            $periodDescription,
            "rekap-pesanan-{$from}-sd-{$to}.xlsx",
        );
    }

    private function filteredOrders(Request $request): Builder
    {
        $query = Order::with(['customer'])->withSum('payments', 'amount');

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('event_location', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $channel = $request->string('channel')->toString();
        if ($channel === 'offline') {
            $query->whereIn('source', ['datang_langsung', 'telepon', 'pelanggan_tetap']);
        } elseif ($channel === 'online') {
            $query->whereIn('source', ['whatsapp', 'lainnya']);
        }

        if ($source = $request->string('source')->toString()) {
            if (array_key_exists($source, Order::SOURCES)) {
                $query->where('source', $source);
            }
        }

        if ($status = $request->string('status')->toString()) {
            if (array_key_exists($status, Order::STATUSES)) {
                $query->where('status', $status);
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('event_date', '>=', $from);
        }
        if ($to = $request->string('to')->toString()) {
            $query->whereDate('event_date', '<=', $to);
        }

        $sort = $request->string('sort', 'event_date_desc')->toString();
        match ($sort) {
            'event_date_asc' => $query->orderBy('event_date', 'asc'),
            'created_at_desc' => $query->latest('id'),
            'total_desc' => $query->orderByDesc('total_amount'),
            default => $query->orderByDesc('event_date')->latest('id'),
        };

        return $query;
    }

    public function create(Request $request): View
    {
        $customers = Customer::orderBy('name')->get();
        $menus = Menu::where('is_active', true)->orderBy('category')->orderBy('name')->get();
        $packages = Package::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('orders.create', [
            'customers' => $customers,
            'menus' => $menus,
            'packages' => $packages,
            'sources' => Order::SOURCES,
            'paymentMethods' => Payment::METHODS,
            'isWedding' => $request->boolean('wedding'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeSubmittedPackageMenuOptions($request);

        $rules = [
            'customer_mode' => 'required|in:existing,new',
            'customer_id' => 'required_if:customer_mode,existing|nullable|exists:customers,id',
            'new_customer_name' => 'required_if:customer_mode,new|nullable|string|max:255',
            'new_customer_phone' => 'nullable|string|max:30',
            'new_customer_type' => 'nullable|in:perorangan,instansi',
            'new_customer_address' => 'nullable|string',
            'is_wedding' => ['nullable', 'boolean'],
            'bride_name' => ['exclude_unless:is_wedding,1', 'required', 'string', 'max:100'],
            'groom_name' => ['exclude_unless:is_wedding,1', 'required', 'string', 'max:100'],

            'source' => 'required|in:'.implode(',', array_keys(Order::SOURCES)),
            'order_date' => 'required|date',
            'event_date' => 'required|date',
            'event_end_date' => 'nullable|date|after_or_equal:event_date',
            'event_location' => 'required|string|max:255',
            'event_schedule' => 'nullable|string|max:2000',
            'participant_count' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
            'fee_amount' => 'nullable|integer|min:0',
            'ongkir_amount' => 'nullable|integer|min:0',

            'items' => 'required|array|min:1',
            'items.*' => 'required|array:type,id,price,qty,service_label,service_date,service_time,menu_options',
            'items.*.type' => 'required|in:menu,package',
            'items.*.id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.service_label' => 'nullable|string|max:100',
            'items.*.service_date' => 'nullable|date',
            'items.*.service_time' => 'nullable|date_format:H:i',
            'items.*.menu_options' => 'nullable|array',

            // Pembayaran langsung (misal DP Tunai di tempat)
            'record_payment' => 'nullable|boolean',
            'payment_amount' => 'exclude_unless:record_payment,1|nullable|numeric|min:1',
            'payment_method' => 'exclude_unless:record_payment,1|nullable|in:'.implode(',', array_keys(Payment::METHODS)),
            'payment_notes' => 'nullable|string|max:255',
            'payment_proof' => 'exclude_unless:record_payment,1|nullable|file|mimes:jpg,jpeg,png,pdf|extensions:jpg,jpeg,png,pdf|max:5120',
        ];

        $items = $request->input('items');
        $packageIds = collect(is_array($items) ? $items : [])
            ->filter(fn ($itemData) => is_array($itemData)
                && ($itemData['type'] ?? null) === 'package'
                && is_numeric($itemData['id'] ?? null))
            ->pluck('id')
            ->unique();
        $packageOptions = Package::whereIn('id', $packageIds)
            ->get()
            ->keyBy('id');

        foreach (is_array($items) ? $items : [] as $index => $itemData) {
            if (is_array($itemData) && in_array($itemData['type'] ?? null, ['menu', 'package'], true)) {
                $table = $itemData['type'] === 'menu' ? 'menus' : 'packages';
                $rules["items.{$index}.id"][] = Rule::exists($table, 'id')->where('is_active', true);

                if ($itemData['type'] === 'menu') {
                    $rules["items.{$index}.menu_options"] = 'prohibited';
                } else {
                    $availableMenuOptions = $packageOptions->get((int) ($itemData['id'] ?? 0))
                        ?->menu_options ?? [];

                    if ($availableMenuOptions !== []) {
                        $rules["items.{$index}.menu_options"] = 'required|array|min:1';
                        $rules["items.{$index}.menu_options.*"] = [
                            'required',
                            'string',
                            'distinct',
                            Rule::in($availableMenuOptions),
                        ];
                    } else {
                        $rules["items.{$index}.menu_options"] = 'prohibited';
                    }
                }
            }
        }

        $validated = $request->validate($rules, [
            'items.*.id.exists' => 'Menu atau paket yang dipilih tidak tersedia atau sudah tidak aktif.',
            'items.*.menu_options.required' => 'Pilih minimal satu menu yang tercantum pada paket ini.',
            'items.*.menu_options.*.in' => 'Pilihan menu harus berasal dari isi paket yang dipilih.',
            'items.*.menu_options.*.distinct' => 'Menu yang sama tidak dapat dipilih lebih dari satu kali.',
        ]);

        $paymentProofPath = null;
        if ($request->boolean('record_payment') && ! empty($validated['payment_amount']) && $request->hasFile('payment_proof')) {
            $paymentProofPath = $request->file('payment_proof')->store('payment-proofs', 'local');
            if ($paymentProofPath === false) {
                throw new \RuntimeException('Unable to store payment proof.');
            }
        }

        $transactionCommitted = false;
        try {
            $order = DB::transaction(function () use ($validated, $request, $paymentProofPath) {
                $menuIds = collect($validated['items'])
                    ->where('type', 'menu')
                    ->pluck('id')
                    ->unique();
                $packageIds = collect($validated['items'])
                    ->where('type', 'package')
                    ->pluck('id')
                    ->unique();

                $menus = Menu::whereIn('id', $menuIds)->where('is_active', true)->get()->keyBy('id');
                $packages = Package::whereIn('id', $packageIds)
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('id');

                // Customer resolution
                if ($validated['customer_mode'] === 'new') {
                    $customer = Customer::create([
                        'name' => $validated['new_customer_name'],
                        'phone' => $validated['new_customer_phone'],
                        'type' => $validated['new_customer_type'] ?? 'perorangan',
                        'address' => $validated['new_customer_address'],
                    ]);
                    $customerId = $customer->id;
                } else {
                    $customerId = $validated['customer_id'];
                }

                // Create Order
                $order = Order::create([
                    'customer_id' => $customerId,
                    'source' => $validated['source'],
                    'order_date' => $validated['order_date'],
                    'event_date' => $validated['event_date'],
                    'event_end_date' => $validated['event_end_date'] ?? null,
                    'event_location' => $validated['event_location'],
                    'event_schedule' => $validated['event_schedule'] ?? null,
                    'participant_count' => $validated['participant_count'] ?? null,
                    'status' => 'baru',
                    'notes' => $validated['notes'] ?? null,
                    'payment_notes' => $validated['payment_notes'] ?? null,
                    'total_amount' => 0,
                ]);

                if ($request->boolean('is_wedding')) {
                    $weddingEvent = $order->weddingEvent()->create([
                        'bride_name' => $validated['bride_name'],
                        'groom_name' => $validated['groom_name'],
                    ]);
                    $weddingEvent->createInitialPreparationTasks($order);
                }

                // Create Items
                $total = 0;
                foreach ($validated['items'] as $itemData) {
                    $isMenu = $itemData['type'] === 'menu';
                    $sellable = $isMenu
                        ? $menus->get($itemData['id'])
                        : $packages->get($itemData['id']);

                    if (! $sellable) {
                        throw ValidationException::withMessages([
                            'items' => 'Salah satu menu atau paket sudah tidak tersedia. Silakan muat ulang halaman.',
                        ]);
                    }

                    $price = (int) $sellable->price;
                    $qty = (int) $itemData['qty'];
                    $subtotal = $price * $qty;
                    $total += $subtotal;
                    $selectedMenuNames = null;
                    $selectedMenuGroups = [];

                    if (! $isMenu && ! empty($itemData['menu_options'])) {
                        $selectedMenuNames = $itemData['menu_options'];
                        foreach ($selectedMenuNames as $selectedMenuName) {
                            if (! in_array($selectedMenuName, $sellable->menu_options, true)) {
                                throw ValidationException::withMessages([
                                    'items' => 'Salah satu menu pilihan sudah tidak tersedia pada paket ini. Silakan muat ulang halaman.',
                                ]);
                            }
                        }
                        $selectedMenuGroups = $sellable->selectedMenuGroups($selectedMenuNames);
                    }

                    $order->items()->create([
                        'menu_id' => $isMenu ? $itemData['id'] : null,
                        'package_id' => ! $isMenu ? $itemData['id'] : null,
                        'item_name' => $sellable->name,
                        'item_description' => $isMenu ? $sellable->category : $sellable->description,
                        'unit_price' => $price,
                        'quantity' => $qty,
                        'subtotal' => $subtotal,
                        'service_label' => $itemData['service_label'] ?? null,
                        'service_date' => ($itemData['service_date'] ?? null) ?: $validated['event_date'],
                        'service_time' => $itemData['service_time'] ?? null,
                        'selected_menu_names' => $selectedMenuNames,
                        'selected_menu_groups' => $selectedMenuGroups !== [] ? $selectedMenuGroups : null,
                    ]);
                }

                $feeAmount = (int) ($validated['fee_amount'] ?? 0);
                $ongkirAmount = (int) ($validated['ongkir_amount'] ?? 0);

                if ($feeAmount > $total) {
                    throw ValidationException::withMessages([
                        'fee_amount' => 'Potongan fee tidak boleh melebihi subtotal item.',
                    ]);
                }

                $totalAfterAdjustments = $total - $feeAmount + $ongkirAmount;
                $order->update([
                    'fee_amount' => $feeAmount,
                    'ongkir_amount' => $ongkirAmount,
                    'total_amount' => $totalAfterAdjustments,
                ]);

                // Handle immediate payment (DP / Tunai saat buat pesanan)
                if ($request->boolean('record_payment') && ! empty($validated['payment_amount'])) {
                    $paidAmount = (int) $validated['payment_amount'];
                    $type = $paidAmount >= $totalAfterAdjustments ? 'pelunasan' : 'dp';

                    $order->payments()->create([
                        'type' => $type,
                        'amount' => $paidAmount,
                        'paid_at' => $validated['order_date'],
                        'method' => $validated['payment_method'] ?? 'tunai',
                        'notes' => $validated['payment_notes'] ?? null,
                        'proof_path' => $paymentProofPath,
                    ]);

                    if ($order->status === 'baru') {
                        $order->update(['status' => 'dikonfirmasi']);
                    }
                }

                return $order;
            });
            $transactionCommitted = true;
        } finally {
            if (! $transactionCommitted && $paymentProofPath !== null) {
                Storage::disk('local')->delete($paymentProofPath);
            }
        }

        if ($request->boolean('is_wedding')) {
            return redirect()->route('weddings.show', $order->weddingEvent)
                ->with('success', "Order wedding {$order->order_number} berhasil dibuat. Silakan lengkapi leader divisi dan checklist persiapan.");
        }

        return redirect()->route('orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat!");
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'items', 'payments']);
        $order->loadSum('payments', 'amount');

        return view('orders.show', [
            'order' => $order,
            'paymentMethods' => Payment::METHODS,
            'paymentTypes' => Payment::TYPES,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function edit(Order $order)
    {
        $order->load(['customer', 'items']);
        $customers = Customer::orderBy('name')->get();
        $menuIds = $order->items->pluck('menu_id')->filter()->all();
        $packageIds = $order->items->pluck('package_id')->filter()->all();
        $menus = Menu::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $menuIds))
            ->orderBy('category')
            ->orderBy('name')
            ->get();
        $packages = Package::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $packageIds))
            ->orderBy('name')
            ->get();
        $items = $order->items->map(fn (OrderItem $item): array => [
            'item_id' => $item->id,
            'type' => $item->menu_id !== null ? 'menu' : ($item->package_id !== null ? 'package' : 'custom'),
            'id' => $item->menu_id ?? $item->package_id,
            'item_name' => $item->item_name,
            'item_description' => $item->item_description,
            'unit_price' => $item->unit_price,
            'qty' => $item->quantity,
            'service_label' => $item->service_label,
            'service_date' => $item->service_date?->format('Y-m-d'),
            'service_time' => $item->service_time ? substr($item->service_time, 0, 5) : null,
            'menu_options' => $item->selected_menu_names ?? [],
        ])->all();
        $originalItems = $order->items->mapWithKeys(fn (OrderItem $item): array => [
            $item->id => [
                'package_id' => $item->package_id,
                'menu_options' => $item->selected_menu_names ?? [],
            ],
        ])->all();

        return view('orders.edit', [
            'order' => $order,
            'customers' => $customers,
            'menus' => $menus,
            'packages' => $packages,
            'items' => $items,
            'originalItems' => $originalItems,
            'sources' => Order::SOURCES,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $this->normalizeSubmittedPackageMenuOptions($request);

        $currentItems = $order->items()->get()->keyBy('id');
        $submittedItems = $request->input('items', []);
        $packageIds = collect(is_array($submittedItems) ? $submittedItems : [])
            ->filter(fn ($itemData) => is_array($itemData)
                && ($itemData['type'] ?? null) === 'package'
                && is_numeric($itemData['id'] ?? null))
            ->pluck('id')
            ->unique();
        $availablePackages = Package::whereIn('id', $packageIds)->get()->keyBy('id');

        $rules = [
            'customer_id' => 'required|exists:customers,id',
            'source' => 'required|in:'.implode(',', array_keys(Order::SOURCES)),
            'order_date' => 'required|date',
            'event_date' => 'required|date',
            'event_end_date' => 'nullable|date|after_or_equal:event_date',
            'event_location' => 'required|string|max:255',
            'event_schedule' => 'nullable|string|max:2000',
            'participant_count' => 'nullable|integer|min:1',
            'status' => 'required|in:'.implode(',', array_keys(Order::STATUSES)),
            'notes' => 'nullable|string',
            'payment_notes' => 'nullable|string|max:255',
            'fee_amount' => 'nullable|integer|min:0',
            'ongkir_amount' => 'nullable|integer|min:0',
            'items' => 'required|array|min:1',
            'items.*' => 'required|array:item_id,type,id,item_name,item_description,unit_price,qty,service_label,service_date,service_time,menu_options',
            'items.*.item_id' => ['nullable', 'integer', Rule::exists('order_items', 'id')->where('order_id', $order->id)],
            'items.*.type' => 'required|in:menu,package,custom',
            'items.*.id' => 'nullable|integer',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.item_description' => 'nullable|string',
            'items.*.unit_price' => 'required|integer|min:0',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.service_label' => 'nullable|string|max:100',
            'items.*.service_date' => 'nullable|date',
            'items.*.service_time' => 'nullable|date_format:H:i',
            'items.*.menu_options' => 'nullable|array',
        ];

        $seenItemIds = [];

        foreach (is_array($submittedItems) ? $submittedItems : [] as $index => $itemData) {
            if (! is_array($itemData) || ! in_array($itemData['type'] ?? null, ['menu', 'package', 'custom'], true)) {
                continue;
            }

            if (! empty($itemData['item_id']) && is_numeric($itemData['item_id'])) {
                $itemId = (int) $itemData['item_id'];

                if (in_array($itemId, $seenItemIds, true)) {
                    $rules["items.{$index}.item_id"] = 'prohibited';
                } else {
                    $seenItemIds[] = $itemId;
                }
            }

            if ($itemData['type'] === 'custom') {
                $rules["items.{$index}.id"] = 'prohibited';
                $rules["items.{$index}.menu_options"] = 'prohibited';

                continue;
            }

            $existingItem = $currentItems->get((int) ($itemData['item_id'] ?? 0));
            $table = $itemData['type'] === 'menu' ? 'menus' : 'packages';
            $sameCatalogEntry = $existingItem !== null
                && (($itemData['type'] === 'menu' && (int) $existingItem->menu_id === (int) ($itemData['id'] ?? 0))
                    || ($itemData['type'] === 'package' && (int) $existingItem->package_id === (int) ($itemData['id'] ?? 0)));
            $catalogRule = Rule::exists($table, 'id');

            if (! $sameCatalogEntry) {
                $catalogRule->where('is_active', true);
            }

            $rules["items.{$index}.id"] = ['required', 'integer', $catalogRule];

            if ($itemData['type'] === 'menu') {
                $rules["items.{$index}.menu_options"] = 'prohibited';

                continue;
            }

            $availableMenuOptions = $availablePackages->get((int) ($itemData['id'] ?? 0))
                ?->menu_options ?? [];

            if ($sameCatalogEntry) {
                $availableMenuOptions = array_values(array_unique([
                    ...$availableMenuOptions,
                    ...array_map(
                        static fn (string $menu): string => Package::normalizeMenuOption($menu),
                        $existingItem->selected_menu_names ?? []
                    ),
                ]));
            }

            if ($availableMenuOptions !== []) {
                $rules["items.{$index}.menu_options"] = 'required|array|min:1';
                $rules["items.{$index}.menu_options.*"] = [
                    'required',
                    'string',
                    'distinct',
                    Rule::in($availableMenuOptions),
                ];
            } else {
                $rules["items.{$index}.menu_options"] = 'prohibited';
            }
        }

        $validated = $request->validate($rules, [
            'items.*.item_id.exists' => 'Salah satu rincian item bukan bagian dari pesanan ini.',
            'items.*.id.exists' => 'Menu atau paket yang dipilih tidak tersedia atau sudah tidak aktif.',
            'items.*.menu_options.required' => 'Pilih minimal satu menu yang tercantum pada paket ini.',
            'items.*.menu_options.*.in' => 'Pilihan menu harus berasal dari isi paket yang dipilih.',
            'items.*.menu_options.*.distinct' => 'Menu yang sama tidak dapat dipilih lebih dari satu kali.',
        ]);

        DB::transaction(function () use ($validated, $order, $currentItems): void {
            $menuIds = collect($validated['items'])
                ->where('type', 'menu')
                ->pluck('id')
                ->unique();
            $packageIds = collect($validated['items'])
                ->where('type', 'package')
                ->pluck('id')
                ->unique();
            $menus = Menu::whereIn('id', $menuIds)->get()->keyBy('id');
            $packages = Package::whereIn('id', $packageIds)->get()->keyBy('id');
            $retainedItemIds = [];
            $total = 0;

            foreach ($validated['items'] as $index => $itemData) {
                $existingItem = ! empty($itemData['item_id'])
                    ? $currentItems->get((int) $itemData['item_id'])
                    : null;
                $isMenu = $itemData['type'] === 'menu';
                $isPackage = $itemData['type'] === 'package';
                $sellable = $isMenu
                    ? $menus->get((int) $itemData['id'])
                    : ($isPackage ? $packages->get((int) $itemData['id']) : null);
                $sameCatalogEntry = $existingItem !== null
                    && (($isMenu && (int) $existingItem->menu_id === (int) ($itemData['id'] ?? 0))
                        || ($isPackage && (int) $existingItem->package_id === (int) ($itemData['id'] ?? 0)));

                if (($isMenu || $isPackage) && (! $sellable || (! $sellable->is_active && ! $sameCatalogEntry))) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id" => 'Menu atau paket yang dipilih tidak tersedia. Silakan muat ulang halaman.',
                    ]);
                }

                $selectedMenuNames = $isPackage && ! empty($itemData['menu_options'])
                    ? $itemData['menu_options']
                    : null;
                $selectedMenuGroups = $isPackage && $selectedMenuNames !== null
                    ? $sellable->selectedMenuGroups($selectedMenuNames)
                    : [];

                if ($isPackage && $selectedMenuNames !== null) {
                    $availableMenuOptions = $sellable->menu_options;

                    if ($sameCatalogEntry) {
                        $availableMenuOptions = array_merge(
                            $availableMenuOptions,
                            array_map(
                                static fn (string $menu): string => Package::normalizeMenuOption($menu),
                                $existingItem->selected_menu_names ?? []
                            )
                        );
                    }

                    foreach ($selectedMenuNames as $selectedMenuName) {
                        if (! in_array($selectedMenuName, $availableMenuOptions, true)) {
                            throw ValidationException::withMessages([
                                "items.{$index}.menu_options" => 'Pilihan menu paket sudah berubah. Silakan muat ulang halaman.',
                            ]);
                        }
                    }
                }

                $quantity = (int) $itemData['qty'];
                $unitPrice = (int) $itemData['unit_price'];
                $subtotal = $unitPrice * $quantity;
                $total += $subtotal;
                $attributes = [
                    'menu_id' => $isMenu ? $sellable->id : null,
                    'package_id' => $isPackage ? $sellable->id : null,
                    'item_name' => $itemData['item_name'],
                    'item_description' => $itemData['item_description'] ?? null,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                    'service_label' => $itemData['service_label'] ?? null,
                    'service_date' => $itemData['service_date'] ?? null,
                    'service_time' => $itemData['service_time'] ?? null,
                    'selected_menu_names' => $selectedMenuNames,
                    'selected_menu_groups' => $selectedMenuGroups !== [] ? $selectedMenuGroups : null,
                ];

                if ($existingItem !== null) {
                    $existingItem->update($attributes);
                    $retainedItemIds[] = $existingItem->id;
                } else {
                    $newItem = $order->items()->create($attributes);
                    $retainedItemIds[] = $newItem->id;
                }
            }

            $feeAmount = (int) ($validated['fee_amount'] ?? 0);
            $ongkirAmount = (int) ($validated['ongkir_amount'] ?? 0);

            if ($feeAmount > $total) {
                throw ValidationException::withMessages([
                    'fee_amount' => 'Potongan fee tidak boleh melebihi subtotal item.',
                ]);
            }

            $order->items()->whereNotIn('id', $retainedItemIds)->delete();
            $order->update([
                'customer_id' => $validated['customer_id'],
                'source' => $validated['source'],
                'order_date' => $validated['order_date'],
                'event_date' => $validated['event_date'],
                'event_end_date' => $validated['event_end_date'] ?? null,
                'event_location' => $validated['event_location'],
                'event_schedule' => $validated['event_schedule'] ?? null,
                'participant_count' => $validated['participant_count'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'payment_notes' => $validated['payment_notes'] ?? null,
                'fee_amount' => $feeAmount,
                'ongkir_amount' => $ongkirAmount,
                'total_amount' => $total - $feeAmount + $ongkirAmount,
            ]);
        });

        return redirect()->route('orders.index')
            ->with('success', "Pesanan {$order->order_number} berhasil diperbarui.");
    }

    private function normalizeSubmittedPackageMenuOptions(Request $request): void
    {
        $items = $request->input('items');

        if (! is_array($items)) {
            return;
        }

        foreach ($items as $index => $item) {
            if (! is_array($item) || ! is_array($item['menu_options'] ?? null)) {
                continue;
            }

            $items[$index]['menu_options'] = array_map(
                static fn (mixed $menu): mixed => is_string($menu)
                    ? Package::normalizeMenuOption($menu)
                    : $menu,
                $item['menu_options']
            );
        }

        $request->merge(['items' => $items]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(Order::STATUSES)),
        ]);

        $order->update(['status' => $validated['status']]);

        return redirect()->route('orders.index')
            ->with('success', 'Status pesanan diubah menjadi: '.Order::STATUSES[$validated['status']]);
    }

    public function invoice(Order $order): Response
    {
        $order->load(['customer', 'items', 'payments']);
        $order->loadSum('payments', 'amount');

        $logoPath = public_path('images/yans-catering-logo.jpg');
        $logoContents = file_get_contents($logoPath);

        if ($logoContents === false) {
            throw new \RuntimeException("Unable to read invoice logo at {$logoPath}.");
        }

        return Pdf::loadView('orders.invoice', [
            'order' => $order,
            'logoDataUri' => 'data:image/jpeg;base64,'.base64_encode($logoContents),
        ])
            ->setPaper('a4', 'portrait')
            ->download("invoice-{$order->order_number}.pdf");
    }

    public function destroy(Order $order)
    {
        $orderNumber = $order->order_number;
        $proofPaths = $order->payments()->whereNotNull('proof_path')->pluck('proof_path');
        $order->delete();

        if ($proofPaths->isNotEmpty()) {
            Storage::disk('local')->delete($proofPaths->all());
        }

        return redirect()->route('orders.index')
            ->with('success', "Pesanan {$orderNumber} berhasil dihapus.");
    }
}
