<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barber extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'barbershop_id', 'nama', 'spesialisasi', 'telp', 'foto', 'aktif', 'hari_kerja',
    ];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'hari_kerja' => 'array'];
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Apakah kapster ini bekerja pada hari tersebut.
     *
     * `hari_kerja` kosong berarti ikut seluruh hari buka gerai — itulah
     * keadaan kapster yang belum pernah diatur jadwalnya.
     */
    public function bekerjaPada(string $hari): bool
    {
        return blank($this->hari_kerja) || in_array($hari, $this->hari_kerja, true);
    }

    /** Apakah kapster ini masih kosong pada tanggal & jam tertentu. */
    public function tersediaPada(string $tanggal, string $jam): bool
    {
        return ! $this->bookings()
            ->where('tanggal', $tanggal)
            ->where('jam', $jam)
            ->whereIn('status', ['menunggu', 'selesai'])
            ->exists();
    }
}
