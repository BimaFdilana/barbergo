import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

Alpine.plugin(collapse);
window.Alpine = Alpine;

// Tema: ikut pilihan tersimpan, kalau belum ada ikut preferensi sistem.
const stored = localStorage.getItem('theme');
const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
document.documentElement.dataset.theme = stored ?? (prefersDark ? 'dark' : 'light');

Alpine.store('theme', {
    get current() {
        return document.documentElement.dataset.theme;
    },
    toggle() {
        const next = this.current === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        localStorage.setItem('theme', next);
    },
});

/* --------------------------------------------------------------------------
   Wizard booking
   Pilihan tiap langkah dibawa di alamat halaman. Hanya tanggal yang memuat
   ulang langkahnya sendiri, karena slotnya dihitung server.
   -------------------------------------------------------------------------- */
const POSISI_BOOKING = 'booking-posisi';
const kunciCatatan = () => `booking-catatan:${location.pathname}`;

// penyimpanan bisa dimatikan peramban; halamannya tetap harus jalan
const simpanan = {
    baca(kunci) { try { return sessionStorage.getItem(kunci); } catch { return null; } },
    tulis(kunci, isi) { try { sessionStorage.setItem(kunci, isi); } catch { /* lewati */ } },
    hapus(kunci) { try { sessionStorage.removeItem(kunci); } catch { /* lewati */ } },
};

Alpine.data('wizardBooking', () => ({
    dipilih: false,

    init() {
        const samakan = () => {
            // tombol Kembali memulihkan tanggal yang terakhir diklik, padahal
            // slotnya masih milik tanggal lama; tanpa ini tanggal itu tidak
            // bisa diklik lagi
            this.$root.querySelectorAll('input[type="radio"][name="tanggal"]')
                .forEach((r) => { r.checked = r.defaultChecked; });
            this.dipilih = !! this.$root.querySelector('[name="service"]:checked, [name="jam"]:checked');
        };
        samakan();
        window.addEventListener('pageshow', samakan);

        // belum ada tanggal di alamat berarti pesanan baru: catatan lama dibuang
        if (! new URLSearchParams(location.search).has('tanggal')) simpanan.hapus(kunciCatatan());

        const deret = this.$refs.deretTanggal;
        if (! deret) return;

        const radio = deret.querySelector(':checked');
        const kotak = radio?.closest('label');
        if (kotak) deret.scrollLeft = kotak.offsetLeft - (deret.clientWidth - kotak.offsetWidth) / 2;

        // sesudah ganti tanggal, layar dan fokus kembali ke tempat semula
        const atas = simpanan.baca(POSISI_BOOKING);
        simpanan.hapus(POSISI_BOOKING);
        if (atas === null || ! radio) return;
        radio.focus({ preventScroll: true });
        window.scrollBy({ top: deret.getBoundingClientRect().top - Number(atas), behavior: 'instant' });
    },

    ubah(e) {
        if (e.target.name !== 'tanggal') {
            this.dipilih = true;
            return;
        }

        simpanan.tulis(POSISI_BOOKING, this.$refs.deretTanggal.getBoundingClientRect().top);
        this.$root.requestSubmit(this.$refs.segarkan);
    },
}));

/** Catatan disimpan sementara supaya tidak hilang saat kembali mengubah pilihan. */
Alpine.data('konfirmasiBooking', () => ({
    mengirim: false,

    init() {
        this.$refs.catatan.value ||= simpanan.baca(kunciCatatan()) ?? '';
    },

    simpan() {
        simpanan.tulis(kunciCatatan(), this.$refs.catatan.value);
    },
}));

/* Kartu jadwal di beranda: keadaannya berganti sendiri selama halaman terbuka.
   Waktunya dalam detik epoch, jadi zona waktu ponsel tidak berpengaruh. */
Alpine.data('kartuJadwal', (mulai, selesai, pengingat) => ({
    menit: 0,
    detak: null,

    init() {
        this.hitung();
        this.detak = setInterval(() => this.hitung(), 5000);
    },

    destroy() {
        clearInterval(this.detak);
    },

    hitung() {
        const kini = Math.floor(Date.now() / 1000);
        this.menit = Math.max(0, Math.ceil((mulai - kini) / 60));
        this.$root.dataset.keadaan = this.menit > pengingat ? 'nanti'
            : this.menit > 0 ? 'segera'
            : kini < selesai ? 'masuk' : 'lewat';
    },
}));

/* --------------------------------------------------------------------------
   Grafik
   Chart digambar sebagai SVG di server; JavaScript hanya menambah lapisan
   interaksi (crosshair, tooltip). Tanpa JS, grafiknya tetap tampil dan
   tabel padanannya tetap bisa dibuka.
   -------------------------------------------------------------------------- */
Alpine.data('grafikGaris', (titik, lebarViewBox) => ({
    titik,
    aktif: null,

    /** Titik yang sedang disorot, atau null. Dipakai sebagai penjaga di
        semua ekspresi template supaya tidak ada akses ke indeks null. */
    get kini() {
        return this.aktif === null ? null : this.titik[this.aktif];
    },

    /** Cari titik data terdekat dari posisi kursor. */
    lacak(e) {
        const kotak = this.$refs.svg.getBoundingClientRect();
        if (! kotak.width) return;

        // koordinat kursor dikembalikan ke satuan viewBox
        const x = ((e.clientX - kotak.left) / kotak.width) * lebarViewBox;

        let dekat = 0;
        for (let i = 1; i < this.titik.length; i++) {
            if (Math.abs(this.titik[i].x - x) < Math.abs(this.titik[dekat].x - x)) dekat = i;
        }

        this.aktif = dekat;
    },
}));

