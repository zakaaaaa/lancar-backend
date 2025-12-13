<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PendaftaranSeminar extends Model
{
    protected $table = 'pendaftaran_seminar';

    protected $fillable = [
        'mahasiswa_id',
        'periode_seminar_id',
        'dosen_pembimbing_id',
        'judul_laporan',
        'file_laporan',
        'file_transkrip',
        'file_khs',
        'status',
        'catatan_dosen',
        'catatan_revisi',
    ];

    // Relationships
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function periodeSeminar(): BelongsTo
    {
        return $this->belongsTo(PeriodeSeminar::class);
    }

    public function dosenPembimbing(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing_id');
    }

    public function jadwalSeminar(): HasOne
    {
        return $this->hasOne(JadwalSeminar::class);
    }
}
