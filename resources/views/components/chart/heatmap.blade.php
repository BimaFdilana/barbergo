@props([
    'matriks',   // ['Senin' => [9 => 4, 10 => 7, ...], ...]
    'jam',       // daftar jam yang ditampilkan
])

@php
    $nilai = collect($matriks)->flatMap(fn ($baris) => array_values($baris));
    $maks  = max(1, $nilai->max());

    // ramp satu hue terang -> gelap (bukan pelangi): data berjenjang,
    // jadi pembaca harus bisa membaca "lebih gelap = lebih ramai"
    $ramp = ['var(--seq-1)','var(--seq-2)','var(--seq-3)','var(--seq-4)','var(--seq-5)','var(--seq-6)'];

    $langkah = function (int $v) use ($maks, $ramp) {
        if ($v === 0) {
            return null;                       // sel kosong dibedakan dari sel bernilai kecil
        }
        $i = (int) ceil($v / $maks * count($ramp)) - 1;

        return $ramp[max(0, min(count($ramp) - 1, $i))];
    };
@endphp

<div x-data="{ sorot: null }" class="relative">
    <div class="overflow-x-auto">
        {{-- table-fixed: 12 kolom jam harus berbagi lebar kartu, bukan
             melebar sendiri lalu memaksa kartunya bisa digeser --}}
        <table class="w-full min-w-[19rem] table-fixed border-separate border-spacing-0.5 text-xs">
            <caption class="sr-only">Jumlah booking per hari dan jam</caption>
            <thead>
                <tr>
                    <th scope="col" class="sr-only">Hari</th>
                    @foreach ($jam as $j)
                        <th scope="col" class="pb-1 font-normal text-[var(--chart-label)]">
                            {{ $j % 3 === 0 ? sprintf('%02d', $j) : '' }}
                            <span class="sr-only">Pukul {{ sprintf('%02d.00', $j) }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($matriks as $hari => $baris)
                    <tr>
                        <th scope="row" class="w-9 pr-2 text-right font-normal whitespace-nowrap text-[var(--chart-label)]">
                            {{ Str::substr($hari, 0, 3) }}
                        </th>
                        @foreach ($jam as $j)
                            @php $v = $baris[$j] ?? 0; $bg = $langkah($v); @endphp
                            <td class="p-0">
                                <div tabindex="0" role="img"
                                     aria-label="{{ $hari }} {{ sprintf('%02d.00', $j) }} — {{ $v }} booking"
                                     x-on:mouseenter="sorot = @js("$hari ".sprintf('%02d.00', $j)." — $v booking")"
                                     x-on:focus="sorot = @js("$hari ".sprintf('%02d.00', $j)." — $v booking")"
                                     x-on:mouseleave="sorot = null" x-on:blur="sorot = null"
                                     class="h-7 w-full rounded-[3px] outline-offset-2
                                            focus-visible:ring-2 focus-visible:ring-gold-500"
                                     style="background: {{ $bg ?? 'var(--chart-grid)' }}"></div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- keterangan ramp: tanpa ini warnanya tidak berarti apa-apa --}}
    <div class="mt-4 flex items-center justify-between gap-4">
        <p class="min-h-5 text-xs font-medium text-[var(--text-strong)]"
           x-text="sorot ?? ''"><span class="text-[var(--text-muted)]">Arahkan kursor ke sel</span></p>

        <div class="flex shrink-0 items-center gap-1.5 text-xs text-[var(--text-muted)]">
            <span>Sepi</span>
            @foreach ($ramp as $r)
                <span class="size-3.5 rounded-[3px]" style="background: {{ $r }}"></span>
            @endforeach
            <span>Ramai</span>
        </div>
    </div>
</div>
