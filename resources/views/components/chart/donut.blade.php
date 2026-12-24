@props([
    'data',               // [['nama'=>..,'nilai'=>..], ...] maksimal 6 irisan
    'total' => null,
    'judulTengah' => 'Total',
])

@php
    $warna = ['var(--cat-1)','var(--cat-2)','var(--cat-3)','var(--cat-4)','var(--cat-5)','var(--cat-6)'];
    $data  = collect($data)->take(6)->values();
    $total ??= $data->sum('nilai');

    $R = 70; $tebal = 26; $C = 100;          // jari-jari, tebal cincin, titik pusat
    $keliling = 2 * M_PI * $R;
    // celah 2px antar irisan dibuat dari dash-gap, bukan garis tambahan
    $celah = 2;

    $mulai = 0;
    $irisan = $data->map(function ($d, $i) use (&$mulai, $total, $keliling, $warna, $celah) {
        $porsi   = $total > 0 ? $d['nilai'] / $total : 0;
        $panjang = max(0, $porsi * $keliling - $celah);
        $hasil = [
            'nama'   => $d['nama'],
            'nilai'  => $d['nilai'],
            'persen' => $total > 0 ? round($porsi * 100, 1) : 0,
            'warna'  => $warna[$i % count($warna)],
            'dash'   => round($panjang, 2).' '.round($keliling - $panjang, 2),
            'offset' => round(-$mulai, 2),
        ];
        $mulai += $porsi * $keliling;

        return $hasil;
    });
@endphp

{{-- donut di atas, legend di bawah: nama layanan butuh lebar penuh kartu;
     di samping donut namanya terpotong jadi "Prem…" --}}
<div class="flex flex-col items-center gap-4" x-data="{ sorot: null }">
    <div class="relative shrink-0">
        <svg viewBox="0 0 200 200" class="size-44" role="img"
             aria-label="Komposisi pendapatan per layanan">
            <g transform="rotate(-90 {{ $C }} {{ $C }})">
                @foreach ($irisan as $i => $s)
                    <circle cx="{{ $C }}" cy="{{ $C }}" r="{{ $R }}" fill="none"
                            stroke="{{ $s['warna'] }}" stroke-width="{{ $tebal }}"
                            stroke-dasharray="{{ $s['dash'] }}" stroke-dashoffset="{{ $s['offset'] }}"
                            x-bind:opacity="sorot === null || sorot === {{ $i }} ? 1 : .35"
                            x-on:mouseenter="sorot = {{ $i }}" x-on:mouseleave="sorot = null"
                            style="transition: opacity var(--dur) var(--ease)"/>
                @endforeach
            </g>
        </svg>

        {{-- angka total di tengah donut --}}
        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
            <template x-if="sorot === null">
                <div class="text-center">
                    <p class="text-xs text-[var(--text-muted)]">{{ $judulTengah }}</p>
                    <p class="font-display text-lg font-bold text-[var(--text-strong)]">
                        {{ rupiah_singkat($total) }}
                    </p>
                </div>
            </template>
            <template x-if="sorot !== null">
                <div class="px-6 text-center">
                    <p class="text-xs text-[var(--text-muted)]"
                       x-text="@js($irisan->pluck('nama')->all())[sorot]"></p>
                    <p class="font-display text-lg font-bold text-[var(--text-strong)]"
                       x-text="@js($irisan->pluck('persen')->map(fn ($p) => number_format($p, 1, ',', '.').'%')->all())[sorot]"></p>
                </div>
            </template>
        </div>
    </div>

    {{-- legend: wajib karena irisannya lebih dari satu seri --}}
    <ul class="w-full min-w-0 space-y-2">
        @foreach ($irisan as $i => $s)
            <li class="flex items-center gap-2.5 text-sm"
                x-on:mouseenter="sorot = {{ $i }}" x-on:mouseleave="sorot = null">
                <span class="size-3 shrink-0 rounded-sm" style="background:{{ $s['warna'] }}"></span>
                <span class="min-w-0 flex-1 truncate text-[var(--text)]">{{ $s['nama'] }}</span>
                <span class="shrink-0 tabular-nums text-[var(--text-muted)]">
                    {{ number_format($s['persen'], 1, ',', '.') }}%
                </span>
            </li>
        @endforeach
    </ul>
</div>
