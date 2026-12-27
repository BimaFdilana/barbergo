@extends('layouts.super')

@section('judul', 'Validasi Haversine — '.config('app.name'))
@section('judul-halaman', 'Validasi jarak')
@section('subjudul', 'Hasil sistem dibanding hitungan manual')

@section('konten')
@php
    $n = fn (float $v, int $d) => number_format($v, $d, ',', '.');
    $kord = fn (float $v) => number_format($v, 6, '.', '');
@endphp

<section class="min-w-0 rounded-2xl border border-[var(--border)] bg-[var(--paper)]" aria-labelledby="judul-banding">
    <header class="p-5">
        <h2 id="judul-banding" class="font-display font-semibold text-[var(--text-strong)]">Perbandingan jarak</h2>
        <p class="mt-1 max-w-3xl text-sm leading-relaxed text-[var(--text-muted)]">
            Titik asal Politeknik Negeri Bengkalis ({{ $kord($acuan['lat']) }}, {{ $kord($acuan['lng']) }}).
            Selisih terbesar {{ $n($baris->max('selisih'), 1) }} m ({{ $n($baris->max('persen'), 2) }}%), dan urutan
            gerai dari yang terdekat sama persis.
        </p>
    </header>

    <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="judul-banding">
        <table class="w-full text-sm whitespace-nowrap">
            <thead class="border-y border-[var(--border)] bg-[var(--cream-50)] text-[var(--text-muted)]">
                <tr>
                    <th scope="col" class="px-5 py-3 text-left font-semibold">Gerai</th>
                    @foreach (['Lintang', 'Bujur', 'Manual (km)', 'Sistem (km)', 'Selisih (m)', 'Selisih (%)'] as $kolom)
                        <th scope="col" class="px-5 py-3 text-right font-semibold">{{ $kolom }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $b)
                    <tr class="border-b border-[var(--border)] last:border-0">
                        <th scope="row" class="px-5 py-3 text-left font-medium text-[var(--text-strong)]">
                            {{ $b['nama'] }}
                        </th>
                        @foreach ([$kord($b['lat']), $kord($b['lng']), $n($b['manual'], 3), $n($b['sistem'], 3), $n($b['selisih'], 1), $n($b['persen'], 2)] as $nilai)
                            <td class="px-5 py-3 text-right font-mono text-xs text-[var(--text)]">{{ $nilai }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="mt-4 rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5" aria-labelledby="judul-lambang">
    <h2 id="judul-lambang" class="font-display font-semibold text-[var(--text-strong)]">Rumus dan lambang</h2>
    <pre class="mt-4 overflow-x-auto rounded-xl bg-ink-900 p-4 font-mono text-sm leading-7 text-cream-100" tabindex="0">a = sin²(Δφ/2) + cos φ₁ · cos φ₂ · sin²(Δλ/2)
c = 2 · atan2(√a, √(1−a))
d = R · c</pre>
    <dl class="mt-5 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
        @foreach ([
            ['φ₁, φ₂', 'Garis lintang titik asal dan gerai, dalam radian'],
            ['λ₁, λ₂', 'Garis bujur titik asal dan gerai, dalam radian'],
            ['Δφ, Δλ', 'Selisih lintang dan selisih bujur'],
            ['a', 'Kuadrat setengah panjang tali busur antara dua titik'],
            ['c', 'Sudut pusat bumi antara dua titik, dalam radian'],
            ['R', 'Jari-jari rata-rata bumi, 6.371 km'],
            ['d', 'Jarak di permukaan bumi, dalam kilometer'],
        ] as [$simbol, $arti])
            <div class="flex gap-4">
                <dt class="w-14 shrink-0 font-mono font-semibold text-[var(--text-strong)]">{{ $simbol }}</dt>
                <dd class="text-[var(--text)]">{{ $arti }}</dd>
            </div>
        @endforeach
    </dl>
</section>

<x-button href="{{ route('super.haversine', $acuan) }}" class="mt-5">Buka langkah perhitungannya</x-button>
@endsection
