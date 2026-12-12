<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class SocialiteController extends Controller
{
    public function redirectToProvider(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, LoginVerificationService $verificationService): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();
        $email = $googleUser->getEmail();
        $googleId = (string) $googleUser->getId();

        if (! $email || ! $googleId) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Login Google tidak berhasil. Silakan coba lagi.']);
        }

        $raw = $googleUser->getRaw();
        if (array_key_exists('email_verified', $raw) && $raw['email_verified'] !== true) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email Google harus sudah terverifikasi.']);
        }

        $registeredUser = User::where('google_id', $googleId)->first();

        if (! $registeredUser) {
            $registeredUser = User::where('email', $email)->first();
        }

        if (! $registeredUser) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Google ini belum terdaftar. Hubungi Admin.']);
        }

        if (! $registeredUser->is_active) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun divisi ini sedang dinonaktifkan oleh Admin.']);
        }

        $registeredUser->forceFill([
            'google_id' => $googleId,
            'email_verified_at' => $registeredUser->email_verified_at ?? now(),
        ])->save();

        $verificationService->send($registeredUser, $request);

        return redirect()->route('login.verify');
    }
}
