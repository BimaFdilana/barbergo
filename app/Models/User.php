<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'telp', 'barbershop_id', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';
    public const ROLE_OWNER      = 'owner';
    public const ROLE_CUSTOMER   = 'customer';
    public const ROLE_DEVELOPER  = 'developer';

    /** Label dan warna lencana tiap peran; urutannya dipakai di daftar pengguna. */
    public const ROLE_META = [
        self::ROLE_SUPERADMIN => ['label' => 'Super admin', 'variant' => 'info'],
        self::ROLE_DEVELOPER  => ['label' => 'Developer',   'variant' => 'warning'],
        self::ROLE_OWNER      => ['label' => 'Pemilik',     'variant' => 'good'],
        self::ROLE_CUSTOMER   => ['label' => 'Pelanggan',   'variant' => 'neutral'],
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // ----------------------------------------------------------- relasi

    /** Hanya terisi untuk role owner: gerai yang dikelolanya. */
    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // ----------------------------------------------------------- peran

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isDeveloper(): bool
    {
        return $this->role === self::ROLE_DEVELOPER;
    }

    /**
     * Halaman utama sesuai peran. Dipakai saat masuk dan saat middleware peran
     * memantulkan akun yang salah alamat, supaya keduanya tidak bisa berbeda.
     */
    public function urlBeranda(): string
    {
        return match ($this->role) {
            self::ROLE_OWNER      => route('admin.dashboard'),
            self::ROLE_SUPERADMIN => route('super.dashboard'),
            self::ROLE_DEVELOPER  => route('dev.haversine'),
            default               => route('beranda'),
        };
    }

    public function scopeRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }

    // ----------------------------------------------------------- atribut

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? '', 0, 1));
    }
}
