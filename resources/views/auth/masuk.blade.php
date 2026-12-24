@extends('layouts.auth')

@section('judul', 'Masuk — '.config('app.name'))
@section('tagline', 'Selamat datang kembali.')
@section('tagline-sub', 'Masuk untuk melihat riwayat booking kamu dan memesan jadwal berikutnya.')

@section('konten')
    <header class="mb-8">
        <h1 class="font-display text-3xl font-bold text-[var(--text-strong)]">Masuk</h1>
        <p class="mt-2 text-[var(--text-muted)]">
            Belum punya akun?
            <a href="{{ route('daftar') }}" class="font-semibold text-gold-600 hover:underline">Daftar gratis</a>
        </p>
    </header>

    <form method="POST" action="{{ route('masuk') }}" class="space-y-5">
        @csrf

        <x-input label="Email" name="email" type="email" required
                 autocomplete="email" autofocus placeholder="nama@email.com" />

        <div class="space-y-1.5" x-data="{ lihat: false }">
            <div class="flex items-center justify-between">
                <label for="password" class="block text-sm font-medium text-[var(--text-strong)]">
                    Kata sandi <span class="text-critical" aria-hidden="true">*</span>
                </label>
            </div>
            <div class="relative">
                <input :type="lihat ? 'text' : 'password'" id="password" name="password" required
                       autocomplete="current-password"
                       class="w-full h-11 rounded-xl border bg-[var(--paper)] pl-4 pr-12 text-[var(--text-strong)]
                              transition-colors duration-200
                              {{ $errors->has('password') ? 'border-critical' : 'border-[var(--border)] hover:border-gold-400' }}">
                <button type="button" @click="lihat = !lihat"
                        class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex size-8 items-center
                               justify-center rounded-lg text-[var(--text-muted)] hover:bg-[var(--cream-50)]"
                        :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                        <path x-show="!lihat" stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/>
                        <circle x-show="!lihat" cx="12" cy="12" r="3"/>
                        <path x-show="lihat" x-cloak stroke-linecap="round" d="M3 3l18 18M10.6 10.7a2 2 0 0 0 2.8 2.8M9.4 5.9A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3 3.8M6.2 7.4A16 16 0 0 0 2.5 12S6 18.5 12 18.5c1 0 1.9-.2 2.7-.5"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="text-sm text-critical">{{ $message }}</p>
            @enderror
        </div>

        <label class="-my-1 flex w-fit cursor-pointer items-center gap-2.5 py-1 text-sm text-[var(--text)]">
            <input type="checkbox" name="ingat" value="1"
                   class="size-5 rounded border-[var(--border)] accent-[var(--gold-600)]">
            Ingat saya di perangkat ini
        </label>

        <x-button type="submit" size="lg" class="w-full">Masuk</x-button>
    </form>

    {{-- jangan pernah tampil di server: siapa pun bisa membacanya --}}
    @unless (app()->isProduction())
    <div class="mt-8 rounded-xl border border-[var(--border)] bg-[var(--paper)] p-4">
        <p class="text-sm font-semibold text-[var(--text-strong)]">Akun demo</p>
        <dl class="mt-2 space-y-1 text-sm text-[var(--text-muted)]">
            <div class="flex gap-2">
                <dt class="w-20 shrink-0">Pemilik</dt>
                <dd class="font-mono text-xs">owner.razor@barbergo.test</dd>
            </div>
            <div class="flex gap-2">
                <dt class="w-20 shrink-0">Pelanggan</dt>
                <dd class="font-mono text-xs">ahmad01@mail.test</dd>
            </div>
            <div class="flex gap-2">
                <dt class="w-20 shrink-0">Sandi</dt>
                <dd class="font-mono text-xs">password</dd>
            </div>
        </dl>
    </div>
    @endunless
@endsection
