@props([
    'data',                      // [['label'=>..,'nilai'=>..,'pendamping'=>..], ...]
    'warna'  => 'var(--cat-1)',  // satu seri = satu warna, bukan pelangi per batang
    'satuan' => '',
])

@php
    $data = collect($data)->values();
    $maks = max(1, $data->max('nilai'));
@endphp

<ul class="space-y-3.5">
    @foreach ($data as $d)
        @php $lebar = round($d['nilai'] / $maks * 100, 1); @endphp
        <li class="group" x-data="{ sorot: false }"
            x-on:mouseenter="sorot = true" x-on:mouseleave="sorot = false">
            {{-- nama dan angka utama satu baris; keterangan tambahan turun ke
                 bawah batang supaya nama layanan tidak terpotong di kartu sempit --}}
            <div class="flex items-baseline justify-between gap-3">
                <span class="min-w-0 truncate text-sm font-medium text-[var(--text-strong)]">
                    {{ $d['label'] }}
                </span>
                <span class="shrink-0 text-sm font-semibold tabular-nums text-[var(--text-strong)]">
                    {{ number_format($d['nilai'], 0, ',', '.') }}{{ $satuan ? ' '.$satuan : '' }}
                </span>
            </div>

            {{-- batang menempel baseline kiri, ujung kanan membulat 4px --}}
            <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-[var(--chart-grid)]">
                {{-- gaya disorot ditulis sebagai objek: bentuk string akan
                     menimpa atribut style dan menghapus lebar batangnya --}}
                <div class="h-full rounded-full"
                     style="width: {{ $lebar }}%; background: {{ $warna }};
                            transition: opacity var(--dur) var(--ease)"
                     x-bind:style="{ opacity: sorot ? .8 : 1 }"></div>
            </div>

            @if (! empty($d['pendamping']))
                <p class="mt-1 text-xs text-[var(--text-muted)]">{{ $d['pendamping'] }}</p>
            @endif
        </li>
    @endforeach
</ul>
