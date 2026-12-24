<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan {{ $gerai->nama }}</title>
    {{-- dompdf tidak memuat font dari internet; DejaVu Sans sudah bawaan
         dan menangani karakter Indonesia dengan benar --}}
    <style>
        @page { margin: 26mm 16mm 20mm; }

        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #2B2722; margin: 0; }

        h1 { font-size: 15pt; margin: 0; letter-spacing: .3px; }
        h2 { font-size: 10.5pt; margin: 18px 0 6px; text-transform: uppercase; letter-spacing: .6px; }

        .kop { border-bottom: 2px solid #A87A14; padding-bottom: 9px; margin-bottom: 14px; }
        .kop .gerai { font-size: 9pt; color: #6B6257; margin: 3px 0 0; }

        .ringkas { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .ringkas td { width: 33.33%; border: 1px solid #E4DCCB; padding: 9px 11px; vertical-align: top; }
        .ringkas .label { font-size: 8pt; color: #6B6257; display: block; margin-bottom: 3px; }
        .ringkas .nilai { font-size: 12.5pt; font-weight: bold; }

        table.rinci { width: 100%; border-collapse: collapse; }
        table.rinci th, table.rinci td { border: 1px solid #E4DCCB; padding: 5px 8px; }
        table.rinci thead th { background: #A87A14; color: #FFF; font-size: 8.5pt;
                               text-align: left; text-transform: uppercase; letter-spacing: .4px; }
        table.rinci tbody tr.belang td { background: #FAF7F1; }
        table.rinci tfoot td { background: #F3EDE1; font-weight: bold; }

        .kanan { text-align: right; }
        .angka { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .masuk { color: #166534; }
        .keluar { color: #9B1C1C; }
        .sepi { color: #6B6257; font-style: italic; padding: 14px 8px; }

        .hasil { border: 2px solid #A87A14; background: #FAF7F1; padding: 11px 13px; margin-top: 14px; }
        .hasil .nilai { font-size: 15pt; font-weight: bold; }

        .kaki { position: fixed; bottom: -12mm; left: 0; right: 0;
                font-size: 7.5pt; color: #8A8075; border-top: 1px solid #E4DCCB; padding-top: 4px; }
        .kaki .kanan { float: right; }
    </style>
</head>
<body>

<div class="kop">
    <h1>Laporan Keuangan</h1>
    <p class="gerai">
        {{ $gerai->nama }} · {{ $gerai->alamat }}<br>
        Periode {{ $rentang['label'] }} · dicetak {{ tanggal_id(now(), 'j F Y, H.i') }} WIB
    </p>
</div>

{{-- ringkasan --}}
<table class="ringkas">
    <tr>
        <td>
            <span class="label">Pendapatan</span>
            <span class="nilai masuk angka">{{ rupiah($labaRugi['totalPendapatan']) }}</span>
        </td>
        <td>
            <span class="label">Beban</span>
            <span class="nilai keluar angka">{{ rupiah($labaRugi['totalBeban']) }}</span>
        </td>
        <td>
            <span class="label">{{ $labaRugi['laba'] >= 0 ? 'Laba bersih' : 'Rugi bersih' }}</span>
            <span class="nilai angka {{ $labaRugi['laba'] >= 0 ? 'masuk' : 'keluar' }}">
                {{ $labaRugi['laba'] >= 0 ? '' : '-' }}{{ rupiah(abs($labaRugi['laba'])) }}
            </span>
        </td>
    </tr>
</table>

{{-- laba rugi per kategori --}}
@foreach ([
    ['judul' => 'Pendapatan', 'data' => $labaRugi['pendapatan'], 'total' => $labaRugi['totalPendapatan']],
    ['judul' => 'Beban',      'data' => $labaRugi['beban'],      'total' => $labaRugi['totalBeban']],
] as $bagian)
    <h2>{{ $bagian['judul'] }}</h2>

    <table class="rinci">
        <thead>
            <tr>
                <th style="width: 48%">Kategori</th>
                <th class="kanan" style="width: 17%">Transaksi</th>
                <th class="kanan" style="width: 23%">Nominal</th>
                <th class="kanan" style="width: 12%">Porsi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bagian['data'] as $d)
                <tr class="{{ $loop->odd ? 'belang' : '' }}">
                    <td>{{ $d->kategori }}</td>
                    <td class="kanan angka">{{ number_format($d->jumlah, 0, ',', '.') }}</td>
                    <td class="kanan angka">{{ rupiah($d->total) }}</td>
                    <td class="kanan angka">{{ number_format($d->persen, 1, ',', '.') }}%</td>
                </tr>
            @empty
                <tr><td colspan="4" class="sepi">Tidak ada {{ strtolower($bagian['judul']) }} pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td>Total {{ strtolower($bagian['judul']) }}</td>
                <td></td>
                <td class="kanan angka">{{ rupiah($bagian['total']) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
@endforeach

<div class="hasil">
    {{ $labaRugi['laba'] >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH' }}
    <span class="nilai angka kanan" style="float: right">
        {{ $labaRugi['laba'] >= 0 ? '' : '-' }}{{ rupiah(abs($labaRugi['laba'])) }}
    </span>
    <div style="clear: both"></div>
    @if ($labaRugi['margin'] !== null)
        <div style="font-size: 8.5pt; color: #6B6257; margin-top: 4px">
            Margin laba {{ number_format($labaRugi['margin'], 1, ',', '.') }}% —
            dari setiap Rp 100 yang masuk, segitu yang tersisa sebagai laba
        </div>
    @endif
</div>

{{-- rincian transaksi --}}
<h2 style="page-break-before: always">Rincian Transaksi</h2>

<table class="rinci">
    <thead>
        <tr>
            <th style="width: 12%">Tanggal</th>
            <th style="width: 47%">Keterangan</th>
            <th style="width: 16%">Kategori</th>
            <th style="width: 10%">Sumber</th>
            <th class="kanan" style="width: 15%">Nominal</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($transaksi as $t)
            @php $masuk = $t->jenis === 'pemasukan'; @endphp
            <tr class="{{ $loop->odd ? 'belang' : '' }}">
                <td class="angka">{{ tanggal_id($t->tanggal, 'j M Y') }}</td>
                <td>{{ $t->deskripsi }}</td>
                <td>{{ $t->kategori }}</td>
                <td>{{ $t->otomatis ? 'Booking' : 'Manual' }}</td>
                <td class="kanan angka {{ $masuk ? 'masuk' : 'keluar' }}">
                    {{ $masuk ? '+' : '-' }}{{ rupiah($t->nominal) }}
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="sepi">Tidak ada transaksi pada periode ini.</td></tr>
        @endforelse
    </tbody>
    @if ($transaksi->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="4">Saldo periode ({{ number_format($transaksi->count(), 0, ',', '.') }} transaksi)</td>
                <td class="kanan angka {{ $labaRugi['laba'] >= 0 ? 'masuk' : 'keluar' }}">
                    {{ $labaRugi['laba'] >= 0 ? '+' : '-' }}{{ rupiah(abs($labaRugi['laba'])) }}
                </td>
            </tr>
        </tfoot>
    @endif
</table>

<div class="kaki">
    {{ $gerai->nama }} — Laporan Keuangan {{ $rentang['label'] }}
    <span class="kanan">Dibuat dengan BarberGo</span>
</div>

</body>
</html>
