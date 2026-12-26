#!/usr/bin/env python3
"""Generator diagram UML (use case + activity) untuk laporan skripsi BarberGo.

Jalankan: python3 tools/gen_diagrams.py
Keluaran: docs/diagrams/*.svg

Diagramnya sengaja digambar hitam-putih dengan satu warna aksen. Laporan
skripsi biasanya dicetak hitam-putih, dan diagram yang mengandalkan warna
untuk membedakan sesuatu jadi tidak terbaca setelah difotokopi.
"""
import os

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
OUT = os.path.join(ROOT, "docs", "diagrams")
os.makedirs(OUT, exist_ok=True)

INK   = "#0F1419"   # garis & teks utama
MUTED = "#6B7A8B"   # label panah, keterangan
GOLD  = "#A87A14"   # aksen: jalur utama / simpul penting
WASH  = "#F6F1E8"   # isian lembut
PAPER = "#FFFFFF"

FONT = "Inter, Helvetica, Arial, sans-serif"


def esc(s):
    return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")


def wrap(teks, maks):
    """Pecah teks jadi beberapa baris, maksimal `maks` karakter per baris."""
    baris, kini = [], ""
    for kata in teks.split():
        calon = f"{kini} {kata}".strip()
        if len(calon) > maks and kini:
            baris.append(kini)
            kini = kata
        else:
            kini = calon
    if kini:
        baris.append(kini)
    return baris


def teks(x, y, isi, ukuran=13, anchor="middle", warna=INK, berat=400, miring=False):
    gaya = f' font-style="italic"' if miring else ""
    return (f'<text x="{x}" y="{y}" text-anchor="{anchor}" font-family="{FONT}" '
            f'font-size="{ukuran}" font-weight="{berat}" fill="{warna}"{gaya}>{esc(isi)}</text>')


def teks_blok(x, y, isi, maks=18, ukuran=13, warna=INK, berat=400, tinggi=15):
    """Teks di tengah kotak, otomatis dipecah jadi beberapa baris."""
    baris = wrap(isi, maks)
    mulai = y - (len(baris) - 1) * tinggi / 2 + ukuran * 0.35
    return "".join(teks(x, mulai + i * tinggi, b, ukuran, "middle", warna, berat)
                   for i, b in enumerate(baris))


# ------------------------------------------------------------------ primitif

def kepala_panah():
    return (f'<marker id="panah" viewBox="0 0 10 10" refX="9" refY="5" '
            f'markerWidth="7" markerHeight="7" orient="auto-start-reverse">'
            f'<path d="M 0 0 L 10 5 L 0 10 z" fill="{INK}"/></marker>'
            f'<marker id="panah-emas" viewBox="0 0 10 10" refX="9" refY="5" '
            f'markerWidth="7" markerHeight="7" orient="auto-start-reverse">'
            f'<path d="M 0 0 L 10 5 L 0 10 z" fill="{GOLD}"/></marker>')


def svg(lebar, tinggi, isi, judul):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {lebar} {tinggi}" '
            f'width="{lebar}" height="{tinggi}" role="img" aria-label="{esc(judul)}">'
            f'<title>{esc(judul)}</title>'
            f'<defs>{kepala_panah()}</defs>'
            f'<rect width="{lebar}" height="{tinggi}" fill="{PAPER}"/>'
            f'{isi}</svg>')


def garis(x1, y1, x2, y2, emas=False, putus=False, panah=True):
    warna = GOLD if emas else INK
    mark = f' marker-end="url(#{"panah-emas" if emas else "panah"})"' if panah else ""
    dash = ' stroke-dasharray="5 4"' if putus else ""
    return (f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="{warna}" '
            f'stroke-width="{1.6 if emas else 1.3}"{dash}{mark}/>')


def siku(x1, y1, x2, y2, emas=False, panah=True, dulu="v"):
    """Garis siku-siku: turun dulu lalu mendatar, atau sebaliknya."""
    warna = GOLD if emas else INK
    mark = f' marker-end="url(#{"panah-emas" if emas else "panah"})"' if panah else ""
    d = f"M {x1} {y1} V {y2} H {x2}" if dulu == "v" else f"M {x1} {y1} H {x2} V {y2}"
    return (f'<path d="{d}" fill="none" stroke="{warna}" '
            f'stroke-width="{1.6 if emas else 1.3}"{mark}/>')


