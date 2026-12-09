<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembiasaan extends Model
{
    public const TIPE_HARIAN = 'harian';
    public const TIPE_MINGGUAN = 'mingguan';

    protected $table = 'tb_pembiasaans';

    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'kategori',
        'has_detail',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'has_detail' => 'boolean',
        ];
    }

    public function jurnals(): HasMany
    {
        return $this->hasMany(JurnalIsian::class, 'pembiasaan_id');
    }
}
