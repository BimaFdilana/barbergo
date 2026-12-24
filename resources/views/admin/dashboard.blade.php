@extends('layouts.admin')

@section('judul', 'Dashboard — '.config('app.name'))
@section('judul-halaman', 'Dashboard')
@section('subjudul', now()->translatedFormat('l, j F Y'))

@section('konten')

{{-- ============================================== pemilih periode --}}
<form method="GET" action="{{ route('admin.dashboard') }}"
      class="flex flex-wrap items-end gap-3 rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-4"
      x-data="{ kustom: {{ $rentang['kustom'] ? 'true' : 'false' }} }">

    <fieldset class="flex items-center gap-1 rounded-xl border border-[var(--border)] p-1">
        <legend class="sr-only">Rentang waktu</legend>
        @foreach ($pilihan as $hari => $label)
            <label class="cursor-pointer">
                <input type="radio" name="periode" value="{{ $hari }}" class="sr-only peer"
                       @checked(! $rentang['kustom'] && $rentang['hari'] === $hari)
                       x-on:change="kustom = false; $el.form.requestSubmit()">
                <span class="block rounded-lg px-3.5 py-1.5 text-sm font-medium transition-colors duration-200
                             peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500
                             {{ ! $rentang['kustom'] && $rentang['hari'] === $hari
                                ? 'bg-gold-500 text-ink-900'
                                : 'text-[var(--text-muted)] hover:text-[var(--text-strong)]' }}">
                    {{ $label }}
                </span>
            </label>
        @endforeach

        <button type="button" x-on:click="kustom = ! kustom"
                class="rounded-lg px-3.5 py-1.5 text-sm font-medium transition-colors duration-200
                       focus-visible:ring-2 focus-visible:ring-gold-500
                       {{ $rentang['kustom'] ? 'bg-gold-500 text-ink-900' : 'text-[var(--text-muted)] hover:text-[var(--text-strong)]' }}">
            Rentang sendiri
        </button>
    </fieldset>

    <div class="flex flex-wrap items-end gap-3" x-show="kustom" x-cloak>
        <div class="space-y-1">
            <label for="dari" class="block text-xs font-medium text-[var(--text-muted)]">Dari</label>
            <input type="date" id="dari" name="dari" value="{{ request('dari') }}"
                   max="{{ today()->toDateString() }}"
                   class="h-10 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3 text-sm
                          text-[var(--text-strong)] hover:border-gold-400">
        </div>
        <div class="space-y-1">
            <label for="sampai" class="block text-xs font-medium text-[var(--text-muted)]">Sampai</label>
            <input type="date" id="sampai" name="sampai" value="{{ request('sampai') }}"
                   max="{{ today()->toDateString() }}"
                   class="h-10 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3 text-sm
                          text-[var(--text-strong)] hover:border-gold-400">
        </div>
        <x-button type="submit" size="sm" class="h-10">Terapkan</x-button>
    </div>

    <p class="ml-auto self-center text-sm text-[var(--text-muted)]">
        {{ tanggal_id($rentang['dari'], 'j M Y') }} – {{ tanggal_id($rentang['sampai'], 'j M Y') }}
        <span class="text-[var(--text-strong)]">({{ $rentang['hari'] }} hari)</span>
    </p>

    @error('sampai') <p class="w-full text-sm text-critical">{{ $message }}</p> @enderror
    @error('dari')   <p class="w-full text-sm text-critical">{{ $message }}</p> @enderror
</form>

{{-- ================================================== notifikasi --}}
@if ($notifikasi->isNotEmpty())
    <div class="mt-4 space-y-2">
        @foreach ($notifikasi as $n)
            <x-alert :variant="$n->jenis">{{ $n->teks }}</x-alert>
        @endforeach
    </div>
@endif

