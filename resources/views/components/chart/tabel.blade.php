@props(['kepala' => [], 'ringkasan' => null])

@php
    // Tiap kolom ditulis sebagai 'Label' (rata kiri) atau ['Label', 'kanan'].
    // Bentuk daftar, bukan kunci => perataan: kunci berupa angka seperti '10'
    // akan diubah PHP menjadi integer dan hilang saat digabung.
    $kolom = collect($kepala)->map(fn ($k) => is_array($k)
        ? ['label' => $k[0], 'rata' => $k[1] ?? 'kiri']
        : ['label' => $k,    'rata' => 'kiri']);
@endphp

{{-- Tabel padanan chart: angka yang sama, bisa dibaca pembaca layar
     dan disalin ke laporan. --}}
<table class="w-full text-sm">
    @if ($ringkasan)
        <caption class="sr-only">{{ $ringkasan }}</caption>
    @endif
    <thead class="sticky top-0 bg-[var(--cream-50)]">
        <tr>
            @foreach ($kolom as $k)
                <th scope="col"
                    class="whitespace-nowrap px-4 py-2.5 font-semibold text-[var(--text-muted)]
                           {{ $k['rata'] === 'kanan' ? 'text-right' : 'text-left' }}">
                    {{ $k['label'] }}
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody class="divide-y divide-[var(--border)]">
        {{ $slot }}
    </tbody>
</table>
