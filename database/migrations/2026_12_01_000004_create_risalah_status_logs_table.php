<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risalah_status_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('risalah_id')->index();
            $table->string('status_lama')->nullable();
            $table->string('status_baru');
            $table->unsignedBigInteger('anggota_id')->nullable();
            $table->string('nama_pengubah')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risalah_status_logs');
    }
};
