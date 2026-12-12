<?php

namespace App\Services;

use App\Mail\LoginVerificationCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class LoginVerificationService
{
    public function send(User $user, Request $request, bool $remember = false): void
    {
        $code = (string) random_int(100000, 999999);

        $request->session()->put('login_verification', [
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'development_code' => app()->isLocal() ? $code : null,
            'expires_at' => now()->addMinutes(10)->timestamp,
            'sent_at' => now()->timestamp,
            'remember' => $remember,
            'attempts' => 0,
        ]);

        Mail::to($user->email)->send(new LoginVerificationCode($code));
    }

    public function resend(User $user, Request $request): bool
    {
        $verification = $request->session()->get('login_verification');
        $sentAt = is_array($verification) ? (int) ($verification['sent_at'] ?? 0) : 0;

        if (now()->timestamp - $sentAt < 60) {
            return false;
        }

        $this->send($user, $request, (bool) ($verification['remember'] ?? false));

        return true;
    }
}
