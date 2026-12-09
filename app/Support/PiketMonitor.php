<?php

namespace App\Support;

use App\Models\ActivityRecord;
use App\Models\ActivityType;
use App\Models\JadwalPiket;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Status piket tidak disimpan terpisah. Dihitung dari jadwal + catatan aktivitas "Piket Rayon"
 * pada tanggal tersebut, jadi tidak mungkin berbeda dengan data aktivitas yang sebenarnya.
 */
class PiketMonitor
{
    /**
     * @param  array<int>  $rayonIds
     * @return Collection<int, array{jadwal: JadwalPiket, rows: Collection}>
     *         tiap row: ['user' => User, 'status' => belum|pending|approved|rejected]
     */
    public static function untukTanggal(array $rayonIds, Carbon $tanggal): Collection
    {
        $jadwals = JadwalPiket::with(['rayon', 'users'])
            ->whereIn('rayon_id', $rayonIds)
            ->where('hari', Hari::dari($tanggal))
            ->get();

        $userIds = $jadwals->flatMap(fn ($j) => $j->users->pluck('id'))->unique()->values();

        $records = ActivityRecord::query()
            ->whereIn('user_id', $userIds)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->whereHas('type', fn ($q) => $q->where('nama_aktivitas', ActivityType::PIKET))
            ->get()
            ->groupBy('user_id');

        return $jadwals->map(function (JadwalPiket $jadwal) use ($records) {
            $rows = $jadwal->users->map(function ($user) use ($records) {
                $status = $records->get($user->id, collect())->pluck('status');

                return [
                    'user' => $user,
                    'status' => match (true) {
                        $status->contains(ActivityRecord::STATUS_APPROVED) => ActivityRecord::STATUS_APPROVED,
                        $status->contains(ActivityRecord::STATUS_PENDING) => ActivityRecord::STATUS_PENDING,
                        $status->contains(ActivityRecord::STATUS_REJECTED) => ActivityRecord::STATUS_REJECTED,
                        default => 'belum',
                    },
                ];
            });

            return ['jadwal' => $jadwal, 'rows' => $rows];
        });
    }
}
