@extends('layouts.auth')

@section('judul', 'Daftarkan Barbershop — '.config('app.name'))
@section('tagline', 'Isi kursi kosong di jam sepi.')
@section('tagline-sub', 'Daftarkan gerai kamu, atur layanan dan tarif sendiri, lalu terima booking online tanpa biaya pendaftaran.')
@section('lebar', 'max-w-2xl')

@push('head')
    @vite('resources/js/map.js')
@endpush

@php
    // Kolom mana milik langkah mana. Dipakai dua kali: menentukan langkah yang
    // dibuka saat validasi server gagal, dan menyebut langkahnya di ringkasan
    // galat. Tanpa ini, pendaftar melihat "ada yang salah" di langkah 3
    // sementara kolom yang ditolak ada di langkah 1 dan tidak terlihat.
    $kolomLangkah = [
        1 => ['nama_gerai', 'alamat', 'telp_gerai', 'buka', 'tutup'],
        2 => ['lat', 'lng'],
        3 => ['name', 'email', 'password', 'password_confirmation'],
    ];

    $judulLangkah = ['Profil gerai', 'Titik lokasi', 'Akun pemilik'];

    $langkahGalat = collect($kolomLangkah)
        ->search(fn ($kolom) => $errors->hasAny($kolom)) ?: 1;
@endphp

