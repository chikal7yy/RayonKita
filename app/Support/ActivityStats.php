<?php

namespace App\Support;

use App\Models\ActivityRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Olah data aktivitas menjadi angka untuk grafik.
 * Tidak ada tabel khusus grafik: semuanya dihitung dari tb_activity_records.
 */
class ActivityStats
{
    /** Jumlah aktivitas per hari. Mengembalikan ['labels' => [...], 'data' => [...]]. */
    public static function perHari(Builder $query, Carbon $dari, Carbon $sampai): array
    {
        $rows = (clone $query)
            ->whereDate('tanggal', '>=', $dari->toDateString())
            ->whereDate('tanggal', '<=', $sampai->toDateString())
            ->selectRaw('DATE(tanggal) as hari, COUNT(*) as total')
            ->groupBy('hari')
            ->pluck('total', 'hari');

        $labels = [];
        $data = [];
        for ($d = $dari->copy(); $d->lte($sampai); $d->addDay()) {
            $labels[] = $d->translatedFormat('d M');
            $data[] = (int) ($rows[$d->toDateString()] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** Jumlah aktivitas per jenis aktivitas. */
    public static function perJenis(Builder $query, Carbon $dari, Carbon $sampai): array
    {
        $rows = (clone $query)
            ->whereDate('tb_activity_records.tanggal', '>=', $dari->toDateString())
            ->whereDate('tb_activity_records.tanggal', '<=', $sampai->toDateString())
            ->join('tb_activity_types', 'tb_activity_types.id', '=', 'tb_activity_records.activity_type_id')
            ->selectRaw('tb_activity_types.nama_aktivitas as nama, COUNT(*) as total')
            ->groupBy('tb_activity_types.nama_aktivitas')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('nama')->all(),
            'data' => $rows->pluck('total')->map(fn ($n) => (int) $n)->all(),
        ];
    }

    /** Jumlah aktivitas per status verifikasi. */
    public static function perStatus(Builder $query, ?Carbon $dari = null, ?Carbon $sampai = null): array
    {
        $q = clone $query;
        if ($dari && $sampai) {
            $q->whereDate('tanggal', '>=', $dari->toDateString())
                ->whereDate('tanggal', '<=', $sampai->toDateString());
        }

        $rows = $q->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            ActivityRecord::STATUS_PENDING => (int) ($rows[ActivityRecord::STATUS_PENDING] ?? 0),
            ActivityRecord::STATUS_APPROVED => (int) ($rows[ActivityRecord::STATUS_APPROVED] ?? 0),
            ActivityRecord::STATUS_REJECTED => (int) ($rows[ActivityRecord::STATUS_REJECTED] ?? 0),
        ];
    }
}
