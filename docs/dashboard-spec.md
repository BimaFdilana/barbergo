# Spesifikasi Dashboard Admin Mitra

Target: terasa seperti produk SaaS komersial, **bukan** dua kartu angka seperti di mockup proposal.
Semua widget di bawah sudah ada datanya di `data/dummy.json`.

Aturan chart mengikuti `resources/css/tokens.css` — palet kategorikal sudah lolos
validasi aksesibilitas (lightness band, chroma, CVD, kontras) untuk light **dan** dark.
Urutan warna `--cat-1 … --cat-6` **tetap**, tidak pernah diputar ulang.

---

## Kerangka Halaman

```
┌─────────────────────────────────────────────────────────────┐
│ Topbar: nama gerai · pemilih periode · notifikasi · profil   │
├────────┬────────────────────────────────────────────────────┤
│        │ BARIS 1 — 6 KPI Card                               │
│ Side   ├────────────────────────────────────────────────────┤
│ bar    │ BARIS 2 — Arus kas (8 kol) │ Komposisi (4 kol)     │
│        ├────────────────────────────────────────────────────┤
│ Dash   │ BARIS 3 — Heatmap jam (6) │ Kapster (6)            │
│ Book   ├────────────────────────────────────────────────────┤
│ Layan  │ BARIS 4 — Layanan terlaris (5) │ Funnel (3) │ Rating (4) │
│ Kapst  ├────────────────────────────────────────────────────┤
│ Keu    │ BARIS 5 — Jadwal hari ini (7) │ Validasi tiket (5) │
│        ├────────────────────────────────────────────────────┤
│        │ BARIS 6 — Tabel booking terbaru                    │
└────────┴────────────────────────────────────────────────────┘
```

Pemilih periode global: **7 hari · 30 hari · 90 hari · Custom**. Satu baris filter di
atas seluruh chart, bukan filter per widget.

---

## BARIS 1 — KPI Card (6 kartu)

Tiap kartu: label · angka besar · delta vs periode sebelumnya (panah + %) · sparkline 14 hari.
Delta pakai warna status (`--status-good` / `--status-critical`) **plus ikon panah** —
tidak pernah warna saja.

| # | Kartu | Angka | Delta | Sumber |
|---|---|---|---|---|
| 1 | Pendapatan hari ini | Rp 612.000 | vs kemarin | `transactions` jenis=pemasukan |
| 2 | Booking hari ini | 9 | + jumlah `menunggu` | `bookings` tanggal=hari ini |
| 3 | Pelanggan unik | 40 | + baru bulan ini | `bookings.user_id` distinct |
| 4 | Rata-rata transaksi | Rp 68.000 | vs bulan lalu | pemasukan ÷ booking selesai |
| 5 | Tingkat kehadiran | 86% | vs bulan lalu | selesai ÷ (selesai+hangus+batal) |
| 6 | Saldo kas | Rp 57.366.000 | arah bulan ini | pemasukan − pengeluaran |

**Hero number**: kartu Pendapatan dibuat lebih besar (span 2 kolom) sebagai angka utama halaman.

---

## BARIS 2 — Arus Kas & Komposisi

### 2a. Pemasukan vs Pengeluaran (span 8)
- **Bentuk**: dua garis (line chart), bukan dual-axis — keduanya rupiah, satu sumbu Y
- Garis 2px · penanda ≥8px · grid & sumbu recessive
- **Crosshair + tooltip** menampilkan tanggal, pemasukan, pengeluaran, selisih
- Dua seri diberi **label langsung di ujung garis** (tanpa legend, karena ujungnya berjauhan)
- Warna: pemasukan `--cat-6` (hijau), pengeluaran `--cat-3` (merah)
- Toggle "Tampilkan sebagai tabel" di pojok — wajib untuk aksesibilitas

### 2b. Komposisi Pendapatan per Layanan (span 4)
- **Bentuk**: donut, maksimal 5 irisan + "Lainnya"
- Celah 2px antar irisan (warna surface)
- Angka total di tengah donut
- Legend + persentase; irisan >8% diberi label langsung

---

## BARIS 3 — Analitik Operasional