def label(x, y, isi, anchor="middle"):
    return teks(x, y, isi, 11, anchor, MUTED, 500)


# =============================================================== use case

def aktor(x, y, nama, peran=""):
    """Gambar orang-orangan lidi + nama di bawahnya."""
    g = (f'<g stroke="{INK}" stroke-width="1.6" fill="none" stroke-linecap="round">'
         f'<circle cx="{x}" cy="{y}" r="9" fill="{PAPER}"/>'
         f'<line x1="{x}" y1="{y + 9}" x2="{x}" y2="{y + 34}"/>'
         f'<line x1="{x - 14}" y1="{y + 19}" x2="{x + 14}" y2="{y + 19}"/>'
         f'<line x1="{x}" y1="{y + 34}" x2="{x - 12}" y2="{y + 54}"/>'
         f'<line x1="{x}" y1="{y + 34}" x2="{x + 12}" y2="{y + 54}"/>'
         f'</g>')
    g += teks(x, y + 72, nama, 13, "middle", INK, 600)
    if peran:
        g += teks(x, y + 88, peran, 11, "middle", MUTED)
    return g


def kasus(x, y, nama, rx=92, ry=25, aksen=False):
    isi = WASH if aksen else PAPER
    tepi = GOLD if aksen else INK
    g = (f'<ellipse cx="{x}" cy="{y}" rx="{rx}" ry="{ry}" fill="{isi}" '
         f'stroke="{tepi}" stroke-width="{1.6 if aksen else 1.3}"/>')
    return g + teks_blok(x, y, nama, maks=22, ukuran=12,
                         warna=INK, berat=600 if aksen else 400, tinggi=14)


def gen_use_case():
    W, H = 1180, 1000
    s = []

    # batas sistem
    s.append(f'<rect x="268" y="56" width="644" height="890" rx="14" fill="none" '
             f'stroke="{INK}" stroke-width="1.5" stroke-dasharray="7 5"/>')
    s.append(teks(590, 84, "Sistem Booking Barbershop Online (BarberGo)", 15, "middle", INK, 700))

    # aktor kiri
    s.append(aktor(120, 190, "Pelanggan", "pengguna umum"))
    s.append(aktor(120, 560, "Calon Mitra", "pemilik barbershop"))
    # aktor kanan
    s.append(aktor(1060, 250, "Mitra", "pemilik terverifikasi"))
    s.append(aktor(1060, 700, "Super Admin", "pengelola platform"))

    kiri_x, kanan_x = 420, 760

    # --- use case pelanggan (kolom kiri)
    uc_p = [
        (130, "Mendaftar akun"),
        (196, "Masuk ke sistem"),
        (268, "Mencari barbershop terdekat", True),
        (340, "Melihat detail gerai & layanan"),
        (412, "Memesan jadwal potong"),
        (484, "Melihat & membatalkan pesanan"),
        (556, "Menunjukkan kode tiket"),
        (628, "Memberi ulasan & rating"),
    ]
    for y, nama, *aksen in uc_p:
        s.append(kasus(kiri_x, y, nama, aksen=bool(aksen)))
        s.append(garis(152, 190 + 19, kiri_x - 92, y, panah=False))

    # calon mitra
    s.append(kasus(kiri_x, 724, "Mendaftarkan barbershop"))
    s.append(garis(152, 560 + 19, kiri_x - 92, 724, panah=False))

    # --- use case mitra (kolom kanan)
    uc_m = [
        (130, "Mengelola layanan"),
        (202, "Mengelola kapster"),
        (274, "Mengatur jam & hari libur"),
        (346, "Melihat dashboard gerai"),
        (418, "Memvalidasi kode tiket", True),
        (490, "Mengelola buku kas"),
        (562, "Mengunduh laporan keuangan"),
    ]
    for y, nama, *aksen in uc_m:
        s.append(kasus(kanan_x, y, nama, aksen=bool(aksen)))
        s.append(garis(1028, 250 + 19, kanan_x + 92, y, panah=False))

    # --- use case super admin
    uc_s = [
        (660, "Memverifikasi pendaftaran mitra", True),
        (732, "Membekukan / mengaktifkan gerai"),
        (804, "Mengelola pengguna"),
        (876, "Melihat statistik platform"),
    ]
    for y, nama, *aksen in uc_s:
        s.append(kasus(kanan_x, y, nama, aksen=bool(aksen)))
        s.append(garis(1028, 700 + 19, kanan_x + 92, y, panah=False))

    # relasi «include»: memesan jadwal mengharuskan login
    s.append(f'<path d="M {kiri_x + 92} 412 C 600 412 600 230 {kiri_x + 92} 200" '
             f'fill="none" stroke="{INK}" stroke-width="1.2" stroke-dasharray="5 4" '
             f'marker-end="url(#panah)"/>')
    s.append(teks(612, 310, "«include»", 11, "middle", MUTED, 500, miring=True))

    # relasi «extend»: ulasan hanya bisa setelah pesanan selesai
    s.append(f'<path d="M {kiri_x + 92} 628 C 600 628 600 520 {kiri_x + 92} 496" '
             f'fill="none" stroke="{INK}" stroke-width="1.2" stroke-dasharray="5 4" '
             f'marker-end="url(#panah)"/>')
    s.append(teks(614, 572, "«extend»", 11, "middle", MUTED, 500, miring=True))

    # keterangan
    s.append(f'<rect x="36" y="884" width="212" height="76" rx="10" fill="{WASH}" '
             f'stroke="{GOLD}" stroke-width="1.2"/>')
    s.append(teks(142, 908, "Keterangan", 12, "middle", INK, 700))
    s.append(f'<ellipse cx="60" cy="930" rx="13" ry="8" fill="{WASH}" stroke="{GOLD}" stroke-width="1.4"/>')
    s.append(teks(80, 934, "proses inti skripsi", 11, "start", MUTED))
    s.append(f'<line x1="48" y1="950" x2="74" y2="950" stroke="{INK}" stroke-width="1.2" stroke-dasharray="5 4"/>')
    s.append(teks(80, 954, "relasi include / extend", 11, "start", MUTED))

    return svg(W, H, "".join(s), "Use case diagram sistem booking barbershop BarberGo")


