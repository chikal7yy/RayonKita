<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rayon extends Model
{
    protected $table = 'tb_rayons';

    protected $fillable = ['nama_rayon', 'ps_id'];

    public function ps(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ps_id');
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(User::class, 'rayon_id')->where('role', User::ROLE_SISWA);
    }

    public function jadwalPikets(): HasMany
    {
        return $this->hasMany(JadwalPiket::class, 'rayon_id');
    }

    public function keterlambatans(): HasMany
    {
        return $this->hasMany(Keterlambatan::class, 'rayon_id');
    }
}
