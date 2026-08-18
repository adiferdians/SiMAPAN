<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('masa_sidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 10); // Otomatis terisi 'MS I', 'MS II', dst.
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('tahun_sidang', 9)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('masa_sidangs');
    }
};
