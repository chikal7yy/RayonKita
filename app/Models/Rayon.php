<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public function murids(): HasMany
    {
        return $this->hasMany(Murid::class, 'rayon_id');
    }

    public function bendahara(): HasOne
    {
        return $this->hasOne(Murid::class, 'rayon_id')->where('is_bendahara', true);
    }

    public function infakTransaksis(): HasMany
    {
        return $this->hasMany(InfakTransaksi::class, 'rayon_id');
    }

    public function keterlambatans(): HasMany
    {
        return $this->hasMany(Keterlambatan::class, 'rayon_id');
    }
}