@section('konten')
<div>
    <header class="mb-8">
        <h1 class="font-display text-3xl font-bold text-[var(--text-strong)]">Daftarkan barbershop</h1>
        <p class="mt-2 text-[var(--text-muted)]">
            Sudah terdaftar?
            <a href="{{ route('masuk') }}" class="font-semibold text-gold-600 hover:underline">Masuk ke panel mitra</a>
        </p>
    </header>

    @if ($errors->any())
        <x-alert variant="critical" title="Pendaftaran belum bisa diproses" class="mb-6">
            Ada yang perlu diperbaiki di langkah {{ $langkahGalat }} —
            <strong>{{ $judulLangkah[$langkahGalat - 1] }}</strong>. Bagian itu
            sudah dibuka di bawah, dengan kolomnya ditandai merah.
        </x-alert>
    @endif

    {{-- novalidate: tiap langkah sudah diperiksa sendiri sebelum boleh lanjut.
         Tanpa ini, peramban ikut memeriksa kolom di langkah yang sedang
         disembunyikan, lalu menolak mengirim form karena tidak bisa memberi
         fokus ke kolom yang tidak terlihat — dan tidak ada pesan apa pun yang
         sampai ke pendaftar. --}}
    <form method="POST" action="{{ route('mitra.daftar') }}" class="space-y-8" novalidate
          x-data="pendaftaranMitra({
              lat: {{ old('lat', $pusatLat) }},
              lng: {{ old('lng', $pusatLng) }},
              ditandai: {{ old('lat') ? 'true' : 'false' }},
              langkahAwal: {{ $langkahGalat }},
          })">
        @csrf

        <x-langkah :daftar="$judulLangkah" />

        {{-- ---------------------------------------------- profil gerai --}}
        <fieldset class="space-y-5" x-ref="langkah1" x-show="langkah === 1" x-cloak>
            <legend class="font-display text-lg font-semibold text-[var(--text-strong)] mb-1">
                Profil gerai
            </legend>

            <x-input label="Nama barbershop" name="nama_gerai" required autofocus
                     placeholder="Contoh: Razor Barbershop Bengkalis" />

            <div class="space-y-1.5">
                <label for="alamat" class="block text-sm font-medium text-[var(--text-strong)]">
                    Alamat lengkap <span class="text-critical" aria-hidden="true">*</span>
                </label>
                <textarea id="alamat" name="alamat" rows="2" required
                          placeholder="Jl. Hangtuah, Bengkalis Kota, Kec. Bengkalis, Riau 28712"
                          class="w-full rounded-xl border px-4 py-3 bg-[var(--paper)] text-[var(--text-strong)]
                                 placeholder:text-[var(--text-muted)] transition-colors duration-200
                                 {{ $errors->has('alamat') ? 'border-critical' : 'border-[var(--border)] hover:border-gold-400' }}">{{ old('alamat') }}</textarea>
                @error('alamat')<p class="text-sm text-critical">{{ $message }}</p>@enderror
            </div>

            <x-input label="Nomor WhatsApp gerai" name="telp_gerai" type="tel" required
                     placeholder="0812-3456-7890" />

            <div class="grid grid-cols-2 gap-4">
                <x-input label="Jam buka" name="buka" type="time" required :value="old('buka', '09:00')" />
                <x-input label="Jam tutup" name="tutup" type="time" required :value="old('tutup', '21:00')" />
            </div>
        </fieldset>

        {{-- ---------------------------------------------- titik lokasi --}}
        <fieldset class="space-y-4" x-ref="langkah2" x-show="langkah === 2" x-cloak>
            <legend class="font-display text-lg font-semibold text-[var(--text-strong)] mb-1">
                Titik lokasi gerai
            </legend>
            <p class="text-sm text-[var(--text-muted)] -mt-2">
                Geser penanda tepat ke posisi gerai. Titik inilah yang dipakai sistem untuk
                menghitung jarak ke calon pelanggan — makin tepat, makin sering gerai kamu muncul.
            </p>

            <div class="flex flex-wrap gap-2">
                <x-button type="button" variant="secondary" size="sm" x-on:click="pakaiLokasiSaya()"
                          x-bind:disabled="mencari">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="3.2"/><circle cx="12" cy="12" r="8"/>
                        <path stroke-linecap="round" d="M12 1.5V4M12 20v2.5M22.5 12H20M4 12H1.5"/>
                    </svg>
                    <span x-text="mencari ? 'Mencari lokasi…' : 'Gunakan lokasi saya'"></span>
                </x-button>
            </div>

            <template x-if="galatLokasi">
                <x-alert variant="warning">
                    <span x-text="galatLokasi"></span>
                    Kamu tetap bisa menandai lokasi dengan mengklik peta.
                </x-alert>
            </template>

            <div class="overflow-hidden rounded-2xl border border-[var(--border)]">
                <div id="peta" class="h-72 w-full bg-[var(--cream-50)]"
                     role="application" aria-label="Peta untuk menandai lokasi gerai"></div>

                {{-- Koordinat dulunya input tersembunyi yang hanya bisa diisi dengan
                     mengklik peta — artinya pendaftaran mustahil diselesaikan tanpa
                     tetikus. Sekarang dua kolom ini yang dikirim, dan peta hanya
                     mengisinya; mengetik di sini ikut memindahkan penanda. --}}
                <div class="grid gap-4 border-t border-[var(--border)] bg-[var(--paper)] px-4 py-4 sm:grid-cols-2">
                    <div>
                        <label for="lat" class="block text-sm font-medium text-[var(--text-strong)]">
                            Lintang (latitude)
                        </label>
                        <input id="lat" name="lat" type="text" inputmode="decimal" required
                               x-model="latTeks" @change="dariKolom()" placeholder="1.469864"
                               class="mt-1.5 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)]
                                      px-3 py-2 font-mono text-sm text-[var(--text-strong)]
                                      focus:border-gold-500 focus:ring-2 focus:ring-gold-500/30 focus:outline-none">
                    </div>

                    <div>
                        <label for="lng" class="block text-sm font-medium text-[var(--text-strong)]">
                            Bujur (longitude)
                        </label>
                        <input id="lng" name="lng" type="text" inputmode="decimal" required
                               x-model="lngTeks" @change="dariKolom()" placeholder="102.114166"
                               class="mt-1.5 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)]
                                      px-3 py-2 font-mono text-sm text-[var(--text-strong)]
                                      focus:border-gold-500 focus:ring-2 focus:ring-gold-500/30 focus:outline-none">
                    </div>

                    <p class="text-sm sm:col-span-2" aria-live="polite">
                        <span x-show="ditandai" x-cloak class="font-medium text-[var(--status-good)]">
                            &check; Lokasi sudah ditandai
                        </span>
                        <span x-show="! ditandai" class="text-[var(--text-muted)]">
                            Klik peta di atas untuk mengisi otomatis, atau ketik sendiri koordinatnya.
                        </span>
                    </p>
                </div>
            </div>

            @error('lat')<p class="text-sm text-critical">{{ $message }}</p>@enderror
            @error('lng')<p class="text-sm text-critical">{{ $message }}</p>@enderror
        </fieldset>

        {{-- ---------------------------------------------- akun pemilik --}}
        <fieldset class="space-y-5" x-ref="langkah3" x-show="langkah === 3" x-cloak>
            <legend class="font-display text-lg font-semibold text-[var(--text-strong)] mb-1">
                Akun pemilik
            </legend>

            <x-input label="Nama pemilik" name="name" required autocomplete="name" />
            <x-input label="Email" name="email" type="email" required autocomplete="email"
                     placeholder="nama@email.com"
                     hint="Dipakai untuk masuk ke panel mitra." />
            <x-input label="Kata sandi" name="password" type="password" required minlength="8"
                     autocomplete="new-password" hint="Minimal 8 karakter, berisi huruf dan angka." />
            <x-input label="Ulangi kata sandi" name="password_confirmation" type="password" required minlength="8"
                     autocomplete="new-password" />
        </fieldset>

        {{-- Tombol kirim hanya ada di langkah terakhir. Kalau tombol kirim
             tetap terlihat di tiap langkah, menekan Enter di kolom mana pun
             akan mengirim form yang belum lengkap. --}}
        <div class="flex items-center gap-3 border-t border-[var(--border)] pt-6">
            <x-button type="button" variant="secondary" x-show="langkah > 1" x-cloak
                      x-on:click="mundur()">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2"
                     viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                Kembali
            </x-button>

            <x-button type="button" size="lg" class="ml-auto" x-show="langkah < 3"
                      x-on:click="lanjut()">
                Lanjut
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2"
                     viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </x-button>

            <x-button type="submit" size="lg" class="ml-auto" x-show="langkah === 3" x-cloak>
                Daftarkan Gerai
            </x-button>
        </div>

        <p class="text-center text-sm text-[var(--text-muted)]">
            Gratis, tanpa biaya pendaftaran. Layanan dan tarif bisa diatur setelah akun jadi.
        </p>
    </form>
