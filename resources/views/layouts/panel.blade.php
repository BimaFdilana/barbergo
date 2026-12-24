<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body x-data="{ sidebar: false }" class="min-h-dvh bg-[var(--cream-100)] text-[var(--text)] antialiased">

{{-- Kerangka panel, dipakai layouts/admin (mitra) dan layouts/super.
     Pemanggilnya menyiapkan: $menu, $beranda, $peran, $identitas. --}}

<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:top-3 focus:left-3
          focus:rounded-lg focus:bg-ink-800 focus:px-4 focus:py-2 focus:text-cream-100">
    Lewati ke konten utama
</a>

{{-- lapisan gelap saat sidebar dibuka di layar kecil --}}
<div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false"
     class="fixed inset-0 z-40 bg-ink-900/50 lg:hidden" aria-hidden="true"></div>

<aside :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-ink-900 text-cream-100
              transition-transform duration-300 lg:z-30"
       aria-label="Navigasi utama">

    <div class="flex h-16 items-center justify-between px-5">
        <a href="{{ route($beranda) }}"><x-logo variant="light" class="h-8" /></a>
        <button type="button" @click="sidebar = false" aria-label="Tutup menu"
                class="lg:hidden inline-flex size-9 items-center justify-center rounded-lg hover:bg-ink-700">
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>

    @if ($identitas)
        <div class="mx-3 mb-4 flex items-center gap-3 rounded-xl bg-ink-800 p-3">
            <img src="{{ asset($identitas['gambar']) }}" alt="" class="size-10 rounded-lg shrink-0">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-cream-100">{{ $identitas['judul'] }}</p>
                <p class="truncate text-xs text-cream-100/50">{{ $identitas['sub'] }}</p>
            </div>
        </div>
    @endif

    <nav class="flex-1 space-y-1 px-3">
        @foreach ($menu as [$rute, $teks, $path, $pola])
            @php $aktif = request()->routeIs($pola); @endphp
            <a href="{{ route($rute) }}"
               @if ($aktif) aria-current="page" @endif
               class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] font-medium
                      transition-colors duration-200
                      {{ $aktif ? 'bg-gold-500 text-ink-900' : 'text-cream-100/70 hover:bg-ink-800 hover:text-cream-100' }}">
                <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/>
                </svg>
                {{ $teks }}
            </a>
        @endforeach
    </nav>

    <div class="border-t border-ink-700 p-3">
        <div class="flex items-center gap-3 px-2 py-2">
            <x-avatar :foto="auth()->user()->avatar" :nama="auth()->user()->name" class="size-9 rounded-lg" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-cream-100">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-cream-100/50">{{ $peran }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('keluar') }}">
            @csrf
            <button type="submit"
                    class="mt-1 flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-[15px]
                           text-cream-100/70 hover:bg-ink-800 hover:text-cream-100 transition-colors duration-200">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17l5-5-5-5M20 12H9M12 20H5V4h7"/>
                </svg>
                Keluar
            </button>
        </form>
    </div>
</aside>

<div class="lg:pl-64">
    <header class="sticky top-0 z-20 border-b border-[var(--border)] bg-[var(--paper)]">
        <div class="flex h-16 items-center gap-4 px-4 sm:px-6 lg:px-8">
            <button type="button" @click="sidebar = true" aria-label="Buka menu navigasi"
                    class="lg:hidden inline-flex size-10 items-center justify-center rounded-xl
                           border border-[var(--border)] text-[var(--text)]">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>

            <div class="min-w-0 flex-1">
                <h1 class="truncate font-display text-lg font-semibold text-[var(--text-strong)]">
                    @yield('judul-halaman', 'Dashboard')
                </h1>
                @hasSection('subjudul')
                    <p class="truncate text-sm text-[var(--text-muted)]">@yield('subjudul')</p>
                @endif
            </div>

            @yield('aksi-topbar')
            <x-theme-toggle />
        </div>
    </header>

    <main id="konten" class="px-4 sm:px-6 lg:px-8 py-6">
        <x-flash />

        {{-- keadaan yang menjelaskan kenapa panel terlihat kosong, misalnya
             gerai yang belum lolos verifikasi --}}
        @isset($pemberitahuan)
            <x-alert :variant="$pemberitahuan['variant']" class="mb-6">
                <strong>{{ $pemberitahuan['judul'] }}</strong>
                {{ $pemberitahuan['pesan'] }}
            </x-alert>
        @endisset
        @yield('konten')
    </main>
</div>
</body>
</html>
