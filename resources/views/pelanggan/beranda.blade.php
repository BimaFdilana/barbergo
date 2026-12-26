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
                Ada {{ $totalGerai }} barbershop terdaftar di Kabupaten Bengkalis.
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

    {{-- ------------------------------------------------------- angka --}}
    <dl class="mt-7 grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['Booking mendatang', $mendatang->count(), 'Jadwal yang belum lewat'],
            ['Sudah dilayani', $selesai, 'Sepanjang riwayat kamu'],
            ['Belum diulas', $belumDiulas, 'Bantu pelanggan lain memilih'],
        ] as [$label, $nilai, $sub])
            <div class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
                <dt class="text-sm text-[var(--text-muted)]">{{ $label }}</dt>
                <dd>
                    <span class="mt-1 block font-display text-3xl font-bold text-[var(--text-strong)]">{{ $nilai }}</span>
                    <span class="mt-1 block text-xs text-[var(--text-muted)]">{{ $sub }}</span>
                </dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_minmax(0,21rem)] lg:items-start">
        {{-- --------------------------------------------- jadwal terdekat --}}
        <section aria-labelledby="judul-mendatang">
            <h2 id="judul-mendatang" class="font-display text-xl font-bold text-[var(--text-strong)]">
                Jadwal kamu
            </h2>

            @if ($mendatang->isEmpty())
                <div class="mt-4 rounded-2xl border border-dashed border-[var(--border)]
                            bg-[var(--paper)] py-14 text-center">
                    <p class="text-[var(--text-muted)]">Belum ada jadwal yang kamu pesan.</p>
                    <x-button href="{{ route('cari') }}" class="mt-4">Cari Barbershop Terdekat</x-button>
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

        {{-- -------------------------------------------------- rekomendasi --}}
        <aside class="space-y-6">
            @if ($langganan)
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
            @endif

            <x-card title="Rating tertinggi">
                <ul class="space-y-4">
                    @foreach ($rekomendasi as $g)
                        <li class="flex items-center gap-3">
                            <img src="{{ asset($g->gambar) }}" alt="" class="size-11 shrink-0 rounded-xl object-cover">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('gerai.show', $g) }}"
                                   class="block truncate font-semibold text-[var(--text-strong)] hover:text-gold-600 hover:underline">
                                    {{ $g->nama }}
                                </a>
                                <p class="flex items-center gap-1.5 text-sm text-[var(--text-muted)]">
                                    <svg class="size-3.5 text-gold-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M10 1.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>
                                    </svg>
                                    {{ number_format($g->rata_rating, 1, ',', '.') }}
                                    <span>· {{ $g->reviews_count }} ulasan</span>
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-5 border-t border-[var(--border)] pt-4 text-xs leading-relaxed text-[var(--text-muted)]">
                    Urutan berdasarkan rating, bukan jarak. Untuk mengurutkan dari yang terdekat,
                    pakai tombol <strong>Cari dari Lokasi Saya</strong> di atas — koordinat kamu
                    dipakai saat itu juga dan tidak disimpan.
                </p>
            </x-card>
        </aside>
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
