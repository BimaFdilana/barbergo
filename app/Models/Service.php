<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'barbershop_id', 'slug', 'nama', 'deskripsi',
        'harga', 'durasi_menit', 'foto', 'aktif',
    ];

    protected function casts(): array
    {
        return ['harga' => 'integer', 'durasi_menit' => 'integer', 'aktif' => 'boolean'];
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

    public function getHargaFormatAttribute(): string
    {
        return 'Rp '.number_format($this->harga, 0, ',', '.');
    }
}
