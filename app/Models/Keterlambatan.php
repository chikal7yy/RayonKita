<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Keterlambatan extends Model
{
    protected $table = 'tb_keterlambatans';

    protected $fillable = [
        'siswa_id',
        'ps_id',
        'rayon_id',
        'tanggal',
        'jam',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'read_at' => 'datetime',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function ps(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ps_id');
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }
}
