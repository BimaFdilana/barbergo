@props(['data', 'warna' => 'var(--cat-1)'])

@php
    $data = array_values($data);
    $n = count($data);
    $maks = max(1, max($data));
    $W = 120; $H = 32;

    $jalur = collect($data)->map(function ($v, $i) use ($n, $maks, $W, $H) {
        $x = $n <= 1 ? $W / 2 : $i * $W / ($n - 1);
        $y = $H - 2 - ($v / $maks) * ($H - 4);

        return ($i === 0 ? 'M' : 'L').round($x, 1).' '.round($y, 1);
    })->join(' ');
@endphp

{{-- sparkline hanya menunjukkan arah; angkanya sudah ada di kartu --}}
<svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-8 w-full" aria-hidden="true" focusable="false">
    <path d="{{ $jalur }}" fill="none" stroke="{{ $warna }}" stroke-width="1.8"
          stroke-linejoin="round" stroke-linecap="round" opacity=".85"/>
</svg>
