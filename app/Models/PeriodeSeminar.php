<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeSeminar extends Model
{
    protected $table = 'periode_seminar';

    protected $fillable = [
        'nama_periode',
        'tanggal_buka',
        'tanggal_tutup',
        'status',
    ];

    protected $casts = [
        'tanggal_buka' => 'date',
        'tanggal_tutup' => 'date',
    ];

    // Relationships
    public function pendaftaranSeminar(): HasMany
    {
        return $this->hasMany(PendaftaranSeminar::class);
    }
}

