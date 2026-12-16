<?php

use App\Http\Controllers\CekMuridController;
use App\Http\Middleware\PastikanAkunMuridAktif;
use App\Livewire\Auth\Login;
use App\Livewire\Murid\Beranda as BerandaMurid;
use App\Livewire\Murid\Kalender as KalenderMurid;
use App\Livewire\Murid\Profil as ProfilMurid;
use App\Livewire\Murid\Riwayat as RiwayatMurid;
use App\Models\Setting;
use App\Services\Murid\AkunMuridService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Satu halaman login untuk staf (email) dan murid (NIPD).
Route::middleware('guest:web,murid')->group(function () {
    Route::get('/', Login::class)->name('login-page');
});

// QR di belakang kartu pelajar; alamat yang tercetak memakai huruf besar.
Route::middleware('throttle:cek-murid')->group(function () {
    Route::get('/CEK/{kode}', CekMuridController::class)->name('cek-murid');
    Route::get('/cek/{kode}', CekMuridController::class);
});

// Halaman murid: hanya data milik murid yang login.
Route::prefix('murid')->name('murid.')->group(function () {
    Route::redirect('/', '/murid/beranda');
    Route::redirect('/login', '/');

    Route::middleware(['auth:murid', PastikanAkunMuridAktif::class])->group(function () {
        Route::get('/beranda', BerandaMurid::class)->name('beranda');
        Route::get('/kalender', KalenderMurid::class)->name('kalender');
        Route::get('/riwayat', RiwayatMurid::class)->name('riwayat');
        Route::get('/profil', ProfilMurid::class)->name('profil');
        Route::post('/keluar', function (AkunMuridService $akunMurid) {
            $akunMurid->logout();

            return to_route('login-page');
        })->name('keluar');
    });
});

// Endpoint ini hanya tersedia untuk sesi login dan hanya mengirim UUID pada header.
Route::match(['HEAD'], '/browser-refresh-version', function () {
    return response()
        ->noContent()
        ->header('X-Browser-Refresh-Version', Setting::valueOf('system.browser_refresh_version', ''))
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->middleware(['auth', 'throttle:browser-refresh-version'])->name('browser-refresh-version');

Route::get('/mpanel', function () {
    return to_route(request()->user()->defaultRouteName());
})->middleware('auth')->name('home');

Route::prefix('mpanel')->middleware('auth')->group(function () {

    Route::get('/card-template/{orientation}', function (Request $request, string $orientation) {
        $allowedModels = ['standar', 'baru'];
        $model = $request->query('model', 'standar');

        if (! in_array($model, $allowedModels, true)) {
            abort(404);
        }

        $templateFiles = [
            'horizontal' => 'card/kartu-pelajar-modern-horizontal.html',
            'vertical' => 'card/kartu-pelajar-modern-vertical.html',
            'horizontal-belakang' => 'card/kartu-pelajar-modern-belakang-horizontal.html',
            'vertical-belakang' => 'card/kartu-pelajar-belakang-modern-vertical.html',
        ];

        if ($model === 'baru') {
            $templateFiles = [
                'horizontal' => 'card/kartu-pelajar-classic-horizontal.html',
                'vertical' => 'card/kartu-pelajar-classic-vertical.html',
                'horizontal-belakang' => 'card/kartu-pelajar-belakang-classic-horizontal.html',
                'vertical-belakang' => 'card/kartu-pelajar-classic-belakang-vertical.html',
            ];
        }

        if (! array_key_exists($orientation, $templateFiles)) {
            abort(404);
        }

        $fileName = $templateFiles[$orientation];

        $html = Storage::disk('local')->get($fileName);

        static $motifDataUrl;
        $motifDataUrl ??= 'data:image/png;base64,'.base64_encode(
            file_get_contents(public_path('assets/img/motif-kartu.png'))
        );
        $html = str_replace('__MOTIF_DATA__', $motifDataUrl, $html);

        static $baruMotifDataUrl;
        $baruMotifDataUrl ??= 'data:image/png;base64,'.base64_encode(
            file_get_contents(public_path('assets/img/motif-pelajar-baru.png'))
        );
        $html = str_replace('__BARU_MOTIF_DATA__', $baruMotifDataUrl, $html);

        static $baruHijauMotifDataUrl;
        $baruHijauMotifDataUrl ??= 'data:image/png;base64,'.base64_encode(
            file_get_contents(public_path('assets/img/motif-pelajar-belakang-baru.png'))
        );
        static $baruVertHijauMotifDataUrl;
        $baruVertHijauMotifDataUrl ??= 'data:image/png;base64,'.base64_encode(
            file_get_contents(public_path('assets/img/motif-pelajar-vertikal-hijau.png'))
        );
        $html = str_replace('__BARU_HIJAU_MOTIF_DATA__', $baruVertHijauMotifDataUrl, $html);

        static $baruPutihMotifDataUrl;
        $baruPutihMotifDataUrl ??= 'data:image/png;base64,'.base64_encode(
            file_get_contents(public_path('assets/img/motif-pelajar-vertikal-putih.png'))
        );
        $html = str_replace('__BARU_PUTIH_MOTIF_DATA__', $baruPutihMotifDataUrl, $html);

        $html = str_replace('__BARU_BELAKANG_MOTIF_DATA__', $baruHijauMotifDataUrl, $html);
        static $baruBelakangVertMotifDataUrl;
        $baruBelakangVertMotifDataUrl ??= 'data:image/png;base64,'.base64_encode(
            file_get_contents(public_path('assets/img/motif-belakang-vertical.png'))
        );
        $html = str_replace('__BARU_BELAKANG_VERT_MOTIF_DATA__', $baruBelakangVertMotifDataUrl, $html);

        // ETag dari isi respons final (termasuk motif) agar revisi template
        // langsung ketahuan browser: fetch mengirim If-None-Match dan server
        // menjawab 304 bila belum berubah, 200 bila sudah berubah.
        $etag = '"'.sha1($html).'"';

        if (trim($request->header('If-None-Match', '')) === $etag) {
            return response('', 304, ['ETag' => $etag]);
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'ETag' => $etag,
            // Selalu revalidasi; template kecil sehingga 304/200 murah
            // dibanding risiko kartu lama nyangkut di cache seminggu.
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    })->name('card-template');
});
