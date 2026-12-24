{{--
    Tampilan bersama untuk galat yang masih bisa dirender lewat layout normal
    (404, 403, 419, 429). Galat 500/503 sengaja tidak memakai ini: lihat
    errors/500.blade.php.

    $kode, $judul, $pesan, $aksi (list [teks, url, variant])
--}}
@extends('layouts.app')

@section('judul', $judul.' — '.config('app.name'))

@section('konten')

<div class="mx-auto flex max-w-xl flex-col items-center py-16 text-center sm:py-24">
    <p class="font-display text-6xl font-bold tracking-tight text-[var(--gold-600)] sm:text-7xl">
        {{ $kode }}
    </p>

    <h1 class="mt-4 font-display text-2xl font-semibold text-balance text-[var(--text-strong)] sm:text-3xl">
        {{ $judul }}
    </h1>

    <p class="mt-3 text-pretty text-[var(--text-muted)]">{{ $pesan }}</p>

    <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
        @foreach ($aksi as [$teks, $url, $variant])
            <x-button href="{{ $url }}" :variant="$variant">{{ $teks }}</x-button>
        @endforeach
    </div>
</div>

@endsection
