@extends('layouts.auth')

@section('judul', 'Daftar — '.config('app.name'))
@section('tagline', 'Satu akun, semua barbershop.')
@section('tagline-sub', 'Daftar sekali, lalu pesan jadwal di gerai mana pun yang terdaftar di Bengkalis.')

@section('konten')
    <header class="mb-8">
        <h1 class="font-display text-3xl font-bold text-[var(--text-strong)]">Buat akun</h1>
        <p class="mt-2 text-[var(--text-muted)]">
            Sudah punya akun?
            <a href="{{ route('masuk') }}" class="font-semibold text-gold-600 hover:underline">Masuk</a>
        </p>
    </header>

    <form method="POST" action="{{ route('daftar') }}" class="space-y-5">
        @csrf

        <x-input label="Nama lengkap" name="name" required autocomplete="name" autofocus />
        <x-input label="Email" name="email" type="email" required autocomplete="email"
                 placeholder="nama@email.com" />
        <x-input label="Nomor WhatsApp" name="telp" type="tel" autocomplete="tel"
                 placeholder="0812-3456-7890"
                 hint="Opsional — dipakai gerai kalau jadwal kamu perlu diubah." />
        <x-input label="Kata sandi" name="password" type="password" required minlength="8"
                 autocomplete="new-password" hint="Minimal 8 karakter, berisi huruf dan angka." />
        <x-input label="Ulangi kata sandi" name="password_confirmation" type="password" required minlength="8"
                 autocomplete="new-password" />

        <x-button type="submit" size="lg" class="w-full">Daftar Sekarang</x-button>
    </form>

    <p class="mt-6 text-center text-sm text-[var(--text-muted)]">
        Punya barbershop?
        <a href="{{ route('mitra.daftar') }}" class="font-semibold text-gold-600 hover:underline">
            Daftarkan gerai kamu
        </a>
    </p>
@endsection
