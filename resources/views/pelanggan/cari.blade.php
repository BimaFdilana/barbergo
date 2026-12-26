@extends('layouts.app', ['tanpaKontainer' => true, 'tanpaFooter' => true])

@section('judul', 'Cari Barbershop Terdekat — '.config('app.name'))

@push('head')
    @vite('resources/js/map.js')
@endpush

@section('konten')
@php
    $penanda = $hasil->map(fn ($b) => [
        'nama'   => $b->nama,
        'lat'    => (float) $b->lat,
        'lng'    => (float) $b->lng,
        'gambar' => asset($b->gambar),
        'foto'   => (bool) $b->foto,
        'jarak'  => $b->jarak_format,
        'harga'  => $b->harga_termurah ? 'Mulai '.rupiah($b->harga_termurah) : null,
        'url'    => route('gerai.show', $b),
    ])->values();

    // parameter yang ikut terbawa saat satu saringan diganti
    $dasar = array_filter([
        'lat'  => $titik['lat'] ?? null,
        'lng'  => $titik['lng'] ?? null,
        'q'    => $kunci,
        'urut' => $urut !== 'jarak' ? $urut : null,
    ], fn ($v) => $v !== null);
@endphp

{{-- Layar lebar: daftar di kiri menggulir sendiri, peta di kanan mengisi sisa
     layar. Di ponsel petanya naik ke atas, seperti aplikasi peta. --}}
