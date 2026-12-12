<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WeddingDivisionAssignment;
use App\Models\WeddingEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WeddingDivisionController extends Controller
{
    public function store(Request $request, WeddingEvent $weddingEvent): RedirectResponse
    {
        $weddingEvent->divisions()->create($request->validate($this->rules($weddingEvent)));

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Leader divisi berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        WeddingEvent $weddingEvent,
        WeddingDivisionAssignment $division
    ): RedirectResponse {
        $division->update($request->validate($this->rules($weddingEvent, $division)));

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Informasi leader divisi berhasil diperbarui.');
    }

    public function destroy(WeddingEvent $weddingEvent, WeddingDivisionAssignment $division): RedirectResponse
    {
        $division->delete();

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Leader divisi berhasil dihapus.');
    }

    private function rules(
        WeddingEvent $weddingEvent,
        ?WeddingDivisionAssignment $division = null
    ): array {
        $uniqueName = Rule::unique('wedding_division_assignments', 'name')
            ->where('wedding_event_id', $weddingEvent->id);

        if ($division !== null) {
            $uniqueName->ignore($division->id);
        }

        return [
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_DIVISION),
            ],
            'name' => ['required', 'string', 'max:100', $uniqueName],
            'leader_name' => ['required', 'string', 'max:100'],
            'leader_phone' => ['nullable', 'string', 'max:30'],
            'responsibilities' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
