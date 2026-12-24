@extends('layouts.admin')

@section('judul', 'Kapster — '.config('app.name'))
@section('judul-halaman', 'Kapster')
@section('subjudul', $jumlah['semua'].' kapster · '.$jumlah['aktif'].' menerima jadwal baru')

@section('aksi-topbar')
    <x-button href="{{ route('admin.kapster.create') }}" size="sm">
        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
        </svg>
        Tambah Kapster
    </x-button>
@endsection

@section('konten')

<form method="GET" class="flex flex-wrap items-center gap-3">
    <fieldset class="flex items-center gap-1 rounded-xl border border-[var(--border)] bg-[var(--paper)] p-1">
        <legend class="sr-only">Status kapster</legend>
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
    <noscript><x-button type="submit" variant="secondary" size="sm">Terapkan</x-button></noscript>
</form>

@if ($kapster->isEmpty())
    <div class="mt-4 rounded-2xl border border-[var(--border)] bg-[var(--paper)] px-6 py-16 text-center">
        @if ($status)
            <p class="text-[var(--text-strong)]">Tidak ada kapster berstatus {{ $status }}.</p>
            <div class="mt-5">
                <x-button href="{{ route('admin.kapster.index') }}" variant="secondary">Tampilkan semua</x-button>
            </div>
        @else
            <p class="text-[var(--text-strong)]">Belum ada kapster.</p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-[var(--text-muted)]">
                Jumlah kapster aktif menentukan berapa tamu yang bisa dilayani tiap jam.
            </p>
            <div class="mt-5">
                <x-button href="{{ route('admin.kapster.create') }}">Tambah kapster pertama</x-button>
            </div>
        @endif
    </div>
@else
    <ul class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($kapster as $k)
            <li class="flex min-w-0 flex-col rounded-2xl border border-[var(--border)] bg-[var(--paper)]
                       {{ $k->aktif ? '' : 'opacity-70' }}">
                <div class="flex items-start gap-4 p-4">
                    <x-avatar :foto="$k->foto" :nama="$k->nama" class="size-16 rounded-full border border-[var(--border)]" />

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="min-w-0 font-display font-semibold text-balance text-[var(--text-strong)]">
                                {{ $k->nama }}
                            </h2>
                            <x-badge :variant="$k->aktif ? 'good' : 'neutral'" class="shrink-0">
                                {{ $k->aktif ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </div>

                        @if ($k->spesialisasi)
                            <p class="mt-0.5 truncate text-sm text-[var(--text-muted)]">{{ $k->spesialisasi }}</p>
                        @endif
                        @if ($k->telp)
                            <p class="mt-0.5 truncate text-sm tabular-nums text-[var(--text-muted)]">{{ $k->telp }}</p>
                        @endif
                    </div>
                </div>

                {{-- jadwal kerja: hari libur ditandai redup, bukan dihilangkan,
                     supaya posisinya tetap sama di setiap kartu --}}
                <div class="px-4 pb-3">
                    <p class="mb-1.5 text-xs text-[var(--text-muted)]">Hari kerja</p>
                    <ul class="flex flex-wrap gap-1">
                        @foreach ($hari as $h)
                            @php $kerja = $k->bekerjaPada($h); @endphp
                            <li class="rounded-md px-2 py-1 text-xs font-medium
                                       {{ $kerja
                                          ? 'bg-gold-500/15 text-[var(--text-strong)]'
                                          : 'bg-[var(--cream-50)] text-[var(--text-muted)] line-through' }}">
                                <span class="sr-only">{{ $h }} {{ $kerja ? 'kerja' : 'libur' }}</span>
                                <span aria-hidden="true">{{ Str::substr($h, 0, 3) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-auto border-t border-[var(--border)] px-4 py-3">
                    <p class="text-xs text-[var(--text-muted)]">
                        {{ number_format($k->booking_count, 0, ',', '.') }} booking selesai
                        @if ($k->menunggu_count > 0)
                            · <span class="text-[var(--status-warning)]">{{ $k->menunggu_count }} menunggu</span>
                        @endif
                    </p>

                    <div class="mt-2 flex items-center gap-2">
                    <form method="POST" action="{{ route('admin.kapster.aktif', $k) }}">
                        @csrf @method('PATCH')
                        <x-button type="submit" variant="ghost" size="sm">
                            {{ $k->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                        </x-button>
                    </form>

                    <x-button href="{{ route('admin.kapster.edit', $k) }}" variant="secondary" size="sm">Ubah</x-button>

                    <span class="flex-1"></span>

                    <form method="POST" action="{{ route('admin.kapster.destroy', $k) }}"
                          onsubmit="return confirm('Hapus kapster {{ $k->nama }}? Tindakan ini tidak bisa dibatalkan.')">
                        @csrf @method('DELETE')
                        <button type="submit" aria-label="Hapus {{ $k->nama }}"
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
@endif

@endsection