with open(os.path.join(OUT, "use-case.svg"), "w") as f:
    f.write(gen_use_case())
print("tulis docs/diagrams/use-case.svg")


# ============================================================ activity

def mulai(x, y):
    return f'<circle cx="{x}" cy="{y}" r="11" fill="{INK}"/>'


def selesai(x, y):
    return (f'<circle cx="{x}" cy="{y}" r="13" fill="none" stroke="{INK}" stroke-width="1.6"/>'
            f'<circle cx="{x}" cy="{y}" r="8" fill="{INK}"/>')


def aksi(x, y, isi, w=206, h=52, aksen=False, maks=26):
    """Kotak aktivitas. (x, y) adalah titik TENGAH kotak."""
    return (f'<rect x="{x - w / 2}" y="{y - h / 2}" width="{w}" height="{h}" rx="9" '
            f'fill="{WASH if aksen else PAPER}" stroke="{GOLD if aksen else INK}" '
            f'stroke-width="{1.6 if aksen else 1.3}"/>'
            + teks_blok(x, y, isi, maks=maks, ukuran=12.5,
                        berat=600 if aksen else 400, tinggi=15))


def putusan(x, y, isi, w=150, h=76, maks=18):
    """Belah ketupat keputusan."""
    return (f'<path d="M {x} {y - h / 2} L {x + w / 2} {y} L {x} {y + h / 2} L {x - w / 2} {y} Z" '
            f'fill="{PAPER}" stroke="{INK}" stroke-width="1.3"/>'
            + teks_blok(x, y, isi, maks=maks, ukuran=11.5, tinggi=13))


def palang(x, y, w=240):
    """Batang sinkronisasi (fork / join)."""
    return f'<rect x="{x - w / 2}" y="{y - 4}" width="{w}" height="8" rx="2" fill="{INK}"/>'


