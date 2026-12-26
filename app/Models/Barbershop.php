<?php

namespace App\Models;

use App\Services\HaversineService;
use App\Services\SlotService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barbershop extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug', 'nama', 'alamat', 'lat', 'lng',
        'telp', 'buka', 'tutup', 'kuota_slot', 'logo', 'foto', 'deskripsi',
        'status', 'catatan_admin', 'diverifikasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'lat'   => 'float',
            'lng'   => 'float',
            'kuota_slot'        => 'integer',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public const RADIUS_BUMI_KM = 6371;

    /**
     * Keadaan gerai di platform. Hanya `aktif` yang tayang untuk pelanggan.
     *
     * menunggu — baru mendaftar, belum diperiksa super admin
     * aktif    — lolos verifikasi, muncul di pencarian dan bisa menerima booking
     * ditolak  — pendaftarannya tidak diterima
     * nonaktif — pernah aktif, lalu dibekukan karena bermasalah
     */
    public const STATUS_META = [
        'menunggu' => ['label' => 'Menunggu verifikasi', 'variant' => 'warning'],
        'aktif'    => ['label' => 'Aktif',               'variant' => 'good'],
        'ditolak'  => ['label' => 'Ditolak',             'variant' => 'critical'],
        'nonaktif' => ['label' => 'Dibekukan',           'variant' => 'neutral'],
    ];

    /** Tayang untuk pelanggan: muncul di pencarian dan bisa dipesan. */
    public function tayang(): bool
    {
        return $this->status === 'aktif';
    }

    public function menungguVerifikasi(): bool
    {
        return $this->status === 'menunggu';
    }

    public function statusLabel(): string
    {
        return self::STATUS_META[$this->status]['label'] ?? $this->status;
    }

    // ----------------------------------------------------------- relasi

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function barbers(): HasMany
    {
        return $this->hasMany(Barber::class);
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class);
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(Holiday::class);
    }

    /** Keterangan libur pada satu tanggal, atau null bila gerai buka. */
    public function liburPada($tanggal): ?string
    {
        return $this->holidays()
            ->withoutGlobalScope('tenant')
            ->pada($tanggal)
            ->value('keterangan');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function owner()
    {
        return $this->hasOne(User::class)->where('role', 'owner');
    }

    // ----------------------------------------------------------- scope

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    /** Jadwal mingguan dan libur yang belum lewat, untuk dimuat sekaligus. */
    private static function relasiJadwal(): array
    {
        return [
            'operatingHours' => fn ($q) => $q->withoutGlobalScope('tenant'),
            'holidays'       => fn ($q) => $q->withoutGlobalScope('tenant')->belumLewat(),
        ];
    }

    /**
     * Lengkapi tiap gerai dengan angka ringkasan untuk kartu hasil pencarian:
     * jumlah layanan, tarif termurah, rata-rata rating, dan jumlah ulasan.
     *
     * Semuanya dihitung lewat subquery dalam satu kali jalan — tanpa ini
     * setiap kartu akan memicu query sendiri (N+1).
     *
     * Scope tenant sengaja dilepas: halaman pencarian bersifat publik, jadi
     * angkanya tidak boleh ikut mengecil ketika yang membuka kebetulan
     * pemilik salah satu gerai yang sedang login.
     */
    public function scopeDenganRingkasan(Builder $query): Builder
    {
        $lepasTenant = fn (Builder $q) => $q->withoutGlobalScope('tenant');
        $layananAktif = fn (Builder $q) => $q->withoutGlobalScope('tenant')->where('aktif', true);

        return $query
            ->with(self::relasiJadwal())
            ->withCount(['services' => $layananAktif, 'reviews' => $lepasTenant])
            ->withMin(['services as harga_termurah' => $layananAktif], 'harga')
            ->withAvg(['reviews as rata_rating' => $lepasTenant], 'rating');
    }

    /**
     * Hitung jarak tiap gerai dari titik pengguna memakai formula Haversine,
     * lalu urutkan dari yang terdekat.
     *
     *   a = sin²(Δφ/2) + cos φ₁ · cos φ₂ · sin²(Δλ/2)
     *   d = 2R · asin(√a)
     *
     * Dihitung langsung di SQL supaya pengurutan dan pembatasan radius
     * dikerjakan database, bukan di PHP setelah seluruh baris diambil.
     *
     * Hasil tersedia sebagai atribut `jarak_km` pada tiap model.
     */
    public function scopeNearest(
        Builder $query,
        float $lat,
        float $lng,
        ?float $radiusKm = null
    ): Builder {
        $r = self::RADIUS_BUMI_KM;

        $haversine = "(2 * {$r} * ASIN(SQRT(
            POWER(SIN(RADIANS(barbershops.lat - ?) / 2), 2) +
            COS(RADIANS(?)) * COS(RADIANS(barbershops.lat)) *
            POWER(SIN(RADIANS(barbershops.lng - ?) / 2), 2)
        )))";

        // addSelect, bukan select: `select()` akan membuang kolom agregat yang
        // sudah ditambahkan scope lain seperti `denganRingkasan()`
        $query->addSelect('barbershops.*')
              ->selectRaw("{$haversine} AS jarak_km", [$lat, $lat, $lng]);

        if ($radiusKm !== null) {
            // saring kasar dengan bounding box dulu supaya index (lat,lng) terpakai,
            // baru saring presisi dengan hasil Haversine
            $kotak = app(HaversineService::class)->kotakPembatas($lat, $lng, $radiusKm);

            $query->whereBetween('barbershops.lat', [$kotak['latMin'], $kotak['latMax']])
                  ->whereBetween('barbershops.lng', [$kotak['lngMin'], $kotak['lngMax']])
                  ->havingRaw('jarak_km <= ?', [$radiusKm]);
        }

        return $query->orderBy('jarak_km');
    }

    // ----------------------------------------------------------- atribut

    /**
     * Rata-rata rating, satu desimal. `null` bila gerai belum punya ulasan.
     *
     * Memakai nilai yang sudah dihitung `scopeDenganRingkasan()` bila ada,
     * dan baru query sendiri kalau scope itu tidak dipakai.
     */
    public function getRataRatingAttribute(): ?float
    {
        $nilai = array_key_exists('rata_rating', $this->attributes)
            ? $this->attributes['rata_rating']
            : $this->reviews()->avg('rating');

        return $nilai === null ? null : round((float) $nilai, 1);
    }

    public function getJarakFormatAttribute(): ?string
    {
        if (! isset($this->attributes['jarak_km'])) {
            return null;
        }

        $km = (float) $this->attributes['jarak_km'];

        return $km < 1
            ? number_format($km * 1000, 0, ',', '.').' m'
            : number_format($km, 2, ',', '.').' km';
    }

    /**
     * Gambar kecil gerai untuk daftar dan penanda peta: potongan persegi dari
     * fotonya, atau logo bila belum ada foto.
     *
     * Potongannya berkas tersendiri (`razor-barber-kecil.webp`), karena papan
     * nama jarang tepat di tengah foto dan pemotongan otomatis menghilangkannya.
     */
    public function getGambarAttribute(): ?string
    {
        return $this->foto
            ? preg_replace('/(\.\w+)$/', '-kecil$1', $this->foto)
            : $this->logo;
    }

    /**
     * Jam buka hari ini menurut jadwal mingguan dan hari libur — sumber yang
     * sama dengan slot pemesanan. `null` bila hari ini tutup seharian.
     *
     * @return array{buka:string, tutup:string}|null
     */
    public function getJamHariIniAttribute(): ?array
    {
        $this->loadMissing(self::relasiJadwal());

        return app(SlotService::class)->jamOperasional($this, today());
    }

    /** Apakah gerai sedang buka pada saat ini (zona waktu aplikasi). */
    public function getSedangBukaAttribute(): bool
    {
        $jam      = $this->jam_hari_ini;
        $sekarang = now()->format('H:i:s');

        return $jam && $sekarang >= $jam['buka'] && $sekarang < $jam['tutup'];
    }

    /** Jam buka yang masih akan datang hari ini, atau null bila sudah lewat atau libur. */
    public function getBukaNantiAttribute(): ?string
    {
        $buka = $this->jam_hari_ini['buka'] ?? null;

        return $buka && now()->format('H:i:s') < $buka ? $buka : null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
