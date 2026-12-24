@props(['tahap'])

@php $maks = max(1, collect($tahap)->max('jumlah')); @endphp

<ol class="space-y-2.5">
    @foreach ($tahap as $i => $t)
        @php $lebar = round($t['jumlah'] / $maks * 100, 1); @endphp
        <li>
            <div class="flex items-baseline justify-between gap-3 text-sm">
                <span class="font-medium text-[var(--text-strong)]">{{ $t['label'] }}</span>
                <span class="tabular-nums text-[var(--text-muted)]">
                    <span class="font-semibold text-[var(--text-strong)]">{{ number_format($t['jumlah'], 0, ',', '.') }}</span>
                    · {{ number_format($t['persen'], 1, ',', '.') }}%
                </span>
            </div>

            {{-- satu hue, makin gelap makin dalam corongnya --}}
            <div class="mt-1.5 h-9 w-full rounded-lg bg-[var(--chart-grid)]">
                <div class="flex h-full items-center rounded-lg px-3"
                     style="width: {{ max($lebar, 12) }}%;
                            background: var(--seq-{{ min(6, $i + 2) }})">
                </div>
            </div>

            @if ($t['konversi'] !== null)
                <p class="mt-1 text-xs text-[var(--text-muted)]">
                    ↳ {{ number_format($t['konversi'], 1, ',', '.') }}% lanjut dari tahap sebelumnya
                </p>
            @endif
        </li>
    @endforeach
</ol>
