@extends('layouts.app')
@section('judul', 'Beranda — '.config('app.name'))

@section('konten')
<div x-data="beranda()">
    <div class="flex flex-wrap items-end justify-between gap-5">
        <div>
            <h1 class="font-display text-3xl font-bold text-[var(--text-strong)]">
                Halo, {{ Str::before(auth()->user()->name, ' ') }}.
            </h1>
            <p class="mt-2 text-[var(--text-muted)]">
                Mau potong rambut di mana hari ini?
            </p>
        </div>

        <x-button type="button" x-on:click="cariDariLokasiSaya()" x-bind:disabled="mencari" size="lg">
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="3.2"/><circle cx="12" cy="12" r="8"/>
                <path stroke-linecap="round" d="M12 1.5V4M12 20v2.5M22.5 12H20M4 12H1.5"/>
            </svg>
            <span x-text="mencari ? 'Mencari lokasi…' : 'Cari dari Lokasi Saya'"></span>
        </x-button>
    </div>

    <template x-if="galat">
        <div class="mt-4">
            <x-alert variant="warning">
                <span x-text="galat"></span>
                <a href="{{ route('cari') }}" class="font-semibold underline">Buka halaman pencarian</a>
                untuk menandai lokasi sendiri di peta.
            </x-alert>
        </div>
    </template>

    {{-- ------------------------------------------------------- gerai --}}
    <section class="mt-8" aria-labelledby="judul-gerai">
        <h2 id="judul-gerai" class="font-display text-xl font-bold text-[var(--text-strong)]">Semua barbershop</h2>

        @if ($gerai->isEmpty())
            <p class="mt-4 text-[var(--text-muted)]">Belum ada barbershop yang tayang.</p>
        @else
            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5">
                @foreach ($gerai as $g)
                    <li class="flex"><x-kartu-gerai :gerai="$g" :segera="$loop->index < 5" class="w-full" /></li>
                @endforeach
            </ul>
        @endif
    </section>

    <div class="mt-10 grid gap-6 {{ $langganan ? 'lg:grid-cols-[1fr_minmax(0,21rem)] lg:items-start' : '' }}">
        {{-- --------------------------------------------- jadwal terdekat --}}
        <section aria-labelledby="judul-mendatang">
            <h2 id="judul-mendatang" class="font-display text-xl font-bold text-[var(--text-strong)]">
                Jadwal kamu
            </h2>

            @if ($mendatang->isEmpty())
                <div class="mt-4 rounded-2xl border border-dashed border-[var(--border)]
                            bg-[var(--paper)] px-6 py-10 text-center">
                    <p class="text-[var(--text-muted)]">Belum ada jadwal. Pilih barbershop di atas untuk memesan.</p>
                </div>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($mendatang as $b)
                        <li class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
                            {{-- `flex-wrap` + `basis-40`: di 375px, kode tiket dan tombolnya
                                 tidak muat sebaris dengan nama layanan, jadi kolom tiket
                                 turun ke baris sendiri alih-alih memaksa kartu melebar --}}
                            <div class="flex flex-wrap items-start gap-4">
                                <img src="{{ asset($b->barbershop->gambar) }}" alt="" class="size-14 shrink-0 rounded-xl object-cover">

                                <div class="min-w-0 flex-1 basis-40">
                                    <p class="truncate font-display text-lg font-semibold text-[var(--text-strong)]">
                                        {{ $b->service->nama }}
                                    </p>
                                    <p class="truncate text-sm text-[var(--text-muted)]">
                                        {{ $b->barbershop->nama }}@if ($b->barber) · {{ $b->barber->nama }} @endif
                                    </p>
                                    <p class="mt-2 text-sm font-medium text-[var(--text-strong)]">
                                        {{ tanggal_id($b->tanggal, 'l, j F') }} · pukul {{ jam_format($b->jam) }}
                                    </p>
                                </div>

                                <div class="ml-auto shrink-0 text-right">
                                    <p class="font-mono text-sm font-semibold text-gold-600">{{ $b->kode_tiket }}</p>
                                    <x-button href="{{ route('tiket', $b->kode_tiket) }}"
                                              variant="secondary" size="sm" class="mt-2">
                                        Lihat Tiket
                                    </x-button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <x-button href="{{ route('booking.index', ['status' => 'semua']) }}" variant="ghost" size="sm" class="mt-4">
                    Lihat seluruh riwayat
                </x-button>
            @endif
        </section>

        {{-- ---------------------------------------------------- langganan --}}
        @if ($langganan)
            <aside>
                <x-card title="Langganan kamu">
                    <div class="flex items-center gap-4">
                        <img src="{{ asset($langganan->gambar) }}" alt="" class="size-14 shrink-0 rounded-xl object-cover">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-[var(--text-strong)]">{{ $langganan->nama }}</p>
                            <p class="text-sm text-[var(--text-muted)]">
                                {{ $jumlahKunjungan }}× kamu potong di sini
                            </p>
                        </div>
                    </div>
                    <x-button href="{{ route('booking.create', $langganan) }}" class="mt-4 w-full">
                        Pesan Lagi
                    </x-button>
                </x-card>
            </aside>
        @endif
    </div>
</div>

@push('head')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('beranda', () => ({
            mencari: false,
            galat: '',

            cariDariLokasiSaya() {
                if (! navigator.geolocation) {
                    this.galat = 'Peramban kamu tidak mendukung deteksi lokasi.';
                    return;
                }

                this.mencari = true;
                this.galat = '';

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const url = new URL(@js(route('cari')));
                        url.searchParams.set('lat', pos.coords.latitude.toFixed(6));
                        url.searchParams.set('lng', pos.coords.longitude.toFixed(6));
                        window.location.assign(url);
                    },
                    (err) => {
                        this.mencari = false;
                        this.galat = err.code === err.PERMISSION_DENIED
                            ? 'Izin lokasi ditolak.'
                            : 'Lokasi kamu tidak bisa dideteksi sekarang.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 },
                );
            },
        }));
    });
</script>
@endpush
@endsection
