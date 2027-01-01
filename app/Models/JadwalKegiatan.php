<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JadwalKegiatan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jadwal_kegiatan';

    protected $fillable = [
        'divisi',
        'jenis_laporan',
        'kategori',
        'judul_kegiatan',
        'tanggal_mulai',
        'tanggal_selesai',
        'plan_harian',
        'actual_harian',
        'plan_total',
        'actual_total',
        'progres_pekerjaan',
        'keterangan',
        'unit_atau_pic',
        'urutan',
        'created_by',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date:Y-m-d',
        'tanggal_selesai' => 'date:Y-m-d',
        'plan_harian' => 'array',
        'actual_harian' => 'array',
        'plan_total' => 'integer',
        'actual_total' => 'integer',
        'urutan' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
