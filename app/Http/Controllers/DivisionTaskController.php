<?php

namespace App\Http\Controllers;

use App\Models\DivisionTask;
use App\Models\DivisionTaskItem;
use App\Models\Order;
use App\Models\User;
use App\Models\WeddingDivisionAssignment;
use App\Models\WeddingInventoryItem;
use App\Models\WeddingTask;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DivisionTaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $isAdmin = $user->isAdmin();

        $query = DivisionTask::query()
            ->with([
                'assignedUser:id,name,division_name,email',
                'order.customer:id,name',
                'updater:id,name',
                'items' => fn ($q) => $q->orderBy('id'),
            ])
            ->withCount('items')
            ->withCount([
                'items as prepared_items_count' => fn (Builder $q): Builder => $q->where('is_prepared', true),
            ]);

        if (! $isAdmin) {
            $query->where('assigned_user_id', $user->id);
        } elseif ($divisionId = $request->integer('division_id')) {
            $query->where('assigned_user_id', $divisionId);
        }

        $status = $request->string('status')->toString();
        if ($status !== '' && array_key_exists($status, DivisionTask::STATUSES)) {
            $query->where('status', $status);
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('division_notes', 'like', "%{$search}%")
                    ->orWhereHas('order', function (Builder $orderQuery) use ($search): void {
                        $orderQuery->where('order_number', 'like', "%{$search}%")
                            ->orWhere('event_location', 'like', "%{$search}%")
                            ->orWhereHas('customer', fn (Builder $cust) => $cust->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        $tasks = $query
            ->orderByRaw("CASE status WHEN 'berjalan' THEN 1 WHEN 'belum_mulai' THEN 2 WHEN 'selesai' THEN 3 ELSE 4 END")
            ->orderBy('due_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $statsQuery = DivisionTask::query();
        if (! $isAdmin) {
            $statsQuery->where('assigned_user_id', $user->id);
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'belum_mulai' => (clone $statsQuery)->where('status', DivisionTask::STATUS_NOT_STARTED)->count(),
            'berjalan' => (clone $statsQuery)->where('status', DivisionTask::STATUS_IN_PROGRESS)->count(),
            'selesai' => (clone $statsQuery)->where('status', DivisionTask::STATUS_COMPLETED)->count(),
        ];

        $divisionAccounts = $isAdmin
            ? User::query()
                ->where('role', User::ROLE_DIVISION)
                ->withCount([
                    'assignedTasks',
                    'assignedTasks as completed_tasks_count' => fn (Builder $q): Builder => $q->where('status', DivisionTask::STATUS_COMPLETED),
                ])
                ->orderByDesc('is_active')
                ->orderBy('division_name')
                ->orderBy('name')
                ->get()
            : collect();

        [$weddingTasks, $weddingInventoryGroups] = $isAdmin
            ? [collect(), collect()]
            : $this->weddingAssignmentsForDivision($user);

        return view('tasks.index', [
            'isAdmin' => $isAdmin,
            'tasks' => $tasks,
            'stats' => $stats,
            'statuses' => DivisionTask::STATUSES,
            'selectedStatus' => $status,
            'selectedDivisionId' => $request->integer('division_id'),
            'divisionAccounts' => $divisionAccounts,
            'weddingTasks' => $weddingTasks,
            'weddingInventoryGroups' => $weddingInventoryGroups,
        ]);
    }

    public function create(Request $request): View
    {
        $this->ensureAdmin($request);

        $divisionAccounts = User::query()
            ->where('role', User::ROLE_DIVISION)
            ->orderByDesc('is_active')
            ->orderBy('division_name')
            ->orderBy('name')
            ->get();

        $orders = Order::query()
            ->active()
            ->with('customer:id,name')
            ->orderByDesc('event_date')
            ->limit(60)
            ->get();

        return view('tasks.create', [
            'divisionAccounts' => $divisionAccounts,
            'orders' => $orders,
            'selectedDivisionId' => $request->integer('division_id'),
            'selectedOrderId' => $request->integer('order_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->ensureAdmin($request);

        $validated = $request->validate($this->taskRules(), $this->taskMessages());
        $parsedItems = $this->parseItemsText($validated['items_text'] ?? '');

        $task = DB::transaction(function () use ($validated, $user, $parsedItems): DivisionTask {
            $task = DivisionTask::create([
                'assigned_user_id' => $validated['assigned_user_id'],
                'created_by' => $user->id,
                'order_id' => ! empty($validated['order_id']) ? $validated['order_id'] : null,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'status' => DivisionTask::STATUS_NOT_STARTED,
            ]);

            if ($parsedItems !== []) {
                $task->items()->createMany($parsedItems);
            }

            return $task;
        });

        $task->load('assignedUser');
        $divisionLabel = $task->assignedUser?->division_name ?: $task->assignedUser?->name;

        return redirect()->route('tasks.show', $task)
            ->with('success', "Tugas berhasil dikirim ke divisi {$divisionLabel}.");
    }

    public function show(Request $request, DivisionTask $divisionTask): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_unless($user->isAdmin() || $divisionTask->assigned_user_id === $user->id, 403);

        $divisionTask->load([
            'assignedUser:id,name,division_name,email',
            'creator:id,name',
            'updater:id,name',
            'order.customer:id,name,phone',
            'items' => fn ($q) => $q->with('preparedByUser:id,name,division_name')->orderBy('id'),
        ]);

        return view('tasks.show', [
            'task' => $divisionTask,
            'isAdmin' => $user->isAdmin(),
            'statuses' => DivisionTask::STATUSES,
        ]);
    }

    public function edit(Request $request, DivisionTask $divisionTask): View
    {
        $this->ensureAdmin($request);

        $divisionAccounts = User::query()
            ->where('role', User::ROLE_DIVISION)
            ->orderByDesc('is_active')
            ->orderBy('division_name')
            ->orderBy('name')
            ->get();

        $orders = Order::query()
            ->active()
            ->with('customer:id,name')
            ->orderByDesc('event_date')
            ->limit(60)
            ->get();

        return view('tasks.edit', [
            'task' => $divisionTask,
            'divisionAccounts' => $divisionAccounts,
            'orders' => $orders,
            'statuses' => DivisionTask::STATUSES,
        ]);
    }

    public function update(Request $request, DivisionTask $divisionTask): RedirectResponse
    {
        $user = $this->ensureAdmin($request);

        $validated = $request->validate([
            ...$this->taskRules(),
            'status' => ['required', Rule::in(array_keys(DivisionTask::STATUSES))],
        ], $this->taskMessages());

        $status = $validated['status'];

        $divisionTask->update([
            'assigned_user_id' => $validated['assigned_user_id'],
            'order_id' => ! empty($validated['order_id']) ? $validated['order_id'] : null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'status' => $status,
            'updated_by' => $user->id,
            'completed_at' => $status === DivisionTask::STATUS_COMPLETED
                ? ($divisionTask->completed_at ?? now())
                : null,
        ]);

        return redirect()->route('tasks.show', $divisionTask)
            ->with('success', 'Tugas divisi berhasil diperbarui.');
    }

    public function destroy(Request $request, DivisionTask $divisionTask): RedirectResponse
    {
        $this->ensureAdmin($request);

        $title = $divisionTask->title;
        $divisionTask->delete();

        return redirect()->route('tasks.index')
            ->with('success', "Tugas \"{$title}\" berhasil dihapus.");
    }

    public function updateProgress(Request $request, DivisionTask $divisionTask): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_unless($user->isAdmin() || $divisionTask->assigned_user_id === $user->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(DivisionTask::STATUSES))],
            'division_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array', 'max:200'],
            'items.*.id' => [
                'required',
                'integer',
                Rule::exists('division_task_items', 'id')->where('division_task_id', $divisionTask->id),
            ],
            'items.*.is_prepared' => ['required', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $divisionTask, $user): void {
            $status = $validated['status'];

            $divisionTask->update([
                'status' => $status,
                'division_notes' => $validated['division_notes'] ?? null,
                'updated_by' => $user->id,
                'completed_at' => $status === DivisionTask::STATUS_COMPLETED ? ($divisionTask->completed_at ?? now()) : null,
            ]);

            if (! empty($validated['items'])) {
                $existingItems = $divisionTask->items()->get()->keyBy('id');

                foreach ($validated['items'] as $itemInput) {
                    /** @var DivisionTaskItem|null $item */
                    $item = $existingItems->get((int) $itemInput['id']);
                    if ($item === null) {
                        continue;
                    }

                    $isPrepared = (bool) $itemInput['is_prepared'];

                    $item->update([
                        'is_prepared' => $isPrepared,
                        'notes' => $itemInput['notes'] ?? null,
                        'prepared_at' => $isPrepared ? ($item->prepared_at ?? now()) : null,
                        'prepared_by' => $isPrepared ? ($item->prepared_by ?? $user->id) : null,
                    ]);
                }
            }
        });

        return redirect()->route('tasks.show', $divisionTask)
            ->with('success', 'Laporan persiapan tugas berhasil disimpan.');
    }

    public function storeItem(Request $request, DivisionTask $divisionTask): RedirectResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:150'],
            'quantity' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $divisionTask->items()->create([
            'item_name' => $validated['item_name'],
            'quantity' => $validated['quantity'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_prepared' => false,
        ]);

        return redirect()->route('tasks.show', $divisionTask)
            ->with('success', "Item \"{$validated['item_name']}\" ditambahkan ke checklist tugas.");
    }

    public function destroyItem(Request $request, DivisionTask $divisionTask, DivisionTaskItem $item): RedirectResponse
    {
        $this->ensureAdmin($request);
        abort_unless($item->division_task_id === $divisionTask->id, 404);

        $item->delete();

        return redirect()->route('tasks.show', $divisionTask)
            ->with('success', 'Item checklist berhasil dihapus.');
    }

    public function toggleWeddingTask(Request $request, WeddingTask $weddingTask): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $weddingTask->loadMissing('division');
        abort_unless($user->isAdmin() || $this->userOwnsWeddingDivision($user, $weddingTask->division), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(WeddingTask::STATUSES))],
        ]);

        $weddingTask->update([
            'status' => $validated['status'],
        ]);

        return back()->with('success', "Status tugas wedding \"{$weddingTask->title}\" diperbarui.");
    }

    public function updateWeddingInventoryBatch(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:wedding_inventory_items,id'],
            'items.*.is_brought' => ['required', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $items = WeddingInventoryItem::query()
            ->with('division')
            ->whereIn('id', array_column($validated['items'], 'id'))
            ->get()
            ->keyBy('id');

        foreach ($validated['items'] as $entry) {
            $inventoryItem = $items->get((int) $entry['id']);
            if ($inventoryItem === null) {
                abort(404);
            }

            if (! $user->isAdmin() && ! $this->userOwnsWeddingDivision($user, $inventoryItem->division)) {
                abort(403);
            }
        }

        DB::transaction(function () use ($validated, $items): void {
            foreach ($validated['items'] as $entry) {
                $inventoryItem = $items->get((int) $entry['id']);
                $inventoryItem?->update([
                    'is_brought' => (bool) $entry['is_brought'],
                    'notes' => $entry['notes'] ?? null,
                ]);
            }
        });

        return back()->with('success', 'Daftar barang persiapan wedding berhasil disimpan.');
    }

    public function offlineSnapshot(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $tasksQuery = DivisionTask::query()
            ->with([
                'assignedUser:id,name,division_name',
                'order.customer:id,name',
                'items' => fn ($q) => $q->orderBy('id'),
            ]);

        if (! $user->isAdmin()) {
            $tasksQuery->where('assigned_user_id', $user->id);
        }

        $tasks = $tasksQuery->latest('id')->limit(100)->get();

        [$weddingTasks, $weddingInventoryGroups] = $user->isAdmin()
            ? [collect(), collect()]
            : $this->weddingAssignmentsForDivision($user);

        $taskUrls = $tasks
            ->map(fn (DivisionTask $task): string => route('tasks.show', $task, false))
            ->prepend(route('tasks.index', [], false))
            ->values()
            ->all();

        return response()->json([
            'user_id' => $user->id,
            'csrf_token' => csrf_token(),
            'server_time' => now()->toIso8601String(),
            'task_urls' => $taskUrls,
            'tasks' => $tasks->map(fn (DivisionTask $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status,
                'division_notes' => $task->division_notes,
                'due_date' => $task->due_date?->toDateString(),
                'items' => $task->items->map(fn (DivisionTaskItem $item): array => [
                    'id' => $item->id,
                    'item_name' => $item->item_name,
                    'quantity' => $item->quantity,
                    'is_prepared' => (bool) $item->is_prepared,
                    'notes' => $item->notes,
                ])->values()->all(),
            ])->values()->all(),
            'wedding_tasks' => $weddingTasks->map(fn (WeddingTask $wTask): array => [
                'id' => $wTask->id,
                'title' => $wTask->title,
                'status' => $wTask->status,
            ])->values()->all(),
            'wedding_inventory_items' => $weddingInventoryGroups->flatten(1)->map(fn (WeddingInventoryItem $inv): array => [
                'id' => $inv->id,
                'item_name' => $inv->item_name,
                'is_brought' => (bool) $inv->is_brought,
                'notes' => $inv->notes,
            ])->values()->all(),
        ]);
    }

    public function offlineSync(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'operations' => ['required', 'array', 'min:1', 'max:100'],
            'operations.*.client_op_id' => ['required', 'string', 'max:100'],
            'operations.*.type' => ['required', Rule::in(['division_task_progress', 'wedding_task_status', 'wedding_inventory_batch'])],
            'operations.*.queued_at' => ['nullable', 'date'],
            'operations.*.payload' => ['required', 'array'],
        ]);

        $syncedOpIds = [];

        DB::transaction(function () use ($validated, $user, &$syncedOpIds): void {
            foreach ($validated['operations'] as $operation) {
                $queuedAt = ! empty($operation['queued_at'])
                    ? Carbon::parse($operation['queued_at'])
                    : now();
                if ($queuedAt->greaterThan(now())) {
                    $queuedAt = now();
                }

                $payload = $operation['payload'];

                match ($operation['type']) {
                    'division_task_progress' => $this->applyOfflineDivisionTaskProgress($user, $payload, $queuedAt),
                    'wedding_task_status' => $this->applyOfflineWeddingTaskStatus($user, $payload),
                    'wedding_inventory_batch' => $this->applyOfflineWeddingInventoryBatch($user, $payload),
                };

                $syncedOpIds[] = $operation['client_op_id'];
            }
        });

        return response()->json([
            'ok' => true,
            'synced_op_ids' => $syncedOpIds,
            'synced_count' => count($syncedOpIds),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOfflineDivisionTaskProgress(User $user, array $payload, Carbon $queuedAt): void
    {
        $data = Validator::make($payload, [
            'task_id' => ['required', 'integer', 'exists:division_tasks,id'],
            'status' => ['required', Rule::in(array_keys(DivisionTask::STATUSES))],
            'division_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array', 'max:200'],
            'items.*.id' => ['required', 'integer'],
            'items.*.is_prepared' => ['required', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $divisionTask = DivisionTask::query()->with('items')->findOrFail($data['task_id']);
        abort_unless($user->isAdmin() || $divisionTask->assigned_user_id === $user->id, 403);

        $status = $data['status'];
        $divisionTask->update([
            'status' => $status,
            'division_notes' => $data['division_notes'] ?? null,
            'updated_by' => $user->id,
            'completed_at' => $status === DivisionTask::STATUS_COMPLETED
                ? ($divisionTask->completed_at ?? $queuedAt)
                : null,
        ]);

        if (! empty($data['items'])) {
            $existingItems = $divisionTask->items->keyBy('id');

            foreach ($data['items'] as $itemInput) {
                /** @var DivisionTaskItem|null $item */
                $item = $existingItems->get((int) $itemInput['id']);
                if ($item === null) {
                    continue;
                }

                $isPrepared = (bool) $itemInput['is_prepared'];

                $item->update([
                    'is_prepared' => $isPrepared,
                    'notes' => $itemInput['notes'] ?? null,
                    'prepared_at' => $isPrepared ? ($item->prepared_at ?? $queuedAt) : null,
                    'prepared_by' => $isPrepared ? ($item->prepared_by ?? $user->id) : null,
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOfflineWeddingTaskStatus(User $user, array $payload): void
    {
        $data = Validator::make($payload, [
            'wedding_task_id' => ['required', 'integer', 'exists:wedding_tasks,id'],
            'status' => ['required', Rule::in(array_keys(WeddingTask::STATUSES))],
        ])->validate();

        $weddingTask = WeddingTask::query()->with('division')->findOrFail($data['wedding_task_id']);
        abort_unless($user->isAdmin() || $this->userOwnsWeddingDivision($user, $weddingTask->division), 403);

        $weddingTask->update([
            'status' => $data['status'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOfflineWeddingInventoryBatch(User $user, array $payload): void
    {
        $data = Validator::make($payload, [
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:wedding_inventory_items,id'],
            'items.*.is_brought' => ['required', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        $items = WeddingInventoryItem::query()
            ->with('division')
            ->whereIn('id', array_column($data['items'], 'id'))
            ->get()
            ->keyBy('id');

        foreach ($data['items'] as $entry) {
            $inventoryItem = $items->get((int) $entry['id']);
            if ($inventoryItem === null) {
                abort(404);
            }

            if (! $user->isAdmin() && ! $this->userOwnsWeddingDivision($user, $inventoryItem->division)) {
                abort(403);
            }

            $inventoryItem->update([
                'is_brought' => (bool) $entry['is_brought'],
                'notes' => $entry['notes'] ?? null,
            ]);
        }
    }

    private function ensureAdmin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);

        return $user;
    }

    /**
     * @return array{0: Collection<int, WeddingTask>, 1: Collection<string, Collection<int, WeddingInventoryItem>>}
     */
    private function weddingAssignmentsForDivision(User $user): array
    {
        $divisionIds = WeddingDivisionAssignment::query()
            ->where('user_id', $user->id)
            ->when($user->division_name, function (Builder $query) use ($user): void {
                $query->orWhere(function (Builder $sub) use ($user): void {
                    $sub->whereNull('user_id')
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $user->division_name)]);
                });
            })
            ->pluck('id');

        if ($divisionIds->isEmpty()) {
            return [collect(), collect()];
        }

        $weddingTasks = WeddingTask::query()
            ->whereIn('division_assignment_id', $divisionIds)
            ->with(['weddingEvent.order.customer', 'division'])
            ->orderByRaw("CASE status WHEN 'berjalan' THEN 1 WHEN 'belum_mulai' THEN 2 WHEN 'selesai' THEN 3 ELSE 4 END")
            ->orderBy('due_date')
            ->get();

        $weddingInventoryGroups = WeddingInventoryItem::query()
            ->whereIn('division_assignment_id', $divisionIds)
            ->with(['weddingEvent.order', 'division'])
            ->orderBy('wedding_event_id')
            ->orderBy('section_name')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (WeddingInventoryItem $item): string => $item->wedding_event_id.'|'.$item->section_name);

        return [$weddingTasks, $weddingInventoryGroups];
    }

    private function userOwnsWeddingDivision(User $user, ?WeddingDivisionAssignment $division): bool
    {
        if ($division === null) {
            return false;
        }

        if ($division->user_id !== null) {
            return $division->user_id === $user->id;
        }

        return $user->division_name !== null
            && mb_strtolower($division->name) === mb_strtolower($user->division_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function taskRules(): array
    {
        return [
            'assigned_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_DIVISION),
            ],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_date' => ['nullable', 'date'],
            'items_text' => ['nullable', 'string', 'max:20000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function taskMessages(): array
    {
        return [
            'assigned_user_id.required' => 'Pilih akun divisi yang ditugaskan.',
            'assigned_user_id.exists' => 'Akun divisi tujuan tidak valid.',
        ];
    }

    /**
     * @return list<string>
     */
    private function splitChecklistLine(string $line): array
    {
        foreach ([',', '/', '|', "\t"] as $separator) {
            if (str_contains($line, $separator)) {
                return explode($separator, $line, 3);
            }
        }

        return [$line];
    }

    /**
     * @return list<array{item_name: string, quantity: ?string, notes: ?string, is_prepared: bool}>
     */
    private function parseItemsText(string $itemsText): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($itemsText)) ?: [];
        $items = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            $parts = $this->splitChecklistLine($trimmed);

            $name = trim($parts[0]);
            if ($name === '') {
                continue;
            }

            $quantity = isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : null;
            $notes = isset($parts[2]) && trim($parts[2]) !== '' ? trim($parts[2]) : null;

            $items[] = [
                'item_name' => mb_substr($name, 0, 150),
                'quantity' => $quantity !== null ? mb_substr($quantity, 0, 100) : null,
                'notes' => $notes !== null ? mb_substr($notes, 0, 500) : null,
                'is_prepared' => false,
            ];
        }

        return $items;
    }
}
