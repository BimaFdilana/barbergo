@props([
    'label',          // array tanggal (Y-m-d)
    'seri',           // [['nama'=>..,'data'=>[..],'warna'=>'var(--cat-6)'], ...]
    'tinggi' => 300,
    'satuan' => 'hari',          // dipakai di label aksesibilitas
    'formatSumbu' => 'j M',      // 'M' untuk grafik bulanan
    'formatTooltip' => 'j M Y',  // 'F Y' untuk grafik bulanan
    'labelSetiap' => null,       // jarak antar label sumbu X; null = otomatis
    'formatNilai' => 'rupiah',   // 'angka' untuk data cacah, bukan uang
])

@php
    // sumbu dan tooltip harus memakai satuan datanya sendiri: menuliskan
    // "Rp 2 rb" di grafik jumlah booking jelas salah baca
    $tulis = $formatNilai === 'angka'
        ? fn ($v) => number_format((int) $v, 0, ',', '.')
        : fn ($v) => rupiah((int) $v);

    $tulisSumbu = $formatNilai === 'angka'
        ? fn ($v) => number_format((int) $v, 0, ',', '.')
        : fn ($v) => rupiah_singkat((int) $v);
@endphp

@php
    // ---- kerangka gambar -------------------------------------------------
    $W = 820; $H = $tinggi;
    $kiri = 62; $kanan = 86; $atas = 18; $bawah = 30;   // kanan lebar: label seri di ujung garis
    $plotW = $W - $kiri - $kanan;
    $plotH = $H - $atas - $bawah;

    $n         = max(count($label), 1);
    $puncak    = max(1, collect($seri)->flatMap(fn ($s) => $s['data'])->max());
    $garisGrid = 4;

    // langkah sumbu dipilih dari 1 / 2 / 2,5 / 5 × 10^n supaya labelnya
    // terbaca (Rp 1,5 jt), bukan hasil pembulatan sembarang (Rp 1,1 jt)
    $kasar     = $puncak / $garisGrid;
    $magnitudo = 10 ** floor(log10(max($kasar, 1)));
    $langkah   = $magnitudo * 10;
    foreach ([1, 1.5, 2, 2.5, 5, 10] as $kali) {
        if ($kali * $magnitudo >= $kasar) { $langkah = $kali * $magnitudo; break; }
    }
    $maks = $langkah * $garisGrid;

    $x = fn (int $i) => $kiri + ($n <= 1 ? $plotW / 2 : $i * $plotW / ($n - 1));
    $y = fn ($v) => $atas + $plotH - ($v / $maks) * $plotH;

    $jalur = function (array $data) use ($x, $y) {
        return collect($data)
            ->map(fn ($v, $i) => ($i === 0 ? 'M' : 'L').round($x($i), 1).' '.round($y($v), 1))
            ->join(' ');
    };

    // ---- penanda sumbu ---------------------------------------------------
    $langkahX = $labelSetiap ?? max(1, (int) ceil($n / 7));

    // label di ujung garis bisa saling menimpa kalau kedua seri berakhir di
    // nilai berdekatan; kalau begitu didorong ke atas dan ke bawah
    $ujung = collect($seri)->map(fn ($s) => $y(end($s['data']) ?: 0))->values()->all();
    if (count($ujung) === 2 && abs($ujung[0] - $ujung[1]) < 15) {
        $tengah   = ($ujung[0] + $ujung[1]) / 2;
        $atasDulu = $ujung[0] <= $ujung[1];
        $ujung[0] = $tengah + ($atasDulu ? -8 : 8);
        $ujung[1] = $tengah + ($atasDulu ? 8 : -8);
    }

    // data untuk tooltip, dikirim sekali sebagai JSON
    $titik = collect(range(0, $n - 1))->map(fn ($i) => [
        'x'       => round($x($i), 1),
        'label'   => tanggal_id($label[$i] ?? null, $formatTooltip),
        'nilai'   => collect($seri)->map(fn ($s) => [
            'nama'  => $s['nama'],
            'warna' => $s['warna'],
            'teks'  => $tulis($s['data'][$i] ?? 0),
            'y'     => round($y($s['data'][$i] ?? 0), 1),
        ])->all(),
        // selisih hanya berarti kalau memang ada dua seri sejenis
        'selisih' => count($seri) === 2
            ? $tulis(($seri[0]['data'][$i] ?? 0) - ($seri[1]['data'][$i] ?? 0))
            : null,
    ])->all();
@endphp

