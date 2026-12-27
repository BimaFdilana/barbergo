@extends('layouts.super')

@section('judul', 'Perhitungan Haversine — '.config('app.name'))
@section('judul-halaman', 'Perhitungan Haversine')
@section('subjudul', 'Setiap langkah dari koordinat sampai jarak')

@push('head')
    @vite('resources/js/map.js')
@endpush

@section('konten')
@php
    $n    = fn (float $v, int $d) => number_format($v, $d, ',', '.');
    $kord = fn (float $v) => number_format($v, 6, '.', '');
    // radius boleh pecahan ("2.5") tapi 5.0 cukup ditulis "5"
    $rad  = rtrim(rtrim(number_format($radius, 2, ',', ''), '0'), ',');
    $R    = \App\Services\HaversineService::RADIUS_BUMI_KM;
    $dasar = ['lat' => $titik['lat'], 'lng' => $titik['lng'], 'radius' => $radius];

    $penanda = $hasil->map(fn ($h) => [
        'nama'   => $h['gerai']->nama,
        'lat'    => $h['gerai']->lat,
        'lng'    => $h['gerai']->lng,
        'gambar' => asset($h['gerai']->logo),
        'harga'  => $n($h['langkah']['d'], 6).' km',
        'jarak'  => $h['gerai']->jarak_format,
        'url'    => route('super.haversine', [...$dasar, 'gerai' => $h['gerai']->slug]).'#langkah',
    ])->values();

    $kartu = 'rounded-2xl border border-[var(--border)] bg-[var(--paper)]';
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]"
     x-data="petaHaversine({ titik: {{ Js::from($titik) }}, gerai: {{ Js::from($penanda) }},
                             radius: {{ $radius }}, kotak: {{ Js::from($kotak) }} })">

    <section class="{{ $kartu }} relative isolate overflow-hidden xl:order-2 xl:col-start-1 xl:row-start-1" aria-label="Peta perhitungan">
        <div id="peta-haversine" class="h-96 w-full xl:h-full xl:min-h-112"></div>
    </section>

    {{-- ------------------------------------------------------- masukan --}}
    <section class="{{ $kartu }} p-5 xl:col-start-2">
        <h2 class="font-display font-semibold text-[var(--text-strong)]">Titik asal dan radius</h2>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Bisa juga dengan mengetuk peta atau menggeser titik birunya.</p>

        <form method="GET" class="mt-4 space-y-4">
            @foreach (['lat' => 'Lintang φ₁ (derajat)', 'lng' => 'Bujur λ₁ (derajat)'] as $nama => $label)
                <div>
                    <label for="{{ $nama }}" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">{{ $label }}</label>
                    <input id="{{ $nama }}" name="{{ $nama }}" type="number" step="any" required
                           value="{{ old($nama, $kord($titik[$nama])) }}"
                           class="h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4 font-mono
                                  text-sm text-[var(--text-strong)] hover:border-gold-400">
                    @error($nama)<p class="mt-1 text-sm text-[var(--status-critical)]">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div>
                <label for="radius" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Radius (km)</label>
                <input id="radius" name="radius" type="number" step="any" min="0.1" max="500" list="radius-aplikasi"
                       value="{{ old('radius', $radius) }}"
                       class="h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4 font-mono
                              text-sm text-[var(--text-strong)] hover:border-gold-400">
                <datalist id="radius-aplikasi">
                    @foreach ($pilihanRadius as $r)<option value="{{ $r }}"></option>@endforeach
                </datalist>
                @error('radius')<p class="mt-1 text-sm text-[var(--status-critical)]">{{ $message }}</p>@enderror
            </div>

            <x-button type="submit" class="w-full">Hitung ulang</x-button>
            <div class="grid grid-cols-2 gap-2">
                <x-button type="button" variant="secondary" size="sm" x-on:click="lokasiSaya()">Lokasi saya</x-button>
                <x-button href="{{ route('super.haversine', [...$acuan, 'radius' => $radius]) }}" variant="secondary" size="sm">Titik acuan</x-button>
            </div>
            <p x-show="galat" x-cloak x-text="galat" role="alert" class="text-sm text-[var(--status-warning)]"></p>
        </form>
    </section>
</div>

