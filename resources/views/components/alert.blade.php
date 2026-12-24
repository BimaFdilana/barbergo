@props(['variant' => 'info', 'title' => null])

@php
    $map = [
        'good'     => ['border-[var(--status-good)] bg-[color-mix(in_oklab,var(--status-good)_8%,transparent)]', 'text-[var(--status-good)]', '✓'],
        'warning'  => ['border-[var(--status-warning)] bg-[color-mix(in_oklab,var(--status-warning)_8%,transparent)]', 'text-[var(--status-warning)]', '!'],
        'critical' => ['border-[var(--status-critical)] bg-[color-mix(in_oklab,var(--status-critical)_8%,transparent)]', 'text-[var(--status-critical)]', '✕'],
        'info'     => ['border-[var(--status-info)] bg-[color-mix(in_oklab,var(--status-info)_8%,transparent)]', 'text-[var(--status-info)]', 'ⓘ'],
    ];
    [$box, $ink, $tanda] = $map[$variant] ?? $map['info'];
@endphp

<div role="{{ in_array($variant, ['critical', 'warning']) ? 'alert' : 'status' }}"
     {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-xl border-l-4 px-4 py-3 $box"]) }}>
    <span class="font-bold {{ $ink }}" aria-hidden="true">{{ $tanda }}</span>
    <div class="text-sm text-[var(--text-strong)]">
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div>{{ $slot }}</div>
    </div>
</div>
