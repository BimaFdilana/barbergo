@extends('layouts.super')

@section('judul', 'Dashboard Platform — '.config('app.name'))
@section('judul-halaman', 'Dashboard Platform')
@section('subjudul', $rentang['hari'].' hari terakhir · '.tanggal_id($rentang['dari'], 'j M').' – '.tanggal_id($rentang['sampai'], 'j M Y'))

@section('aksi-topbar')
    <form method="GET" class="hidden items-center gap-1 rounded-xl border border-[var(--border)] p-1 sm:flex">
        @foreach ($pilihan as $nilai => $teks)
            <label class="cursor-pointer">
                <input type="radio" name="periode" value="{{ $nilai }}" class="peer sr-only"
                       @checked(! $rentang['kustom'] && $rentang['hari'] === $nilai)
                       x-on:change="$el.form.requestSubmit()">
                <span class="block rounded-lg px-3 py-1.5 text-sm font-medium transition-colors duration-200
                             peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500
                             {{ ! $rentang['kustom'] && $rentang['hari'] === $nilai
                                ? 'bg-gold-500 text-ink-900'
                                : 'text-[var(--text-muted)] hover:text-[var(--text-strong)]' }}">{{ $teks }}</span>
            </label>
        @endforeach
    </form>
@endsection

@section('konten')

{{-- antrean verifikasi diletakkan paling atas: ini satu-satunya hal di
     halaman ini yang menunggu keputusan orang --}}
@if ($antrean->isNotEmpty())
    <section class="rounded-2xl border border-[var(--status-warning)]/40
                    bg-[color-mix(in_oklab,var(--status-warning)_8%,var(--paper))] p-5">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h2 class="font-display font-semibold text-[var(--text-strong)]">
                {{ $kpi['menunggu'] }} gerai menunggu verifikasi
            </h2>
            <a href="{{ route('super.mitra', ['status' => 'menunggu']) }}"
               class="-my-1 inline-block py-1 text-sm font-medium text-[var(--text-muted)]
                      underline underline-offset-4 hover:text-[var(--text-strong)]">Lihat semua</a>
        </div>

        <ul class="mt-4 space-y-2">
            @foreach ($antrean as $g)
                <li>
                    <a href="{{ route('super.mitra.show', $g) }}"
                       class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl bg-[var(--paper)] px-4 py-3
                              transition-colors duration-200 hover:bg-[var(--cream-50)]">
                        <span class="font-medium text-[var(--text-strong)]">{{ $g->nama }}</span>
                        <span class="text-sm text-[var(--text-muted)]">{{ $g->owner?->name ?? 'tanpa pemilik' }}</span>
                        <span class="ml-auto text-sm text-[var(--text-muted)] whitespace-nowrap">
                            daftar {{ $g->created_at->diffForHumans() }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

{{-- ringkasan platform --}}
<div class="{{ $antrean->isNotEmpty() ? 'mt-4' : '' }} grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-kpi label="Booking" :nilai="number_format($kpi['booking']['nilai'], 0, ',', '.')"
           :delta="$kpi['booking']['delta']" :bandingan="'vs '.$kpi['bandingan']" />

    <x-kpi label="Omzet seluruh mitra" :nilai="rupiah($kpi['omzet']['nilai'])"
           :delta="$kpi['omzet']['delta']" :bandingan="'vs '.$kpi['bandingan']" />

    <x-kpi label="Mitra baru" :nilai="$kpi['mitra_baru']['nilai']"
           :delta="$kpi['mitra_baru']['delta']"
           :bandingan="$kpi['gerai_aktif'].' gerai aktif, '.$kpi['menunggu'].' menunggu'" />

    <x-kpi label="Pelanggan baru" :nilai="$kpi['pelanggan_baru']['nilai']"
           :delta="$kpi['pelanggan_baru']['delta']"
           :bandingan="number_format($kpi['pelanggan'], 0, ',', '.').' pelanggan terdaftar'" />
</div>

{{-- pertumbuhan --}}
<x-chart.card class="mt-4"
    judul="Pertumbuhan platform"
    keterangan="Booking seluruh gerai, 12 bulan terakhir"
    :kosong="array_sum($pertumbuhan['booking']) === 0"
    pesan-kosong="Belum ada booking tercatat.">

    {{-- hanya booking: jumlah gerai berskala puluhan, dan menaruhnya di
         sumbu yang sama hanya menghasilkan garis datar yang menyesatkan.
         Angkanya tetap terbaca di kolom tabel dan di kartu ringkasan. --}}
    <x-chart.garis
        :label="$pertumbuhan['label']"
        satuan="bulan"
        format-sumbu="M"
        format-tooltip="F Y"
        format-nilai="angka"
        :label-setiap="1"
        :seri="[
            ['nama' => 'Booking', 'data' => $pertumbuhan['booking'], 'warna' => 'var(--cat-1)'],
        ]" />

    <x-slot:tabel>
        <x-chart.tabel ringkasan="Booking dan jumlah gerai aktif per bulan"
                       :kepala="['Bulan', ['Booking', 'kanan'], ['Gerai dengan booking', 'kanan']]">
            @foreach (array_reverse($pertumbuhan['label'], true) as $i => $bulan)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap text-[var(--text)]">{{ tanggal_id($bulan, 'F Y') }}</td>
                    <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ number_format($pertumbuhan['booking'][$i], 0, ',', '.') }}</td>
                    <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ $pertumbuhan['gerai'][$i] }}</td>
                </tr>
            @endforeach
        </x-chart.tabel>
    </x-slot:tabel>
