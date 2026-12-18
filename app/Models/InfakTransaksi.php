<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class InfakTransaksi extends Model
{
    public const INFAK_PAGI_BERBAGI = 'pagi_berbagi';
    public const INFAK_MASJID = 'infak_masjid';

    public const JENIS_INFAK = [
        self::INFAK_PAGI_BERBAGI => 'Pagi Berbagi',
        self::INFAK_MASJID => 'Infak Masjid',
    ];

    public const TIPE_MASUK = 'masuk';
    public const TIPE_KELUAR = 'keluar';

    public const TIPE_TRANSAKSI = [
        self::TIPE_MASUK => 'Pemasukan',
        self::TIPE_KELUAR => 'Pengeluaran',
    ];

    protected $table = 'tb_infak_transaksis';

    protected $fillable = [
        'kode_transaksi',
        'rayon_id',
        'murid_id',
        'guru_id',
        'jenis_infak',
        'tipe_transaksi',
        'nominal',
        'tanggal',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'tanggal' => 'date',
        ];
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jenisLabel(): string
    {
        return self::JENIS_INFAK[$this->jenis_infak] ?? $this->jenis_infak;
    }

    public function tipeLabel(): string
    {
        return self::TIPE_TRANSAKSI[$this->tipe_transaksi] ?? $this->tipe_transaksi;
    }

    public function scopeFilterRayon(Builder $query, ?int $rayonId): Builder
    {
        return $query->when($rayonId, fn (Builder $q) => $q->where('rayon_id', $rayonId));
    }

    /**
     * Hitung saldo petty cash (masuk - keluar) untuk satu rayon & jenis infak tertentu.
     */
    public static function hitungSaldo(int $rayonId, ?string $jenisInfak = null, ?int $excludeId = null): float
    {
        $row = static::query()
            ->where('rayon_id', $rayonId)
            ->when($jenisInfak, fn (Builder $q) => $q->where('jenis_infak', $jenisInfak))
            ->when($excludeId, fn (Builder $q) => $q->where('id', '!=', $excludeId))
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipe_transaksi = 'masuk' THEN nominal ELSE 0 END), 0) as total_masuk,
                COALESCE(SUM(CASE WHEN tipe_transaksi = 'keluar' THEN nominal ELSE 0 END), 0) as total_keluar
            ")
            ->first();

        return (float) (($row->total_masuk ?? 0) - ($row->total_keluar ?? 0));
    }

    /**
     * Ringkasan petty cash (masuk, keluar, saldo) per jenis infak untuk rayon tertentu atau global.
     *
     * @param  array<int>|null  $rayonIds
     * @return array<string, float>
     */
    public static function ringkasanSaldo(?array $rayonIds = null): array
    {
        $query = static::query();

        if ($rayonIds !== null) {
            if (empty($rayonIds)) {
                return [
                    'pagi_berbagi_masuk' => 0.0,
                    'pagi_berbagi_keluar' => 0.0,
                    'pagi_berbagi_saldo' => 0.0,
                    'infak_masjid_masuk' => 0.0,
                    'infak_masjid_keluar' => 0.0,
                    'infak_masjid_saldo' => 0.0,
                    'total_masuk' => 0.0,
                    'total_keluar' => 0.0,
                    'total_saldo' => 0.0,
                ];
            }

            $query->whereIn('rayon_id', $rayonIds);
        }

        $rows = $query
            ->select(
                'jenis_infak',
                DB::raw("COALESCE(SUM(CASE WHEN tipe_transaksi = 'masuk' THEN nominal ELSE 0 END), 0) as total_masuk"),
                DB::raw("COALESCE(SUM(CASE WHEN tipe_transaksi = 'keluar' THEN nominal ELSE 0 END), 0) as total_keluar")
            )
            ->groupBy('jenis_infak')
            ->get()
            ->keyBy('jenis_infak');

        $pbMasuk = (float) ($rows->get(self::INFAK_PAGI_BERBAGI)?->total_masuk ?? 0);
        $pbKeluar = (float) ($rows->get(self::INFAK_PAGI_BERBAGI)?->total_keluar ?? 0);
        $imMasuk = (float) ($rows->get(self::INFAK_MASJID)?->total_masuk ?? 0);
        $imKeluar = (float) ($rows->get(self::INFAK_MASJID)?->total_keluar ?? 0);

        return [
            'pagi_berbagi_masuk' => $pbMasuk,
            'pagi_berbagi_keluar' => $pbKeluar,
            'pagi_berbagi_saldo' => $pbMasuk - $pbKeluar,
            'infak_masjid_masuk' => $imMasuk,
            'infak_masjid_keluar' => $imKeluar,
            'infak_masjid_saldo' => $imMasuk - $imKeluar,
            'total_masuk' => $pbMasuk + $imMasuk,
            'total_keluar' => $pbKeluar + $imKeluar,
            'total_saldo' => ($pbMasuk - $pbKeluar) + ($imMasuk - $imKeluar),
        ];
    }

    /** Generate kode transaksi unik untuk petty cash infak. */
    public static function generateKode(string $tanggal): string
    {
        $prefix = 'PC-' . date('Ymd', strtotime($tanggal)) . '-';
        $last = static::where('kode_transaksi', 'like', $prefix . '%')
            ->orderByDesc('kode_transaksi')
            ->value('kode_transaksi');

        $nextNumber = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
