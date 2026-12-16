<?php

namespace App\Http\Middleware;

use App\Services\Murid\AkunMuridService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanAkunMuridAktif
{
    public function __construct(private readonly AkunMuridService $akunMurid) {}

    public function handle(Request $request, Closure $next): Response
    {
        $akun = $request->user('murid');

        if (! $akun || ! $this->akunMurid->sesiMasihBerlaku($akun)) {
            $this->akunMurid->logout();

            return redirect()
                ->route('login-page')
                ->with('pesan', 'Sesi kamu sudah berakhir. Silakan masuk kembali.');
        }

        return $next($request);
    }
}
