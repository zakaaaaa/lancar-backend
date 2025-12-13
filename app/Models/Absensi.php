<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    protected $table = 'absensi';

    protected $fillable = [
        'mahasiswa_id',
        'jadwal_seminar_id',
        'foto',
        'latitude',
        'longitude',
        'alamat',
        'waktu_absen',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'waktu_absen' => 'datetime',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    // Relationships
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function jadwalSeminar(): BelongsTo
    {
        return $this->belongsTo(JadwalSeminar::class);
    }
}
