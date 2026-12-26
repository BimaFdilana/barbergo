@props([
    'gerai',            // Barbershop dengan scope denganRingkasan()
    'segera' => false,  // foto di layar pertama tidak ditunda muatnya
])

{{-- Kartu gerai bergaya kartu produk: foto, nama, rating, tarif termurah.
     Seluruh kartu membuka halaman gerai; tombolnya langsung ke pemesanan. --}}
<article {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-2xl border border-[var(--border)]
          bg-[var(--paper)] transition-colors duration-200 hover:border-gold-400']) }}>
    <div class="relative flex aspect-square items-center justify-center overflow-hidden bg-ink-900 bg-size-[56px]"
         @if (! $gerai->foto) style="background-image: url('{{ asset('assets/brand/pattern-barber-pole.svg') }}')" @endif>
        @if ($gerai->foto)
            <img src="{{ asset($gerai->gambar) }}" alt="" width="480" height="480" @unless ($segera) loading="lazy" @endunless
                 class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-[1.03]">
        @else
            <img src="{{ asset($gerai->logo) }}" alt="" width="96" height="96" class="size-20 rounded-full">
        @endif

        <span class="absolute top-2 left-2 rounded-lg bg-ink-900/85 px-2 py-1 text-xs font-semibold
                     {{ $gerai->sedang_buka ? 'text-cream-100' : 'text-cream-100/70' }}">
            {{ $gerai->sedang_buka ? 'Buka' : ($gerai->buka_nanti ? 'Buka '.jam_format($gerai->buka_nanti) : 'Tutup') }}
        </span>
    </div>

    <div class="flex flex-1 flex-col p-3 sm:p-4">
        <h3 class="line-clamp-2 font-display text-[15px] leading-snug font-semibold text-[var(--text-strong)] sm:text-base">
            {{-- seluruh kartu ikut bisa diklik lewat ::after --}}
            <a href="{{ route('gerai.show', $gerai) }}" class="after:absolute after:inset-0 after:rounded-2xl">{{ $gerai->nama }}</a>
        </h3>

        <p class="mt-1.5 flex items-center gap-1 text-sm text-[var(--text)]">
            <svg class="size-4 shrink-0 text-gold-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10 1.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>
            </svg>
            @if ($gerai->rata_rating)
                <span class="sr-only">Rating</span>{{ number_format($gerai->rata_rating, 1, ',', '.') }}
                <span class="text-[var(--text-muted)]">({{ number_format($gerai->reviews_count, 0, ',', '.') }}<span class="sr-only"> ulasan</span>)</span>
            @else
                <span class="text-[var(--text-muted)]">Belum diulas</span>
            @endif
        </p>

        <div class="mt-auto pt-3">
            @if ($gerai->harga_termurah)
                <p class="leading-tight">
                    <span class="block text-xs text-[var(--text-muted)]">Mulai dari</span>
                    <span class="font-display text-lg font-bold text-[var(--text-strong)]">{{ rupiah($gerai->harga_termurah) }}</span>
                </p>
                <x-button href="{{ route('booking.create', $gerai) }}" class="relative z-10 mt-3 w-full"
                          aria-label="Pesan jadwal di {{ $gerai->nama }}">Pesan</x-button>
            @else
                <p class="text-sm text-[var(--text-muted)]">Tarif belum diatur</p>
            @endif
        </div>
    </div>
</article>
