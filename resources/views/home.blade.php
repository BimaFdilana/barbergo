@extends('layouts.app', ['tanpaKontainer' => true])

@section('judul', config('app.name').' — Cari Barbershop Terdekat & Booking Online')

@section('konten')
{{-- ============================================================ hero --}}
{{-- Fotonya gelap di kedua tema, jadi warna teks di atasnya tetap (krem dan
     emas), bukan token yang ikut berbalik di mode gelap. --}}
<section class="relative isolate flex overflow-hidden bg-ink-900 lg:min-h-[min(46rem,calc(100dvh-4rem))]">
    <img src="{{ asset('assets/landing/interior-2000.webp') }}"
         srcset="{{ asset('assets/landing/interior-1000.webp') }} 1000w, {{ asset('assets/landing/interior-2000.webp') }} 2000w"
         sizes="100vw" alt="" width="2000" height="1121" fetchpriority="high"
         class="absolute inset-0 -z-20 size-full object-cover object-[78%_50%] lg:object-center">
    {{-- tirai: pekat di belakang teks, terbuka ke arah kursi di kanan --}}
    <div class="absolute inset-0 -z-10 bg-ink-900/70 lg:bg-transparent lg:bg-linear-to-r lg:from-ink-900 lg:from-15%
                lg:via-ink-900/80 lg:via-50% lg:to-ink-900/10" aria-hidden="true"></div>

    <div class="mx-auto flex w-full max-w-7xl flex-col justify-center px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <h1 class="max-w-2xl font-display text-[2.6rem] leading-[1.06] font-bold text-balance text-cream-100 sm:text-6xl lg:text-7xl">
            Potong rambut tanpa
            <span class="text-gold-500">antre panjang.</span>
        </h1>

        <p class="mt-6 max-w-lg text-lg leading-relaxed text-cream-100/85">
            Temukan barbershop terdekat dari posisi kamu, bandingkan tarif dan layanannya,
            lalu pesan kursi untuk jam yang kamu mau, semuanya dari ponsel.
        </p>

        <div class="mt-9 flex flex-wrap gap-3">
            <x-button href="{{ route('cari') }}" size="lg">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="3.2"/><circle cx="12" cy="12" r="8"/>
                    <path stroke-linecap="round" d="M12 1.5V4M12 20v2.5M22.5 12H20M4 12H1.5"/>
                </svg>
                Cari Barbershop Terdekat
            </x-button>
            <a href="#cara-kerja"
               class="inline-flex h-13 items-center justify-center rounded-xl border border-cream-100/50 px-7 font-semibold
                      text-cream-100 transition-colors duration-200 hover:bg-cream-100 hover:text-ink-900">
                Lihat Cara Kerjanya
            </a>
        </div>

        <dl class="mt-12 flex flex-wrap gap-x-7 gap-y-5 sm:gap-x-12">
            @foreach ([
                [$totalGerai, 'Mitra gerai'],
                [$rataRating ? number_format($rataRating, 1, ',', '.').'/5' : '—', 'Rata-rata ulasan'],
                ['Gratis', 'Biaya booking'],
            ] as [$angka, $label])
                <div class="flex flex-col-reverse">
                    <dt class="mt-1 text-sm text-cream-100/80">{{ $label }}</dt>
                    <dd class="font-display text-2xl font-bold text-cream-100">{{ $angka }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>

<div class="mx-auto max-w-7xl px-4 pt-16 pb-16 sm:px-6 sm:pt-20 lg:px-8">
{{-- ====================================================== unggulan --}}
<section aria-labelledby="layanan">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 id="layanan" class="font-display text-3xl font-bold text-[var(--text-strong)]">
                Paling sering dipesan
            </h2>
        </div>
        <a href="{{ route('cari') }}"
           class="-my-1 inline-block py-1 text-sm font-semibold text-gold-600 hover:underline">
            Lihat semua gerai
        </a>
    </div>

    <ul class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($unggulan as $u)
            <li class="flex flex-col rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-6">
                {{-- Kecil, seperti ilustrasi layanan di halaman gerai dan form booking.
                     Dibentang selebar kartu, empat blok gelap berjajar mendominasi
                     halaman krem ini dan aksen ungu/biru/merahnya terbaca di luar palet.

                     Dipotong dari atas, dan kotaknya lebih lebar daripada tinggi:
                     tiap berkas memuat nama layanannya sendiri di sepertiga bawah
                     (alas teks y≈248 dari 320, puncak huruf ≈238). Pada kotak bujur
                     sangkar `object-cover` memotong ke samping dan tingginya utuh,
                     jadi teks itu ikut tampil sebagai bintik yang tidak terbaca.
                     128×56 memotong di y≈210 — cukup jauh di atas puncak huruf. --}}
                <img src="{{ asset('assets/services/'.$u->ikon.'.svg') }}" alt=""
                     class="h-14 w-32 rounded-xl object-cover object-top" width="480" height="320" loading="lazy">

                <h3 class="mt-4 font-display text-lg font-semibold text-[var(--text-strong)]">{{ $u->nama }}</h3>

                <p class="mt-1.5 flex-1 text-sm text-[var(--text-muted)]">
                    ± {{ $u->durasi }} menit · tersedia di {{ $u->gerai }} gerai
                </p>

                <p class="mt-4 font-display font-bold text-[var(--text-strong)] tabular-nums">
                    {{ rupiah($u->termurah) }}
                    @if ($u->termahal > $u->termurah)
                        <span class="font-sans text-sm font-normal text-[var(--text-muted)]">
                            – {{ rupiah($u->termahal) }}
                        </span>
                    @endif
                </p>

                <a href="{{ route('cari') }}"
                   class="-my-1 mt-3 inline-flex items-center gap-1.5 py-1 text-sm font-semibold
                          text-gold-600 hover:underline">
                    Cari gerainya
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                    </svg>
                </a>
            </li>
        @endforeach
    </ul>
</section>

{{-- ==================================================== cara kerja --}}
<section class="mt-24 scroll-mt-24" id="cara-kerja" aria-labelledby="cara-kerja-judul">
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] lg:items-center lg:gap-14">
        <div>
            <h2 id="cara-kerja-judul" class="font-display text-3xl font-bold text-[var(--text-strong)]">
                Tiga langkah, selesai
            </h2>
            <p class="mt-4 leading-relaxed text-[var(--text-muted)]">
                Tidak perlu telepon dulu atau datang untuk menitip nama. Semua dikerjakan
                dari ponsel, dan kursinya sudah tercatat atas nama kamu.
            </p>
            <x-button href="{{ route('cari') }}" class="mt-7">Mulai Sekarang</x-button>
        </div>

        <img src="{{ asset('assets/hero/hero-booking.svg') }}"
             alt="Ilustrasi peta pencarian barbershop terdekat dan kartu pemesanan layanan"
             class="w-full rounded-3xl" width="1200" height="680" loading="lazy">
    </div>

    <ol class="mt-10 grid gap-5 sm:grid-cols-3">
            @foreach ([
                ['Nyalakan lokasi', 'Sistem menghitung jarak ke tiap gerai memakai koordinat GPS kamu.',
                 'M12 2.6a6.4 6.4 0 00-6.4 6.4c0 4.6 6.4 12.4 6.4 12.4s6.4-7.8 6.4-12.4A6.4 6.4 0 0012 2.6zm0 8.8a2.4 2.4 0 110-4.8 2.4 2.4 0 010 4.8z'],
                ['Pilih gerai & layanan', 'Lihat tarif, durasi, dan kapster yang tersedia sebelum memesan.',
                 'M4 5.5h16M4 12h16M4 18.5h10'],
                ['Tunjukkan kode tiket', 'Datang sesuai jam, sebutkan kodenya, langsung dilayani.',
                 'M4 7.5h16v9H4zM8 7.5v9M16 7.5v9'],
            ] as $i => [$judul, $isi, $jalur])
                <li class="relative rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-6">
                    <span class="inline-flex size-11 items-center justify-center rounded-xl
                                 bg-[color-mix(in_oklab,var(--gold-500)_18%,transparent)]" aria-hidden="true">
                        <svg class="size-5 text-gold-600" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $jalur }}"/>
                        </svg>
                    </span>

                    <h3 class="mt-4 font-semibold text-[var(--text-strong)]">
                        {{ $i + 1 }}. {{ $judul }}
                    </h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-[var(--text-muted)]">{{ $isi }}</p>

                    {{-- panah penghubung, hanya saat ketiganya sebaris --}}
                    @if ($i < 2)
                        <svg class="absolute top-1/2 -right-4 hidden size-6 -translate-y-1/2 text-[var(--text-muted)] sm:block"
                             fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                        </svg>
                    @endif
                </li>
            @endforeach
    </ol>
