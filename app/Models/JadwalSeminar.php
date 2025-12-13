<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalSeminar extends Model
{
    protected $table = 'jadwal_seminar';

    protected $fillable = [
        'pendaftaran_seminar_id',
        'dosen_penguji_id',
        'tanggal',
        'jam',
        'ruangan',
        'status',
        'nilai_pembimbing',
        'nilai_penguji',
        'nilai_akhir',
        'catatan_pembimbing',
        'catatan_penguji',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nilai_pembimbing' => 'decimal:2',
        'nilai_penguji' => 'decimal:2',
        'nilai_akhir' => 'decimal:2',
    ];

    // Relationships
    public function pendaftaranSeminar(): BelongsTo
    {
        return $this->belongsTo(PendaftaranSeminar::class);
    }

    public function dosenPenguji(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_penguji_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }
}
