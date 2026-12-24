@extends('layouts.app')

@section('judul', 'Tiket '.$booking->kode_tiket.' — '.config('app.name'))

@section('konten')
@php
    $meta  = \App\Models\Booking::STATUS_META[$booking->status];
    $jadwal = $booking->tanggal->copy()->setTimeFromTimeString($booking->jam);
@endphp

<div class="mx-auto max-w-lg">
    <nav aria-label="Remah roti" class="text-sm text-[var(--text-muted)] print:hidden">
        <a href="{{ route('booking.index') }}" class="-my-1 inline-block py-1 hover:text-gold-600 hover:underline">Booking saya</a>
        <span aria-hidden="true" class="mx-2">/</span>
        <span class="text-[var(--text-strong)]">{{ $booking->kode_tiket }}</span>
    </nav>

    {{-- ------------------------------------------------------- tiket --}}
    <article class="mt-5 overflow-hidden rounded-3xl border border-[var(--border)] bg-[var(--paper)]">
        <header class="bg-ink-900 px-7 py-6 text-center">
            <img src="{{ asset('assets/logo/logo-barbergo-light.svg') }}" alt="{{ config('app.name') }}"
                 class="mx-auto h-7" width="150" height="28">
            <p class="mt-3 text-sm text-cream-100/60">Tunjukkan tiket ini ke kasir</p>
        </header>

        {{-- kode QR dicetak di atas putih supaya tetap terbaca di mode gelap --}}
        <div class="flex flex-col items-center px-7 py-7">
            <div class="rounded-2xl bg-white p-4">
                {!! qr_svg($booking->kode_tiket, 176) !!}
            </div>

            <p class="mt-5 font-mono text-2xl font-bold tracking-wider text-[var(--text-strong)]">
                {{ $booking->kode_tiket }}
            </p>

            <div class="mt-3">
                <x-badge :variant="$meta['warna']">{{ $meta['label'] }}</x-badge>
            </div>
        </div>

        {{-- garis sobek --}}
        <div class="relative" aria-hidden="true">
            <span class="absolute -left-3 top-1/2 size-6 -translate-y-1/2 rounded-full bg-[var(--cream-50)]"></span>
            <span class="absolute -right-3 top-1/2 size-6 -translate-y-1/2 rounded-full bg-[var(--cream-50)]"></span>
            <div class="mx-7 border-t-2 border-dashed border-[var(--border)]"></div>
        </div>

        <dl class="space-y-4 px-7 py-7 text-sm">
            <div class="flex items-start justify-between gap-5">
                <dt class="text-[var(--text-muted)]">Gerai</dt>
                <dd class="text-right">
                    <span class="block font-semibold text-[var(--text-strong)]">{{ $booking->barbershop->nama }}</span>
                    <span class="block text-[var(--text-muted)]">{{ $booking->barbershop->alamat }}</span>
                </dd>
            </div>

            <div class="flex items-start justify-between gap-5">
                <dt class="text-[var(--text-muted)]">Jadwal</dt>
                <dd class="text-right font-semibold text-[var(--text-strong)]">
                    {{ tanggal_id($booking->tanggal, 'l, j F Y') }}<br>
                    pukul {{ jam_format($booking->jam) }} WIB
                </dd>
            </div>

            <div class="flex items-start justify-between gap-5">
                <dt class="text-[var(--text-muted)]">Layanan</dt>
                <dd class="text-right font-semibold text-[var(--text-strong)]">
                    {{ $booking->service->nama }}
                    <span class="block font-normal text-[var(--text-muted)]">{{ $booking->service->durasi_menit }} menit</span>
                </dd>
            </div>

            <div class="flex items-start justify-between gap-5">
                <dt class="text-[var(--text-muted)]">Kapster</dt>
                <dd class="text-right font-semibold text-[var(--text-strong)]">
                    {{ $booking->barber?->nama ?? 'Ditentukan gerai' }}
                </dd>
            </div>

            <div class="flex items-start justify-between gap-5">
                <dt class="text-[var(--text-muted)]">Atas nama</dt>
                <dd class="text-right font-semibold text-[var(--text-strong)]">{{ $booking->user->name }}</dd>
            </div>

            @if ($booking->catatan)
                <div class="flex items-start justify-between gap-5">
                    <dt class="text-[var(--text-muted)]">Catatan</dt>
                    <dd class="text-right text-[var(--text)]">{{ $booking->catatan }}</dd>
                </div>
            @endif

            <div class="flex items-center justify-between gap-5 border-t border-[var(--border)] pt-4">
                <dt class="font-semibold text-[var(--text-strong)]">Total bayar</dt>
                <dd class="font-display text-xl font-bold text-[var(--text-strong)]">
                    {{ rupiah($booking->harga) }}
                </dd>
            </div>
        </dl>

        <p class="border-t border-[var(--border)] bg-[var(--cream-50)] px-7 py-4 text-center text-xs
                  leading-relaxed text-[var(--text-muted)]">
            Pembayaran dilakukan langsung di gerai. Datang 5–10 menit sebelum jadwal.
        </p>
    </article>

    {{-- ------------------------------------------------------ tindakan --}}
    <div class="mt-6 flex flex-wrap gap-3 print:hidden">
        <x-button type="button" variant="secondary" onclick="window.print()">
            Cetak / Simpan PDF
        </x-button>

        @if ($bisaBatal)
            <form method="POST" action="{{ route('booking.batal', $booking) }}"
                  x-data x-on:submit="$event.submitter.disabled = true">
                @csrf
                <x-button type="submit" variant="danger">Batalkan Pesanan</x-button>
            </form>
        @endif

        <x-button href="{{ route('booking.index') }}" variant="ghost">Booking Saya</x-button>
    </div>

    @if ($booking->status === 'menunggu' && ! $bisaBatal)
        <x-alert variant="info" class="mt-4 print:hidden">
            Batas pembatalan sudah lewat ({{ $batasBatal }} jam sebelum jadwal). Hubungi gerai
            di {{ $booking->barbershop->telp }} kalau kamu berhalangan datang.
        </x-alert>
    @endif

    @if ($booking->status === 'selesai' && ! $booking->review()->exists())
        <x-alert variant="info" class="mt-4 print:hidden" title="Sudah dilayani?">
            <a href="{{ route('ulasan.create', $booking) }}" class="font-semibold underline">
                Beri rating &amp; ulasan
            </a>
            untuk membantu pelanggan lain memilih.
        </x-alert>
    @endif
</div>
@endsection
