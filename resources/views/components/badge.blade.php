@props(['variant' => 'neutral'])

@php
    $map = [
        'good'     => 'bg-[color-mix(in_oklab,var(--status-good)_14%,transparent)] text-[var(--status-good)]',
        'warning'  => 'bg-[color-mix(in_oklab,var(--status-warning)_14%,transparent)] text-[var(--status-warning)]',
        'critical' => 'bg-[color-mix(in_oklab,var(--status-critical)_14%,transparent)] text-[var(--status-critical)]',
        'info'     => 'bg-[color-mix(in_oklab,var(--status-info)_14%,transparent)] text-[var(--status-info)]',
        'neutral'  => 'bg-[var(--cream-50)] text-[var(--text-muted)] border border-[var(--border)]',
    ];
@endphp

{{--
    Status tidak pernah disampaikan lewat warna saja — tapi yang menanggung itu
    teksnya ("Menunggu", "Aktif", "Selesai"), bukan lambang di depannya.

    Lencana ini dulu membawa penanda tambahan per varian. Dua di antaranya
    merugikan: `warning` memakai emoji jam pasir, yang dirender dengan font
    emoji sistem sehingga turun dari garis dasar dan tidak ikut warna teksnya —
    di halaman Booking Saya ada delapan sekaligus; dan `neutral` memakai tanda
    pisah yang tidak menandakan apa-apa, cuma terbaca sebagai garis nyasar
    sebelum teks. Tiga tempat pemakaian bahkan sudah mematikannya sendiri.
--}}
<span {{ $attributes->merge([
    'class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold '
               .($map[$variant] ?? $map['neutral']),
]) }}>{{ $slot }}</span>
