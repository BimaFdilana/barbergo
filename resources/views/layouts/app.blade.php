<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
@php $sebagaiAplikasi = auth()->user()?->isCustomer() ?? false; @endphp
{{-- --nav-bawah: tinggi navigasi bawah pelanggan. Bantalan bawah body menjaga isi
     terakhir halaman tidak tertutup olehnya. --}}
<body class="min-h-dvh flex flex-col bg-[var(--cream-100)] text-[var(--text)] antialiased
             {{ $sebagaiAplikasi ? 'pb-[var(--nav-bawah)] print:pb-0' : '' }}"
      @if ($sebagaiAplikasi) style="--nav-bawah: calc(4rem + 1px + env(safe-area-inset-bottom))" @endif>

    <a href="#konten"
       class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:top-3 focus:left-3
              focus:rounded-lg focus:bg-ink-800 focus:px-4 focus:py-2 focus:text-cream-100">
        Lewati ke konten utama
    </a>

    @include('partials.navbar')

    <main id="konten" class="flex-1">
        @hasSection('header')
            <div class="border-b border-[var(--border)] bg-[var(--paper)]">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-6">
                    @yield('header')
                </div>
            </div>
        @endif

        {{-- atributnya harus dikutip: tanpa tanda kutip, peramban membaca
             `class=mx-auto` lalu menganggap sisanya atribut terpisah, sehingga
             seluruh halaman kehilangan lebar maksimum dan jarak tepinya --}}
        <div class="{{ ($tanpaKontainer ?? false) ? '' : 'mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8' }}">
            @if ($tanpaKontainer ?? false)
                {{-- halaman selebar layar tetap memberi jarak tepi pada pesan --}}
                @if (session()->hasAny(['sukses', 'gagal', 'info', 'peringatan']))
                    <div class="px-4 pt-4 sm:px-6 lg:px-8"><x-flash /></div>
                @endif
            @else
                <x-flash />
            @endif
            @yield('konten')
        </div>
    </main>

    @if ($sebagaiAplikasi)
        @include('partials.nav-bawah')
    @elseif (! ($tanpaFooter ?? false))
        @include('partials.footer')
    @endif
</body>
</html>
