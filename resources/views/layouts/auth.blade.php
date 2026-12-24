<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="min-h-dvh bg-[var(--cream-100)] text-[var(--text)] antialiased">

{{-- sama seperti layout lain: pengguna keyboard bisa lompat melewati
     panel brand langsung ke formulirnya --}}
<a href="#konten"
   class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:top-3 focus:left-3
          focus:rounded-lg focus:bg-ink-800 focus:px-4 focus:py-2 focus:text-cream-100">
    Lewati ke formulir
</a>

<div class="grid min-h-dvh lg:grid-cols-[1fr_1.1fr]">

    {{-- panel brand: disembunyikan di layar kecil agar form tidak terdorong ke bawah --}}
    <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-ink-900 p-12 text-cream-100">
        <div class="absolute inset-0 opacity-[.07]"
             style="background-image:url('{{ asset('assets/brand/pattern-barber-pole.svg') }}')"></div>

        <a href="{{ route('home') }}" class="relative z-10 w-fit">
            <x-logo variant="light" class="h-10" />
        </a>

        <div class="relative z-10 max-w-md">
            {{-- tagline panel kiri sengaja bukan <h1>: judul halaman yang sebenarnya
                 ada di formulir sebelah kanan, dan dua h1 membuat pembaca layar
                 kehilangan patokan halaman ini tentang apa --}}
            <p class="font-display text-4xl font-bold leading-tight text-cream-100">
                @yield('tagline', 'Potong rambut tanpa antre panjang.')
            </p>
            <p class="mt-4 text-cream-100/70 leading-relaxed">
                @yield('tagline-sub', 'Temukan barbershop terdekat dari lokasi kamu, lihat tarif dan jadwalnya, lalu pesan kursi dari rumah.')
            </p>

            <dl class="mt-10 grid grid-cols-3 gap-6">
                @foreach ([['5', 'Mitra barbershop'], ['32', 'Pilihan layanan'], ['< 5 km', 'Rata-rata jarak']] as [$angka, $label])
                    <div>
                        <dt class="font-display text-2xl font-bold text-gold-400">{{ $angka }}</dt>
                        <dd class="mt-1 text-sm text-cream-100/60">{{ $label }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <p class="relative z-10 text-sm text-cream-100/50">
            Kabupaten Bengkalis, Riau
        </p>
    </aside>

    <main id="konten" class="flex items-center justify-center p-6 sm:p-10">
        <div class="w-full @yield('lebar', 'max-w-md')">
            <a href="{{ route('home') }}" class="lg:hidden mb-8 block w-fit">
                <x-logo class="h-9 dark:hidden" />
                <x-logo variant="light" class="h-9 hidden dark:block" />
            </a>

            <x-flash />
            @yield('konten')
        </div>
    </main>
</div>
</body>
</html>
