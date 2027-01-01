<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_kegiatan_jadwal', function (Blueprint $table) {
            $table->id();
            $table->enum('divisi', ['erosi_water_waste', 'revegetasi']);
            $table->string('nama', 100);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['divisi', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_kegiatan_jadwal');
    }
};
