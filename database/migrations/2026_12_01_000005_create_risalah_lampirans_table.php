<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risalah_lampirans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('risalah_id')->index();
            $table->string('nama_asli');
            $table->string('path');
            $table->string('ekstensi', 10);
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->unsignedBigInteger('anggota_id')->nullable();
            $table->string('nama_pengunggah')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risalah_lampirans');
    }
};
