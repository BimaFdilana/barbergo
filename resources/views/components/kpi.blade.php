@props([
    'label',
    'nilai',
    'delta'     => null,   // persen; null = tidak dibandingkan
    'bandingan' => null,
    'sparkline' => null,
    'hero'      => false,
    'baik'      => 'naik',  // arah yang dianggap bagus: naik | turun
])

@php
    $positif = $delta !== null && $delta >= 0;
    $bagus   = $delta === null ? null : ($baik === 'naik' ? $positif : ! $positif);
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col justify-between rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5']) }}>
    <p class="text-sm text-[var(--text-muted)]">{{ $label }}</p>

    <p class="mt-2 font-display font-bold tabular-nums text-[var(--text-strong)]
              {{ $hero ? 'text-4xl' : 'text-2xl' }}">{{ $nilai }}</p>

    <div class="mt-2 flex items-end justify-between gap-3">
        <p class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs">
            @if ($delta !== null)
                {{-- arah tidak pernah disampaikan lewat warna saja: ada panah + tanda --}}
                <span class="inline-flex items-center gap-0.5 font-semibold
                             {{ $bagus ? 'text-[var(--status-good)]' : 'text-[var(--status-critical)]' }}">
                    <svg class="size-3.5" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                        @if ($positif)
                            <path d="M6 2.5 10 7H7.5v3h-3V7H2z"/>
                        @else
                            <path d="M6 9.5 2 5h2.5V2h3v3H10z"/>
                        @endif
                    </svg>
                    {{ $positif ? '+' : '−' }}{{ number_format(abs($delta), 1, ',', '.') }}%
                </span>
            @endif

            @if ($bandingan)
                <span class="text-[var(--text-muted)]">{{ $bandingan }}</span>
            @endif
        </p>

        @if ($sparkline)
            <div class="w-24 shrink-0">
                <x-chart.sparkline :data="$sparkline" />
            </div>
        @endif
    </div>
</div>
