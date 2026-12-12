<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, LoginVerificationService $verificationService): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required'],
        ]);

        if (Auth::validate($credentials)) {
            $user = User::where('email', $credentials['email'])->first();

            if ($user instanceof User && $user->registration_status === User::REGISTRATION_PENDING) {
                return back()
                    ->withErrors(['email' => 'Pendaftaran Anda masih menunggu persetujuan Admin.'])
                    ->onlyInput('email');
            }

            if ($user instanceof User && $user->registration_status === User::REGISTRATION_REJECTED) {
                return back()
                    ->withErrors(['email' => 'Pendaftaran akun ini ditolak oleh Admin.'])
                    ->onlyInput('email');
            }

            if ($user instanceof User && ! $user->is_active) {
                return back()
                    ->withErrors(['email' => 'Akun divisi ini sedang dinonaktifkan oleh Admin.'])
                    ->onlyInput('email');
            }

            if ($user instanceof User) {
                $verificationService->send($user, $request, $request->boolean('remember'));

                return redirect()->route('login.verify');
            }
        }

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