{{-- ---------------------------------------------------- hasil saringan --}}
<section class="{{ $kartu }} mt-4 p-5" aria-labelledby="judul-saring">
    <h2 id="judul-saring" class="font-display font-semibold text-[var(--text-strong)]">Saringan radius {{ $rad }} km</h2>

    <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-5 lg:grid-cols-4">
        @foreach ([
            ['Gerai aktif', $hasil->count(), 'dihitung jaraknya'],
            ['Lolos kotak pembatas', $hasil->where('dalamKotak', true)->count(), 'saringan kasar lewat indeks'],
            ['Lolos radius', $hasil->where('dalamRadius', true)->count(), 'd ≤ '.$rad.' km'],
            ['Beda SQL dan PHP', $n(($hasil->max('selisih') ?? 0) * 1_000_000, 4).' mm', 'selisih terbesar'],
        ] as [$label, $nilai, $ket])
            <div>
                <dt class="text-sm text-[var(--text-muted)]">{{ $label }}</dt>
                <dd class="mt-0.5 font-display text-2xl font-bold tabular-nums text-[var(--text-strong)]">{{ $nilai }}
                    <span class="block font-sans text-xs font-normal text-[var(--text-muted)]">{{ $ket }}</span></dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-5 grid grid-cols-[minmax(0,1fr)] gap-5 border-t border-[var(--border)] pt-5 lg:grid-cols-2">
        <div>
            <h3 class="text-sm font-semibold text-[var(--text-strong)]">Kotak pembatas (garis putus-putus biru di peta)</h3>
            <pre class="mt-2 overflow-x-auto font-mono text-xs leading-6 text-[var(--text)]" tabindex="0">δ    = r / R = {{ $rad }} / {{ $n($R, 0) }} = {{ $n($radius / $R, 12) }} rad
Δlat = δ × 180/π = {{ $n($kotak['latMax'] - $titik['lat'], 8) }}°
Δlng = asin(sin δ / cos φ₁) × 180/π = {{ $n($kotak['lngMax'] - $titik['lng'], 8) }}°</pre>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-[var(--text-strong)]">Rentang yang diperiksa</h3>
            <pre class="mt-2 overflow-x-auto font-mono text-xs leading-6 text-[var(--text)]" tabindex="0">lintang  {{ $kord($kotak['latMin']) }}  sampai  {{ $kord($kotak['latMax']) }}
bujur    {{ $kord($kotak['lngMin']) }}  sampai  {{ $kord($kotak['lngMax']) }}</pre>
        </div>
    </div>
</section>

