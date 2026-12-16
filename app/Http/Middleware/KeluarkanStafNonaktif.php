<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Login hanya memeriksa `is_active` sekali; ini berlaku untuk sesi yang sudah berjalan. */
class KeluarkanStafNonaktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && $user->is_active !== null && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->regenerate(true);
            $request->session()->regenerateToken();

            return redirect()
                ->route('login-page')
                ->with('pesan', 'Akun kamu dinonaktifkan. Hubungi admin sekolah.');
        }

        return $next($request);
    }
}
