@extends('layouts.app')

@section('judul', 'Beri Ulasan — '.config('app.name'))

@section('konten')
<div class="mx-auto max-w-lg">
    <nav aria-label="Remah roti" class="text-sm text-[var(--text-muted)]">
        <a href="{{ route('booking.index') }}" class="-my-1 inline-block py-1 hover:text-gold-600 hover:underline">Booking saya</a>
        <span aria-hidden="true" class="mx-2">/</span>
        <span class="text-[var(--text-strong)]">Beri ulasan</span>
    </nav>

    <h1 class="mt-5 font-display text-3xl font-bold text-[var(--text-strong)]">
        Bagaimana layanannya?
    </h1>

    <div class="mt-5 flex items-center gap-4 rounded-2xl border border-[var(--border)]
                bg-[var(--paper)] p-5">
        <img src="{{ asset($booking->barbershop->gambar) }}" alt="" class="size-14 shrink-0 rounded-xl object-cover">
        <div class="min-w-0">
            <p class="truncate font-semibold text-[var(--text-strong)]">{{ $booking->barbershop->nama }}</p>
            <p class="truncate text-sm text-[var(--text-muted)]">
                {{ $booking->service->nama }}@if ($booking->barber) · {{ $booking->barber->nama }} @endif
            </p>
            <p class="text-sm text-[var(--text-muted)]">{{ tanggal_id($booking->tanggal, 'j F Y') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('ulasan.store', $booking) }}" class="mt-6 space-y-6"
          x-data="{ rating: {{ old('rating', 0) }}, sorot: 0 }">
        @csrf

        <fieldset>
            <legend class="text-sm font-medium text-[var(--text-strong)]">
                Rating <span class="text-critical" aria-hidden="true">*</span>
            </legend>

            {{-- radio sungguhan di balik bintang: tetap bisa dipakai keyboard
                 dan pembaca layar, serta jalan tanpa JavaScript --}}
            <div class="mt-3 flex items-center gap-1" x-on:mouseleave="sorot = 0">
                @foreach ([1, 2, 3, 4, 5] as $n)
                    <label class="cursor-pointer" x-on:mouseenter="sorot = {{ $n }}">
                        <input type="radio" name="rating" value="{{ $n }}" class="sr-only peer"
                               @checked((int) old('rating') === $n) x-on:change="rating = {{ $n }}">
                        <span class="sr-only">{{ $n }} bintang</span>
                        <svg class="size-10 transition-colors duration-150
                                    peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500 rounded"
                             x-bind:class="(sorot || rating) >= {{ $n }} ? 'text-gold-500' : 'text-[var(--border)]'"
                             viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M10 1.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>
                        </svg>
                    </label>
                @endforeach

                <span class="ml-3 text-sm text-[var(--text-muted)]"
                      x-text="['Pilih bintang','Kurang','Biasa','Cukup baik','Bagus','Sangat bagus'][sorot || rating]"></span>
            </div>

            @error('rating')<p class="mt-2 text-sm text-critical">{{ $message }}</p>@enderror
        </fieldset>

        <div class="space-y-1.5">
            <label for="komentar" class="block text-sm font-medium text-[var(--text-strong)]">
                Ceritakan pengalamanmu <span class="font-normal text-[var(--text-muted)]">(opsional)</span>
            </label>
            <textarea id="komentar" name="komentar" rows="4" maxlength="300"
                      placeholder="Hasil rapi, kapsternya ramah…"
                      class="w-full rounded-xl border bg-[var(--paper)] px-4 py-3 text-[var(--text-strong)]
                             placeholder:text-[var(--text-muted)] transition-colors duration-200
                             {{ $errors->has('komentar') ? 'border-critical' : 'border-[var(--border)] hover:border-gold-400' }}">{{ old('komentar') }}</textarea>
            @error('komentar')<p class="text-sm text-critical">{{ $message }}</p>@enderror
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button type="submit" size="lg">Kirim Ulasan</x-button>
            <x-button href="{{ route('booking.index') }}" variant="ghost" size="lg">Nanti saja</x-button>
        </div>
    </form>
</div>
@endsection