{{-- ============================================ BARIS 1 — KPI --}}
<section class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan angka utama">
    <x-kpi hero class="sm:col-span-2"
           :label="$kpi['pendapatan']['label']"
           :nilai="$kpi['pendapatan']['nilai']"
           :delta="$kpi['pendapatan']['delta']"
           :bandingan="$kpi['pendapatan']['bandingan']"
           :sparkline="$kpi['pendapatan']['sparkline']" />

    {{-- saldo kas ikut melebar dua kolom supaya barisnya genap dan angka
         uang kedua tetap lega --}}
    @foreach (['booking', 'pelanggan', 'arpu', 'kehadiran', 'saldo'] as $k)
        <x-kpi :label="$kpi[$k]['label']" :nilai="$kpi[$k]['nilai']"
               :delta="$kpi[$k]['delta']" :bandingan="$kpi[$k]['bandingan']"
               :class="$k === 'saldo' ? 'sm:col-span-2' : ''" />
    @endforeach
</section>

{{-- ====================================== BARIS 2 — arus kas --}}
<div class="mt-4 grid gap-4 xl:grid-cols-12">
    <x-chart.card class="xl:col-span-7"
        judul="Pemasukan vs pengeluaran"
        :keterangan="'Per hari, '.$rentang['hari'].' hari terakhir'"
        :kosong="array_sum($arusKas['pemasukan']) === 0 && array_sum($arusKas['pengeluaran']) === 0"
        pesan-kosong="Belum ada transaksi pada rentang ini. Coba perlebar periodenya.">

        <x-chart.garis
            :label="$arusKas['tanggal']"
            :seri="[
                ['nama' => 'Pemasukan',   'data' => $arusKas['pemasukan'],   'warna' => 'var(--cat-6)'],
                ['nama' => 'Pengeluaran', 'data' => $arusKas['pengeluaran'], 'warna' => 'var(--cat-3)'],
            ]" />

        <x-slot:tabel>
            <x-chart.tabel ringkasan="Pemasukan dan pengeluaran harian"
                           :kepala="['Tanggal', ['Pemasukan', 'kanan'], ['Pengeluaran', 'kanan'], ['Selisih', 'kanan']]">
                @foreach (array_reverse($arusKas['tanggal'], true) as $i => $tgl)
                    @php $selisih = $arusKas['pemasukan'][$i] - $arusKas['pengeluaran'][$i]; @endphp
                    <tr>
                        <td class="px-4 py-2 whitespace-nowrap text-[var(--text)]">{{ tanggal_id($tgl, 'j M Y') }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ rupiah($arusKas['pemasukan'][$i]) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ rupiah($arusKas['pengeluaran'][$i]) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums {{ $selisih >= 0 ? 'text-[var(--status-good)]' : 'text-[var(--status-critical)]' }}">
                            {{ $selisih >= 0 ? '+' : '−' }}{{ rupiah(abs($selisih)) }}
                        </td>
                    </tr>
                @endforeach
            </x-chart.tabel>
        </x-slot:tabel>
    </x-chart.card>

    <x-chart.card class="xl:col-span-5"
        judul="Komposisi pendapatan"
        keterangan="Per layanan, dari booking selesai"
        :kosong="$komposisi->isEmpty()"
        pesan-kosong="Belum ada booking selesai pada rentang ini.">

        <x-chart.donut
            :data="$komposisi->map(fn ($k) => ['nama' => $k->nama, 'nilai' => (int) $k->total])->all()"
            :total="(int) $komposisi->sum('total')"
            judul-tengah="Pendapatan" />

        <x-slot:tabel>
            <x-chart.tabel :kepala="['Layanan', ['Booking', 'kanan'], ['Pendapatan', 'kanan']]">
                @foreach ($komposisi as $k)
                    <tr>
                        <td class="px-4 py-2 text-[var(--text)]">{{ $k->nama }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-muted)]">{{ $k->jumlah }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ rupiah($k->total) }}</td>
                    </tr>
                @endforeach
            </x-chart.tabel>
        </x-slot:tabel>
    </x-chart.card>
</div>

