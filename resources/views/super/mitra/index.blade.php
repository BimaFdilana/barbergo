@extends('layouts.super')

@section('judul', 'Mitra — '.config('app.name'))
@section('judul-halaman', 'Mitra')
@section('subjudul', $semua.' gerai terdaftar · '.($jumlah['menunggu'] ?? 0).' menunggu verifikasi')

@section('konten')

<x-flash />

<form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-[var(--border)]
                          bg-[var(--paper)] p-4">
    <div class="min-w-50 flex-1">
        <label for="cari" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Cari mitra</label>
        <input id="cari" name="cari" type="search" value="{{ $cari }}" placeholder="Nama gerai atau alamat"
               class="h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4
                      text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
    </div>

    <fieldset class="flex flex-wrap items-center gap-1 rounded-xl border border-[var(--border)] p-1">
        <legend class="sr-only">Status mitra</legend>
        @foreach ([null => 'Semua ('.$semua.')'] + collect(\App\Models\Barbershop::STATUS_META)
                    ->map(fn ($m, $k) => $m['label'].' ('.($jumlah[$k] ?? 0).')')->all() as $nilai => $teks)
            <label class="cursor-pointer">
                <input type="radio" name="status" value="{{ $nilai }}" class="peer sr-only"
                       @checked($status === $nilai) x-on:change="$el.form.requestSubmit()">
                <span class="block rounded-lg px-3.5 py-1.5 text-sm font-medium transition-colors duration-200
                             peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500
                             {{ $status === $nilai ? 'bg-gold-500 text-ink-900' : 'text-[var(--text-muted)] hover:text-[var(--text-strong)]' }}">
                    {{ $teks }}
                </span>
            </label>
        @endforeach
    </fieldset>

    <x-button type="submit" variant="secondary" class="h-11">Terapkan</x-button>
</form>

@if ($mitra->isEmpty())
    <div class="mt-4 rounded-2xl border border-[var(--border)] bg-[var(--paper)] px-6 py-16 text-center">
        <p class="text-[var(--text-strong)]">Tidak ada mitra yang cocok.</p>
        <p class="mt-1 text-sm text-[var(--text-muted)]">Coba ubah kata kunci atau pilih "Semua".</p>
        <div class="mt-5">
            <x-button href="{{ route('super.mitra') }}" variant="secondary">Tampilkan semua</x-button>
        </div>
    </div>
@else
    <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($mitra as $g)
            <article class="flex min-w-0 flex-col rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
                {{-- lencana status diberi barisnya sendiri: di lebar kartu,
                     menaruhnya di samping nama membuat keduanya bertumpuk --}}
                <x-badge :variant="\App\Models\Barbershop::STATUS_META[$g->status]['variant']" class="self-start">
                    {{ $g->statusLabel() }}
                </x-badge>

                <div class="mt-3 flex items-start gap-3">
                    <img src="{{ asset($g->logo) }}" alt=""
                         class="size-12 shrink-0 rounded-xl border border-[var(--border)] bg-[var(--cream-50)]">

                    <div class="min-w-0 flex-1">
                        <h2 class="font-display font-semibold text-balance text-[var(--text-strong)]">
                            <a href="{{ route('super.mitra.show', $g) }}" class="-my-1 inline-block py-1 underline-offset-4 hover:underline">
                                {{ $g->nama }}
                            </a>
                        </h2>
                        <p class="mt-0.5 line-clamp-2 text-sm text-[var(--text-muted)]">{{ $g->alamat }}</p>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-[var(--border)] pt-4 text-center">
                    @foreach ([
                        ['Booking', number_format($g->bookings_count, 0, ',', '.')],
                        ['Layanan', $g->services_count],
                        ['Kapster', $g->barbers_count],
                    ] as [$label, $nilai])
                        <div>
                            <dt class="text-xs text-[var(--text-muted)]">{{ $label }}</dt>
                            <dd class="font-display font-semibold tabular-nums text-[var(--text-strong)]">{{ $nilai }}</dd>
                        </div>
                    @endforeach
                </dl>

                <p class="mt-4 text-sm text-[var(--text-muted)]">
                    {{ $g->owner?->name ?? 'Belum ada pemilik' }}
                    @if ($g->rating)
                        · {{ number_format($g->rating, 1, ',', '.') }} ★
                    @endif
                </p>

                <div class="mt-3 flex items-center gap-2">
                    <x-button href="{{ route('super.mitra.show', $g) }}" variant="secondary" size="sm">
                        Lihat detail
                    </x-button>
                    <span class="flex-1"></span>
                    <span class="text-xs text-[var(--text-muted)]">
                        {{ $g->created_at->diffForHumans(short: true) }}
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    @if ($mitra->hasPages())
        <div class="mt-5">{{ $mitra->links() }}</div>
    @endif
@endif

@endsection
