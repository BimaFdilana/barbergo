@props(['variant' => 'full', 'class' => 'h-9'])

@php
    $file = match ($variant) {
        'mark'  => 'logo-mark.svg',
        'light' => 'logo-barbergo-light.svg',
        default => 'logo-barbergo.svg',
    };
@endphp

<img src="{{ asset('assets/logo/'.$file) }}"
     alt="{{ config('app.name') }}"
     {{ $attributes->merge(['class' => $class]) }}>
