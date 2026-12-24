@extends('layouts.admin')

@section('judul', 'Laporan Laba Rugi — '.config('app.name'))
@section('judul-halaman', 'Laporan Laba Rugi')
@section('subjudul', $rentang['label'])

@section('aksi-topbar')
    <span class="hidden sm:contents">
        <x-button href="{{ route('admin.keuangan', request()->only('periode', 'dari', 'sampai')) }}"
                  variant="ghost" size="sm">Buku kas</x-button>
    </span>

    <x-button href="{{ route('admin.keuangan.laporan.excel', request()->only('periode', 'dari', 'sampai')) }}"
              variant="secondary" size="sm">
        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
        </svg>
        Excel
    </x-button>

    <x-button href="{{ route('admin.keuangan.laporan.pdf', request()->only('periode', 'dari', 'sampai')) }}"
              size="sm">
        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
        </svg>
        PDF
    </x-button>
@endsection

@section('konten')

@include('admin.keuangan.partials.penyaring')

@php
    $laba    = $labaRugi['laba'];
    $untung  = $laba >= 0;
    $terbesar = $labaRugi['beban']->first();
@endphp

{{-- hasil akhir disebut lebih dulu, baru rinciannya --}}
<section class="mt-4 rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-6">
    <p class="text-sm text-[var(--text-muted)]">{{ $untung ? 'Laba bersih' : 'Rugi bersih' }}</p>

    <p class="mt-1 font-display text-4xl font-bold tabular-nums
              {{ $untung ? 'text-[var(--status-good)]' : 'text-[var(--status-critical)]' }}">
        {{ $untung ? '' : '−' }}{{ rupiah(abs($laba)) }}
    </p>

    <p class="mt-2 max-w-prose text-sm text-[var(--text-muted)]">
        Pendapatan {{ rupiah($labaRugi['totalPendapatan']) }} dikurangi beban {{ rupiah($labaRugi['totalBeban']) }}.
        @if ($labaRugi['margin'] !== null)
            Dari setiap Rp 100 yang masuk, <strong class="text-[var(--text-strong)]">{{ number_format($labaRugi['margin'], 1, ',', '.') }}%</strong> tersisa sebagai laba.
        @endif
        @if ($terbesar)
            Beban terbesar: {{ $terbesar->kategori }} ({{ number_format($terbesar->persen, 1, ',', '.') }}% dari seluruh beban).
        @endif
    </p>
</section>

<div class="mt-4 grid gap-4 lg:grid-cols-2">
    @foreach ([
        ['judul' => 'Pendapatan', 'data' => $labaRugi['pendapatan'], 'total' => $labaRugi['totalPendapatan'], 'warna' => 'var(--cat-6)'],
        ['judul' => 'Beban',      'data' => $labaRugi['beban'],      'total' => $labaRugi['totalBeban'],      'warna' => 'var(--cat-3)'],
    ] as $bagian)
        <section class="min-w-0 rounded-2xl border border-[var(--border)] bg-[var(--paper)]">
            <header class="flex items-baseline justify-between gap-4 border-b border-[var(--border)] px-5 py-4">
                <h2 class="font-display font-semibold text-[var(--text-strong)]">{{ $bagian['judul'] }}</h2>
                <p class="font-medium tabular-nums text-[var(--text-strong)]">{{ rupiah($bagian['total']) }}</p>
            </header>

            @if ($bagian['data']->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-[var(--text-muted)]">
                    Tidak ada {{ strtolower($bagian['judul']) }} pada periode ini.
                </p>
            @else
                <table class="w-full text-sm">
                    <caption class="sr-only">{{ $bagian['judul'] }} per kategori</caption>
                    <thead class="sr-only">
                        <tr>
                            <th scope="col">Kategori</th>
                            <th scope="col">Nominal</th>
                            <th scope="col">Porsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border)]">
                        @foreach ($bagian['data'] as $d)
                            <tr>
                                <th scope="row" class="px-5 py-3 text-left font-normal text-[var(--text-strong)]">
                                    {{ $d->kategori }}
                                    <span class="block text-xs text-[var(--text-muted)]">
                                        {{ number_format($d->jumlah, 0, ',', '.') }} transaksi
                                    </span>
                                </th>

                                {{-- batang porsi: pembaca layar tetap dapat angkanya di kolom sebelah --}}
                                <td class="w-full px-2 py-3">
                                    <div class="h-2 rounded-full bg-[var(--cream-100)]" aria-hidden="true">
                                        <div class="h-2 rounded-full" style="width: {{ max($d->persen, 1.5) }}%; background: {{ $bagian['warna'] }}"></div>
                                    </div>
                                </td>

                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <span class="font-medium tabular-nums text-[var(--text-strong)]">{{ rupiah($d->total) }}</span>
                                    <span class="block text-xs tabular-nums text-[var(--text-muted)]">
                                        {{ number_format($d->persen, 1, ',', '.') }}%
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endforeach
</div>

<p class="mt-4 text-sm text-[var(--text-muted)]">
    {{ number_format($transaksi->count(), 0, ',', '.') }} transaksi pada periode ini ikut terbawa ke berkas PDF dan Excel.
</p>

@endsection
