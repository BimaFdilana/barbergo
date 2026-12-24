@extends('layouts.app', ['tanpaKontainer' => true])

@section('judul', 'Tentang — '.config('app.name'))

@section('konten')
@php $lebar = 'mx-auto max-w-7xl px-4 sm:px-6 lg:px-8'; @endphp

{{-- ========================================================== pembuka --}}
<section class="relative overflow-hidden bg-ink-900 text-cream-100">
    {{-- tiang barber: satu-satunya hiasan, dan memang benda khas tempatnya --}}
    <div class="absolute inset-y-0 right-0 hidden w-24 lg:block xl:w-36" aria-hidden="true"
         style="background: repeating-linear-gradient(135deg, #F6F1E8 0 26px, #B3342B 26px 52px, #F6F1E8 52px 78px, #C8A253 78px 104px)"></div>

    <div class="{{ $lebar }} py-16 sm:py-24">
        <h1 class="max-w-3xl font-display text-4xl leading-[1.1] font-bold text-balance text-cream-100 sm:text-6xl">
            Cukur rambut di Bengkalis, tanpa duduk menunggu giliran.
        </h1>
        <p class="mt-6 max-w-xl text-lg leading-relaxed text-cream-100/75">
            {{ config('app.name') }} mengumpulkan barbershop di Kabupaten Bengkalis dalam satu tempat.
            Kamu lihat mana yang paling dekat, bandingkan tarifnya, lalu datang tepat di jam yang kamu pesan.
        </p>

        <dl class="mt-12 flex flex-wrap gap-x-14 gap-y-6">
            @foreach ([
                [$gerai, 'gerai aktif'],
                [$dilayani, 'potongan selesai dilayani'],
                [$ulasan, 'ulasan pelanggan'],
            ] as [$angka, $label])
                <div class="flex flex-col-reverse">
                    <dt class="mt-1 text-sm text-cream-100/70">{{ $label }}</dt>
                    <dd class="font-display text-4xl font-bold tabular-nums text-gold-500">{{ number_format($angka, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>

{{-- ======================================================= untuk siapa --}}
<section class="{{ $lebar }} py-16 sm:py-20" aria-labelledby="untuk-siapa">
    <h2 id="untuk-siapa" class="max-w-xl font-display text-3xl font-bold text-balance text-[var(--text-strong)]">
        Satu tempat untuk yang dicukur dan yang mencukur
    </h2>

    <div class="mt-10 grid gap-12 lg:grid-cols-2 lg:gap-0">
        @foreach ([
            ['Untuk pelanggan', 'lg:pr-14', [
                ['Cari dari posisi kamu', 'Gerai diurutkan dari yang paling dekat, lengkap dengan peta dan radiusnya.'],
                ['Tahu tarif sebelum datang', 'Harga dan lama pengerjaan tiap layanan tertulis di halaman gerai.'],
                ['Pegang tiketnya', 'Pilih kapster dan jam, lalu tunjukkan kode QR saat tiba.'],
            ], ['cari', 'Cari Barbershop Terdekat', 'primary']],
            ['Untuk pemilik gerai', 'lg:border-l lg:border-[var(--border)] lg:pl-14', [
                ['Atur gerai sendiri', 'Layanan, tarif, kapster, jam buka, dan hari libur ada di satu panel.'],
                ['Antrean yang terbaca', 'Reservasi masuk terlihat per hari, dan tiket divalidasi di kasir.'],
                ['Pembukuan ikut rapi', 'Pemasukan tercatat saat layanan selesai, lalu bisa diunduh sebagai laporan.'],
            ], ['mitra.daftar', 'Daftarkan Gerai', 'secondary']],
        ] as [$judul, $kelas, $isi, [$rute, $teks, $varian]])
            <div class="{{ $kelas }}">
                <h3 class="font-display text-xl font-semibold text-gold-600">{{ $judul }}</h3>
                <dl class="mt-5 space-y-5">
                    @foreach ($isi as [$inti, $ket])
                        <div>
                            <dt class="font-display text-lg font-semibold text-[var(--text-strong)]">{{ $inti }}</dt>
                            <dd class="mt-1 max-w-md leading-relaxed text-[var(--text)]">{{ $ket }}</dd>
                        </div>
                    @endforeach
                </dl>
                <x-button href="{{ route($rute) }}" :variant="$varian" class="mt-7">{{ $teks }}</x-button>
            </div>
        @endforeach
    </div>
</section>

{{-- ========================================================= haversine --}}
<section id="haversine" class="scroll-mt-16 border-t border-[var(--border)] bg-[var(--paper)]" aria-labelledby="judul-haversine">
    <div class="{{ $lebar }} grid grid-cols-[minmax(0,1fr)] gap-10 py-16 sm:py-20 lg:grid-cols-2 lg:items-center lg:gap-16">
        {{-- Bola bumi, dua titik, dan dua cara mengukurnya. Busurnya sengaja
             dilebih-lebihkan: di jarak kota bedanya tidak akan kelihatan. --}}
        <svg viewBox="0 0 480 420" class="mx-auto w-full max-w-lg" role="img"
             aria-label="Bola bumi dengan dua titik. Garis emas mengikuti lengkung permukaan, garis putus-putus menembus bumi.">
            <circle cx="240" cy="210" r="178" fill="var(--cream-100)" stroke="var(--text-strong)" stroke-width="2"/>
            <g fill="none" stroke="var(--text-muted)" stroke-opacity=".45" stroke-width="1.2">
                <ellipse cx="240" cy="210" rx="60" ry="178"/><ellipse cx="240" cy="210" rx="122" ry="178"/>
                <path d="M240 32v356M62 210h356M86 121h308M86 299h308"/>
            </g>
            <path d="M128 262 352 158" fill="none" stroke="var(--text-strong)" stroke-width="2" stroke-dasharray="6 7"/>
            <path d="M128 262C150 158 250 98 352 158" fill="none" stroke="var(--gold-600)" stroke-width="5" stroke-linecap="round"/>
            <circle cx="128" cy="262" r="10" fill="#2563EB" stroke="#fff" stroke-width="3"/>
            <circle cx="352" cy="158" r="12" fill="var(--gold-500)" stroke="#0F1419" stroke-width="3"/>
            <g font-family="var(--font-body)" font-size="16" font-weight="600" fill="var(--text-strong)"
               stroke="var(--cream-100)" stroke-width="5" paint-order="stroke" stroke-linejoin="round">
                <text x="108" y="292">Kamu</text>
                <text x="330" y="194">Gerai</text>
                <text x="196" y="112">jarak d</text>
            </g>
        </svg>

        <div>
            <h2 id="judul-haversine" class="font-display text-3xl font-bold text-balance text-[var(--text-strong)]">
                Bumi itu bulat, jadi jaraknya dihitung melengkung
            </h2>
            <div class="mt-5 max-w-xl space-y-4 leading-relaxed text-[var(--text)]">
                <p>
                    Koordinat GPS adalah sudut pada bola, bukan titik di kertas datar. Karena itu kami memakai
                    <strong class="text-[var(--text-strong)]">Algoritma Haversine</strong>, rumus yang mengikuti
                    lengkung permukaan bumi dari posisimu ke tiap gerai.
                </p>
                <p>
                    Hasilnya jarak garis lurus, bukan panjang jalan. Angkanya untuk mengurutkan gerai dan
                    membatasi radius, bukan untuk memperkirakan lama perjalanan.
                </p>
            </div>

            <figure class="mt-7">
                <pre class="overflow-x-auto border-l-4 border-gold-500 py-1 pl-5 font-mono text-sm leading-8 text-[var(--text-strong)]" tabindex="0">a = sin²(Δφ/2) + cos φ₁ · cos φ₂ · sin²(Δλ/2)
c = 2 · atan2(√a, √(1−a))
d = R · c</pre>
                <figcaption class="mt-3 text-sm text-[var(--text-muted)]">
                    φ garis lintang, λ garis bujur, R jari-jari bumi (6.371 km)
                </figcaption>
            </figure>
        </div>
    </div>
</section>
@endsection
