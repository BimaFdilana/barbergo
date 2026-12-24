@extends('layouts.admin')

@section('judul', 'Keuangan — '.config('app.name'))
@section('judul-halaman', 'Keuangan')
@section('subjudul', $rentang['label'])

@section('aksi-topbar')
    <x-button href="{{ route('admin.keuangan.laporan', request()->only('periode', 'dari', 'sampai')) }}"
              variant="secondary" size="sm">
        Laporan<span class="hidden sm:inline">&nbsp;laba rugi</span>
    </x-button>
    <x-button href="{{ route('admin.keuangan.create') }}" size="sm">
        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
        </svg>
        Catat<span class="hidden sm:inline">&nbsp;Transaksi</span>
    </x-button>
@endsection

@section('konten')

<x-flash />

@include('admin.keuangan.partials.penyaring')

{{-- ringkasan: tiga angka periode ini, plus saldo kas sepanjang masa --}}
<div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach (['pemasukan', 'pengeluaran', 'saldo'] as $kunci)
        <x-kpi :label="$ringkasan[$kunci]['label']"
               :nilai="rupiah($ringkasan[$kunci]['nilai'])"
               :delta="$ringkasan[$kunci]['delta']"
               :baik="$ringkasan[$kunci]['baik']"
               :bandingan="'vs '.$ringkasan['bandingan']" />
    @endforeach

    <x-kpi label="Saldo kas" :nilai="rupiah($ringkasan['kas'])"
           bandingan="Seluruh riwayat, di luar periode" />
</div>

{{-- arus kas 12 bulan --}}
<x-chart.card class="mt-4"
    judul="Arus kas bulanan"
    keterangan="12 bulan terakhir sampai akhir periode"
    :kosong="array_sum($arusKas['pemasukan']) === 0 && array_sum($arusKas['pengeluaran']) === 0"
    pesan-kosong="Belum ada transaksi dalam 12 bulan terakhir.">

    <x-chart.garis
        :label="$arusKas['label']"
        satuan="bulan"
        format-sumbu="M"
        format-tooltip="F Y"
        :label-setiap="1"
        :seri="[
            ['nama' => 'Pemasukan',   'data' => $arusKas['pemasukan'],   'warna' => 'var(--cat-6)'],
            ['nama' => 'Pengeluaran', 'data' => $arusKas['pengeluaran'], 'warna' => 'var(--cat-3)'],
        ]" />

    <x-slot:tabel>
        <x-chart.tabel ringkasan="Pemasukan dan pengeluaran per bulan"
                       :kepala="['Bulan', ['Pemasukan', 'kanan'], ['Pengeluaran', 'kanan'], ['Selisih', 'kanan']]">
            @foreach (array_reverse($arusKas['label'], true) as $i => $bulan)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap text-[var(--text)]">{{ tanggal_id($bulan, 'F Y') }}</td>
                    <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ rupiah($arusKas['pemasukan'][$i]) }}</td>
                    <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ rupiah($arusKas['pengeluaran'][$i]) }}</td>
                    <td class="px-4 py-2 text-right tabular-nums {{ $arusKas['saldo'][$i] >= 0 ? 'text-[var(--status-good)]' : 'text-[var(--status-critical)]' }}">
                        {{ $arusKas['saldo'][$i] >= 0 ? '+' : '−' }}{{ rupiah(abs($arusKas['saldo'][$i])) }}
                    </td>
                </tr>
            @endforeach
        </x-chart.tabel>
    </x-slot:tabel>
</x-chart.card>

