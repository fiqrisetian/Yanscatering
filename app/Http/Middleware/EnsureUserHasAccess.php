<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasAccess
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan oleh Admin.']);
        }

        if ($permission === 'admin') {
            if (! $user->isAdmin()) {
                abort(403, 'Halaman ini hanya dapat diakses oleh Admin.');
            }

            return $next($request);
        }

        if (! $user->hasAccess($permission)) {
            abort(403, 'Divisi Anda tidak memiliki hak akses ke menu ini.');
        }

        return $next($request);
    }
}
