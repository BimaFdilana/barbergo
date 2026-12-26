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
   Pilihan booking
   Tiap perubahan layanan, kapster, atau tanggal memuat ulang halaman supaya
   slotnya dihitung server. Posisi layar, fokus, jam, dan catatan dibawa ke
   halaman berikutnya.
   -------------------------------------------------------------------------- */
const SIMPANAN_BOOKING = 'booking-pilihan';

Alpine.data('pilihanBooking', () => ({
    init() {
        // tombol Kembali memulihkan radio yang terakhir diklik, padahal isi
        // halamannya masih pilihan lama; tanpa ini radio itu tidak bisa diklik lagi
        window.addEventListener('pageshow', () => this.$root.reset());

        const deret = this.$refs.deretTanggal;
        const kotak = deret.querySelector(':checked')?.closest('label');
        if (kotak) deret.scrollLeft = kotak.offsetLeft - (deret.clientWidth - kotak.offsetWidth) / 2;

        let simpanan = null;
        try {
            simpanan = JSON.parse(sessionStorage.getItem(SIMPANAN_BOOKING));
            sessionStorage.removeItem(SIMPANAN_BOOKING);
        } catch { /* penyimpanan dimatikan: halaman tetap jalan */ }
        if (simpanan?.halaman !== location.pathname) return;

        const catatan = document.getElementById('catatan');
        if (catatan && ! catatan.value) catatan.value = simpanan.catatan;

        const radio = this.$root.querySelector(`input[name="${simpanan.nama}"]:checked`);
        if (! radio) return;
        radio.focus({ preventScroll: true });
        window.scrollBy({
            top: radio.closest('section').getBoundingClientRect().top - simpanan.atas,
            behavior: 'instant',
        });
    },

    kirim(e) {
        const jam = document.querySelector('input[type="radio"][name="jam"]:checked');
        this.$root.querySelector('input[name="jam"]').value = jam?.value ?? '';

        try {
            sessionStorage.setItem(SIMPANAN_BOOKING, JSON.stringify({
                halaman: location.pathname,
                nama: e.target.name,
                atas: e.target.closest('section').getBoundingClientRect().top,
                catatan: document.getElementById('catatan')?.value ?? '',
            }));
        } catch { /* idem */ }

        // $root, bukan $el: $el menunjuk elemen yang memicu kejadian
        this.$root.requestSubmit();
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
