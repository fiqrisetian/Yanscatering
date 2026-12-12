<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $verification = $request->session()->get('login_verification');

        if (! is_array($verification) || ! isset($verification['user_id'])) {
            return redirect()->route('login');
        }

        $user = User::find($verification['user_id']);

        if (! $user instanceof User) {
            $request->session()->forget('login_verification');

            return redirect()->route('login');
        }

        return view('auth.verify', [
            'email' => $user->email,
            'developmentCode' => app()->isLocal()
                ? ($verification['development_code'] ?? null)
                : null,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $verification = $request->session()->get('login_verification');

        if (! is_array($verification) || ! isset($verification['user_id'])) {
            return redirect()->route('login');
        }

        $user = User::find($verification['user_id']);

        if (! $user instanceof User || ! $user->is_active) {
            $request->session()->forget('login_verification');

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun tidak aktif atau tidak tersedia.']);
        }

        if (now()->timestamp > (int) $verification['expires_at']) {
            $request->session()->forget('login_verification');

            return redirect()->route('login')
                ->withErrors(['email' => 'Kode verifikasi sudah kedaluwarsa. Silakan login lagi.']);
        }

        $attempts = (int) ($verification['attempts'] ?? 0);
        if ($attempts >= 5) {
            $request->session()->forget('login_verification');

            return redirect()->route('login')
                ->withErrors(['email' => 'Terlalu banyak percobaan. Silakan login lagi.']);
        }

        if (! Hash::check($validated['code'], $verification['code_hash'])) {
            $verification['attempts'] = $attempts + 1;
            $request->session()->put('login_verification', $verification);

            return back()->withErrors(['code' => 'Kode verifikasi salah.']);
        }

        $request->session()->forget('login_verification');
        Auth::login($user, (bool) ($verification['remember'] ?? false));
        $request->session()->regenerate();

        return redirect()->intended(route($user->defaultRouteName()));
    }

    public function resend(Request $request, LoginVerificationService $verificationService): RedirectResponse
    {
        $verification = $request->session()->get('login_verification');

        if (! is_array($verification) || ! isset($verification['user_id'])) {
            return redirect()->route('login');
        }

        $user = User::find($verification['user_id']);

        if (! $user instanceof User) {
            $request->session()->forget('login_verification');

            return redirect()->route('login');
        }

        if (! $verificationService->resend($user, $request)) {
            return back()->withErrors(['code' => 'Silakan tunggu 60 detik sebelum meminta kode baru.']);
        }

        return back()->with('status', 'Kode verifikasi baru telah dikirim ke email Anda.');
    }
}
