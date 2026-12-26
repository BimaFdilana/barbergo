<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'kode_tiket', 'user_id', 'barbershop_id', 'service_id', 'barber_id',
        'tanggal', 'jam', 'harga', 'status', 'catatan', 'dikonfirmasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'           => 'date',
            'harga'             => 'integer',
            'dikonfirmasi_pada' => 'datetime',
        ];
    }

    public const STATUS = ['menunggu', 'selesai', 'batal', 'hangus'];

    /** Label dan warna badge per status — dipakai di tabel & dashboard. */
    public const STATUS_META = [
        'menunggu' => ['label' => 'Menunggu', 'warna' => 'warning'],
        'selesai'  => ['label' => 'Selesai',  'warna' => 'good'],
        'batal'    => ['label' => 'Dibatalkan', 'warna' => 'neutral'],
        'hangus'   => ['label' => 'Hangus',   'warna' => 'critical'],
    ];

    // ----------------------------------------------------------- relasi

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    // ----------------------------------------------------------- scope

    public function scopeStatus(Builder $query, string|array $status): Builder
    {
        return $query->whereIn('status', (array) $status);
    }

    public function scopeHariIni(Builder $query): Builder
    {
        return $query->whereDate('tanggal', today());
    }

    /**
     * Pesanan yang memakai jatah satu booking per hari milik pelanggan. Hanya
     * pembatalan yang mengembalikan jatahnya.
     */
    public function scopeJatahHarian(Builder $query, int $userId): Builder
    {
        return $query->withoutGlobalScope('tenant')
            ->where('user_id', $userId)->where('status', '!=', 'batal');
    }

    public function scopeMendatang(Builder $query): Builder
    {
        return $query->whereDate('tanggal', '>=', today())->where('status', 'menunggu');
    }

    public function scopePeriode(Builder $query, string $dari, string $sampai): Builder
    {
        return $query->whereBetween('tanggal', [$dari, $sampai]);
    }

    // ----------------------------------------------------------- perilaku

    /** Apakah jam mulainya sudah lewat. */
    public function jadwalLewat(): bool
    {
        return $this->tanggal->copy()->setTimeFromTimeString($this->jam)->isPast();
    }

    /** Kode tiket acak yang belum terpakai, format BRG-XXXXXX. */
    public static function buatKodeTiket(): string
    {
        do {
            $kode = 'BRG-'.strtoupper(Str::random(6));
        } while (static::withoutGlobalScope('tenant')->where('kode_tiket', $kode)->exists());

        return $kode;
    }

    /**
     * Tandai booking selesai sekaligus catat pemasukannya.
     *
     * Inilah yang membuat laporan keuangan benar-benar otomatis: tanpa ini
     * admin harus mengetik ulang tiap transaksi secara manual.
     */
    public function tandaiSelesai(): void
    {
        if ($this->status === 'selesai') {
            return;
        }

        $this->update([
            'status'            => 'selesai',
            'dikonfirmasi_pada' => now(),
        ]);

        $this->transaction()->firstOrCreate(
            ['booking_id' => $this->id],
            [
                'barbershop_id' => $this->barbershop_id,
                'jenis'         => 'pemasukan',
                'kategori'      => 'Layanan',
                'deskripsi'     => ($this->service?->nama ?? 'Layanan')." — tiket {$this->kode_tiket}",
                'nominal'       => $this->harga,
                'tanggal'       => $this->tanggal,
                'otomatis'      => true,
            ]
        );
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_META[$this->status]['label'] ?? $this->status;
    }

    public function getHargaFormatAttribute(): string
    {
        return 'Rp '.number_format($this->harga, 0, ',', '.');
    }
}