{{-- buku kas --}}
<section class="mt-4 min-w-0 rounded-2xl border border-[var(--border)] bg-[var(--paper)]">
    <header class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 border-b border-[var(--border)] px-5 py-4">
        <h2 class="font-display font-semibold text-[var(--text-strong)]">Buku kas</h2>
        <p class="text-sm text-[var(--text-muted)]">
            {{ number_format($total['baris'], 0, ',', '.') }} transaksi ·
            masuk <span class="font-medium text-[var(--status-good)]">{{ rupiah($total['pemasukan']) }}</span> ·
            keluar <span class="font-medium text-[var(--status-critical)]">{{ rupiah($total['pengeluaran']) }}</span>
        </p>
    </header>

    @if ($transaksi->isEmpty())
        <div class="px-6 py-16 text-center">
            <p class="text-[var(--text-strong)]">Tidak ada transaksi yang cocok.</p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-[var(--text-muted)]">
                Coba perlebar periodenya atau bersihkan saringannya.
            </p>
            <div class="mt-5">
                <x-button href="{{ route('admin.keuangan.create') }}" variant="secondary">Catat transaksi</x-button>
            </div>
        </div>
    @else
        <div class="relative overflow-x-auto">
            <table class="w-full min-w-[46rem] text-sm">
                <caption class="sr-only">Daftar transaksi {{ $rentang['label'] }}</caption>
                <thead class="border-b border-[var(--border)] text-left text-xs tracking-wide text-[var(--text-muted)] uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
                        <th scope="col" class="px-5 py-3 font-medium">Keterangan</th>
                        <th scope="col" class="px-5 py-3 font-medium">Kategori</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Nominal</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--border)]">
                    @foreach ($transaksi as $t)
                        @php $masuk = $t->jenis === 'pemasukan'; @endphp
                        <tr class="transition-colors duration-200 hover:bg-[var(--cream-50)]">
                            <td class="px-5 py-3 whitespace-nowrap text-[var(--text)]">
                                {{ tanggal_id($t->tanggal, 'j M Y') }}
                            </td>

                            <td class="px-5 py-3">
                                <p class="text-[var(--text-strong)]">{{ $t->deskripsi }}</p>
                                @if ($t->otomatis)
                                    {{-- kode tiketnya sudah ada di keterangan, jadi di sini
                                         cukup alasan kenapa barisnya terkunci --}}
                                    <p class="mt-0.5 text-xs text-[var(--text-muted)]">
                                        Tercatat otomatis saat booking ditandai selesai
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-3 whitespace-nowrap">
                                {{-- teks biasa: kategori di sini keterangan, bukan saringan
                                     yang bisa ditekan, jadi tidak perlu dibungkus pil --}}
                                <span class="text-sm text-[var(--text)]">{{ $t->kategori }}</span>
                            </td>

                            {{-- tanda +/− dan warna: jenis transaksi tidak pernah hanya dari warna --}}
                            <td class="px-5 py-3 text-right font-medium whitespace-nowrap tabular-nums
                                       {{ $masuk ? 'text-[var(--status-good)]' : 'text-[var(--status-critical)]' }}">
                                {{ $masuk ? '+' : '−' }}{{ rupiah($t->nominal) }}
                            </td>

                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if ($t->otomatis)
                                    <span class="text-xs text-[var(--text-muted)]">Terkunci</span>
                                @else
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.keuangan.edit', $t) }}"
                                           class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-[var(--text-muted)]
                                                  transition-colors duration-200 hover:bg-[var(--cream-100)]
                                                  hover:text-[var(--text-strong)]">Ubah</a>

                                        <form method="POST" action="{{ route('admin.keuangan.destroy', $t) }}"
                                              x-on:submit="if (! confirm('Hapus transaksi “{{ addslashes($t->deskripsi) }}”?')) $event.preventDefault()">
                                            @csrf @method('DELETE')
                                            <button type="submit" aria-label="Hapus {{ $t->deskripsi }}"
                                                    class="rounded-lg p-2 text-[var(--text-muted)] transition-colors duration-200
                                                           hover:bg-[var(--cream-100)] hover:text-[var(--status-critical)]">
                                                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M4 7h16M10 4h4a1 1 0 011 1v2H9V5a1 1 0 011-1z"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($transaksi->hasPages())
            <div class="border-t border-[var(--border)] px-5 py-4">{{ $transaksi->links() }}</div>
        @endif
    @endif
</section>

@endsection
