<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Kode di QR belakang kartu pelajar, untuk halaman cek status. Lihat Murid::urlCek(). */
    public function up(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            $table->string('kode_cek', 12)->nullable()->unique()->after('uuid');
        });

        DB::table('murid')->select('id')->orderBy('id')->chunkById(500, function ($semua) {
            foreach ($semua as $murid) {
                DB::table('murid')->where('id', $murid->id)->update(['kode_cek' => Str::upper(Str::random(12))]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            $table->dropUnique(['kode_cek']);
            $table->dropColumn('kode_cek');
        });
    }
};
