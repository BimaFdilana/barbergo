@props([
    'name'    => 'foto',
    'label'   => 'Foto',
    'value'   => null,     // jalur foto yang sedang dipakai
    'hint'    => 'JPG, PNG atau WebP, maksimal 3 MB. Gambar dipotong jadi persegi.',
    'bulat'   => false,    // pratinjau bulat untuk foto orang
])

@php $error = $errors->first($name); @endphp

{{-- Pemotongan dilakukan di browser: gambar digeser dan diperbesar di atas
     kanvas 600×600, lalu hasilnya menggantikan berkas asli sebelum dikirim.
     Tanpa JavaScript, berkas tetap terkirim apa adanya. --}}
<div class="space-y-1.5"
     x-data="pemotongFoto({{ $value ? "'".e(asset($value))."'" : 'null' }})">

    <span class="block text-sm font-medium text-[var(--text-strong)]">{{ $label }}</span>

    <div class="flex items-start gap-4">
        {{-- pratinjau / area potong --}}
        <div class="relative size-32 shrink-0 overflow-hidden border border-[var(--border)]
                    bg-[var(--cream-50)] {{ $bulat ? 'rounded-full' : 'rounded-xl' }}"
             x-bind:class="sumber ? 'cursor-grab' : ''"
             x-on:pointerdown="mulaiGeser($event)"
             x-on:pointermove="geser($event)"
             x-on:pointerup="selesaiGeser($event)"
             x-on:pointercancel="selesaiGeser($event)">

            <template x-if="sumber">
                <img x-bind:src="sumber" alt="Pratinjau foto" draggable="false"
                     class="absolute left-1/2 top-1/2 max-w-none select-none"
                     x-bind:style="gaya"/>
            </template>

            <template x-if="! sumber">
                <span class="absolute inset-0 flex items-center justify-center text-[var(--text-muted)]">
                    <svg class="size-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M3 16.5 8 11l4 4 3-3 5 5M4 4h16v16H4zM9.5 8.5a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z"/>
                    </svg>
                </span>
            </template>
        </div>

        <div class="min-w-0 flex-1 space-y-3">
            <label class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl
                          border border-[var(--border)] bg-[var(--paper)] px-4 text-sm font-semibold
                          text-[var(--text-strong)] transition-colors duration-200
                          hover:bg-[var(--cream-50)] focus-within:ring-2 focus-within:ring-gold-500">
                <span x-text="berkasBaru ? 'Ganti berkas' : 'Pilih foto'">Pilih foto</span>
                <input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp"
                       x-ref="berkas" x-on:change="muat($event)" class="sr-only">
            </label>

            {{-- penggeser perbesaran hanya berguna setelah ada gambar --}}
            <div x-show="berkasBaru" x-cloak class="space-y-1">
                <label for="{{ $name }}-zoom" class="block text-xs font-medium text-[var(--text-muted)]">
                    Perbesar — geser gambar di kotak untuk mengatur posisi
                </label>
                <input id="{{ $name }}-zoom" type="range" min="1" max="3" step="0.01"
                       x-model.number="skala" class="w-full accent-gold-500">
            </div>

            @if ($error)
                <p class="flex items-start gap-1.5 text-sm text-critical">
                    <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm-.75-11.5a.75.75 0 0 1 1.5 0v4a.75.75 0 0 1-1.5 0v-4ZM10 14a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/>
                    </svg>
                    {{ $error }}
                </p>
            @else
                <p class="text-xs text-[var(--text-muted)]">{{ $hint }}</p>
            @endif
        </div>
    </div>
</div>