def jalur(batas, atas, bawah, judul):
    """Swimlane vertikal: `batas` daftar x pemisah, `judul` nama tiap jalur."""
    s = []
    for i, nama in enumerate(judul):
        x0, x1 = batas[i], batas[i + 1]
        s.append(f'<rect x="{x0}" y="{atas}" width="{x1 - x0}" height="{bawah - atas}" '
                 f'fill="{"none" if i % 2 else WASH}" fill-opacity="0.45" '
                 f'stroke="{INK}" stroke-width="1.2"/>')
        s.append(f'<rect x="{x0}" y="{atas}" width="{x1 - x0}" height="38" '
                 f'fill="{PAPER}" stroke="{INK}" stroke-width="1.2"/>')
        s.append(teks((x0 + x1) / 2, atas + 24, nama, 13, "middle", INK, 700))
    return "".join(s)


def tulis(nama, isi, judul):
    with open(os.path.join(OUT, nama), "w") as f:
        f.write(isi)
    print(f"tulis docs/diagrams/{nama}")


# --------------------------------------------- label cabang

def ya(x, y):
    """Label 'ya' pada garis yang keluar ke bawah dari belah ketupat."""
    return teks(x + 9, y + 56, "ya", 11, "start", MUTED, 500)


def tidak(x, y):
    """Label 'tidak' pada garis yang keluar ke kiri dari belah ketupat."""
    return teks(x - 82, y - 9, "tidak", 11, "end", MUTED, 500)