<div x-data="pencarian({
        titik: {{ $titik ? Js::from($titik) : 'null' }},
        pusat: {{ Js::from($pusatPeta) }},
        gerai: {{ Js::from($penanda) }},
        radius: {{ $radius ?? 'null' }},
     })"
     class="lg:grid lg:h-[calc(100dvh-4rem-1px-var(--nav-bawah,0px))] lg:grid-cols-[minmax(0,47fr)_minmax(0,53fr)]">

    {{-- ----------------------------------------------------------- peta --}}
    <section aria-label="Peta" class="relative isolate h-[46dvh] min-h-72 lg:order-2 lg:h-full">
        <div id="peta-hasil" class="size-full bg-[var(--cream-50)]"
             role="application" aria-label="Peta lokasi barbershop hasil pencarian"></div>

        <button type="button" x-on:click="deteksiLokasi()" x-bind:disabled="mencari"
                class="absolute top-4 left-4 z-[1001] inline-flex h-11 items-center gap-2 rounded-xl bg-gold-500
                       px-4 text-[15px] font-semibold text-ink-900 shadow-lg transition-colors duration-200
                       hover:bg-gold-400 disabled:opacity-70">
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="3.2"/><circle cx="12" cy="12" r="8"/>
                <path stroke-linecap="round" d="M12 1.5V4M12 20v2.5M22.5 12H20M4 12H1.5"/>
            </svg>
            <span x-text="mencari ? 'Mencari lokasi…' : 'Gunakan lokasi saya'">Gunakan lokasi saya</span>
        </button>

        @unless ($titik)
            <div x-show="manual" x-cloak
                 class="absolute bottom-6 left-4 z-[1001] flex items-center gap-3 rounded-xl border
                        border-[var(--border)] bg-[var(--paper)] p-2 pl-4 shadow-lg">
                <span class="text-sm text-[var(--text-strong)]">Titik kamu di sini?</span>
                <x-button type="button" size="sm" x-on:click="cari(manual.lat, manual.lng)">Cari dari titik ini</x-button>
            </div>
        @endunless
    </section>

    {{-- --------------------------------------------------------- daftar --}}
    <section aria-label="Daftar barbershop"
             class="px-4 py-5 sm:px-6 lg:order-1 lg:overflow-y-auto lg:px-8 lg:py-6">
        <h1 class="font-display text-2xl font-bold text-[var(--text-strong)]">Cari barbershop terdekat</h1>

        <template x-if="galat">
            <div class="mt-4">
                <x-alert variant="warning" title="Lokasi tidak terdeteksi">
                    <span x-text="galat"></span>
                    Sebagai gantinya, tandai posisi kamu langsung di peta.
                </x-alert>
            </div>
        </template>

        <form method="GET" action="{{ route('cari') }}" id="saring" role="search" class="mt-4 flex gap-2">
            @if ($titik)
                <input type="hidden" name="lat" value="{{ $titik['lat'] }}">
                <input type="hidden" name="lng" value="{{ $titik['lng'] }}">
                <input type="hidden" name="radius" value="{{ $radius ? (int) $radius : '' }}">
            @endif

            <label for="q" class="sr-only">Cari nama atau alamat</label>
            <input id="q" name="q" type="search" value="{{ $kunci }}" placeholder="Nama gerai atau jalan"
                   class="h-11 min-w-0 flex-1 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4
                          text-[var(--text-strong)] placeholder:text-[var(--text-muted)]
                          transition-colors duration-200 hover:border-gold-400">
            <x-button type="submit" variant="secondary">Cari</x-button>
        </form>

        @if ($titik)
            <nav aria-label="Radius pencarian" class="mt-3 flex flex-wrap items-center gap-1.5 sm:gap-2">
                @foreach ([...$pilihanRadius, ''] as $r)
                    @php $aktif = $r === '' ? $radius === null : (int) $radius === $r; @endphp
                    <a href="{{ route('cari', [...$dasar, 'radius' => $r]) }}"
                       @if ($aktif) aria-current="true" @endif
                       class="inline-flex h-10 items-center rounded-full border px-3 text-sm font-medium sm:px-4
                              transition-colors duration-200
                              {{ $aktif ? 'border-gold-500 bg-gold-500 text-ink-900'
                                        : 'border-[var(--border)] bg-[var(--paper)] text-[var(--text-strong)] hover:border-gold-400' }}">
                        {{ $r === '' ? 'Semua' : $r.' km' }}
                    </a>
                @endforeach
            </nav>
        @else
            <p class="mt-3 text-sm leading-relaxed text-[var(--text-muted)]">
                Tekan <strong class="text-[var(--text-strong)]">Gunakan lokasi saya</strong> atau ketuk peta untuk
                melihat gerai di sekitarmu. Koordinatmu tidak disimpan.
            </p>
        @endif

        <div class="mt-5 flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
            <p class="text-[15px] text-[var(--text)]">
                <strong class="font-display text-lg text-[var(--text-strong)]">{{ $hasil->count() }}</strong>
                barbershop
                @if ($radius) dalam {{ (int) $radius }} km @endif
                @if ($kunci) untuk "{{ $kunci }}" @endif
            </p>

            <div class="flex items-center gap-3">
                <label for="urut" class="text-sm text-[var(--text-muted)] max-sm:sr-only">Urutkan</label>
                <select id="urut" name="urut" form="saring" x-on:change="$el.form.requestSubmit()"
                        class="-ml-1 h-10 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3 text-sm
                               font-medium text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
                    @unless ($titik)
                        <option value="">Nama A–Z</option>
                    @endunless
                    @foreach ($pilihanUrut as $nilai => $label)
                        @continue($nilai === 'jarak' && ! $titik)
                        <option value="{{ $nilai }}" @selected($urut === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>

                <div role="group" aria-label="Bentuk daftar"
                     class="hidden rounded-xl border border-[var(--border)] bg-[var(--paper)] p-1 sm:flex">
                    @foreach ([
                        'kisi'   => ['Tampilan kisi', 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
                        'daftar' => ['Tampilan daftar', 'M4 6h16M4 12h16M4 18h16'],
                    ] as $bentuk => [$nama, $path])
                        <button type="button" aria-label="{{ $nama }}" title="{{ $nama }}"
                                x-on:click="gantiTampilan('{{ $bentuk }}')"
                                x-bind:aria-pressed="tampilan === '{{ $bentuk }}'"
                                x-bind:class="tampilan === '{{ $bentuk }}' ? 'bg-gold-500 text-ink-900' : 'text-[var(--text-muted)]'"
                                class="inline-flex size-8 items-center justify-center rounded-lg transition-colors duration-200">
                            <svg class="size-4.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/>
                            </svg>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        @if ($hasil->isEmpty())
            <div class="mt-5 rounded-2xl border border-dashed border-[var(--border)] bg-[var(--paper)] px-6 py-14 text-center">
                <h2 class="font-display text-lg font-semibold text-[var(--text-strong)]">Tidak ada gerai yang cocok</h2>
                <p class="mx-auto mt-2 max-w-sm text-[var(--text-muted)]">
                    @if ($kunci)
                        Coba nama atau jalan yang lain.
                    @elseif ($terdekat)
                        Gerai terdekat, {{ $terdekat->nama }}, berjarak {{ $terdekat->jarak_format }} dari titik kamu.
                    @else
                        Belum ada gerai yang terdaftar.
                    @endif
                </p>
                <x-button href="{{ route('cari', $titik ? [...$titik, 'radius' => ''] : []) }}" variant="secondary" class="mt-5">
                    Tampilkan semua gerai
                </x-button>
            </div>
        @else
            <ul class="mt-5 grid gap-4" x-bind:class="tampilan === 'kisi' && 'sm:grid-cols-2'">
                @foreach ($hasil as $i => $b)
                    <li data-gerai="{{ $i }}"
                        x-on:mouseenter="peta?.tandai({{ $i }}, true)" x-on:mouseleave="peta?.tandai({{ $i }}, false)"
                        x-bind:class="[terpilih === {{ $i }} ? 'border-gold-500' : 'border-[var(--border)]',
                                       tampilan === 'kisi' ? 'sm:flex-col' : '']"
                        class="relative flex gap-4 rounded-2xl border bg-[var(--paper)] p-3 transition-colors
                               duration-200 hover:border-gold-400 sm:gap-5">

                        <div x-bind:class="tampilan === 'kisi' ? 'sm:w-full sm:h-44' : 'sm:size-44'"
                             class="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-ink-900 bg-size-[56px]"
                             @if (! $b->foto) style="background-image: url('{{ asset('assets/brand/pattern-barber-pole.svg') }}')" @endif>
                            @if ($b->foto)
                                <img src="{{ asset($b->gambar) }}" alt="" width="480" height="480" class="size-full object-cover"
                                     @if ($i > 2) loading="lazy" @endif>
                            @else
                                <img src="{{ asset($b->logo) }}" alt="" width="96" height="96" class="size-16 rounded-full sm:size-24">
                            @endif
                        </div>

                        <div class="flex min-w-0 flex-1 flex-col py-0.5 sm:py-1">
                            <div class="flex items-center justify-between gap-3">
                                <p class="flex min-w-0 items-center gap-1.5 text-sm text-[var(--text-muted)]">
                                    <svg class="size-4 shrink-0 text-gold-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linejoin="round" d="M12 21.5s7-6.2 7-11.7a7 7 0 1 0-14 0c0 5.5 7 11.7 7 11.7Z"/><circle cx="12" cy="9.8" r="2.5"/>
                                    </svg>
                                    @if ($b->jarak_format)
                                        <span class="truncate"><strong class="text-[var(--text-strong)] tabular-nums">{{ $b->jarak_format }}</strong><span class="max-sm:sr-only"> dari kamu</span></span>
                                    @else
                                        <span class="truncate">Bengkalis</span>
                                    @endif
                                </p>
                                <span class="shrink-0 text-xs font-semibold {{ $b->sedang_buka ? 'text-[var(--status-good)]' : 'text-[var(--text-muted)]' }}">
                                    {{ $b->sedang_buka ? 'Buka' : ($b->buka_nanti ? 'Buka '.jam_format($b->buka_nanti) : 'Tutup') }}
                                </span>
                            </div>

                            <h2 class="mt-1 font-display text-lg leading-snug font-semibold text-[var(--text-strong)] sm:text-xl">
                                {{-- seluruh kartu ikut bisa diklik lewat ::after --}}
                                <a href="{{ route('gerai.show', $b) }}{{ $titik ? '?'.http_build_query($titik) : '' }}"
                                   class="after:absolute after:inset-0 after:rounded-2xl">{{ $b->nama }}</a>
                            </h2>
                            <p class="mt-1 line-clamp-1 text-sm text-[var(--text-muted)] sm:line-clamp-2">{{ $b->alamat }}</p>

                            <p class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-[var(--text)]">
                                <span class="flex items-center gap-1.5">
                                    <svg class="size-4 text-gold-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M10 1.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>
                                    </svg>
                                    @if ($b->rata_rating)
                                        <span class="sr-only">Rating</span>{{ number_format($b->rata_rating, 1, ',', '.') }}
                                        <span class="text-[var(--text-muted)]">({{ $b->reviews_count }})</span>
                                    @else
                                        Belum diulas
                                    @endif
                                </span>
                                <span>{{ $b->services_count }} layanan</span>
                            </p>

                            <div class="mt-auto flex items-end justify-between gap-3 pt-2.5">
                                <p>
                                    @if ($b->harga_termurah)
                                        <span class="font-display text-lg font-bold text-[var(--text-strong)] sm:text-xl">{{ rupiah($b->harga_termurah) }}</span>
                                        <span class="text-sm text-[var(--text-muted)]">/ mulai</span>
                                    @else
                                        <span class="text-sm text-[var(--text-muted)]">Tarif belum diatur</span>
                                    @endif
                                </p>
                                <button type="button" x-on:click="lihatDiPeta({{ $i }})"
                                        aria-label="Lihat {{ $b->nama }} di peta" title="Lihat di peta"
                                        class="relative z-10 inline-flex size-10 shrink-0 items-center justify-center rounded-xl
                                               border border-[var(--border)] text-[var(--text)] transition-colors duration-200
                                               hover:border-gold-400 hover:text-gold-600">
                                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 4 3 6.5v13L9 17l6 2.5 6-2.5v-13L15 7 9 4Zm0 0v13m6-10v12.5"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($titik)
                <p class="mt-5 text-xs leading-relaxed text-[var(--text-muted)]">
                    Jarak diukur garis lurus antara dua koordinat, bukan jarak tempuh jalan.
                </p>
            @endif
        @endif
    </section>
</div>

@push('head')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('pencarian', (awal) => ({
            manual: null,
            mencari: false,
            galat: '',
            peta: null,
            terpilih: null,
            tampilan: localStorage.getItem('tampilanCari') ?? 'daftar',

            init() {
                const pasang = () => {
                    this.peta = window.petaHasil({
                        el: 'peta-hasil',
                        pusat: awal.pusat,
                        titik: awal.titik,
                        gerai: awal.gerai,
                        radiusKm: awal.radius,
                        // tanpa lokasi: biarkan pengguna menunjuk titiknya sendiri
                        onKlik: awal.titik ? null : (lat, lng) => { this.manual = { lat, lng }; },
                        onGeserTitik: (lat, lng) => this.cari(lat, lng),
                        onPilih: (i) => this.saatDipilih(i),
                    });
                };

                window.petaHasil
                    ? pasang()
                    : window.addEventListener('peta:siap', pasang, { once: true });
            },

            gantiTampilan(bentuk) {
                this.tampilan = bentuk;
                localStorage.setItem('tampilanCari', bentuk);
            },

            /** Penanda diklik: tandai kartunya, dan gulirkan bila daftarnya menggulir sendiri. */
            saatDipilih(i) {
                this.terpilih = i;
                if (i === null || ! window.matchMedia('(min-width: 64rem)').matches) return;

                document.querySelector(`[data-gerai="${i}"]`)
                    ?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            },

            lihatDiPeta(i) {
                this.peta?.pilih(i);
                document.getElementById('peta-hasil')
                    .scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            },

            deteksiLokasi() {
                if (! navigator.geolocation) {
                    this.galat = 'Peramban kamu tidak mendukung deteksi lokasi.';
                    return;
                }

                this.mencari = true;
                this.galat = '';

                navigator.geolocation.getCurrentPosition(
                    (pos) => this.cari(pos.coords.latitude, pos.coords.longitude),
                    (err) => {
                        this.mencari = false;
                        this.galat = err.code === err.PERMISSION_DENIED
                            ? 'Izin lokasi ditolak.'
                            : 'Lokasi kamu tidak bisa dideteksi sekarang.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 },
                );
            },

            /** Muat ulang halaman dengan koordinat sebagai query string. */
            cari(lat, lng) {
                const url = new URL(window.location.href);
                url.searchParams.set('lat', lat.toFixed(6));
                url.searchParams.set('lng', lng.toFixed(6));
                window.location.assign(url);
            },
        }));
    });
</script>
@endpush
@endsection
