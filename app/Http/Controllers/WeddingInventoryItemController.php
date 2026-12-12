<?php

namespace App\Http\Controllers;

use App\Models\WeddingEvent;
use App\Models\WeddingInventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WeddingInventoryItemController extends Controller
{
    public function store(Request $request, WeddingEvent $weddingEvent): RedirectResponse
    {
        $validated = $request->validate([
            'groups' => ['required', 'array', 'min:1', 'max:10'],
            'groups.*.name' => ['required', 'string', 'max:100'],
            'groups.*.description' => ['nullable', 'string', 'max:1000'],
            'groups.*.division_assignment_id' => [
                'required',
                'integer',
                Rule::exists('wedding_division_assignments', 'id')
                    ->where('wedding_event_id', $weddingEvent->id),
            ],
            'groups.*.items_text' => ['required', 'string', 'max:20000'],
        ]);
        $inventoryItems = [];

        foreach ($validated['groups'] as $groupIndex => $group) {
            $items = $this->parseItemsText($group['items_text'], $groupIndex);

            if (count($inventoryItems) + count($items) > 100) {
                throw ValidationException::withMessages([
                    "groups.{$groupIndex}.items_text" => 'Maksimal 100 barang dapat ditambahkan sekaligus.',
                ]);
            }

            foreach ($items as $item) {
                $inventoryItems[] = [
                    'division_assignment_id' => $group['division_assignment_id'],
                    'section_name' => $group['name'],
                    'section_description' => $group['description'] ?? null,
                    ...$item,
                    'is_brought' => false,
                    'return_status' => 'belum_diperiksa',
                ];
            }
        }

        DB::transaction(fn () => $weddingEvent->inventoryItems()->createMany($inventoryItems));

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', count($inventoryItems).' barang berhasil ditambahkan ke checklist.');
    }

    public function update(
        Request $request,
        WeddingEvent $weddingEvent,
        WeddingInventoryItem $inventoryItem
    ): RedirectResponse {
        $inventoryItem->update($request->validate($this->rules($weddingEvent)));

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Checklist barang berhasil diperbarui.');
    }

    public function updateChecklist(
        Request $request,
        WeddingEvent $weddingEvent,
        WeddingInventoryItem $inventoryItem
    ): RedirectResponse {
        $inventoryItem->update($request->validate([
            'is_brought' => ['required', 'boolean'],
            'return_status' => ['required', Rule::in(array_keys(WeddingInventoryItem::RETURN_STATUSES))],
        ]));

        return redirect()->route('weddings.show', $weddingEvent);
    }

    public function updateChecklistBatch(Request $request, WeddingEvent $weddingEvent): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('wedding_inventory_items', 'id')
                    ->where('wedding_event_id', $weddingEvent->id),
            ],
            'items.*.item_name' => ['required', 'string', 'max:150'],
            'items.*.required_quantity' => ['required', 'string', 'max:100'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
            'items.*.is_brought' => ['required', 'boolean'],
            'items.*.return_status' => ['required', Rule::in(array_keys(WeddingInventoryItem::RETURN_STATUSES))],
        ]);

        DB::transaction(function () use ($validated, $weddingEvent): void {
            foreach ($validated['items'] as $item) {
                $weddingEvent->inventoryItems()
                    ->whereKey($item['id'])
                    ->update([
                        'item_name' => $item['item_name'],
                        'required_quantity' => $item['required_quantity'],
                        'notes' => $item['notes'] ?? null,
                        'is_brought' => $item['is_brought'],
                        'return_status' => $item['return_status'],
                    ]);
            }
        });

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Checklist barang berhasil disimpan.');
    }

    public function destroy(
        WeddingEvent $weddingEvent,
        WeddingInventoryItem $inventoryItem
    ): RedirectResponse {
        $inventoryItem->delete();

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Barang dari checklist berhasil dihapus.');
    }

    private function rules(WeddingEvent $weddingEvent): array
    {
        return [
            'division_assignment_id' => [
                'required',
                'integer',
                Rule::exists('wedding_division_assignments', 'id')
                    ->where('wedding_event_id', $weddingEvent->id),
            ],
            'section_name' => ['required', 'string', 'max:100'],
            'section_description' => ['nullable', 'string', 'max:1000'],
            'item_name' => ['required', 'string', 'max:150'],
            'required_quantity' => ['required', 'string', 'max:100'],
            'is_brought' => ['required', 'boolean'],
            'return_status' => ['required', Rule::in(array_keys(WeddingInventoryItem::RETURN_STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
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
     * @return array<int, array{item_name: string, required_quantity: string, notes: ?string}>
     */
    private function parseItemsText(string $itemsText, int $groupIndex): array
    {
        $items = [];

        foreach (preg_split('/\r\n|\r|\n/', $itemsText) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (count($items) === 100) {
                throw ValidationException::withMessages([
                    "groups.{$groupIndex}.items_text" => 'Maksimal 100 barang dapat ditambahkan sekaligus.',
                ]);
            }

            $parts = $this->splitChecklistLine($line);
            $items[] = [
                'item_name' => trim($parts[0]),
                'required_quantity' => trim($parts[1] ?? '') ?: 'Secukupnya',
                'notes' => trim($parts[2] ?? '') ?: null,
            ];
        }

        $validator = Validator::make(['items' => $items], [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.item_name' => ['required', 'string', 'max:150'],
            'items.*.required_quantity' => ['required', 'string', 'max:100'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'items.required' => 'Masukkan setidaknya satu barang pada kelompok ini.',
            'items.*.item_name.required' => 'Setiap baris harus berisi nama barang.',
            'items.*.item_name.max' => 'Nama barang maksimal 150 karakter.',
            'items.*.required_quantity.max' => 'Kebutuhan barang maksimal 100 karakter.',
            'items.*.notes.max' => 'Keterangan maksimal 2000 karakter.',
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                "groups.{$groupIndex}.items_text" => $validator->errors()->all(),
            ]);
        }

        return $validator->validated()['items'];
    }
}