</section>

{{-- ====================================================== penaksir --}}
@if ($tarif->isNotEmpty())
    <section class="mt-24 overflow-hidden rounded-3xl border border-[var(--border)] bg-[var(--cream-50)]"
             aria-labelledby="penaksir"
             x-data="penaksirTarif(@js($tarif))">
        <div class="grid gap-8 p-8 sm:p-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-12">
            <div>
                <h2 id="penaksir" class="font-display text-3xl font-bold text-[var(--text-strong)]">
                    Berapa biayanya?
                </h2>
                <p class="mt-4 leading-relaxed text-[var(--text-muted)]">
                    Tarif tiap gerai berbeda. Pilih layanannya untuk melihat rentang harga
                    yang berlaku di seluruh gerai mitra, beserta perkiraan lamanya.
                </p>

                <div class="mt-6 max-w-sm">
                    <label for="penaksir-layanan" class="block text-sm font-medium text-[var(--text-strong)]">
                        Jenis layanan
                    </label>
                    <select id="penaksir-layanan" x-model="dipilih"
                            class="mt-1.5 h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)]
                                   px-3 text-[15px] text-[var(--text-strong)]">
                        @foreach ($tarif as $t)
                            <option value="{{ $t->nama }}">{{ $t->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-6 sm:p-7">
                <p class="text-sm text-[var(--text-muted)]">Rentang tarif</p>

                <p class="mt-1.5 font-display text-3xl font-bold text-[var(--text-strong)] tabular-nums">
                    <span x-text="rupiah(pilihan.termurah)">{{ rupiah($tarif->first()->termurah) }}</span>
                    <span class="text-[var(--text-muted)]">–</span>
                    <span x-text="rupiah(pilihan.termahal)">{{ rupiah($tarif->first()->termahal) }}</span>
                </p>

                <dl class="mt-6 grid grid-cols-2 gap-5 border-t border-[var(--border)] pt-5 text-sm">
                    <div>
                        <dt class="text-[var(--text-muted)]">Perkiraan waktu</dt>
                        <dd class="mt-1 font-semibold text-[var(--text-strong)] tabular-nums">
                            <span x-text="pilihan.durasi">{{ $tarif->first()->durasi }}</span> menit
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[var(--text-muted)]">Tersedia di</dt>
                        <dd class="mt-1 font-semibold text-[var(--text-strong)] tabular-nums">
                            <span x-text="pilihan.gerai">{{ $tarif->first()->gerai }}</span> gerai
                        </dd>
                    </div>
                </dl>

                <p class="mt-5 text-xs leading-relaxed text-[var(--text-muted)]">
                    Diambil dari tarif yang dipasang gerai mitra saat ini. Harga pasti terlihat
                    di halaman gerai sebelum kamu memesan.
                </p>

                <x-button href="{{ route('cari') }}" variant="secondary" class="mt-5 w-full">
                    Bandingkan Gerai
                </x-button>
            </div>
        </div>
    </section>
@endif

{{-- ======================================================== ulasan --}}
@if ($ulasan->isNotEmpty())
    <section class="mt-24" aria-labelledby="ulasan">
        <h2 id="ulasan" class="font-display text-3xl font-bold text-[var(--text-strong)]">
            Kata mereka yang sudah pakai
        </h2>
        <p class="mt-3 text-[var(--text-muted)]">
            Ditulis pelanggan setelah layanannya selesai.
        </p>

        <ul class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($ulasan as $u)
                <li class="flex flex-col rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-6">
                    <p class="flex items-center gap-0.5" aria-label="{{ $u->rating }} dari 5 bintang">
                        @for ($i = 0; $i < $u->rating; $i++)
                            <svg class="size-4 text-gold-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M10 1.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>
                            </svg>
                        @endfor
                    </p>

                    <blockquote class="mt-4 flex-1 leading-relaxed text-[var(--text)]">
                        {{ $u->komentar }}
                    </blockquote>

                    <div class="mt-5 flex items-center gap-3 border-t border-[var(--border)] pt-5">
                        <x-avatar :foto="$u->user?->avatar" :nama="$u->user?->name" class="size-10 rounded-full" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-[var(--text-strong)]">
                                {{ $u->user?->name ?? 'Pelanggan' }}
                            </p>
                            <p class="truncate text-sm text-[var(--text-muted)]">{{ $u->barbershop?->nama }}</p>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif

{{-- =========================================================== cta --}}
<section class="relative isolate mt-24 overflow-hidden rounded-3xl bg-ink-900 px-6 py-14 sm:px-12 sm:py-20">
    <img src="{{ asset('assets/landing/peralatan-2000.webp') }}"
         srcset="{{ asset('assets/landing/peralatan-1000.webp') }} 1000w, {{ asset('assets/landing/peralatan-2000.webp') }} 2000w"
         sizes="(min-width: 80rem) 76rem, 100vw" alt="" width="2000" height="1121" loading="lazy"
         class="absolute inset-0 -z-20 size-full object-cover object-right">
    <div class="absolute inset-0 -z-10 bg-ink-900/75 sm:bg-transparent sm:bg-linear-to-r sm:from-ink-900/95
                sm:via-ink-900/75 sm:via-55% sm:to-ink-900/5" aria-hidden="true"></div>

    <div class="max-w-xl">
        <h2 class="font-display text-3xl font-bold text-cream-100 sm:text-4xl">Punya barbershop?</h2>
        <p class="mt-4 leading-relaxed text-cream-100/85">
            Terima booking online, kurangi antrean di tempat, dan catat pemasukan serta
            pengeluaran gerai dalam satu panel. Gratis, tanpa biaya pendaftaran.
        </p>
        <x-button href="{{ route('mitra.daftar') }}" size="lg" class="mt-8">
            Daftarkan Gerai Saya
        </x-button>
    </div>
</section>
</div>
@endsection

@push('head')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('penaksirTarif', (daftar) => ({
            daftar,
            dipilih: daftar[0]?.nama ?? '',

            get pilihan() {
                return this.daftar.find((t) => t.nama === this.dipilih) ?? this.daftar[0];
            },

            rupiah(angka) {
                return 'Rp ' + Number(angka).toLocaleString('id-ID');
            },
        }));
    });
</script>
@endpush
