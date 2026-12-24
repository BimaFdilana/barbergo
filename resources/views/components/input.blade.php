@props([
    'label',
    'name',
    'type'    => 'text',
    'value'   => null,
    'hint'    => null,
    'icon'    => null,
    'required' => false,
])

@php
    $id    = $attributes->get('id', $name);
    $error = $errors->first($name);
@endphp

<div class="space-y-1.5">
    {{-- label selalu terlihat; placeholder hanya untuk contoh format --}}
    <label for="{{ $id }}" class="block text-sm font-medium text-[var(--text-strong)]">
        {{ $label }}
        @if ($required)
            <span class="text-critical" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>

    <div class="relative">
        @if ($icon)
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[var(--text-muted)] pointer-events-none">
                {!! $icon !!}
            </span>
        @endif

        <input type="{{ $type }}"
               id="{{ $id }}"
               name="{{ $name }}"
               value="{{ old($name, $value) }}"
               @if ($required) required @endif
               @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
               {{ $attributes->merge([
                   'class' => 'w-full h-11 rounded-xl border bg-[var(--paper)] text-[var(--text-strong)]
                               placeholder:text-[var(--text-muted)] transition-colors duration-200
                               '.($icon ? 'pl-11 pr-4' : 'px-4').'
                               '.($error ? 'border-critical' : 'border-[var(--border)] hover:border-gold-400'),
               ]) }}>
    </div>

    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-critical flex items-start gap-1.5">
            <svg class="size-4 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm-.75-11.5a.75.75 0 0 1 1.5 0v4a.75.75 0 0 1-1.5 0v-4ZM10 14a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/>
            </svg>
            {{ $error }}
        </p>
    @elseif ($hint)
        <p class="text-sm text-[var(--text-muted)]">{{ $hint }}</p>
    @endif
</div>
