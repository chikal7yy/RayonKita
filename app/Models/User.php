<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PS = 'ps';
    public const ROLE_SISWA = 'siswa';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_PS => 'Pembimbing Siswa',
        self::ROLE_SISWA => 'Siswa',
    ];

    protected $table = 'tb_users';

    protected $fillable = ['rayon_id', 'name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    /** Rayon yang dipegang oleh PS ini. */
    public function rayonBinaan(): HasMany
    {
        return $this->hasMany(Rayon::class, 'ps_id');
    }

    public function murid(): HasOne
    {
        return $this->hasOne(Murid::class, 'user_id');
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'user_id');
    }

    public function keterlambatans(): HasMany
    {
        return $this->hasMany(Keterlambatan::class, 'siswa_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPs(): bool
    {
        return $this->role === self::ROLE_PS;
    }

    public function isSiswa(): bool
    {
        return $this->role === self::ROLE_SISWA;
    }

    public function isBendahara(): bool
    {
        return $this->isSiswa() && (bool) $this->murid?->is_bendahara;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    /** Daftar ID Rayon binaan PS. */
    public function binaanRayonIds(): array
    {
        return $this->rayonBinaan()->pluck('id')->all();
    }

    /** Query siswa di Rayon binaan PS ini. */
    public function siswaBinaan(): Builder
    {
        return static::query()
            ->where('role', self::ROLE_SISWA)
            ->whereIn('rayon_id', $this->rayonBinaan()->select('id'));
    }
}
