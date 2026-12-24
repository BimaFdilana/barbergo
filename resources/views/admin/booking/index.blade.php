@extends('layouts.admin')

@section('judul', 'Booking — '.config('app.name'))
@section('judul-halaman', 'Booking')
@section('subjudul', 'Reservasi pelanggan di gerai kamu')

@section('konten')
@php
    $meta   = \App\Models\Booking::STATUS_META;
    $tab    = ['menunggu' => 'Menunggu', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan', 'hangus' => 'Hangus', 'semua' => 'Semua'];
    $isian  = 'h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3 text-[var(--text-strong)]
               transition-colors duration-200 hover:border-gold-400';
    $bersih = ['status' => $saringan['status']];
    $tersaring = $saringan['cari'] !== '' || $saringan['tanggal'] || $saringan['kapster'];
@endphp

<x-flash />

<form method="GET" class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-4">
    <input type="hidden" name="status" value="{{ $saringan['status'] }}">

    <div class="grid grid-cols-[minmax(0,1fr)] items-end gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_12rem_12rem_auto]">
        <div>
            <label for="cari" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Cari booking</label>
            <input id="cari" name="cari" type="search" value="{{ $saringan['cari'] }}"
                   placeholder="Kode tiket atau nama pelanggan" class="{{ $isian }}">
        </div>
        <div>
            <label for="tanggal" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Tanggal</label>
            <input id="tanggal" name="tanggal" type="date" value="{{ $saringan['tanggal'] }}" class="{{ $isian }}">
        </div>
        <div>
            <label for="kapster" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Kapster</label>
            <select id="kapster" name="kapster" class="{{ $isian }}">
                <option value="">Semua kapster</option>
                @foreach ($kapster as $k)
                    <option value="{{ $k->id }}" @selected($saringan['kapster'] === $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <x-button type="submit" class="h-11">Terapkan</x-button>
    </div>

    <p class="mt-3 flex flex-wrap gap-x-5 text-sm">
        <a href="{{ route('admin.booking', [...$bersih, 'tanggal' => today()->toDateString()]) }}"
           class="py-1 font-semibold text-gold-600 hover:underline">Jadwal hari ini</a>
        @if ($tersaring)
            <a href="{{ route('admin.booking', $bersih) }}"
               class="py-1 text-[var(--text-muted)] underline underline-offset-4 hover:text-[var(--text-strong)]">Bersihkan saringan</a>
        @endif
    </p>
</form>

<section class="mt-4 min-w-0 rounded-2xl border border-[var(--border)] bg-[var(--paper)]" aria-label="Daftar booking">
    <nav aria-label="Status booking" class="flex gap-1 overflow-x-auto border-b border-[var(--border)] px-3 pt-2">
        @foreach ($tab as $kunci => $teks)
            @php $aktif = $saringan['status'] === $kunci; @endphp
            <a href="{{ route('admin.booking', array_filter([...$saringan, 'status' => $kunci])) }}"
               @if ($aktif) aria-current="page" @endif
               class="shrink-0 border-b-2 px-3 py-3 text-sm font-medium whitespace-nowrap transition-colors duration-200
                      {{ $aktif ? 'border-gold-500 text-[var(--text-strong)]'
                                : 'border-transparent text-[var(--text-muted)] hover:text-[var(--text-strong)]' }}">
                {{ $teks }}
                <span class="ml-1 tabular-nums">{{ number_format($kunci === 'semua' ? $jumlah->sum() : ($jumlah[$kunci] ?? 0), 0, ',', '.') }}</span>
            </a>
        @endforeach
    </nav>

    @if ($daftar->isEmpty())
        <div class="px-6 py-16 text-center">
            <p class="text-[var(--text-strong)]">
                {{ $tersaring ? 'Tidak ada booking yang cocok.' : 'Belum ada booking di sini.' }}
            </p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-[var(--text-muted)]">
                {{ $tersaring ? 'Coba ganti tanggal, kapster, atau kata kuncinya.'
                              : 'Pesanan pelanggan akan muncul begitu ada yang memesan jadwal.' }}
            </p>
        </div>
    @else
        {{-- ponsel: kartu, supaya tombolnya tidak keluar layar --}}
        <ul class="divide-y divide-[var(--border)] lg:hidden">
            @foreach ($daftar as $b)
                <li class="p-4">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-[var(--text-strong)]">
                            {{ tanggal_id($b->tanggal, 'D, j M Y') }}, {{ jam_format($b->jam) }}
                        </p>
                        <x-badge :variant="$meta[$b->status]['warna']">{{ $b->status_label }}</x-badge>
                    </div>
                    <div class="mt-3 flex items-center gap-3">
                        <x-avatar :foto="$b->user->avatar" :nama="$b->user->name" class="size-11 rounded-full" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-[var(--text-strong)]">{{ $b->user->name }}</p>
                            <p class="text-sm text-[var(--text-muted)]">
                                {{ $b->service->nama }}@if ($b->barber) · {{ $b->barber->nama }}@endif
                            </p>
                        </div>
                    </div>
                    @if ($b->catatan)
                        <p class="mt-2 text-sm text-[var(--text)]">Catatan: {{ $b->catatan }}</p>
                    @endif
                    <p class="mt-3 flex items-baseline justify-between gap-3">
                        <span class="font-semibold text-[var(--text-strong)]">{{ rupiah($b->harga) }}</span>
                        <span class="font-mono text-xs text-[var(--text-muted)]">{{ $b->kode_tiket }}</span>
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">@include('admin.booking.aksi')</div>
                </li>
            @endforeach
        </ul>

        <div class="hidden overflow-x-auto lg:block">
            <table class="w-full text-sm">
                <caption class="sr-only">Daftar booking, status {{ $tab[$saringan['status']] }}</caption>
                <thead class="border-b border-[var(--border)] bg-[var(--cream-50)] text-left text-[var(--text-muted)]">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Jadwal</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Pelanggan</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Layanan</th>
                        <th scope="col" class="px-3 py-3 text-right font-semibold">Harga</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--border)]">
                    @foreach ($daftar as $b)
                        <tr class="transition-colors duration-150 hover:bg-[var(--cream-50)]">
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="block font-medium text-[var(--text-strong)]">{{ tanggal_id($b->tanggal, 'D, j M Y') }}</span>
                                <span class="block text-[var(--text-muted)]">{{ jam_format($b->jam) }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="flex items-center gap-3">
                                    <x-avatar :foto="$b->user->avatar" :nama="$b->user->name" class="size-9 rounded-full" />
                                    <span class="min-w-0">
                                        <span class="block text-[var(--text-strong)]">{{ $b->user->name }}</span>
                                        <span class="block font-mono text-xs text-[var(--text-muted)]">{{ $b->kode_tiket }}</span>
                                    </span>
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="block text-[var(--text-strong)]">{{ $b->service->nama }}</span>
                                <span class="block text-[var(--text-muted)]">{{ $b->barber?->nama ?? 'Kapster belum ditentukan' }}</span>
                                @if ($b->catatan)
                                    <span class="mt-0.5 block max-w-xs text-xs text-[var(--text)]">Catatan: {{ $b->catatan }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums text-[var(--text-strong)]">{{ rupiah($b->harga) }}</td>
                            <td class="px-3 py-3"><x-badge :variant="$meta[$b->status]['warna']">{{ $b->status_label }}</x-badge></td>
                            <td class="px-5 py-3"><div class="flex justify-end gap-2">@include('admin.booking.aksi')</div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($daftar->hasPages())
            <div class="border-t border-[var(--border)] px-5 py-4">{{ $daftar->links() }}</div>
        @endif
    @endif
</section>
@endsection
