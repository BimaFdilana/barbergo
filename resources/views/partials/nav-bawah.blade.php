{{-- Navigasi utama pelanggan, seperti aplikasi ponsel: selalu di bawah layar,
     di semua lebar. Tinggi 4rem-nya dipakai layouts/app lewat --nav-bawah. --}}
@php
    $menu = [
        ['beranda',       'Beranda', ['beranda'],
            'M3.5 10.8 12 3.6l8.5 7.2V20a.9.9 0 0 1-.9.9h-4.7v-6H9.1v6H4.4a.9.9 0 0 1-.9-.9z'],
        ['cari',          'Cari',    ['cari', 'gerai.show', 'booking.create'],
            'M10.8 18.1a7.3 7.3 0 1 0 0-14.6 7.3 7.3 0 0 0 0 14.6ZM16.2 16.2l4.6 4.6'],
        ['booking.index', 'Order',   ['booking.index', 'tiket', 'ulasan.*'],
            'M6 3.5h12a1 1 0 0 1 1 1v16l-3-1.8-2 1.8-2-1.8-2 1.8-2-1.8-3 1.8v-16a1 1 0 0 1 1-1ZM8.7 8.5h6.6M8.7 12.5h6.6'],
    ];
@endphp

<nav aria-label="Navigasi utama"
     class="fixed inset-x-0 bottom-0 z-40 border-t border-[var(--border)] bg-[var(--paper)]
            pb-[env(safe-area-inset-bottom)] print:hidden">
    <ul class="mx-auto grid h-16 max-w-md grid-cols-3">
        @foreach ($menu as [$rute, $teks, $pola, $path])
            @php $aktif = request()->routeIs($pola); @endphp
            <li>
                <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                   class="flex h-full flex-col items-center justify-center gap-1 text-xs transition-colors duration-200
                          -outline-offset-4
                          {{ $aktif ? 'font-semibold text-[var(--text-strong)]'
                                    : 'font-medium text-[var(--text-muted)] hover:text-[var(--text-strong)]' }}">
                    <span class="flex h-7 w-14 items-center justify-center rounded-full
                                 {{ $aktif ? 'bg-gold-500 text-ink-900' : '' }}">
                        <svg class="size-5.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/>
                        </svg>
                    </span>
                    {{ $teks }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
