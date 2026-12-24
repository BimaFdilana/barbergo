<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'barbershop_id', 'jenis', 'kategori', 'deskripsi',
        'nominal', 'tanggal', 'booking_id', 'otomatis',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'nominal' => 'integer', 'otomatis' => 'boolean'];
    }

    public const KATEGORI_PENGELUARAN = [
        'Sewa Tempat', 'Gaji Kapster', 'Alat & Perlengkapan',
        'Listrik & Air', 'Pomade & Shampo', 'Kebersihan', 'Promosi', 'Lainnya',
    ];

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function scopeMasuk(Builder $query): Builder
    {
        return $query->where('jenis', 'pemasukan');
    }

    public function scopeKeluar(Builder $query): Builder
    {
        return $query->where('jenis', 'pengeluaran');
    }

    public function scopePeriode(Builder $query, string $dari, string $sampai): Builder
    {
        return $query->whereBetween('tanggal', [$dari, $sampai]);
    }

    public function getNominalFormatAttribute(): string
    {
        return 'Rp '.number_format($this->nominal, 0, ',', '.');
    }
}
