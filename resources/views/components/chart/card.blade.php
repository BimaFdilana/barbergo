@props([
    'judul',
    'keterangan' => null,
    'tabel'      => null,   // slot tabel; bila ada, tombol "Lihat sebagai tabel" muncul
    'kosong'     => false,
    'pesanKosong'=> 'Belum ada data pada periode ini.',
    'aksiKosong' => null,
])

{{-- Kerangka seragam untuk seluruh widget: judul, keterangan, tombol tabel,
     dan keadaan kosong. Setiap chart wajib punya padanan tabel demi
     aksesibilitas — pembaca layar tidak bisa membaca bentuk SVG. --}}
<section {{ $attributes->merge(['class' => 'flex min-w-0 flex-col rounded-2xl border border-[var(--border)] bg-[var(--paper)]']) }}
         x-data="{ tabel: false }">
    <header class="flex items-start justify-between gap-4 px-5 pt-5">
        <div class="min-w-0">
            <h2 class="font-display font-semibold text-[var(--text-strong)]">{{ $judul }}</h2>
            @if ($keterangan)
                <p class="mt-0.5 text-sm text-[var(--text-muted)]">{{ $keterangan }}</p>
            @endif
        </div>

        <div class="flex shrink-0 items-center gap-2">
            {{ $aksi ?? '' }}

            @if ($tabel && ! $kosong)
                <button type="button" x-on:click="tabel = ! tabel"
                        x-bind:aria-pressed="tabel"
                        class="rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-medium
                               text-[var(--text-muted)] transition-colors duration-200
                               hover:border-gold-400 hover:text-[var(--text-strong)]
                               focus-visible:ring-2 focus-visible:ring-gold-500">
                    <span x-text="tabel ? 'Lihat grafik' : 'Lihat sebagai tabel'">Lihat sebagai tabel</span>
                </button>
            @endif
        </div>
    </header>

    @if ($kosong)
        <div class="flex flex-1 flex-col items-center justify-center px-5 py-12 text-center">
            <p class="max-w-xs text-sm text-[var(--text-muted)]">{{ $pesanKosong }}</p>
            @if ($aksiKosong)
                <div class="mt-4">{{ $aksiKosong }}</div>
            @endif
        </div>
    @else
        <div class="flex-1 px-5 pb-5 pt-4" x-show="! tabel">
            {{ $slot }}
        </div>

        @if ($tabel)
            <div class="flex-1 px-5 pb-5 pt-4" x-show="tabel" x-cloak>
                <div class="max-h-80 overflow-auto rounded-xl border border-[var(--border)]">
                    {{ $tabel }}
                </div>
            </div>
        @endif
    @endif
</section>
