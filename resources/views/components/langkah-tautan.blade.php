@props([
    'daftar' => [],   // kunci langkah => judul, urut dari langkah pertama
    'kini'   => null, // kunci langkah yang sedang dibuka
    'url'    => null, // fn (string $kunci): string — alamat tiap langkah
])

{{-- Penunjuk langkah untuk wizard yang tiap langkahnya punya alamat sendiri.
     Rupanya sama dengan x-langkah; bedanya, keadaan dihitung server dan langkah
     yang sudah lewat berupa tautan, jadi tetap jalan tanpa JavaScript. --}}
@php
    $kunci  = array_keys($daftar);
    $posisi = array_search($kini, $kunci, true);
@endphp

<nav {{ $attributes }} aria-label="Langkah pemesanan">
    <p class="sr-only">Langkah {{ $posisi + 1 }} dari {{ count($daftar) }}</p>
    <ol class="flex items-start">
        @foreach ($kunci as $i => $k)
            <li class="relative flex-1" @if ($i === $posisi) aria-current="step" @endif>
                @if ($i > 0)
                    <span aria-hidden="true"
                          class="absolute top-5 h-0.5 rounded-full {{ $i <= $posisi ? 'bg-gold-500' : 'bg-[var(--border)]' }}"
                          style="left: calc(-50% + 28px); right: calc(50% + 28px);"></span>
                @endif

                @php $tag = $i < $posisi ? 'a' : 'span'; @endphp
                <{{ $tag }} @if ($i < $posisi) href="{{ $url($k) }}" @endif
                    class="group relative z-10 flex w-full flex-col items-center gap-2 rounded-xl px-1 py-1">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full border-2
                                 font-display text-sm font-bold transition-colors duration-200
                                 {{ $i === $posisi ? 'border-gold-600 bg-gold-600 text-white'
                                    : ($i < $posisi ? 'border-gold-500 bg-[var(--paper)] text-gold-600 group-hover:bg-gold-500/10'
                                                    : 'border-[var(--border)] bg-[var(--paper)] text-[var(--text-muted)]') }}">
                        @if ($i < $posisi)
                            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/>
                            </svg>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </span>
                    <span class="text-center text-xs font-semibold leading-tight
                                 {{ $i === $posisi ? 'text-[var(--text-strong)]' : 'text-[var(--text-muted)]' }}">{{ $daftar[$k] }}</span>
                    <span class="sr-only">{{ $i < $posisi ? 'selesai, tekan untuk mengubah' : ($i === $posisi ? 'sedang diisi' : 'belum diisi') }}</span>
                </{{ $tag }}>
            </li>
        @endforeach
    </ol>
</nav>
