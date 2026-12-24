@extends('layouts.super')

@section('judul', 'Peta Sebaran — '.config('app.name'))
@section('judul-halaman', 'Peta Sebaran')
@section('subjudul', $titik->count().' gerai terdaftar di Bengkalis dan sekitarnya')

@push('head')
    @vite('resources/js/map.js')
@endpush

@section('konten')

@php
    // warna penanda mengikuti status; angkanya tetap ditulis di keterangan
    // supaya tidak ada informasi yang hanya disampaikan lewat warna
    $warna = [
        'aktif'    => '#16A34A',
        'menunggu' => '#D97706',
        'nonaktif' => '#8A8075',
        'ditolak'  => '#DC2626',
    ];

    $pusat = [
        'lat' => round($titik->avg('lat') ?: 1.4698, 6),
        'lng' => round($titik->avg('lng') ?: 102.1141, 6),
    ];

    $gerai = $titik->map(fn ($g) => [
        'lat'    => (float) $g->lat,
        'lng'    => (float) $g->lng,
        'nama'   => $g->nama,
        'alamat' => $g->alamat,
        'status' => \App\Models\Barbershop::STATUS_META[$g->status]['label'],
        'warna'  => $warna[$g->status] ?? '#C8A253',
        'label'  => mb_substr($g->nama, 0, 1),
        'url'    => route('super.mitra.show', $g),
    ])->values();
@endphp

<div class="grid gap-4 lg:grid-cols-3">
    <section class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-2 lg:col-span-2">
        <div id="peta-sebaran" class="h-[28rem] w-full rounded-xl lg:h-[36rem]"
             x-data="petaSebaran(@js($pusat), @js($gerai))"></div>
    </section>

    <div class="space-y-4">
        <section class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
            <h2 class="font-display font-semibold text-[var(--text-strong)]">Keterangan</h2>

            <ul class="mt-3 space-y-2">
                @foreach (\App\Models\Barbershop::STATUS_META as $kunci => $meta)
                    <li class="flex items-center gap-3 text-sm">
                        <span class="size-3.5 shrink-0 rounded-full border border-ink-900"
                              style="background: {{ $warna[$kunci] }}" aria-hidden="true"></span>
                        <span class="text-[var(--text)]">{{ $meta['label'] }}</span>
                        <span class="ml-auto font-medium tabular-nums text-[var(--text-strong)]">
                            {{ $jumlah[$kunci] ?? 0 }}
                        </span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-4 text-sm text-[var(--text-muted)]">
                Penanda bertuliskan huruf awal nama gerai, jadi statusnya tetap terbaca
                tanpa bergantung pada warna saja.
            </p>
        </section>

        <section class="min-w-0 rounded-2xl border border-[var(--border)] bg-[var(--paper)]">
            <h2 class="border-b border-[var(--border)] px-5 py-4 font-display font-semibold text-[var(--text-strong)]">
                Daftar gerai
            </h2>

            <ul class="max-h-100 divide-y divide-[var(--border)] overflow-y-auto">
                @foreach ($titik as $g)
                    <li>
                        <a href="{{ route('super.mitra.show', $g) }}"
                           class="flex items-start gap-3 px-5 py-3 transition-colors duration-200
                                  hover:bg-[var(--cream-50)]">
                            <span class="mt-1 size-3 shrink-0 rounded-full border border-ink-900"
                                  style="background: {{ $warna[$g->status] }}" aria-hidden="true"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-[var(--text-strong)]">{{ $g->nama }}</span>
                                <span class="block text-xs text-[var(--text-muted)]">
                                    {{ \App\Models\Barbershop::STATUS_META[$g->status]['label'] }} ·
                                    {{ number_format($g->bookings_count, 0, ',', '.') }} booking
                                </span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>

@endsection

@push('head')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('petaSebaran', (pusat, gerai) => ({
            init() {
                // app.js memulai Alpine lebih dulu daripada map.js selesai dimuat
                const pasang = () => window.petaHasil({ el: 'peta-sebaran', pusat, gerai });

                window.petaHasil
                    ? pasang()
                    : window.addEventListener('peta:siap', pasang, { once: true });
            },
        }));
    });
</script>
@endpush