{{-- ============================ BARIS 3 — heatmap & kapster --}}
<div class="mt-4 grid gap-4 xl:grid-cols-12">
    <x-chart.card class="xl:col-span-6"
        judul="Jam ramai"
        keterangan="Jumlah booking per hari dan jam — dasar mengatur jadwal kapster">
        <x-chart.heatmap :matriks="$heatmap" :jam="$jamOperasi" />

        <x-slot:tabel>
            <x-chart.tabel ringkasan="Jumlah booking per hari dan jam"
                           :kepala="array_merge(['Hari'], collect($jamOperasi)->map(fn ($j) => [sprintf('%02d.00', $j), 'kanan'])->all())">
                @foreach ($heatmap as $hari => $baris)
                    <tr>
                        <th scope="row" class="px-4 py-2 text-left font-medium text-[var(--text)]">{{ $hari }}</th>
                        @foreach ($jamOperasi as $j)
                            <td class="px-2 py-2 text-right tabular-nums text-[var(--text-muted)]">{{ $baris[$j] ?? 0 }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </x-chart.tabel>
        </x-slot:tabel>
    </x-chart.card>

    <x-chart.card class="xl:col-span-6"
        judul="Performa kapster"
        keterangan="Booking selesai pada rentang terpilih"
        :kosong="$kapster->isEmpty()"
        pesan-kosong="Gerai ini belum punya kapster aktif.">

        <x-chart.bar satuan="booking"
            :data="$kapster->map(fn ($k) => [
                'label'      => $k->nama,
                'nilai'      => $k->jumlah,
                'pendamping' => $k->rating ? '★ '.number_format($k->rating, 1, ',', '.') : 'belum dinilai',
            ])->all()" />

        <x-slot:tabel>
            <x-chart.tabel :kepala="['Kapster', ['Booking', 'kanan'], ['Pendapatan', 'kanan'], ['Rating', 'kanan']]">
                @foreach ($kapster as $k)
                    <tr>
                        <td class="px-4 py-2 text-[var(--text)]">{{ $k->nama }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ $k->jumlah }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ rupiah($k->pendapatan) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-muted)]">
                            {{ $k->rating ? number_format($k->rating, 1, ',', '.') : '–' }}
                        </td>
                    </tr>
                @endforeach
            </x-chart.tabel>
        </x-slot:tabel>
    </x-chart.card>
</div>