</div>

@push('head')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('pendaftaranMitra', (awal) => ({
            // peta selalu punya titik awal, tapi kolomnya tetap kosong sampai
            // pendaftar benar-benar menandai lokasinya — kalau tidak, pusat peta
            // ikut terkirim sebagai alamat gerai tanpa ia sadari
            lat: awal.lat,
            lng: awal.lng,
            latTeks: awal.ditandai ? String(awal.lat) : '',
            lngTeks: awal.ditandai ? String(awal.lng) : '',
            mencari: false,
            galatLokasi: '',
            peta: null,

            // ------------------------------------------------ langkah
            // `maks` adalah langkah terjauh yang pernah dibuka. Langkah yang
            // sudah dilewati boleh ditekan lagi di penunjuk langkah; yang belum
            // pernah dibuka tidak, supaya urutan pengisiannya tetap terjaga.
            langkah: awal.langkahAwal,
            maks: awal.langkahAwal,
            TOTAL: 3,

            get ditandai() {
                return this.latTeks !== '' && this.lngTeks !== ''
                    && Number.isFinite(parseFloat(this.latTeks))
                    && Number.isFinite(parseFloat(this.lngTeks));
            },

            /** Koordinat diketik tangan: pindahkan penanda supaya keduanya sejalan. */
            dariKolom() {
                // orang Indonesia lazim mengetik koma sebagai pemisah desimal
                this.latTeks = this.latTeks.replace(',', '.').trim();
                this.lngTeks = this.lngTeks.replace(',', '.').trim();

                if (! this.ditandai) return;

                const la = parseFloat(this.latTeks);
                const ln = parseFloat(this.lngTeks);

                if (la < -90 || la > 90 || ln < -180 || ln > 180) return;

                this.lat = la;
                this.lng = ln;
                this.peta?.pindah(la, ln);
            },

            /** Kolom-kolom milik satu langkah, untuk diperiksa sebelum lanjut. */
            kolom(n) {
                return Array.from(
                    this.$refs[`langkah${n}`]?.querySelectorAll('input, textarea, select') ?? []
                );
            },

            /**
             * Periksa satu langkah dengan validasi bawaan peramban.
             *
             * Dipakai `reportValidity()`, bukan `checkValidity()`, supaya
             * pendaftar melihat gelembung pesan di kolom yang bermasalah —
             * pesan yang hanya muncul di konsol tidak menolong siapa pun.
             */
            periksa(n) {
                const salah = this.kolom(n).find((el) => ! el.checkValidity());

                if (! salah) return true;

                salah.reportValidity();
                return false;
            },

            lanjut() {
                if (! this.periksa(this.langkah)) return;

                this.pindah(Math.min(this.langkah + 1, this.TOTAL));
            },

            mundur() {
                // mundur tidak diperiksa: pendaftar berhak kembali melihat
                // isian sebelumnya meski ada yang belum selesai diketik
                this.pindah(Math.max(this.langkah - 1, 1));
            },

            /** Lompat lewat penunjuk langkah. Maju tetap melewati pemeriksaan. */
            keLangkah(n) {
                if (n > this.maks) return;

                for (let i = this.langkah; i < n; i++) {
                    if (! this.periksa(i)) {
                        this.pindah(i);
                        return;
                    }
                }

                this.pindah(n);
            },

            pindah(n) {
                this.langkah = n;
                this.maks = Math.max(this.maks, n);

                this.$nextTick(() => {
                    // Leaflet mengukur petanya saat dipasang. Kalau langkah 2
                    // sedang tersembunyi waktu itu, ukurannya nol dan petaknya
                    // tampil abu-abu kosong sampai jendela diubah ukurannya.
                    if (n === 2) this.peta?.ukurUlang();

                    // Fokus ditunda satu frame. Menyembunyikan langkah lama
                    // membuat peramban memindahkan fokus ke <body>, dan itu
                    // terjadi saat gaya dihitung ulang — sesudah $nextTick.
                    // Tanpa penundaan ini, fokus yang baru saja dipasang
                    // langsung terhapus lagi.
                    requestAnimationFrame(() => this.fokuskan(n));
                });
            },

            /**
             * Pindahkan fokus ke kolom pertama langkah baru.
             *
             * Tanpa ini, fokus tertinggal di tombol Lanjut yang baru saja
             * hilang, dan pengguna papan ketik harus menelusuri dari awal
             * halaman tiap kali berpindah langkah.
             */
            fokuskan(n) {
                const kolom = this.kolom(n).find((el) => el.type !== 'hidden');

                kolom?.focus({ preventScroll: true });

                // tinggi tiap langkah berbeda, jadi posisi gulir dikembalikan
                // ke awal form — tapi hormati pengguna yang mematikan animasi
                const halus = ! window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                this.$root.scrollIntoView({ behavior: halus ? 'smooth' : 'auto', block: 'start' });
            },

            init() {
                const pasang = () => {
                    this.peta = window.mapPicker({
                        el: 'peta',
                        lat: this.lat,
                        lng: this.lng,
                        onChange: (la, ln) => {
                            this.lat = la;
                            this.lng = ln;
                            this.latTeks = la.toFixed(6);
                            this.lngTeks = ln.toFixed(6);
                        },
                    });
                };

                // modul peta bisa selesai dimuat sesudah Alpine jalan
                window.mapPicker
                    ? pasang()
                    : window.addEventListener('peta:siap', pasang, { once: true });
            },

            pakaiLokasiSaya() {
                if (! navigator.geolocation) {
                    this.galatLokasi = 'Peramban kamu tidak mendukung deteksi lokasi.';
                    return;
                }

                this.mencari = true;
                this.galatLokasi = '';

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.mencari = false;
                        this.peta.pindah(pos.coords.latitude, pos.coords.longitude);
                    },
                    (err) => {
                        this.mencari = false;
                        this.galatLokasi = err.code === err.PERMISSION_DENIED
                            ? 'Izin lokasi ditolak.'
                            : 'Lokasi kamu tidak bisa dideteksi sekarang.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 },
                );
            },
        }));
    });
</script>
@endpush
@endsection
