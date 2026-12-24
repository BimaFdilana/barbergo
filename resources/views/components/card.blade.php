@props(['title' => null, 'subtitle' => null, 'padding' => 'p-6'])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-[var(--border)] bg-[var(--paper)] shadow-sm']) }}>
    @if ($title || isset($action))
        <header class="flex items-start justify-between gap-4 px-6 pt-5 pb-4 border-b border-[var(--border)]">
            <div>
                @if ($title)
                    <h2 class="text-base font-semibold text-[var(--text-strong)]">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-sm text-[var(--text-muted)] mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($action)
                <div class="shrink-0">{{ $action }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $title ? 'px-6 py-5' : $padding }}">{{ $slot }}</div>
</section>
