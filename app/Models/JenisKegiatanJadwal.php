<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisKegiatanJadwal extends Model
{
    use HasFactory;

    protected $table = 'jenis_kegiatan_jadwal';

    protected $fillable = [
        'divisi',
        'nama',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];
}
