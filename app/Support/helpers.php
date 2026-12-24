<?php

use Carbon\Carbon;

if (! function_exists('rupiah')) {
    /** Format angka jadi rupiah: 50000 → "Rp 50.000". */
    function rupiah(int|float|null $nilai, bool $simbol = true): string
    {
        $angka = number_format((float) $nilai, 0, ',', '.');

        return $simbol ? "Rp {$angka}" : $angka;
    }
}

if (! function_exists('rupiah_singkat')) {
    /** Versi ringkas untuk sumbu grafik: 1250000 → "Rp 1,3 jt". */
    function rupiah_singkat(int|float|null $nilai): string
    {
        $n = (float) $nilai;

        return match (true) {
            abs($n) >= 1_000_000_000 => 'Rp '.rtrim(rtrim(number_format($n / 1_000_000_000, 1, ',', '.'), '0'), ',').' M',
            abs($n) >= 1_000_000     => 'Rp '.rtrim(rtrim(number_format($n / 1_000_000, 1, ',', '.'), '0'), ',').' jt',
            abs($n) >= 1_000         => 'Rp '.rtrim(rtrim(number_format($n / 1_000, 1, ',', '.'), '0'), ',').' rb',
            default                  => 'Rp '.number_format($n, 0, ',', '.'),
        };
    }
}

if (! function_exists('jarak_format')) {
    /** 0.42 → "420 m" · 4.26 → "4,26 km". */
    function jarak_format(?float $km): string
    {
        if ($km === null) {
            return '-';
        }

        return $km < 1
            ? number_format($km * 1000, 0, ',', '.').' m'
            : number_format($km, 2, ',', '.').' km';
    }
}

if (! function_exists('tanggal_id')) {
    /** 2026-12-23 → "23 Desember 2026". */
    function tanggal_id(Carbon|string|null $tanggal, string $format = 'j F Y'): string
    {
        if (! $tanggal) {
            return '-';
        }

        return Carbon::parse($tanggal)->translatedFormat($format);
    }
}

if (! function_exists('jam_format')) {
    /** "14:00:00" → "14.00" (gaya penulisan jam Indonesia). */
    function jam_format(?string $jam): string
    {
        if (! $jam) {
            return '-';
        }

        return str_replace(':', '.', substr($jam, 0, 5));
    }
}

if (! function_exists('inisial')) {
    /** "Yoga Ramadhan" → "YR". Dipakai untuk avatar huruf saat tidak ada foto. */
    function inisial(?string $nama, int $jumlah = 2): string
    {
        $kata = preg_split('/\\s+/', trim((string) $nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return mb_strtoupper(implode('', array_map(
            fn (string $k) => mb_substr($k, 0, 1),
            array_slice($kata, 0, $jumlah),
        ))) ?: '?';
    }
}

if (! function_exists('avatar_url')) {
    /**
     * Foto unggahan bila ada, selebihnya avatar inisial dari UI Avatars.
     *
     * Yang dikirim ke layanan luar itu hanya inisialnya, bukan nama lengkap:
     * gambarnya sama persis, dan nama pelanggan tidak keluar dari sistem.
     */
    function avatar_url(?string $foto, ?string $nama): string
    {
        if (filled($foto)) {
            return asset($foto);
        }

        // satu nama selalu mendapat warna yang sama
        $warna = [['C8A253', '0B0F14'], ['EBD6A8', '0B0F14'], ['8A6516', 'FFFFFF'], ['5C4A2A', 'F6F1E8']];
        [$latar, $teks] = $warna[crc32((string) $nama) % count($warna)];

        return 'https://ui-avatars.com/api/?'.http_build_query([
            'name'       => implode(' ', mb_str_split(inisial($nama))),
            'background' => $latar,
            'color'      => $teks,
            'size'       => 128,
            'bold'       => 'true',
            'format'     => 'svg',
        ]);
    }
}

if (! function_exists('persen_selisih')) {
    /** Selisih relatif dua periode, untuk delta di kartu KPI. */
    function persen_selisih(float $sekarang, float $sebelumnya): ?float
    {
        if ($sebelumnya == 0.0) {
            return $sekarang == 0.0 ? 0.0 : null;   // null = tidak bisa dibandingkan
        }

        return round((($sekarang - $sebelumnya) / abs($sebelumnya)) * 100, 1);
    }
}

if (! function_exists('qr_svg')) {
    /**
     * Kode QR sebagai SVG siap disisipkan ke halaman.
     *
     * Ditanam langsung (inline), bukan sebagai berkas gambar, supaya tiket
     * tetap tampil saat dicetak atau disimpan sebagai PDF tanpa perlu
     * memuat sumber luar. Prolog XML dibuang karena hanya sah di awal berkas.
     */
    function qr_svg(string $data, int $ukuran = 200): string
    {
        $hasil = (new \Endroid\QrCode\Builder\Builder(
            writer: new \Endroid\QrCode\Writer\SvgWriter,
            data: $data,
            size: $ukuran,
            margin: 0,
        ))->build();

        return preg_replace('/^<\?xml.*?\?>\s*/s', '', $hasil->getString());
    }
}
