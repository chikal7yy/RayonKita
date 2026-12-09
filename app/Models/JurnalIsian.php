<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalIsian extends Model
{
    public const INFAK_PAGI_BERBAGI = 'pagi_berbagi';
    public const INFAK_MASJID = 'infak_masjid';

    public const JENIS_INFAK = [
        self::INFAK_PAGI_BERBAGI => 'Pagi Berbagi',
        self::INFAK_MASJID => 'Infak Masjid',
    ];

    public const JENIS_SAKSI = [
        'Guru',
        'Teman',
        'Orang Tua',
        'Lainnya',
    ];

    protected $table = 'tb_jurnals';

    protected $fillable = [
        'user_id',
        'periode_id',
        'pembiasaan_id',
        'tanggal',
        'melaksanakan',
        'detail_isian',
        'jenis_infak',
        'nominal',
        'jenis_saksi',
        'nama_saksi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'melaksanakan' => 'boolean',
            'detail_isian' => 'array',
            'nominal' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'periode_id');
    }

    public function pembiasaan(): BelongsTo
    {
        return $this->belongsTo(Pembiasaan::class, 'pembiasaan_id');
    }
}
