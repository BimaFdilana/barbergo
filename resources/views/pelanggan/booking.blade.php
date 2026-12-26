@extends('layouts.app')
@section('judul', 'Booking Saya — '.config('app.name'))

@section('konten')
@php
    $tab    = ['menunggu' => 'Menunggu', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan', 'hangus' => 'Hangus', 'semua' => 'Semua'];
    $kosong = [
        'menunggu' => 'Tidak ada jadwal yang akan datang.',
        'selesai'  => 'Belum ada pesanan yang selesai.',
        'batal'    => 'Tidak ada pesanan yang dibatalkan.',
        'hangus'   => 'Tidak ada pesanan yang hangus.',
    ];
@endphp
<h1 class="font-display text-3xl font-bold text-[var(--text-strong)]">Booking saya</h1>

@if ($jumlah->isEmpty())
    <div class="mt-8 rounded-2xl border border-[var(--border)] bg-[var(--paper)] py-16 text-center">
        <p class="text-[var(--text-muted)]">Kamu belum pernah memesan jadwal.</p>
        <x-button href="{{ route('cari') }}" class="mt-4">Cari Barbershop Terdekat</x-button>
    </div>
@else
    {{-- di ponsel lima tab ini tidak muat sebaris; tab yang aktif digulir ke tengah --}}
    <nav aria-label="Status pesanan" class="relative mt-6 flex gap-1 overflow-x-auto border-b border-[var(--border)]"
         x-data x-init="const a = $el.querySelector('[aria-current]'); $el.scrollLeft = a.offsetLeft - ($el.clientWidth - a.offsetWidth) / 2">
        @foreach ($tab as $kunci => $teks)
            <a href="{{ route('booking.index', $kunci === 'menunggu' ? [] : ['status' => $kunci]) }}"
               @if ($status === $kunci) aria-current="page" @endif
               class="shrink-0 border-b-2 px-3 py-3 text-sm font-medium whitespace-nowrap transition-colors duration-200
                      {{ $status === $kunci ? 'border-gold-500 text-[var(--text-strong)]'
                                            : 'border-transparent text-[var(--text-muted)] hover:text-[var(--text-strong)]' }}">
                {{ $teks }}
                <span class="ml-1 tabular-nums">{{ $kunci === 'semua' ? $jumlah->sum() : ($jumlah[$kunci] ?? 0) }}</span>
            </a>
        @endforeach
    </nav>

    @if ($daftar->isEmpty())
        <div class="mt-6 rounded-2xl border border-[var(--border)] bg-[var(--paper)] py-16 text-center">
            <p class="text-[var(--text-muted)]">{{ $kosong[$status] ?? 'Belum ada pesanan.' }}</p>
            @if ($status === 'menunggu')
                <x-button href="{{ route('cari') }}" class="mt-4">Cari Barbershop Terdekat</x-button>
            @endif
        </div>
    @else
    {{-- di ponsel, status dan tombol tiketnya ada di luar layar kalau tetap
         berupa tabel enam kolom, jadi tiap pesanan ditulis sebagai kartu --}}
    <ul class="mt-6 space-y-3 md:hidden">
        @foreach ($daftar as $b)
            <li class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-4">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-[var(--text-strong)]">
                        {{ tanggal_id($b->tanggal, 'j M Y') }}, {{ jam_format($b->jam) }}
                    </p>
                    <x-badge :variant="\App\Models\Booking::STATUS_META[$b->status]['warna']">{{ $b->status_label }}</x-badge>
                </div>

                @if ($b->status === 'menunggu' && $b->jadwalLewat())
                    <p class="mt-1 text-xs text-[var(--text-muted)]">Jadwalnya sudah lewat, belum ditandai gerai.</p>
                @endif

                <div class="mt-3 flex items-center gap-3">
                    <img src="{{ asset($b->barbershop->gambar) }}" alt="" class="size-12 shrink-0 rounded-xl object-cover">
                    <div class="min-w-0 flex-1">
                        <p class="font-display font-semibold text-[var(--text-strong)]">{{ $b->service->nama }}</p>
                        <p class="text-sm text-[var(--text-muted)]">
                            {{ $b->barbershop->nama }}@if ($b->barber) · {{ $b->barber->nama }} @endif
                        </p>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--border)] pt-3">
                    <p>
                        <span class="block font-semibold text-[var(--text-strong)]">{{ rupiah($b->harga) }}</span>
                        <span class="block font-mono text-xs text-[var(--text-muted)]">{{ $b->kode_tiket }}</span>
                    </p>
                    <div class="flex items-center gap-2">
                        @if ($b->status === 'selesai' && ! $b->review)
                            <x-button href="{{ route('ulasan.create', $b) }}" size="sm">Beri Ulasan</x-button>
                        @endif
                        <x-button href="{{ route('tiket', $b->kode_tiket) }}" variant="secondary" size="sm">Tiket</x-button>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>

    <div class="mt-6 hidden overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--paper)] md:block">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Riwayat pemesanan layanan barbershop</caption>
                <thead class="border-b border-[var(--border)] bg-[var(--cream-50)]">
                    <tr class="text-left text-[var(--text-muted)]">
                        <th scope="col" class="px-5 py-3 font-semibold">Tanggal</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Gerai &amp; layanan</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Kode tiket</th>
                        <th scope="col" class="px-5 py-3 font-semibold text-right">Harga</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3 font-semibold text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftar as $b)
                        <tr class="border-b border-[var(--border)] last:border-0">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <p class="font-medium text-[var(--text-strong)]">{{ tanggal_id($b->tanggal, 'j M Y') }}</p>
                                <p class="text-[var(--text-muted)]">{{ jam_format($b->jam) }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-[var(--text-strong)]">{{ $b->service->nama }}</p>
                                <p class="text-[var(--text-muted)]">
                                    {{ $b->barbershop->nama }}@if ($b->barber) · {{ $b->barber->nama }} @endif
                                </p>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-[var(--text-strong)]">{{ $b->kode_tiket }}</td>
                            <td class="px-5 py-4 text-right whitespace-nowrap font-medium text-[var(--text-strong)]">
                                {{ rupiah($b->harga) }}
                            </td>
                            <td class="px-5 py-4">
                                <x-badge :variant="\App\Models\Booking::STATUS_META[$b->status]['warna']">
                                    {{ $b->status_label }}
                                </x-badge>
                                @if ($b->status === 'menunggu' && $b->jadwalLewat())
                                    <p class="mt-1.5 max-w-40 text-xs text-[var(--text-muted)]">Jadwalnya sudah lewat, belum ditandai gerai.</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <x-button href="{{ route('tiket', $b->kode_tiket) }}"
                                              variant="secondary" size="sm">Tiket</x-button>

                                    @if ($b->status === 'selesai' && ! $b->review)
                                        <x-button href="{{ route('ulasan.create', $b) }}" size="sm">
                                            Beri Ulasan
                                        </x-button>
                                    @elseif ($b->status === 'selesai')
                                        <span class="text-xs text-[var(--text-muted)]">Sudah diulas</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">{{ $daftar->links() }}</div>
    @endif
@endif
@endsection
