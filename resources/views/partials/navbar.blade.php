@php
    // pelanggan berpindah halaman lewat navigasi bawah (partials/nav-bawah),
    // jadi bilah atasnya cukup logo, tema, dan akun
    $tautan = auth()->user()?->isCustomer()
        ? []
        : [['home', 'Beranda'], ['cari', 'Cari Barbershop'], ['tentang', 'Tentang']];
@endphp

<nav x-data="{ buka: false }" class="sticky top-0 z-40 border-b border-[var(--border)] bg-[var(--paper)]">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">

            <a href="{{ route(auth()->check() && auth()->user()->isCustomer() ? 'beranda' : 'home') }}"
               class="shrink-0" aria-label="{{ config('app.name') }} — beranda">
                <x-logo class="h-9 dark:hidden" />
                <x-logo variant="light" class="h-9 hidden dark:block" />
            </a>

            <div class="hidden md:flex items-center gap-1">
                @foreach ($tautan as [$rute, $teks])
                    <a href="{{ route($rute) }}"
                       @if (request()->routeIs($rute)) aria-current="page" @endif
                       class="rounded-lg px-3.5 py-2 text-[15px] font-medium transition-colors duration-200
                              {{ request()->routeIs($rute)
                                 ? 'bg-[var(--cream-50)] text-[var(--text-strong)]'
                                 : 'text-[var(--text)] hover:bg-[var(--cream-50)]' }}">
                        {{ $teks }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <x-theme-toggle />

                @guest
                    {{-- `hidden` dan `inline-flex` sama-sama selektor satu kelas, jadi
                         yang menang ditentukan urutan di CSS, bukan urutan atribut —
                         pembungkus `sm:contents` ini yang benar-benar menyembunyikannya
                         di bawah 640px, dan tanpa itu bilah nav meluber di 375px --}}
                    <span class="hidden sm:contents">
                        <x-button href="{{ route('masuk') }}" variant="ghost" size="sm">Masuk</x-button>
                    </span>
                    {{-- di 375px, "Daftar Gratis" + logo + hamburger melewati tepi layar,
                         jadi kata "Gratis" baru muncul mulai 640px --}}
                    <x-button href="{{ route('daftar') }}" size="sm">
                        {{-- tanpa &nbsp;: tombolnya `inline-flex gap-2`, jadi jaraknya
                             sudah diberi gap, dan nbsp membuatnya dobel --}}
                        Daftar<span class="hidden sm:inline">Gratis</span>
                    </x-button>
                @endguest

                @auth
                    <div x-data="{ menu: false }" class="relative">
                        <button type="button" @click="menu = !menu" :aria-expanded="menu"
                                aria-haspopup="menu"
                                aria-label="Menu akun {{ auth()->user()->name }}"
                                class="flex items-center gap-2 rounded-xl border border-[var(--border)] py-1.5 pl-1.5 pr-3
                                       hover:bg-[var(--cream-50)] transition-colors duration-200">
                            <x-avatar :foto="auth()->user()->avatar" :nama="auth()->user()->name" class="size-8 rounded-lg" />
                            <span class="hidden sm:block text-sm font-medium text-[var(--text-strong)]">
                                {{ Str::before(auth()->user()->name, ' ') }}
                            </span>
                        </button>

                        <div x-show="menu" x-cloak @click.outside="menu = false" @keydown.escape.window="menu = false"
                             x-transition.opacity.duration.150ms role="menu"
                             class="absolute right-0 mt-2 w-56 rounded-xl border border-[var(--border)]
                                    bg-[var(--paper)] p-1.5 shadow-lg">
                            <div class="px-3 py-2 border-b border-[var(--border)] mb-1">
                                <p class="text-sm font-semibold text-[var(--text-strong)]">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-[var(--text-muted)] truncate">{{ auth()->user()->email }}</p>
                            </div>

                            {{-- pelanggan tidak melihat footer, jadi Tentang pindah ke sini --}}
                            @if (auth()->user()->isCustomer())
                                <a href="{{ route('tentang') }}" role="menuitem"
                                   class="block rounded-lg px-3 py-2 text-sm hover:bg-[var(--cream-50)]">
                                    Tentang {{ config('app.name') }}
                                </a>
                            @else
                                <a href="{{ auth()->user()->urlBeranda() }}" role="menuitem"
                                   class="block rounded-lg px-3 py-2 text-sm hover:bg-[var(--cream-50)]">
                                    {{ auth()->user()->isOwner() ? 'Dashboard Mitra' : 'Buka panel' }}
                                </a>
                            @endif

                            <form method="POST" action="{{ route('keluar') }}">
                                @csrf
                                <button type="submit" role="menuitem"
                                        class="w-full rounded-lg px-3 py-2 text-left text-sm text-critical hover:bg-[var(--cream-50)]">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @endauth

                @if ($tautan)
                <button type="button" @click="buka = !buka" :aria-expanded="buka"
                        aria-controls="menu-mobil" aria-label="Buka menu navigasi"
                        class="md:hidden inline-flex size-10 items-center justify-center rounded-xl
                               border border-[var(--border)] text-[var(--text)]">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path x-show="!buka" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                        <path x-show="buka" x-cloak stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
                @endif
            </div>
        </div>

        <div id="menu-mobil" x-show="buka" x-cloak x-collapse class="md:hidden border-t border-[var(--border)] py-3">
            @foreach ($tautan as [$rute, $teks])
                <a href="{{ route($rute) }}"
                   class="block rounded-lg px-3 py-2.5 text-[15px] font-medium
                          {{ request()->routeIs($rute) ? 'bg-[var(--cream-50)] text-[var(--text-strong)]' : 'text-[var(--text)]' }}">
                    {{ $teks }}
                </a>
            @endforeach
            @guest
                <a href="{{ route('masuk') }}" class="block rounded-lg px-3 py-2.5 text-[15px] font-medium text-[var(--text)]">
                    Masuk
                </a>
            @endguest
        </div>
    </div>
</nav>
