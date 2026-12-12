<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'division_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        User::create([
            'name' => $validated['name'],
            'division_name' => $validated['division_name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => User::ROLE_DIVISION,
            'permissions' => null,
            'is_active' => false,
            'registration_status' => User::REGISTRATION_PENDING,
        ]);

        return redirect()->route('login')
            ->with('registration_success', 'Pendaftaran berhasil dikirim. Akun akan aktif setelah disetujui Admin.');
    }
}
