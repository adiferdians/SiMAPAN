<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuti_anggotas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('anggota_id')->index();
            $table->date('mulai');
            $table->date('selesai');
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->index(['mulai', 'selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuti_anggotas');
    }
};
