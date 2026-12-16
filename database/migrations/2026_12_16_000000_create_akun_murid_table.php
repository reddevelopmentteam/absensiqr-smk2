<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_murid', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')
                ->unique()
                ->constrained('murid')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            // NULL = masih memakai password bawaan (tanggal lahir, format Ymd).
            $table->string('password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('login_terakhir_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun_murid');
    }
};
