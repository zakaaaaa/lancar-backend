<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dosen extends Model
{
    protected $fillable = [
        'user_id',
        'nidn',
        'nama',
        'prodi',
        'no_hp',
        'email',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pendaftaranSebagaiPembimbing(): HasMany
    {
        return $this->hasMany(PendaftaranSeminar::class, 'dosen_pembimbing_id');
    }

    public function jadwalSebagaiPenguji(): HasMany
    {
        return $this->hasMany(JadwalSeminar::class, 'dosen_penguji_id');
    }
}
