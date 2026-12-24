@extends('layouts.admin')

@section('judul', 'Layanan — '.config('app.name'))
@section('judul-halaman', 'Layanan')
@section('subjudul', $jumlah['semua'].' layanan · '.$jumlah['aktif'].' tampil di halaman pemesanan')

@section('aksi-topbar')
    <x-button href="{{ route('admin.layanan.create') }}" size="sm">
        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
        </svg>
        Tambah Layanan
    </x-button>
@endsection

@section('konten')

{{-- penyaring --}}
<form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-[var(--border)]
                          bg-[var(--paper)] p-4">
    <div class="min-w-50 flex-1">
        <label for="cari" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">
            Cari layanan
        </label>
        <input id="cari" name="cari" type="search" value="{{ $cari }}" placeholder="Nama layanan"
               class="h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4
                      text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
    </div>

    <fieldset class="flex items-center gap-1 rounded-xl border border-[var(--border)] p-1">
        <legend class="sr-only">Status layanan</legend>
        @foreach ([null => 'Semua ('.$jumlah['semua'].')', 'aktif' => 'Aktif ('.$jumlah['aktif'].')', 'nonaktif' => 'Nonaktif ('.$jumlah['nonaktif'].')'] as $nilai => $teks)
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

@if ($layanan->isEmpty())
    <div class="mt-4 rounded-2xl border border-[var(--border)] bg-[var(--paper)] px-6 py-16 text-center">
        @if ($cari !== '' || $status)
            <p class="text-[var(--text-strong)]">Tidak ada layanan yang cocok.</p>
            <p class="mt-1 text-sm text-[var(--text-muted)]">Coba ubah kata kunci atau pilih "Semua".</p>
            <div class="mt-5">
                <x-button href="{{ route('admin.layanan.index') }}" variant="secondary">Tampilkan semua</x-button>
            </div>
        @else
            <p class="text-[var(--text-strong)]">Belum ada layanan.</p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-[var(--text-muted)]">
                Pelanggan baru bisa memesan setelah gerai punya minimal satu layanan aktif.
            </p>
            <div class="mt-5">
                <x-button href="{{ route('admin.layanan.create') }}">Tambah layanan pertama</x-button>
            </div>
        @endif
    </div>
@else
    <ul class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($layanan as $l)
            <li class="flex min-w-0 flex-col rounded-2xl border border-[var(--border)] bg-[var(--paper)]
                       {{ $l->aktif ? '' : 'opacity-70' }}">
                <div class="flex items-start gap-4 p-4">
                    <img src="{{ asset($l->foto ?? 'assets/services/regular-hair-cut.svg') }}" alt=""
                         class="size-16 shrink-0 rounded-xl border border-[var(--border)] object-cover">

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="min-w-0 font-display font-semibold text-balance text-[var(--text-strong)]">
                                {{ $l->nama }}
                            </h2>
                            <x-badge :variant="$l->aktif ? 'good' : 'neutral'" class="shrink-0">
                                {{ $l->aktif ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </div>

                        <p class="mt-1 font-semibold tabular-nums text-[var(--text-strong)]">
                            {{ rupiah($l->harga) }}
                            <span class="font-normal text-[var(--text-muted)]">· {{ $l->durasi_menit }} menit</span>
                        </p>

                        @if ($l->deskripsi)
                            <p class="mt-1.5 line-clamp-2 text-sm text-[var(--text-muted)]">{{ $l->deskripsi }}</p>
                        @endif
                    </div>
                </div>

                <div class="mt-auto border-t border-[var(--border)] px-4 py-3">
                    <p class="text-xs text-[var(--text-muted)]">
                        {{ number_format($l->booking_count, 0, ',', '.') }} booking
                    </p>

                    <div class="mt-2 flex items-center gap-2">
                    <form method="POST" action="{{ route('admin.layanan.aktif', $l) }}">
                        @csrf @method('PATCH')
                        <x-button type="submit" variant="ghost" size="sm">
                            {{ $l->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                        </x-button>
                    </form>

                    <x-button href="{{ route('admin.layanan.edit', $l) }}" variant="secondary" size="sm">
                        Ubah
                    </x-button>

                    <span class="flex-1"></span>

                    <form method="POST" action="{{ route('admin.layanan.destroy', $l) }}"
                          x-data x-on:submit="$event.submitter.disabled = true"
                          onsubmit="return confirm('Hapus layanan {{ $l->nama }}? Tindakan ini tidak bisa dibatalkan.')">
                        @csrf @method('DELETE')
                        <button type="submit" aria-label="Hapus {{ $l->nama }}"
                                class="inline-flex size-9 items-center justify-center rounded-xl text-[var(--text-muted)]
                                       transition-colors duration-200 hover:bg-[var(--cream-50)] hover:text-critical
                                       focus-visible:ring-2 focus-visible:ring-gold-500">
                            <svg class="size-4.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M4 7h16M9 7V5h6v2M6.5 7l1 13h9l1-13M10 11v5M14 11v5"/>
                            </svg>
                        </button>
                    </form>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>

    <div class="mt-5">{{ $layanan->links() }}</div>
@endif

@endsection
