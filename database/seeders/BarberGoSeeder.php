<?php

namespace Database\Seeders;

use App\Models\Booking;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Mengisi database dari data/dummy.json.
 *
 * Data dibuat oleh tools/gen_dummy.py (seed tetap, jadi hasilnya selalu sama).
 * Insert dilakukan lewat query builder secara berkelompok — bukan Eloquent —
 * karena ada belasan ribu baris; memakai model akan jauh lebih lambat dan
 * mengaktifkan global scope tenant yang tidak diperlukan saat seeding.
 */
class BarberGoSeeder extends Seeder
{
    private const CHUNK = 500;

    public function run(): void
    {
        $path = base_path('data/dummy.json');

        if (! is_file($path)) {
            throw new RuntimeException(
                "data/dummy.json tidak ditemukan. Jalankan dulu: python3 tools/gen_dummy.py"
            );
        }

        // sandi bawaannya umum diketahui, jadi tidak boleh terpasang di internet
        $sandi = config('app.sandi_demo');

        if (app()->isProduction() && (blank($sandi) || $sandi === 'password')) {
            throw new RuntimeException('Isi SANDI_DEMO di .env dengan sandi yang kuat sebelum mengisi data demo.');
        }

        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $now  = now();

        // bcrypt mahal — hitung sekali, pakai untuk semua akun demo
        $password = Hash::make($sandi ?: 'password');

        $minggu = $this->geserTanggal($data, $now);

        // TRUNCATE memicu implicit commit di MySQL, jadi dijalankan di luar transaksi
        $this->bersihkan();

        DB::transaction(function () use ($data, $now, $password) {
            $this->sisipkan('barbershops', $data['barbershops'], fn ($r) => [
                'id'       => $r['id'],
                'slug'     => $r['slug'],
                'nama'     => $r['nama'],
                'alamat'   => $r['alamat'],
                'lat'      => $r['lat'],
                'lng'      => $r['lng'],
                'telp'     => $r['telp'],
                'buka'     => $r['buka'],
                'tutup'    => $r['tutup'],
                'logo'     => $r['logo'],
                'foto'     => "assets/gerai/{$r['slug']}.webp",
                'status'            => 'aktif',
                'diverifikasi_pada' => $now->copy()->subMonthsNoOverflow(18 - $r['id'] * 3)->addDays(4),
                'created_at'        => $now->copy()->subMonthsNoOverflow(18 - $r['id'] * 3),
                'updated_at'        => $now,
            ]);

            $this->sisipkan('users', $data['users'], fn ($r) => [
                'id'            => $r['id'],
                'name'          => $r['nama'],
                'email'         => $r['email'],
                'email_verified_at' => $now,
                'password'      => $password,
                'role'          => $r['role'],
                'telp'          => $r['telp'],
                'barbershop_id' => $r['barbershop_id'],
                // pelanggan bergabung bertahap sepanjang setahun terakhir;
                // pemilik dibuat sehari sebelum gerainya, seperti alur daftar mitra
                'created_at'    => $r['role'] === 'customer'
                    ? $now->copy()->subDays(350 - ($r['id'] % 50) * 7)
                    : $now->copy()->subMonthsNoOverflow(18 - ($r['barbershop_id'] ?? 6) * 3)->subDay(),
                'updated_at'    => $now,
            ]);

            $this->sisipkan('operating_hours', $data['operating_hours'], fn ($r) => [
                'barbershop_id' => $r['barbershop_id'],
                'hari'          => $r['hari'],
                'jam_buka'      => $r['jam_buka'],
                'jam_tutup'     => $r['jam_tutup'],
                'tutup'         => $r['tutup'],
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            $this->sisipkan('services', $data['services'], fn ($r) => [
                'id'            => $r['id'],
                'barbershop_id' => $r['barbershop_id'],
                'slug'          => $r['slug'],
                'nama'          => $r['nama'],
                'deskripsi'     => $r['deskripsi'],
                'harga'         => $r['harga'],
                'durasi_menit'  => $r['durasi_menit'],
                'foto'          => $r['foto'],
                'aktif'         => $r['aktif'],
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            $this->sisipkan('barbers', $data['barbers'], fn ($r) => [
                'id'            => $r['id'],
                'barbershop_id' => $r['barbershop_id'],
                'nama'          => $r['nama'],
                'spesialisasi'  => $r['spesialisasi'],
                'telp'          => $r['telp'],
                'aktif'         => $r['aktif'],
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            $this->sisipkan('bookings', $data['bookings'], fn ($r) => [
                'id'            => $r['id'],
                'kode_tiket'    => $r['kode_tiket'],
                'user_id'       => $r['user_id'],
                'barbershop_id' => $r['barbershop_id'],
                'service_id'    => $r['service_id'],
                'barber_id'     => $r['barber_id'],
                'tanggal'       => $r['tanggal'],
                'jam'           => $r['jam'],
                'harga'         => $r['harga'],
                'status'        => $r['status'],
                'catatan'       => $r['catatan'] ?: null,
                'dikonfirmasi_pada' => $r['status'] === 'selesai'
                    ? $r['tanggal'].' '.$r['jam'].':00'
                    : null,
                'created_at'    => $r['created_at'],
                'updated_at'    => $r['created_at'],
            ]);

            $this->sisipkan('transactions', $data['transactions'], fn ($r) => [
                'id'            => $r['id'],
                'barbershop_id' => $r['barbershop_id'],
                'jenis'         => $r['jenis'],
                'kategori'      => $r['kategori'],
                'deskripsi'     => $r['deskripsi'],
                'nominal'       => $r['nominal'],
                'tanggal'       => $r['tanggal'],
                'booking_id'    => $r['booking_id'],
                'otomatis'      => $r['otomatis'],
                'created_at'    => $r['tanggal'].' 20:00:00',
                'updated_at'    => $r['tanggal'].' 20:00:00',
            ]);

            $this->sisipkan('reviews', $data['reviews'], fn ($r) => [
                'id'            => $r['id'],
                'booking_id'    => $r['booking_id'],
                'user_id'       => $r['user_id'],
                'barbershop_id' => $r['barbershop_id'],
                'rating'        => $r['rating'],
                'komentar'      => $r['komentar'],
                'tanggal'       => $r['tanggal'],
                'created_at'    => $r['tanggal'].' 21:00:00',
                'updated_at'    => $r['tanggal'].' 21:00:00',
            ]);
        });

        if ($minggu > 0) {
            $this->selesaikanYangTerlewat();
        }

        $this->liburContoh($now);
        $this->mitraMenunggu($now, $password);
        $this->akunDeveloper($now, $password);

        $this->ringkasan();
    }

    /**
     * Tanggal di dummy.json tetap. Tanpa digeser, demo yang dipasang sebulan
     * kemudian tampil tanpa jadwal mendatang dan tanpa pemasukan terbaru.
     *
     * Digeser per minggu penuh, supaya hari ramai tetap jatuh di hari yang sama.
     */
    private function geserTanggal(array &$data, $now): int
    {
        $dibuat = Carbon::parse($data['meta']['generated'])->startOfDay();
        $minggu = max(0, intdiv((int) $dibuat->diffInDays($now->copy()->startOfDay()), 7));

        if ($minggu > 0) {
            foreach (['bookings' => ['tanggal', 'created_at'], 'transactions' => ['tanggal'], 'reviews' => ['tanggal']] as $tabel => $kolom) {
                foreach ($data[$tabel] as &$baris) {
                    foreach ($kolom as $k) {
                        $format    = strlen($baris[$k]) > 10 ? 'Y-m-d H:i:s' : 'Y-m-d';
                        $baris[$k] = Carbon::parse($baris[$k])->addWeeks($minggu)->format($format);
                    }
                }
                unset($baris);
            }
        }

        return $minggu;
    }

    /** Sisa hari setelah pembulatan minggu: antreannya sudah lewat, jadi diselesaikan. */
    private function selesaikanYangTerlewat(): void
    {
        Booking::withoutGlobalScope('tenant')->with('service')
            ->where('status', 'menunggu')
            ->whereDate('tanggal', '<', today()->subDay())
            ->get()->each->tandaiSelesai();
    }

    /**
     * Dua pendaftar yang belum diverifikasi, supaya antrean super admin tidak
     * kosong di demo. Keduanya sengaja belum punya layanan atau kapster —
     * begitulah bentuk pendaftaran yang baru masuk.
     */
    private function mitraMenunggu($now, string $password): void
    {
        $pendaftar = [
            ['Gunting Emas Barbershop', 'gunting-emas-barbershop', 'Jl. Pramuka No. 21, Bengkalis Kota, Riau 28712',
             1.4742, 102.1089, '0813-7788-1201', 'Rian Hidayat', 'owner.guntingemas@barbergo.test', 3],
            ['Barberhouse Senggoro', 'barberhouse-senggoro', 'Jl. Kelapapati Laut No. 8, Senggoro, Bengkalis, Riau 28714',
             1.4815, 102.1232, '0812-6655-4410', 'Fauzan Akbar', 'owner.barberhouse@barbergo.test', 9],
        ];

        $baris = [];

        foreach ($pendaftar as $i => $p) {
            [$nama, $slug, $alamat, $lat, $lng, $telp, $pemilik, $email, $hariLalu] = $p;

            $daftarPada = $now->copy()->subDays($hariLalu);

            $gerai = DB::table('barbershops')->insertGetId([
                'slug' => $slug, 'nama' => $nama, 'alamat' => $alamat,
                'lat' => $lat, 'lng' => $lng, 'telp' => $telp,
                'buka' => '10:00:00', 'tutup' => '21:00:00',
                'logo' => 'assets/logo/logo-mark.svg', 'status' => 'menunggu',
                'created_at' => $daftarPada, 'updated_at' => $daftarPada,
            ]);

            DB::table('users')->insert([
                'name' => $pemilik, 'email' => $email, 'email_verified_at' => $daftarPada,
                'password' => $password, 'role' => 'owner', 'telp' => $telp,
                'barbershop_id' => $gerai,
                'created_at' => $daftarPada, 'updated_at' => $daftarPada,
            ]);

            foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $hari) {
                $baris[] = [
                    'barbershop_id' => $gerai, 'hari' => $hari,
                    'jam_buka' => '10:00:00', 'jam_tutup' => '21:00:00', 'tutup' => false,
                    'created_at' => $daftarPada, 'updated_at' => $daftarPada,
                ];
            }
        }

        DB::table('operating_hours')->insert($baris);

        $this->command?->getOutput()->writeln(
            sprintf('  <fg=green>✓</> %-16s %s baris (menunggu verifikasi)', 'pendaftar', count($pendaftar))
        );
    }

    /**
     * Dua contoh hari libur, supaya fitur tutup sementara terlihat di demo
     * tanpa pemilik perlu mengisinya lebih dulu.
     */
    private function liburContoh($now): void
    {
        $baris = [
            [1, 'Renovasi ruang tunggu', 10, 12],
            [2, 'Libur Tahun Baru',       9, 10],
        ];

        $this->sisipkan('holidays', $baris, fn ($r) => [
            'barbershop_id' => $r[0],
            'keterangan'    => $r[1],
            'mulai'         => today()->copy()->addDays($r[2])->toDateString(),
            'selesai'       => today()->copy()->addDays($r[3])->toDateString(),
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }

    /** Kosongkan tabel milik aplikasi, urut dari yang paling bergantung. */
    private function bersihkan(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        foreach (['reviews', 'transactions', 'bookings', 'barbers', 'services',
                  'holidays', 'operating_hours', 'users', 'barbershops'] as $tabel) {
            DB::table($tabel)->truncate();
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function sisipkan(string $tabel, array $baris, callable $peta): void
    {
        $total = count($baris);

        foreach (array_chunk($baris, self::CHUNK) as $potongan) {
            DB::table($tabel)->insert(array_map($peta, $potongan));
        }

        $this->command?->getOutput()->writeln(
            sprintf('  <fg=green>✓</> %-16s %s baris', $tabel, number_format($total, 0, ',', '.'))
        );
    }

    /**
     * Akun developer: hanya membuka panel perhitungan Haversine. Dibuat di sini,
     * bukan lewat form pendaftaran — tidak ada jalan mendaftar sebagai developer.
     */
    private function akunDeveloper($now, string $password): void
    {
        DB::table('users')->insert([
            'name'              => 'Developer BarberGo',
            'email'             => 'developer@barbergo.test',
            'email_verified_at' => $now,
            'password'          => $password,
            'role'              => 'developer',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
    }

    private function ringkasan(): void
    {
        $masuk  = (int) DB::table('transactions')->where('jenis', 'pemasukan')->sum('nominal');
        $keluar = (int) DB::table('transactions')->where('jenis', 'pengeluaran')->sum('nominal');
        $rp     = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');

        $this->command?->getOutput()->writeln([
            '',
            '  Pemasukan   : '.$rp($masuk),
            '  Pengeluaran : '.$rp($keluar),
            '  Saldo       : '.$rp($masuk - $keluar),
            '',
            '  Login demo  : owner.razor@barbergo.test / '.(config('app.sandi_demo') ? '(SANDI_DEMO di .env)' : 'password'),
        ]);
    }
}