<div class="relative" x-data="grafikGaris(@js($titik), {{ $W }})" x-on:mouseleave="aktif = null">
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full" role="img"
         aria-label="Grafik {{ collect($seri)->pluck('nama')->join(' dan ') }} per {{ $satuan }}"
         x-ref="svg" x-on:mousemove="lacak($event)">

        {{-- garis grid & label sumbu Y, sengaja tipis supaya data yang menonjol --}}
        @for ($g = 0; $g <= $garisGrid; $g++)
            @php $nilai = $maks - $langkah * $g; $py = $atas + ($plotH / $garisGrid) * $g; @endphp
            <line x1="{{ $kiri }}" y1="{{ round($py, 1) }}" x2="{{ $kiri + $plotW }}" y2="{{ round($py, 1) }}"
                  stroke="var(--chart-grid)" stroke-width="1"/>
            <text x="{{ $kiri - 10 }}" y="{{ round($py + 4, 1) }}" text-anchor="end"
                  font-size="11" fill="var(--chart-label)">{{ $tulisSumbu($nilai) }}</text>
        @endfor

        {{-- label sumbu X --}}
        @for ($i = 0; $i < $n; $i += $langkahX)
            <text x="{{ round($x($i), 1) }}" y="{{ $H - 10 }}" text-anchor="middle"
                  font-size="11" fill="var(--chart-label)">{{ tanggal_id($label[$i], $formatSumbu) }}</text>
        @endfor

        {{-- crosshair: satu garis tetap, digeser lewat transform --}}
        <line x1="0" x2="0" y1="{{ $atas }}" y2="{{ $atas + $plotH }}"
              x-show="aktif !== null" x-cloak
              x-bind:transform="`translate(${kini ? kini.x : -99},0)`"
              stroke="var(--chart-axis)" stroke-width="1" stroke-dasharray="3 3"/>

        {{-- garis data: 2px, tanpa isian supaya dua seri tetap terbaca --}}
        @foreach ($seri as $s)
            <path d="{{ $jalur($s['data']) }}" fill="none" stroke="{{ $s['warna'] }}"
                  stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
        @endforeach

        {{-- label langsung di ujung garis: dua seri berjauhan, jadi tak perlu legend --}}
        @foreach ($seri as $s)
            @php $akhir = count($s['data']) - 1; @endphp
            <text x="{{ round($x($akhir) + 8, 1) }}" y="{{ round($ujung[$loop->index] + 4, 1) }}"
                  font-size="12" font-weight="600" fill="{{ $s['warna'] }}">{{ $s['nama'] }}</text>
        @endforeach

        {{-- penanda pada titik yang sedang disorot: jumlah seri sudah
             diketahui saat render, jadi lingkarannya dibuat statis --}}
        @foreach ($seri as $i => $s)
            <circle r="5" fill="{{ $s['warna'] }}" stroke="var(--chart-surface)" stroke-width="2"
                    x-show="aktif !== null" x-cloak
                    x-bind:cx="kini ? kini.x : -99"
                    x-bind:cy="kini ? kini.nilai[{{ $i }}].y : -99"/>
        @endforeach
    </svg>

    {{-- tooltip --}}
    <div x-show="aktif !== null" x-cloak
         x-bind:style="`left:${((kini ? kini.x : 0) / {{ $W }}) * 100}%`"
         class="pointer-events-none absolute top-2 z-10 -translate-x-1/2 rounded-xl border
                border-[var(--border)] bg-[var(--paper)] px-3.5 py-2.5 shadow-lg">
        <p class="text-xs font-semibold text-[var(--text-strong)]" x-text="kini?.label"></p>

        @foreach ($seri as $i => $s)
            <p class="mt-1.5 flex items-center gap-2 text-xs whitespace-nowrap">
                <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $s['warna'] }}"></span>
                <span class="text-[var(--text-muted)]">{{ $s['nama'] }}</span>
                <span class="ml-auto font-medium text-[var(--text-strong)]"
                      x-text="kini?.nilai[{{ $i }}].teks"></span>
            </p>
        @endforeach

        @if (count($seri) === 2)
            <p class="mt-1.5 flex items-center gap-2 border-t border-[var(--border)] pt-1.5 text-xs whitespace-nowrap">
                <span class="text-[var(--text-muted)]">Selisih</span>
                <span class="ml-auto font-medium text-[var(--text-strong)]" x-text="kini?.selisih"></span>
            </p>
        @endif
    </div>
</div>
