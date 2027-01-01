<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->enum('divisi', ['erosi_water_waste', 'revegetasi'])->default('erosi_water_waste');
            $table->enum('jenis_laporan', ['realisasi', 'rencana'])->default('realisasi');
            $table->string('kategori')->default('Erosi & Sedimentasi');
            $table->string('judul_kegiatan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->json('plan_harian')->nullable();
            $table->json('actual_harian')->nullable();
            $table->integer('plan_total')->nullable();
            $table->integer('actual_total')->nullable();
            $table->string('progres_pekerjaan')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('unit_atau_pic')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kegiatan');
    }
};