</x-chart.card>

{{-- papan peringkat --}}
<section class="mt-4 min-w-0 rounded-2xl border border-[var(--border)] bg-[var(--paper)]">
    <header class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 border-b border-[var(--border)] px-5 py-4">
        <h2 class="font-display font-semibold text-[var(--text-strong)]">Performa mitra</h2>
        <p class="text-sm text-[var(--text-muted)]">
            Periode ini · rata-rata kepuasan
            {{ $kepuasan['rata'] ? number_format($kepuasan['rata'], 1, ',', '.').' dari '.number_format($kepuasan['jumlah'], 0, ',', '.').' ulasan' : 'belum ada' }}
        </p>
    </header>

    <div class="relative overflow-x-auto">
        <table class="w-full min-w-[42rem] text-sm">
            <caption class="sr-only">Performa tiap mitra pada periode ini</caption>
            <thead class="border-b border-[var(--border)] text-left text-xs tracking-wide text-[var(--text-muted)] uppercase">
                <tr>
                    <th scope="col" class="px-5 py-3 font-medium">Gerai</th>
                    <th scope="col" class="px-5 py-3 font-medium">Status</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium">Booking</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium">Selesai</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium">Omzet</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium">Rating</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--border)]">
                @foreach ($peringkat as $r)
                    <tr class="transition-colors duration-200 hover:bg-[var(--cream-50)]">
                        <th scope="row" class="px-5 py-3 text-left font-normal">
                            <a href="{{ route('super.mitra.show', $r->gerai) }}"
                               class="-my-1 inline-block py-1 font-medium text-[var(--text-strong)] underline-offset-4 hover:underline">
                                {{ $r->gerai->nama }}
                            </a>
                            <span class="block text-xs text-[var(--text-muted)]">
                                {{ $r->gerai->layanan_count }} layanan · {{ $r->gerai->kapster_count }} kapster
                            </span>
                        </th>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <x-badge :variant="\App\Models\Barbershop::STATUS_META[$r->gerai->status]['variant']">
                                {{ $r->gerai->statusLabel() }}
                            </x-badge>
                        </td>
                        <td class="px-5 py-3 text-right tabular-nums text-[var(--text-strong)]">{{ number_format($r->total, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right tabular-nums text-[var(--text-muted)]">{{ number_format($r->selesai, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right font-medium tabular-nums text-[var(--text-strong)]">{{ rupiah($r->omzet) }}</td>
                        <td class="px-5 py-3 text-right tabular-nums text-[var(--text-strong)]">
                            {{ $r->rating ? number_format($r->rating, 1, ',', '.') : '—' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@endsection
