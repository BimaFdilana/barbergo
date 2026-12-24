<footer class="border-t border-[var(--border)] bg-[var(--paper)]">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-logo class="h-8 dark:hidden" />
                <x-logo variant="light" class="h-8 hidden dark:block" />
                <p class="mt-3 text-sm text-[var(--text-muted)] max-w-sm">
                    Cari barbershop terdekat di Bengkalis, bandingkan tarifnya, lalu booking
                    jadwal tanpa perlu antre di tempat.
                </p>
            </div>

            {{-- `py-1 -my-1` menaikkan tinggi area klik ke 28px (WCAG 2.5.8 minta
                 minimal 24px untuk tautan navigasi) tanpa mengubah jarak visual --}}
            <nav aria-label="Tautan kaki" class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                @foreach ([['cari', 'Cari Barbershop'], ['tentang', 'Tentang'], ['mitra.daftar', 'Daftar Jadi Mitra']] as [$rute, $teks])
                    <a href="{{ route($rute) }}"
                       class="-my-1 inline-block py-1 text-[var(--text)] transition-colors duration-200 hover:text-gold-600">
                        {{ $teks }}
                    </a>
                @endforeach
            </nav>
        </div>

        <p class="mt-8 border-t border-[var(--border)] pt-6 text-sm text-[var(--text-muted)]">
            &copy; {{ date('Y') }} {{ config('app.name') }}. Dibuat untuk pelaku usaha barbershop di Kabupaten Bengkalis.
        </p>
    </div>
</footer>
