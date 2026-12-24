@props([
    'variant' => 'primary',
    'size'    => 'md',
    'href'    => null,
    'type'    => 'button',
    'icon'    => false,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold rounded-xl
             transition-[background-color,color,box-shadow,transform] duration-200
             disabled:opacity-50 disabled:pointer-events-none active:scale-[.98] whitespace-nowrap';

    $variants = [
        'primary'   => 'bg-gold-500 text-ink-900 hover:bg-gold-400 shadow-sm',
        'secondary' => 'border border-[var(--border)] text-[var(--text-strong)] bg-[var(--paper)] hover:bg-[var(--cream-50)]',
        'dark'      => 'bg-ink-800 text-cream-100 hover:bg-ink-700',
        'ghost'     => 'text-[var(--text)] hover:bg-[var(--cream-50)]',
        'danger'    => 'bg-critical text-white hover:brightness-110',
    ];

    $sizes = $icon
        ? ['sm' => 'size-8', 'md' => 'size-10', 'lg' => 'size-12']
        : ['sm' => 'h-9 px-3.5 text-sm', 'md' => 'h-11 px-5 text-[15px]', 'lg' => 'h-13 px-7 text-base'];

    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