{{-- ================= BARIS 4 — layanan, funnel, kepuasan --}}
<div class="mt-4 grid gap-4 xl:grid-cols-12">
    <x-chart.card class="xl:col-span-4"
        judul="Layanan terlaris"
        keterangan="Lima teratas berdasarkan jumlah booking"
        :kosong="$layanan->isEmpty()"
        pesan-kosong="Belum ada booking selesai pada rentang ini.">

        <x-chart.bar satuan="booking"
            :data="$layanan->map(fn ($l) => [
                'label'      => $l->nama,
                'nilai'      => (int) $l->jumlah,
                'pendamping' => rupiah((int) $l->pendapatan),
            ])->all()" />

        <x-slot:tabel>
            <x-chart.tabel :kepala="['Layanan', ['Booking', 'kanan'], ['Pendapatan', 'kanan']]">
                @foreach ($layanan as $l)
                    <tr>
                        <td class="px-4 py-2 text-[var(--text)]">{{ $l->nama }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ $l->jumlah }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ rupiah((int) $l->pendapatan) }}</td>
                    </tr>
                @endforeach
            </x-chart.tabel>
        </x-slot:tabel>
    </x-chart.card>

    <x-chart.card class="xl:col-span-4"
        judul="Perjalanan booking"
        :keterangan="$funnel['batal'].' batal · '.$funnel['hangus'].' hangus'">
        <x-chart.funnel :tahap="$funnel['tahap']" />

        <x-slot:tabel>
            <x-chart.tabel :kepala="['Tahap', ['Jumlah', 'kanan'], ['% dari awal', 'kanan']]">
                @foreach ($funnel['tahap'] as $t)
                    <tr>
                        <td class="px-4 py-2 text-[var(--text)]">{{ $t['label'] }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ $t['jumlah'] }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-muted)]">{{ number_format($t['persen'], 1, ',', '.') }}%</td>
                    </tr>
                @endforeach
            </x-chart.tabel>
        </x-slot:tabel>
    </x-chart.card>

    <x-chart.card class="xl:col-span-4"
        judul="Kepuasan pelanggan"
        keterangan="Seluruh ulasan gerai"
        :kosong="$kepuasan['jumlah'] === 0"
        pesan-kosong="Belum ada ulasan masuk. Ulasan muncul setelah pelanggan menilai layanan yang selesai.">

        <div class="flex items-start gap-5">
            <div class="shrink-0 text-center">
                <p class="font-display text-4xl font-bold text-[var(--text-strong)]">
                    {{ number_format($kepuasan['rata'] ?? 0, 1, ',', '.') }}
                </p>
                <p class="mt-1 flex justify-center gap-0.5" aria-hidden="true">
                    @for ($i = 1; $i <= 5; $i++)
                        <svg class="size-3.5 {{ $i <= round($kepuasan['rata'] ?? 0) ? 'text-gold-500' : 'text-[var(--border)]' }}"
                             viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 1.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>
                        </svg>
                    @endfor
                </p>
                <p class="mt-1 text-xs text-[var(--text-muted)]">{{ $kepuasan['jumlah'] }} ulasan</p>
            </div>

            <ul class="min-w-0 flex-1 space-y-1.5">
                @foreach ($kepuasan['distribusi'] as $bintang => $jumlah)
                    @php $persen = $kepuasan['jumlah'] > 0 ? round($jumlah / $kepuasan['jumlah'] * 100) : 0; @endphp
                    <li class="flex items-center gap-2 text-xs">
                        <span class="w-6 shrink-0 tabular-nums text-[var(--text-muted)]">{{ $bintang }}★</span>
                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-[var(--chart-grid)]">
                            <span class="block h-full rounded-full" style="width: {{ $persen }}%; background: var(--cat-1)"></span>
                        </span>
                        <span class="w-6 shrink-0 text-right tabular-nums text-[var(--text-muted)]">{{ $jumlah }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        @if ($kepuasan['terbaru']->isNotEmpty())
            <ul class="mt-5 space-y-3 border-t border-[var(--border)] pt-4">
                @foreach ($kepuasan['terbaru'] as $u)
                    <li class="flex gap-3">
                        <x-avatar :foto="$u->user->avatar" :nama="$u->user->name" class="size-8 rounded-full" />
                        <div class="min-w-0">
                            <p class="text-xs">
                                <span class="font-semibold text-[var(--text-strong)]">{{ $u->user->name }}</span>
                                <span class="text-[var(--text-muted)]">· {{ $u->rating }}★ · {{ tanggal_id($u->tanggal, 'j M') }}</span>
                            </p>
                            @if ($u->komentar)
                                <p class="mt-0.5 line-clamp-2 text-xs text-[var(--text)]">{{ $u->komentar }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <x-slot:tabel>
            <x-chart.tabel :kepala="['Bintang', ['Jumlah', 'kanan'], ['Porsi', 'kanan']]">
                @foreach ($kepuasan['distribusi'] as $bintang => $jumlah)
                    <tr>
                        <td class="px-4 py-2 text-[var(--text)]">{{ $bintang }} bintang</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-strong)]">{{ $jumlah }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-[var(--text-muted)]">
                            {{ $kepuasan['jumlah'] > 0 ? number_format($jumlah / $kepuasan['jumlah'] * 100, 1, ',', '.') : '0,0' }}%
                        </td>
                    </tr>
                @endforeach
            </x-chart.tabel>
        </x-slot:tabel>
    </x-chart.card>
</div>

{{-- ================== BARIS 5 — jadwal hari ini & validasi --}}
<div class="mt-4 grid gap-4 xl:grid-cols-12">
    @include('admin.partials.jadwal-hari-ini')
    @include('admin.partials.validasi-tiket')
</div>

{{-- ======================== BARIS 6 — booking terbaru --}}
@include('admin.partials.booking-terbaru')

@endsection
