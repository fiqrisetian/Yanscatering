<?php

namespace App\Http\Controllers;

use App\Models\WeddingEvent;
use App\Models\WeddingTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WeddingTaskController extends Controller
{
    public function store(Request $request, WeddingEvent $weddingEvent): RedirectResponse
    {
        $weddingEvent->tasks()->create($request->validate($this->rules($weddingEvent)));

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Persiapan acara berhasil ditambahkan.');
    }

    public function update(Request $request, WeddingEvent $weddingEvent, WeddingTask $task): RedirectResponse
    {
        $task->update($request->validate($this->rules($weddingEvent)));

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Persiapan acara berhasil diperbarui.');
    }

    public function updateChecklist(Request $request, WeddingEvent $weddingEvent, WeddingTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'is_completed' => ['required', 'boolean'],
        ]);

        $task->update([
            'status' => $validated['is_completed']
                ? WeddingTask::STATUS_COMPLETED
                : WeddingTask::STATUS_NOT_STARTED,
        ]);

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Ceklis persiapan berhasil diperbarui.');
    }

    public function destroy(WeddingEvent $weddingEvent, WeddingTask $task): RedirectResponse
    {
        $task->delete();

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Persiapan acara berhasil dihapus.');
    }

    private function rules(WeddingEvent $weddingEvent): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'division_assignment_id' => [
                'nullable',
                'integer',
                Rule::exists('wedding_division_assignments', 'id')
                    ->where('wedding_event_id', $weddingEvent->id),
            ],
            'due_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(WeddingTask::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
