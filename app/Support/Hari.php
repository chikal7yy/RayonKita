<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Hari
{
    public const DAFTAR = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** Nama hari (bahasa Indonesia) dari sebuah tanggal. */
    public static function dari(CarbonInterface $tanggal): string
    {
        return self::DAFTAR[$tanggal->dayOfWeekIso - 1];
    }
}
