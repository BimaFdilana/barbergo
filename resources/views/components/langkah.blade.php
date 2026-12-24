@props([
    // daftar judul tiap langkah, urut dari langkah 1
    'daftar' => [],
])

{{--
    Penunjuk langkah untuk form bertahap.

    Komponen ini membaca `langkah` dan `maks` dari x-data pembungkusnya, dan
    memanggil `keLangkah(n)` saat sebuah langkah ditekan. Langkah yang belum
    pernah dibuka tidak bisa ditekan — melompat ke langkah 3 sebelum langkah 1
    diisi hanya akan ditolak server beberapa detik kemudian.

    Nomor dan tanda centangnya bukan satu-satunya penanda keadaan: tiap langkah
    membawa teks khusus pembaca layar ("selesai" / "sedang diisi" / "belum
    diisi"), karena warna saja tidak terbaca oleh semua orang.
--}}
<nav {{ $attributes->merge(['class' => 'mb-8']) }} aria-label="Langkah pendaftaran">
    <ol class="flex items-start">
        @foreach ($daftar as $i => $judul)
            @php $n = $i + 1; @endphp

            <li class="relative flex-1 {{ $n > 1 ? 'pl-1' : '' }}"
                x-bind:aria-current="langkah === {{ $n }} ? 'step' : false">

                {{-- garis penghubung ke langkah sebelumnya; diwarnai kalau
                     langkah ini sudah pernah dilewati --}}
                @if ($n > 1)
                    <span aria-hidden="true"
                          class="absolute top-5 h-0.5 rounded-full transition-colors duration-300"
                          style="left: calc(-50% + 28px); right: calc(50% + 28px);"
                          x-bind:class="maks >= {{ $n }} ? 'bg-gold-500' : 'bg-[var(--border)]'"></span>
                @endif

                <button type="button"
                        class="group relative z-10 flex w-full flex-col items-center gap-2 rounded-xl px-1 py-1
                               focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-600
                               disabled:cursor-default"
                        x-bind:disabled="maks < {{ $n }}"
                        x-on:click="keLangkah({{ $n }})">

                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full border-2
                                 font-display text-sm font-bold transition-colors duration-200"
                          x-bind:class="{
                              'border-gold-600 bg-gold-600 text-white': langkah === {{ $n }},
                              'border-gold-500 bg-[var(--paper)] text-gold-600 group-hover:bg-gold-500/10':
                                  langkah !== {{ $n }} && maks >= {{ $n }},
                              'border-[var(--border)] bg-[var(--paper)] text-[var(--text-muted)]':
                                  maks < {{ $n }},
                          }">
                        {{-- centang hanya untuk langkah yang sudah dilewati --}}
                        <svg x-show="langkah > {{ $n }}" x-cloak class="size-5" fill="none"
                             stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/>
                        </svg>
                        <span x-show="langkah <= {{ $n }}">{{ $n }}</span>
                    </span>

                    <span class="text-center text-[11px] font-semibold leading-tight sm:text-xs"
                          x-bind:class="langkah === {{ $n }}
                              ? 'text-[var(--text-strong)]'
                              : 'text-[var(--text-muted)]'">{{ $judul }}</span>

                    <span class="sr-only"
                          x-text="langkah > {{ $n }} ? 'selesai'
                                : langkah === {{ $n }} ? 'sedang diisi'
                                : 'belum diisi'"></span>
                </button>
            </li>
        @endforeach
    </ol>

    {{-- perpindahan langkah diumumkan, bukan hanya terlihat --}}
    <p class="sr-only" aria-live="polite"
       x-text="`Langkah ${langkah} dari {{ count($daftar) }}`"></p>
</nav>
