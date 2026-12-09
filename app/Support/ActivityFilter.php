<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Filter bersama untuk daftar aktivitas dan export. */
class ActivityFilter
{
    public static function rules(): array
    {
        return [
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'activity_type_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'rayon_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public static function apply(Builder $query, array $f): Builder
    {
        if (! empty($f['dari'])) {
            $query->whereDate('tanggal', '>=', $f['dari']);
        }
        if (! empty($f['sampai'])) {
            $query->whereDate('tanggal', '<=', $f['sampai']);
        }
        if (! empty($f['activity_type_id'])) {
            $query->where('activity_type_id', $f['activity_type_id']);
        }
        if (! empty($f['status'])) {
            $query->where('status', $f['status']);
        }
        if (! empty($f['rayon_id'])) {
            $query->whereIn('user_id', User::query()->where('rayon_id', $f['rayon_id'])->select('id'));
        }
        if (! empty($f['q'])) {
            $query->whereIn('user_id', User::query()->where('nama', 'like', '%' . $f['q'] . '%')->select('id'));
        }

        return $query;
    }
}