/* --------------------------------------------------------------------------
   Pemotong foto
   Gambar dipotong persegi di browser sebelum dikirim, supaya semua foto
   layanan dan kapster punya bentuk yang sama tanpa perlu memproses gambar
   di server. Tanpa JavaScript, berkas aslinya tetap terkirim.
   -------------------------------------------------------------------------- */
Alpine.data('pemotongFoto', (awal = null) => ({
    sumber: awal,
    berkasBaru: false,
    skala: 1,
    dx: 0,
    dy: 0,
    alami: { w: 0, h: 0 },
    menggeser: false,
    mulai: { x: 0, y: 0 },
    sudahDipotong: false,

    /** Sisi kotak pratinjau, dan sisi gambar hasil potong. */
    KOTAK: 128,
    KELUARAN: 600,

    init() {
        this.$nextTick(() => {
            const form = this.$el.closest('form');
            if (form) form.addEventListener('submit', (e) => this.sebelumKirim(e, form));
        });

        // membatasi geseran setiap kali perbesaran berubah
        this.$watch('skala', () => this.batasi());
    },

    muat(e) {
        const berkas = e.target.files?.[0];
        if (!berkas) return;

        const gambar = new Image();
        gambar.onload = () => {
            this.alami = { w: gambar.naturalWidth, h: gambar.naturalHeight };
            this.skala = 1;
            this.dx = this.dy = 0;
            this.berkasBaru = true;
            this.sudahDipotong = false;
        };
        gambar.src = this.sumber = URL.createObjectURL(berkas);
    },

    /** Ukuran gambar saat pas menutupi kotak, sebelum diperbesar. */
    get dasar() {
        const { w, h } = this.alami;
        if (!w || !h) return { w: this.KOTAK, h: this.KOTAK };

        return w < h
            ? { w: this.KOTAK, h: (this.KOTAK * h) / w }
            : { w: (this.KOTAK * w) / h, h: this.KOTAK };
    },

    get gaya() {
        if (!this.berkasBaru) {
            return `width:${this.KOTAK}px;height:${this.KOTAK}px;object-fit:cover;`
                 + 'transform:translate(-50%,-50%)';
        }

        const d = this.dasar;

        return `width:${d.w * this.skala}px;height:${d.h * this.skala}px;`
             + `transform:translate(-50%,-50%) translate(${this.dx}px,${this.dy}px)`;
    },

    /** Gambar tidak boleh digeser sampai menyisakan ruang kosong di kotak. */
    batasi() {
        const d = this.dasar;
        const maksX = Math.max(0, (d.w * this.skala - this.KOTAK) / 2);
        const maksY = Math.max(0, (d.h * this.skala - this.KOTAK) / 2);

        this.dx = Math.min(maksX, Math.max(-maksX, this.dx));
        this.dy = Math.min(maksY, Math.max(-maksY, this.dy));
    },

    mulaiGeser(e) {
        if (!this.berkasBaru) return;

        this.menggeser = true;
        this.mulai = { x: e.clientX - this.dx, y: e.clientY - this.dy };
        e.currentTarget.setPointerCapture?.(e.pointerId);
    },

    geser(e) {
        if (!this.menggeser) return;

        this.dx = e.clientX - this.mulai.x;
        this.dy = e.clientY - this.mulai.y;
        this.batasi();
    },

    selesaiGeser(e) {
        this.menggeser = false;
        e.currentTarget.releasePointerCapture?.(e.pointerId);
    },

    /** Ganti isi input berkas dengan hasil potong, lalu kirim ulang formulir. */
    async sebelumKirim(e, form) {
        if (!this.berkasBaru || this.sudahDipotong) return;

        e.preventDefault();

        try {
            const berkas = await this.potong();
            const wadah = new DataTransfer();
            wadah.items.add(berkas);
            this.$refs.berkas.files = wadah.files;
        } catch {
            // gagal memotong bukan alasan menahan formulir: kirim berkas aslinya
        }

        this.sudahDipotong = true;
        form.requestSubmit();
    },

    potong() {
        const d = this.dasar;
        const rasio = this.alami.w / (d.w * this.skala);
        const sisi = this.KOTAK * rasio;

        const sx = this.alami.w / 2 - (this.dx + this.KOTAK / 2) * rasio;
        const sy = this.alami.h / 2 - (this.dy + this.KOTAK / 2) * rasio;

        const sisiKeluaran = Math.max(200, Math.min(this.KELUARAN, Math.round(sisi)));
        const kanvas = Object.assign(document.createElement('canvas'), {
            width: sisiKeluaran, height: sisiKeluaran,
        });

        return new Promise((terima, tolak) => {
            const gambar = new Image();
            gambar.onerror = tolak;
            gambar.onload = () => {
                kanvas.getContext('2d').drawImage(
                    gambar, sx, sy, sisi, sisi, 0, 0, sisiKeluaran, sisiKeluaran,
                );
                kanvas.toBlob(
                    (blob) => blob
                        ? terima(new File([blob], 'potong.jpg', { type: 'image/jpeg' }))
                        : tolak(),
                    'image/jpeg', 0.9,
                );
            };
            gambar.src = this.sumber;
        });
    },
}));

Alpine.start();
