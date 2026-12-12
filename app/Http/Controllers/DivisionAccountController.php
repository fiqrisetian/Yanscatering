<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DivisionAccountController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()
            ->where('role', User::ROLE_DIVISION);

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('division_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $status = $request->string('status')->toString();
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($status === 'pending') {
            $query->where('registration_status', User::REGISTRATION_PENDING);
        } elseif ($status === 'rejected') {
            $query->where('registration_status', User::REGISTRATION_REJECTED);
        }

        $module = $request->string('module')->toString();
        if ($module !== '' && array_key_exists($module, User::MODULES)) {
            $query->whereJsonContains('permissions', $module);
        }

        $divisions = $query->orderByDesc('is_active')
            ->orderBy('division_name')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $baseQuery = User::query()->where('role', User::ROLE_DIVISION);

        return view('divisions.index', [
            'divisions' => $divisions,
            'modules' => User::MODULES,
            'selectedStatus' => $status,
            'selectedModule' => $module,
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'active' => (clone $baseQuery)->where('is_active', true)->count(),
                'inactive' => (clone $baseQuery)->where('is_active', false)->count(),
                'pending' => (clone $baseQuery)->where('registration_status', User::REGISTRATION_PENDING)->count(),
            ],
            'adminCount' => User::query()->where('role', User::ROLE_ADMIN)->count(),
        ]);
    }

    public function create(): View
    {
        return view('divisions.create', [
            'modules' => User::MODULES,
            'presets' => User::PRESETS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(), $this->messages());

        $division = User::create([
            'name' => $validated['name'],
            'division_name' => $validated['division_name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => User::ROLE_DIVISION,
            'permissions' => array_values(array_unique($validated['permissions'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('divisions.index')
            ->with('success', "Akun divisi {$division->division_name} ({$division->email}) berhasil dibuat.");
    }

    public function edit(User $division): View
    {
        abort_unless($division->isDivision(), 404);

        return view('divisions.edit', [
            'division' => $division,
            'modules' => User::MODULES,
            'presets' => User::PRESETS,
        ]);
    }

    public function update(Request $request, User $division): RedirectResponse
    {
        abort_unless($division->isDivision(), 404);

        $validated = $request->validate($this->rules($division), $this->messages());

        $payload = [
            'name' => $validated['name'],
            'division_name' => $validated['division_name'],
            'email' => $validated['email'],
            'permissions' => array_values(array_unique($validated['permissions'])),
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $division->update($payload);

        return redirect()->route('divisions.index')
            ->with('success', "Hak akses dan akun divisi {$division->division_name} berhasil diperbarui.");
    }

    public function toggleStatus(User $division): RedirectResponse
    {
        abort_unless($division->isDivision(), 404);

        $division->update([
            'is_active' => ! $division->is_active,
        ]);

        $statusLabel = $division->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun divisi {$division->division_name} berhasil {$statusLabel}.");
    }

    public function approve(User $division): RedirectResponse
    {
        abort_unless($division->isDivision(), 404);

        $division->update([
            'registration_status' => User::REGISTRATION_APPROVED,
            'is_active' => true,
            'permissions' => $division->permissions ?? ['tasks'],
        ]);

        return back()->with('success', "Pendaftaran {$division->name} dari divisi {$division->division_name} telah disetujui.");
    }

    public function reject(User $division): RedirectResponse
    {
        abort_unless($division->isDivision(), 404);

        $division->update([
            'registration_status' => User::REGISTRATION_REJECTED,
            'is_active' => false,
            'permissions' => null,
        ]);

        return back()->with('success', "Pendaftaran {$division->name} dari divisi {$division->division_name} telah ditolak.");
    }

    public function destroy(Request $request, User $division): RedirectResponse
    {
        abort_unless($division->isDivision(), 404);

        if ($request->user()?->id === $division->id) {
            abort(403);
        }

        $label = "{$division->division_name} ({$division->email})";
        $division->delete();

        return redirect()->route('divisions.index')
            ->with('success', "Akun divisi {$label} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?User $division = null): array
    {
        $uniqueEmail = Rule::unique('users', 'email');
        if ($division !== null) {
            $uniqueEmail->ignore($division->id);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'division_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:255', $uniqueEmail],
            'password' => $division === null
                ? ['required', 'string', 'min:6', 'confirmed']
                : ['nullable', 'string', 'min:6', 'confirmed'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', Rule::in(array_keys(User::MODULES))],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'permissions.required' => 'Pilih minimal 1 menu yang boleh diakses oleh divisi ini.',
            'permissions.min' => 'Pilih minimal 1 menu yang boleh diakses oleh divisi ini.',
            'email.unique' => 'Email / ID Login ini sudah digunakan oleh akun lain.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ];
    }
}
