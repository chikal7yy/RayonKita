<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Murid extends Model
{
    protected $table = 'tb_murids';

    protected $fillable = [
        'user_id',
        'rayon_id',
        'nis',
        'is_bendahara',
    ];

    protected function casts(): array
    {
        return [
            'is_bendahara' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function infakTransaksis(): HasMany
    {
        return $this->hasMany(InfakTransaksi::class, 'murid_id');
    }
}