### 3a. Heatmap Jam Ramai (span 6)
- Matriks **7 hari × 12 jam** (09.00–20.00)
- Ramp sequential satu hue (`--seq-1 … --seq-6`), terang → gelap. **Bukan** pelangi
- Tooltip per sel: "Sabtu 18.00 — 34 booking"
- Gunanya nyata: pemilik tahu kapan harus menambah kapster
- Data dummy sudah berpola: sore–malam padat, pagi sepi

### 3b. Performa Kapster (span 6)
- **Bentuk**: bar horizontal, diurutkan terbanyak → tersedikit
- Satu seri (jumlah booking) → **tanpa legend**, nilai di ujung bar
- Ujung bar rounded 4px, menempel baseline
- Kolom pendamping: rata-rata rating kapster (★)
- Catatan: jangan dibuat dual-axis booking+pendapatan — pisahkan jadi toggle

---

## BARIS 4 — Layanan, Funnel, Kepuasan

### 4a. 5 Layanan Terlaris (span 5)
Bar horizontal + jumlah + kontribusi rupiah. Warna `--cat-1` seluruhnya
(satu seri = satu warna, bukan pelangi per batang).

### 4b. Funnel Booking (span 3)
`Dibuat → Menunggu → Selesai → Direview`, dengan % konversi antar tahap.
Menjawab pertanyaan nyata: berapa banyak tiket yang hangus.

### 4c. Kepuasan Pelanggan (span 4)
- Angka besar rata-rata rating (mis. **4,5**) + jumlah ulasan
- Bar distribusi ★5…★1
- 2 ulasan terbaru (kutipan + nama + tanggal)

---

## BARIS 5 — Operasional Harian

### 5a. Jadwal Hari Ini (span 7)
Timeline vertikal per jam 09.00–20.00:
- Slot terisi → kartu: jam · nama pelanggan · layanan · kapster · badge status
- Slot kosong → ditandai samar "tersedia"
- Slot yang sudah lewat diredupkan
- Garis penanda "sekarang"

### 5b. Validasi Tiket (span 5)
- Input besar kode tiket + tombol **Validasi**
- Hasil sukses: kartu detail booking + tombol "Tandai Selesai"
- Hasil gagal: pesan jelas + saran ("cek kembali 6 digit setelah BRG-")
- Riwayat 5 validasi terakhir di bawahnya

---

## BARIS 6 — Tabel Booking Terbaru

Kolom: Tanggal · Jam · Kode Tiket · Pelanggan · Layanan · Kapster · Harga · Status
- Badge status berwarna **+ teks** (tidak pernah warna saja)
- Sortable, pencarian, filter status, pagination 10/25/50
- Baris diklik → panel samping berisi detail lengkap

---

## Aturan Kualitas (berlaku untuk semua widget)

| Aspek | Ketentuan |
|---|---|
| **Tooltip** | Wajib di semua chart. Line/area pakai crosshair, bar/sel pakai hover per-mark |
| **Table view** | Setiap chart punya toggle "Lihat sebagai tabel" |
| **Legend** | Hanya bila ≥2 seri. Satu seri → tanpa legend, pakai label langsung |
| **Warna** | Identitas tidak pernah hanya warna — selalu ada label/ikon pendamping |
| **Dark mode** | Palet terpisah yang sudah divalidasi, **bukan** pembalikan otomatis |
| **Loading** | Skeleton mengikuti bentuk widget, bukan spinner |
| **Empty state** | Kalimat + tombol aksi, mis. "Belum ada booking hari ini — Bagikan link gerai" |
| **Error state** | "Gagal memuat data pendapatan" + tombol Coba lagi |
| **Responsive** | 1280 → 4 kolom · 768 → 2 kolom · 375 → 1 kolom, chart tetap terbaca |
| **Angka** | Rupiah dipendekkan di sumbu (Rp 1,2 jt), penuh di tooltip |
| **Keyboard** | Seluruh filter & tabel bisa dioperasikan tanpa mouse, focus ring terlihat |

## Yang Harus Dihindari

- ❌ Dual-axis (dua skala Y dalam satu chart) — pisah jadi dua chart
- ❌ Palet pelangi untuk data berjenjang — pakai satu hue terang→gelap
- ❌ Angka di setiap titik data — cukup label selektif
- ❌ Pie chart dengan >6 irisan
- ❌ Warna seri berganti saat filter mengubah jumlah seri
- ❌ Warna status (merah/hijau) dipakai sebagai "seri ke-4"