# --------------------------------------------- 1. pencarian terdekat
def ad_pencarian():
    W, H = 1060, 1120
    L = 230                 # jalur pelanggan
    A, B, M = 560, 830, 695 # tanpa lokasi | dengan lokasi | titik gabung
    s = [jalur([60, 410, 1000], 50, H - 40, ["Pelanggan", "Sistem"])]

    s += [mulai(L, 122),
          garis(L, 133, L, 158),
          aksi(L, 186, "Membuka halaman Cari Barbershop"),
          garis(L, 212, L, 238),
          putusan(L, 284, "Izinkan akses lokasi?"),
          ya(L, 284), tidak(L, 284)]

    # cabang "ya": hitung Haversine
    s += [siku(L, 322, B - 100, 390, emas=True, dulu="v"),
          aksi(B, 390, "Menerima koordinat lat / lng dari peramban", aksen=True, w=200, maks=24),
          garis(B, 416, B, 444, emas=True),
          aksi(B, 476, "Menyaring gerai dengan kotak pembatas (index lat, lng)",
               aksen=True, w=200, h=58, maks=24),
          garis(B, 505, B, 534, emas=True),
          aksi(B, 566, "Menghitung jarak tiap gerai dengan Haversine",
               aksen=True, w=200, h=58, maks=24),
          garis(B, 595, B, 624, emas=True),
          aksi(B, 656, "Membuang gerai di luar radius yang dipilih",
               aksen=True, w=200, h=56, maks=24),
          garis(B, 684, B, 712, emas=True),
          aksi(B, 744, "Mengurutkan dari jarak terkecil", aksen=True, w=200, maks=24)]

    # cabang "tidak": tanpa perhitungan jarak
    s += [f'<path d="M {L - 75} 284 H 118 V 476 H {A - 90}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          aksi(A, 476, "Mengambil seluruh gerai aktif tanpa kolom jarak",
               w=180, h=58, maks=22)]

    # batang gabung (join)
    s += [palang(M, 790, w=330),
          f'<path d="M {A} 505 V 786" fill="none" stroke="{INK}" stroke-width="1.3"/>',
          f'<path d="M {B} 770 V 786" fill="none" stroke="{GOLD}" stroke-width="1.6"/>',
          garis(M, 794, M, 824),
          aksi(M, 856, "Menampilkan daftar hasil + peta", w=220)]

    s += [siku(M - 110, 856, L, 930, dulu="h"),
          aksi(L, 930, "Melihat hasil, mengubah radius / urutan"),
          garis(L, 956, L, 982),
          putusan(L, 1014, "Pilih salah satu gerai?"),
          tidak(L, 1014),
          teks(L + 84, 1008, "ya", 11, "start", MUTED, 500),
          f'<path d="M {L - 75} 1014 H 118 V 930 H {L - 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          selesai(L + 168, 1014),
          f'<path d="M {L + 75} 1014 H {L + 155}" fill="none" stroke="{INK}" '
          f'stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(L + 168, 1052, "detail gerai", 11, "middle", MUTED)]

    return svg(W, H, "".join(s), "Activity diagram pencarian barbershop terdekat")


# --------------------------------------------- 2. registrasi & login
def ad_registrasi():
    W, H = 880, 1010
    L, R = 240, 650
    s = [jalur([60, 440, 820], 50, H - 40, ["Pengguna", "Sistem"])]

    s += [mulai(L, 122), garis(L, 133, L, 158),
          putusan(L, 204, "Sudah punya akun?"),
          teks(L + 9, 260, "belum", 11, "start", MUTED, 500),
          teks(L - 82, 195, "sudah", 11, "end", MUTED, 500)]

    # jalur daftar
    s += [garis(L, 242, L, 278),
          aksi(L, 310, "Mengisi nama, email, kata sandi"),
          siku(L, 336, R - 103, 398, dulu="v"),
          aksi(R, 398, "Memvalidasi format & keunikan email"),
          garis(R, 424, R, 450),
          putusan(R, 494, "Data valid?", w=140),
          ya(R, 494),
          teks(R - 78, 485, "tidak", 11, "end", MUTED, 500),
          f'<path d="M {R - 70} 494 H 470 V 310 H {L + 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(462, 468, "galat ditandai di kolomnya", 10.5, "end", MUTED),
          garis(R, 532, R, 560),
          aksi(R, 592, "Menyimpan akun & membuat sesi", aksen=True)]

    # jalur masuk
    s += [f'<path d="M {L - 75} 204 H 120 V 592 H {L - 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          aksi(L, 592, "Mengisi email & kata sandi"),
          siku(L, 618, R - 103, 690, dulu="v"),
          aksi(R, 690, "Mencocokkan sandi (hash bcrypt)"),
          garis(R, 716, R, 742),
          putusan(R, 786, "Cocok?", w=140),
          ya(R, 786),
          teks(R - 78, 777, "tidak", 11, "end", MUTED, 500),
          f'<path d="M {R - 70} 786 H 470 V 592 H {L + 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(462, 752, "percobaan dibatasi 5x per menit", 10.5, "end", MUTED),
          garis(R, 824, R, 852),
          aksi(R, 886, "Mengarahkan sesuai peran: pelanggan / mitra / super admin",
               aksen=True, h=60, maks=30),
          siku(R - 103, 886, L, 950, dulu="h"),
          selesai(L, 950)]

    return svg(W, H, "".join(s), "Activity diagram registrasi dan login")


# --------------------------------------------- 3. pemesanan
def ad_pemesanan():
    W, H = 900, 1230
    L, R = 240, 660
    s = [jalur([60, 440, 840], 50, H - 40, ["Pelanggan", "Sistem"])]

    s += [mulai(L, 122), garis(L, 133, L, 158),
          aksi(L, 186, "Membuka halaman gerai, menekan Pesan"),
          garis(L, 212, L, 238),
          putusan(L, 284, "Sudah masuk?"),
          tidak(L, 284), ya(L, 284),
          f'<path d="M {L - 75} 284 H 118 V 186 H {L - 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(L - 82, 248, "masuk dulu", 10.5, "end", MUTED),
          garis(L, 322, L, 350),
          aksi(L, 382, "Memilih layanan & kapster"),
          siku(L, 408, R - 103, 470, dulu="v"),
          aksi(R, 470, "Menghitung slot dari jam operasional & durasi layanan", h=58),
          garis(R, 499, R, 528),
          aksi(R, 560, "Menandai slot yang sudah terisi / sudah lewat", h=56),
          siku(R - 103, 560, L, 648, dulu="h"),
          aksi(L, 648, "Memilih tanggal & jam yang tersedia"),
          siku(L, 674, R - 103, 740, dulu="v"),
          aksi(R, 740, "Mengunci slot & memeriksa ulang bentrok", aksen=True, h=56),
          garis(R, 768, R, 796, emas=True),
          putusan(R, 844, "Slot masih kosong?", w=160),
          teks(R - 88, 835, "tidak", 11, "end", MUTED, 500),
          ya(R, 844),
          f'<path d="M {R - 80} 844 H 470 V 648 H {L + 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(R - 92, 832, "slot keburu diambil orang lain", 10.5, "end", MUTED),
          garis(R, 882, R, 910, emas=True),
          aksi(R, 942, "Menyimpan pesanan & menerbitkan kode tiket unik",
               aksen=True, h=58),
          garis(R, 971, R, 1000, emas=True),
          aksi(R, 1032, "Membuat QR code dari kode tiket"),
          siku(R - 103, 1032, L, 1106, dulu="h"),
          aksi(L, 1106, "Menyimpan / memotret tiket"),
          garis(L, 1132, L, 1160),
          selesai(L, 1173)]

    return svg(W, H, "".join(s), "Activity diagram pemesanan jadwal")


# --------------------------------------------- 4. pembatalan
def ad_pembatalan():
    W, H = 900, 900
    L, R = 240, 660
    s = [jalur([60, 440, 840], 50, H - 40, ["Pelanggan", "Sistem"])]

    s += [mulai(L, 122), garis(L, 133, L, 158),
          aksi(L, 186, "Membuka halaman Booking Saya"),
          siku(L, 212, R - 103, 272, dulu="v"),
          aksi(R, 272, "Menampilkan pesanan milik pengguna itu saja", h=56),
          siku(R - 103, 272, L, 356, dulu="h"),
          aksi(L, 356, "Menekan Batalkan pada satu pesanan"),
          siku(L, 382, R - 103, 444, dulu="v"),
          aksi(R, 444, "Memeriksa pemilik pesanan", w=200),
          garis(R, 470, R, 498),
          putusan(R, 546, "Status masih menunggu dan > 1 jam sebelum jadwal?",
                  w=210, h=100, maks=24),
          teks(R - 113, 537, "tidak", 11, "end", MUTED, 500),
          teks(R + 9, 614, "ya", 11, "start", MUTED, 500),
          f'<path d="M {R - 105} 546 H 470 V 356 H {L + 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(R - 117, 522, "sudah lewat batas / status berubah", 10.5, "end", MUTED),
          garis(R, 596, R, 630),
          aksi(R, 662, "Mengubah status jadi batal", aksen=True, w=200),
          garis(R, 688, R, 716, emas=True),
          aksi(R, 748, "Slot kembali terbuka untuk pelanggan lain", aksen=True, h=56),
          siku(R - 103, 748, L, 826, dulu="h"),
          selesai(L, 826)]

    return svg(W, H, "".join(s), "Activity diagram pembatalan pesanan")


tulis("activity-pemesanan.svg", ad_pemesanan(), "pemesanan")
tulis("activity-pembatalan.svg", ad_pembatalan(), "pembatalan")
# --------------------------------------------- 5. validasi tiket
def ad_validasi():
    W, H = 1180, 900
    A, B, C = 220, 600, 980
    s = [jalur([60, 400, 790, 1120], 50, H - 40, ["Pelanggan", "Mitra", "Sistem"])]

    s += [mulai(A, 122), garis(A, 133, A, 158),
          aksi(A, 186, "Datang ke gerai sesuai jadwal", w=190),
          garis(A, 212, A, 240),
          aksi(A, 268, "Menunjukkan kode tiket / QR", w=190),
          siku(A + 95, 268, B, 340, dulu="h"),
          aksi(B, 340, "Membuka Validasi Tiket di panel mitra", w=200),
          garis(B, 366, B, 394),
          aksi(B, 426, "Memasukkan atau memindai kode", w=200),
          siku(B + 100, 426, C, 500, dulu="h"),
          aksi(C, 500, "Mencari tiket milik gerai ini saja", aksen=True, w=190, h=56),
          garis(C, 528, C, 558, emas=True),
          putusan(C, 606, "Kode sah & belum divalidasi?", w=180, h=92, maks=20),
          teks(C - 98, 597, "tidak", 11, "end", MUTED, 500),
          teks(C + 9, 670, "ya", 11, "start", MUTED, 500),
          f'<path d="M {C - 90} 606 H 812 V 426 H {B + 100}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(C - 100, 566, "kode tidak sah", 10.5, "end", MUTED),
          teks(C - 100, 580, "atau sudah dipakai", 10.5, "end", MUTED),
          garis(C, 652, C, 686, emas=True),
          aksi(C, 718, "Menandai selesai & mencatat pemasukan otomatis",
               aksen=True, w=190, h=58, maks=22),
          siku(C - 95, 718, B, 800, dulu="h"),
          aksi(B, 800, "Melayani pelanggan", w=190),
          garis(B, 826, B, 846),
          selesai(B, 859)]

    return svg(W, H, "".join(s), "Activity diagram validasi kode tiket")


# --------------------------------------------- 6. pendaftaran mitra
def ad_mitra():
    W, H = 1180, 1070
    A, B, C = 220, 600, 980
    s = [jalur([60, 400, 790, 1120], 50, H - 40, ["Calon Mitra", "Sistem", "Super Admin"])]

    s += [mulai(A, 122), garis(A, 133, A, 158),
          aksi(A, 186, "Membuka halaman Daftar Jadi Mitra", w=190),
          garis(A, 212, A, 240),
          aksi(A, 272, "Mengisi profil gerai, jam buka, akun pemilik", w=190, h=56),
          garis(A, 300, A, 330),
          aksi(A, 362, "Menandai lokasi di peta atau mengetik koordinat",
               w=190, h=58, maks=22),
          siku(A + 95, 362, B, 440, dulu="h"),
          aksi(B, 440, "Memvalidasi isian & rentang koordinat Indonesia",
               w=200, h=56, maks=24),
          garis(B, 468, B, 496),
          putusan(B, 542, "Isian lengkap?", w=160),
          teks(B - 88, 533, "tidak", 11, "end", MUTED, 500),
          ya(B, 542),
          f'<path d="M {B - 80} 542 H 420 V 362 H {A + 95}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          garis(B, 580, B, 610),
          aksi(B, 642, "Menyimpan gerai berstatus menunggu — belum tayang di pencarian",
               aksen=True, w=200, h=70, maks=24),
          f'<path d="M {B + 100} 642 H 830 V 420 H {C - 95}" fill="none" '
          f'stroke="{GOLD}" stroke-width="1.6" marker-end="url(#panah-emas)"/>',
          aksi(C, 420, "Melihat antrean verifikasi", w=190),
          garis(C, 446, C, 474),
          aksi(C, 506, "Memeriksa profil, titik peta, kelengkapan", w=190, h=56),
          garis(C, 534, C, 562),
          putusan(C, 614, "Layak tayang?", w=170, h=84),
          teks(C - 93, 605, "tidak", 11, "end", MUTED, 500),
          teks(C + 9, 666, "ya", 11, "start", MUTED, 500),
          garis(C, 656, C, 690),
          aksi(C, 722, "Menyetujui — status jadi aktif", aksen=True, w=190),
          f'<path d="M {C - 85} 614 H 812 V 860 H {C - 95}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          aksi(C, 860, "Menolak dengan catatan alasan (wajib diisi)", w=190, h=56, maks=22),
          garis(C, 888, C, 912),
          selesai(C, 925),
          teks(C, 962, "pendaftar bisa memperbaiki", 10.5, "middle", MUTED),
          teks(C, 976, "lalu mendaftar ulang", 10.5, "middle", MUTED),
          siku(C - 95, 722, B, 850, dulu="h"),
          aksi(B, 850, "Gerai tayang & bisa dipesan pelanggan", aksen=True, w=200, h=56),
          siku(B - 100, 850, A, 960, dulu="h"),
          aksi(A, 960, "Menerima pemberitahuan di panel", w=190),
          garis(A, 986, A, 1006),
          selesai(A, 1019)]

    return svg(W, H, "".join(s), "Activity diagram pendaftaran dan verifikasi mitra")


tulis("activity-validasi-tiket.svg", ad_validasi(), "validasi")
tulis("activity-pendaftaran-mitra.svg", ad_mitra(), "mitra")
# --------------------------------------------- 7. kelola layanan & kapster
def ad_layanan():
    W, H = 900, 1020
    L, R = 240, 660
    s = [jalur([60, 440, 840], 50, H - 40, ["Mitra", "Sistem"])]

    s += [mulai(L, 122), garis(L, 133, L, 158),
          aksi(L, 186, "Membuka menu Layanan / Kapster"),
          siku(L, 212, R - 103, 272, dulu="v"),
          aksi(R, 272, "Menampilkan data milik gerai sendiri saja", aksen=True, h=56),
          siku(R - 103, 272, L, 356, dulu="h"),
          putusan(L, 356, "Tambah atau ubah?", w=160, h=72),
          teks(L + 9, 410, "tambah", 11, "start", MUTED, 500),
          teks(L - 88, 347, "ubah", 11, "end", MUTED, 500),
          garis(L, 392, L, 424),
          aksi(L, 456, "Mengisi nama, harga, durasi, foto"),
          f'<path d="M {L - 80} 356 H 118 V 456 H {L - 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(126, 416, "kolom terisi data lama", 10.5, "start", MUTED),
          siku(L, 482, R - 103, 544, dulu="v"),
          aksi(R, 544, "Memvalidasi harga, durasi, ukuran & jenis foto", h=56),
          garis(R, 572, R, 600),
          putusan(R, 646, "Valid?", w=140),
          teks(R - 78, 637, "tidak", 11, "end", MUTED, 500),
          ya(R, 646),
          f'<path d="M {R - 70} 646 H 470 V 456 H {L + 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          garis(R, 684, R, 714),
          aksi(R, 746, "Menyimpan foto ke storage & data ke tabel gerai ini",
               aksen=True, h=58, maks=28),
          garis(R, 775, R, 804, emas=True),
          aksi(R, 836, "Memperbarui daftar & pilihan di form pemesanan", h=56),
          siku(R - 103, 836, L, 920, dulu="h"),
          aksi(L, 920, "Melihat perubahan di daftar"),
          garis(L, 946, L, 966),
          selesai(L, 979)]

    return svg(W, H, "".join(s), "Activity diagram pengelolaan layanan dan kapster")


# --------------------------------------------- 8. keuangan
def ad_keuangan():
    W, H = 920, 1080
    L, R = 240, 670
    s = [jalur([60, 450, 860], 50, H - 40, ["Mitra", "Sistem"])]

    s += [mulai(L, 122), garis(L, 133, L, 158),
          aksi(L, 186, "Membuka menu Keuangan"),
          siku(L, 212, R - 108, 274, dulu="v"),
          aksi(R, 274, "Menggabungkan pemasukan otomatis dari booking selesai",
               aksen=True, w=215, h=58, maks=28),
          garis(R, 303, R, 332, emas=True),
          aksi(R, 364, "Menghitung saldo, arus kas, laba rugi periode",
               aksen=True, w=215, h=58, maks=28),
          siku(R - 108, 364, L, 450, dulu="h"),
          aksi(L, 450, "Melihat ringkasan & grafik"),
          garis(L, 476, L, 504),
          putusan(L, 554, "Mau catat transaksi manual?", w=170, h=86, maks=20),
          teks(L + 9, 616, "ya", 11, "start", MUTED, 500),
          teks(L - 98, 545, "tidak", 11, "end", MUTED, 500),
          garis(L, 597, L, 628),
          aksi(L, 660, "Mengisi jenis, kategori, nominal, tanggal", h=56),
          siku(L, 688, R - 108, 750, dulu="v"),
          aksi(R, 750, "Memvalidasi kategori sesuai jenis transaksi", w=215, h=56, maks=28),
          garis(R, 778, R, 808),
          aksi(R, 840, "Menyimpan & menghitung ulang saldo", w=215),
          f'<path d="M {R - 108} 840 H 470 V 450 H {L + 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          teks(466, 640, "ringkasan ikut berubah", 10.5, "end", MUTED)]

    # cabang tidak -> unduh laporan
    s += [f'<path d="M {L - 85} 554 H 118 V 900 H {L - 103}" fill="none" '
          f'stroke="{INK}" stroke-width="1.3" marker-end="url(#panah)"/>',
          aksi(L, 900, "Memilih periode & menekan Unduh"),
          siku(L, 926, R - 108, 968, dulu="v"),
          aksi(R, 968, "Menyusun berkas PDF atau Excel", w=215),
          siku(R - 108, 968, L, 1022, dulu="h"),
          selesai(L, 1022),
          teks(L + 32, 1027, "berkas terunduh", 11, "start", MUTED)]

    return svg(W, H, "".join(s), "Activity diagram pencatatan dan laporan keuangan")


tulis("activity-layanan-kapster.svg", ad_layanan(), "layanan")
tulis("activity-keuangan.svg", ad_keuangan(), "keuangan")
tulis("activity-pencarian.svg", ad_pencarian(), "pencarian")
tulis("activity-registrasi.svg", ad_registrasi(), "registrasi")