{{-- -------------------------------------------------------- semua gerai --}}
<section class="{{ $kartu }} mt-4 min-w-0" aria-labelledby="judul-tabel">
    <header class="px-5 pt-5 pb-4">
        <h2 id="judul-tabel" class="font-display font-semibold text-[var(--text-strong)]">Semua gerai</h2>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Urut dari yang terdekat. Pilih nama gerai untuk melihat langkah lengkapnya.</p>
    </header>

    @if ($hasil->isEmpty())
        <p class="px-5 pb-6 text-[var(--text-muted)]">Belum ada gerai aktif untuk dihitung.</p>
    @else
        <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="judul-tabel">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-y border-[var(--border)] bg-[var(--cream-50)] text-[var(--text-muted)]">
                    <tr>
                        @foreach (['Gerai', 'Saringan', 'd SQL (km)', 'd PHP (km)', 'a', 'c (rad)', 'Δφ (rad)', 'Δλ (rad)', 'φ₂ (°)', 'λ₂ (°)'] as $k => $kolom)
                            <th scope="col" class="px-4 py-3 font-semibold {{ $k > 1 ? 'text-right' : '' }}">{{ $kolom }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($hasil as $h)
                        @php $l = $h['langkah']; $aktif = $h['gerai']->is($pilih['gerai']); @endphp
                        <tr class="border-b border-[var(--border)] last:border-0 {{ $aktif ? 'bg-gold-500/10' : '' }}">
                            <th scope="row" class="px-4 py-3 text-left font-medium">
                                <a href="{{ route('super.haversine', [...$dasar, 'gerai' => $h['gerai']->slug]) }}#langkah"
                                   @if ($aktif) aria-current="true" @endif
                                   class="-my-1 inline-block py-1 text-[var(--text-strong)] underline decoration-gold-500 underline-offset-4 hover:text-gold-600">
                                    {{ $h['gerai']->nama }}
                                </a>
                            </th>
                            <td class="px-4 py-3">
                                @if ($h['dalamRadius'])
                                    <x-badge variant="good">Dalam radius</x-badge>
                                @elseif ($h['dalamKotak'])
                                    <x-badge variant="warning">Dalam kotak, luar radius</x-badge>
                                @else
                                    <x-badge>Di luar kotak</x-badge>
                                @endif
                            </td>
                            @foreach ([
                                $n((float) $h['gerai']->jarak_km, 6), $n($l['d'], 6),
                                $n($l['a'], 14), $n($l['c'], 12),
                                $n($l['dPhi'], 10), $n($l['dLambda'], 10),
                                $kord($l['lat2']), $kord($l['lng2']),
                            ] as $nilai)
                                <td class="px-4 py-3 text-right font-mono text-xs text-[var(--text)]">{{ $nilai }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{-- ---------------------------------------------------- langkah lengkap --}}
@if ($pilih)
    @php
        $l = $pilih['langkah'];
        $langkah = [
            ['Ubah derajat ke radian', 'Fungsi trigonometri menerima radian: rad = derajat × π / 180.', [
                ['φ₁', $kord($l['lat1']).' × π/180', $n($l['phi1'], 12).' rad'],
                ['λ₁', $kord($l['lng1']).' × π/180', $n($l['lambda1'], 12).' rad'],
                ['φ₂', $kord($l['lat2']).' × π/180', $n($l['phi2'], 12).' rad'],
                ['λ₂', $kord($l['lng2']).' × π/180', $n($l['lambda2'], 12).' rad'],
            ]],
            ['Hitung selisih koordinat', 'Tujuan dikurangi asal. Tanda minus berarti ke selatan atau ke barat.', [
                ['Δφ = φ₂ − φ₁', $n($l['dLat'], 6).'° × π/180', $n($l['dPhi'], 12).' rad'],
                ['Δλ = λ₂ − λ₁', $n($l['dLng'], 6).'° × π/180', $n($l['dLambda'], 12).' rad'],
            ]],
            ['Hitung a', 'a = sin²(Δφ/2) + cos φ₁ · cos φ₂ · sin²(Δλ/2)', [
                ['sin²(Δφ/2)', 'sin²('.$n($l['dPhi'] / 2, 12).')', $n($l['sukuLintang'], 16)],
                ['cos φ₁', 'cos('.$n($l['phi1'], 12).')', $n($l['cosPhi1'], 12)],
                ['cos φ₂', 'cos('.$n($l['phi2'], 12).')', $n($l['cosPhi2'], 12)],
                ['sin²(Δλ/2)', 'sin²('.$n($l['dLambda'] / 2, 12).')', $n($l['sukuBujur'], 16)],
                ['a', $n($l['sukuLintang'], 16).' + '.$n($l['cosPhi1'] * $l['cosPhi2'] * $l['sukuBujur'], 16), $n($l['a'], 16)],
            ]],
            ['Hitung sudut pusat c', 'c = 2 · atan2(√a, √(1−a))', [
                ['√a', '√'.$n($l['a'], 16), $n($l['akarA'], 14)],
                ['√(1−a)', '√(1 − '.$n($l['a'], 16).')', $n($l['akarSisa'], 14)],
                ['c', '2 · atan2('.$n($l['akarA'], 14).'; '.$n($l['akarSisa'], 14).')', $n($l['c'], 14).' rad'],
            ]],
            ['Kalikan jari-jari bumi', 'd = R · c', [
                ['R', 'jari-jari rata-rata bumi', $n($R, 0).' km'],
                ['d', $n($R, 0).' × '.$n($l['c'], 14), $n($l['d'], 9).' km'],
                ['dalam meter', $n($l['d'], 9).' × 1.000', $n($l['d'] * 1000, 3).' m'],
            ]],
            ['Bandingkan dengan SQL', 'Pencarian memakai bentuk d = 2R · asin(√a). Secara matematis sama dengan langkah 4 dan 5.', [
                ['d (asin, PHP)', '2 × '.$n($R, 0).' × asin('.$n($l['akarA'], 14).')', $n($l['dAsin'], 9).' km'],
                ['d (kueri MySQL)', 'kolom jarak_km', $n((float) $pilih['gerai']->jarak_km, 9).' km'],
                ['tampil ke pelanggan', 'dibulatkan dua desimal', $pilih['gerai']->jarak_format],
            ]],
        ];
    @endphp

    <section id="langkah" class="{{ $kartu }} mt-4 scroll-mt-20" aria-labelledby="judul-langkah">
        <header class="flex flex-wrap items-center justify-between gap-4 p-5">
            <div class="flex items-center gap-4">
                <img src="{{ asset($pilih['gerai']->logo) }}" alt="" class="size-12 rounded-full">
                <div>
                    <h2 id="judul-langkah" class="font-display font-semibold text-[var(--text-strong)]">
                        Langkah lengkap: {{ $pilih['gerai']->nama }}
                    </h2>
                    <p class="text-sm text-[var(--text-muted)]">{{ $pilih['gerai']->alamat }}</p>
                </div>
            </div>
            <p class="font-display text-2xl font-bold tabular-nums text-[var(--text-strong)]">{{ $n($l['d'], 4) }} km</p>
        </header>

        <ol>
            @foreach ($langkah as $i => [$judul, $ket, $baris])
                <li class="grid gap-x-8 gap-y-3 border-t border-[var(--border)] p-5 lg:grid-cols-[16rem_minmax(0,1fr)]">
                    <div>
                        <h3 class="font-semibold text-[var(--text-strong)]">{{ $i + 1 }}. {{ $judul }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-[var(--text-muted)]">{{ $ket }}</p>
                    </div>
                    <dl class="min-w-0 divide-y divide-[var(--border)] font-mono text-xs">
                        @foreach ($baris as [$simbol, $isi, $nilai])
                            <div class="grid gap-x-4 gap-y-0.5 py-2 first:pt-0 last:pb-0 sm:grid-cols-[8.5rem_minmax(0,1fr)_auto]">
                                <dt class="font-semibold text-[var(--text-strong)]">{{ $simbol }}</dt>
                                <dd class="break-words text-[var(--text-muted)]">{{ $isi }}</dd>
                                <dd class="text-[var(--text-strong)] sm:text-right">{{ $nilai }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </li>
            @endforeach
        </ol>
    </section>
@endif

{{-- --------------------------------------------------------------- sql --}}
<section class="{{ $kartu }} mt-4 p-5" aria-labelledby="judul-sql">
    <h2 id="judul-sql" class="font-display font-semibold text-[var(--text-strong)]">Kueri yang dijalankan pencarian</h2>
    <p class="mt-1 text-sm text-[var(--text-muted)]">
        Dari <code class="font-mono text-xs">Barbershop::nearest()</code>, dengan titik dan radius di atas.
    </p>
    <pre class="mt-4 overflow-x-auto rounded-xl bg-ink-900 p-4 font-mono text-xs leading-6 text-cream-100" tabindex="0">{{ $sql }}</pre>
</section>
@endsection

@push('head')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('petaHaversine', (awal) => ({
            galat: '',

            init() {
                const pindah = (lat, lng) => this.pindah(lat, lng);
                const pasang = () => window.petaHasil({
                    el: 'peta-haversine', pusat: awal.titik, titik: awal.titik, gerai: awal.gerai,
                    radiusKm: awal.radius, kotak: awal.kotak, onKlik: pindah, onGeserTitik: pindah,
                });

                window.petaHasil
                    ? pasang()
                    : window.addEventListener('peta:siap', pasang, { once: true });
            },

            /** Hitung ulang di server dari titik baru; radius dan gerainya dipertahankan. */
            pindah(lat, lng) {
                const url = new URL(window.location.href);
                url.hash = '';
                url.searchParams.set('lat', lat.toFixed(6));
                url.searchParams.set('lng', lng.toFixed(6));
                window.location.assign(url);
            },

            lokasiSaya() {
                if (! navigator.geolocation) {
                    this.galat = 'Peramban ini tidak mendukung deteksi lokasi.';
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    (p) => this.pindah(p.coords.latitude, p.coords.longitude),
                    () => { this.galat = 'Lokasi tidak bisa dideteksi. Ketuk peta sebagai gantinya.'; },
                    { enableHighAccuracy: true, timeout: 10000 },
                );
            },
        }));
    });
</script>
@endpush
