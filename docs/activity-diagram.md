# Activity Diagram

Delapan alur utama sistem. Semua diagram memakai *swimlane* supaya terlihat
jelas mana yang dikerjakan pengguna dan mana yang dikerjakan sistem — itu yang
biasanya ditanya saat sidang.

> Berkas vektor ada di [`docs/diagrams/`](diagrams/), dihasilkan ulang dengan
> `python3 tools/gen_diagrams.py`. Semuanya digambar hitam-putih dengan satu
> warna aksen supaya tetap terbaca kalau laporan dicetak atau difotokopi.
>
> **Kotak beraksen emas** menandai langkah inti yang jadi pokok bahasan skripsi.

| No | Alur | Berkas |
|---|---|---|
| 1 | Pencarian barbershop terdekat | [`activity-pencarian.svg`](diagrams/activity-pencarian.svg) |
| 2 | Registrasi & login | [`activity-registrasi.svg`](diagrams/activity-registrasi.svg) |
| 3 | Pemesanan jadwal | [`activity-pemesanan.svg`](diagrams/activity-pemesanan.svg) |
| 4 | Pembatalan pesanan | [`activity-pembatalan.svg`](diagrams/activity-pembatalan.svg) |
| 5 | Validasi kode tiket | [`activity-validasi-tiket.svg`](diagrams/activity-validasi-tiket.svg) |
| 6 | Pendaftaran & verifikasi mitra | [`activity-pendaftaran-mitra.svg`](diagrams/activity-pendaftaran-mitra.svg) |
| 7 | Kelola layanan & kapster | [`activity-layanan-kapster.svg`](diagrams/activity-layanan-kapster.svg) |
| 8 | Pencatatan & laporan keuangan | [`activity-keuangan.svg`](diagrams/activity-keuangan.svg) |

---

## 1. Pencarian barbershop terdekat

![Activity diagram pencarian](diagrams/activity-pencarian.svg)

Alur inti skripsi. Yang perlu diperhatikan:

- **Izin lokasi boleh ditolak.** Kalau pengguna menolak, pencarian tetap
  berjalan — hanya tanpa kolom jarak dan tanpa pengurutan terdekat. Sistem yang
  memaksa izin lokasi akan kehilangan pengguna yang ragu.
- **Dua tahap penyaringan.** Kotak pembatas dijalankan lebih dulu supaya index
  `(lat, lng)` terpakai; Haversine baru dihitung untuk baris yang lolos. Lihat
  [`docs/haversine.md`](haversine.md) §6.
- **Batang gabung (join)** di tengah menandai bahwa kedua cabang bertemu lagi di
  halaman hasil yang sama — tampilannya hanya berbeda pada ada-tidaknya kolom
  jarak.

## 2. Registrasi & login

![Activity diagram registrasi dan login](diagrams/activity-registrasi.svg)

- Satu diagram untuk dua alur karena keduanya bertemu di titik yang sama:
  sesi terbentuk, lalu pengguna diarahkan sesuai perannya.
- **Pengarahan setelah masuk ditentukan peran**, bukan oleh halaman yang
  dituju: pelanggan ke `/beranda`, mitra ke `/admin`, super admin ke `/super`.
- Percobaan masuk dibatasi **5 kali per menit per kombinasi email + alamat IP**.
  Tanpa itu, halaman masuk jadi tempat menebak kata sandi sepuasnya.

## 3. Pemesanan jadwal

![Activity diagram pemesanan](diagrams/activity-pemesanan.svg)

- **Slot dihitung, bukan disimpan.** Sistem membangun daftar jam dari jam
  operasional hari itu dibagi durasi layanan, lalu mencoret yang sudah terisi
  atau sudah lewat. Menyimpan slot kosong sebagai baris tabel berarti harus
  membuat ulang tiap kali jam buka diubah.
- **Pemeriksaan bentrok dilakukan dua kali**: sekali saat daftar slot dibuat,
  sekali lagi tepat sebelum menyimpan. Jeda antara pengguna melihat daftar dan
  menekan tombol cukup untuk membuat dua orang memilih jam yang sama.
- **Kode tiket diterbitkan sistem**, bukan diketik pengguna, dan diperiksa
  keunikannya sebelum disimpan.

## 4. Pembatalan pesanan

![Activity diagram pembatalan](diagrams/activity-pembatalan.svg)

- **Dua syarat harus terpenuhi**: status masih `menunggu`, dan masih lebih dari
  2 jam sebelum jadwal. Batas waktu itu melindungi mitra — kapster yang sudah
  menyisihkan jamnya tidak kehilangan slot di menit terakhir.
- **Kepemilikan diperiksa di server**, bukan hanya disembunyikan di tampilan.
  Menebak ID pesanan orang lain tetap ditolak.
- Pesanan tidak dihapus, hanya berubah status jadi `batal`, supaya riwayat dan
  laporan tetap utuh.

## 5. Validasi kode tiket

![Activity diagram validasi tiket](diagrams/activity-validasi-tiket.svg)

- **Pencarian tiket dibatasi ke gerai yang sedang masuk.** Kode milik gerai lain
  tidak ditemukan, bukan ditolak — mitra tidak perlu tahu bahwa kode itu ada.
- **Satu tiket hanya bisa divalidasi sekali.** Validasi kedua ditolak, supaya
  satu kunjungan tidak tercatat sebagai dua pemasukan.
- **Pemasukan dicatat otomatis** saat validasi berhasil, sebesar tarif layanan
  yang dipesan. Transaksi otomatis ini dikunci dari pengubahan manual, supaya
  buku kas selalu cocok dengan riwayat pesanan.

## 6. Pendaftaran & verifikasi mitra

![Activity diagram pendaftaran mitra](diagrams/activity-pendaftaran-mitra.svg)

- **Form pendaftaran dibagi tiga langkah** dengan penunjuk langkah 1 → 2 → 3,
  sesuai tiga kotak pertama di diagram. Tiap langkah diperiksa sebelum boleh
  lanjut, jadi kesalahan ketahuan di langkah yang sedang dibuka — bukan setelah
  sebelas kolom terlanjur diisi. Kalau validasi server menolak, form terbuka di
  langkah yang memuat kolomnya.
- **Gerai baru berstatus `menunggu`**, belum tayang di pencarian. Membiarkan
  siapa pun langsung tayang berarti pelanggan bisa diarahkan ke alamat yang
  tidak ada.
- **Penolakan wajib disertai alasan.** Pendaftar yang ditolak tanpa penjelasan
  hanya akan mendaftar ulang dengan kesalahan yang sama.
- Pemilik tetap bisa masuk ke panelnya selama menunggu, dan menyiapkan layanan
  serta kapster lebih dulu — begitu disetujui, gerainya langsung siap dipesan.

## 7. Kelola layanan & kapster

![Activity diagram kelola layanan dan kapster](diagrams/activity-layanan-kapster.svg)

- **Satu alur untuk dua data** karena langkahnya identik; yang berbeda hanya
  kolom isiannya.
- **Penyaringan per gerai terjadi di lapisan model**, lewat global scope, bukan
  lewat `where` yang ditulis ulang di tiap query. Satu query yang lupa menyaring
  sudah cukup untuk membocorkan data gerai lain.
- Layanan dan kapster **dinonaktifkan, bukan dihapus**, supaya pesanan lama yang
  memakainya tetap bisa ditampilkan dengan benar.

## 8. Pencatatan & laporan keuangan

![Activity diagram keuangan](diagrams/activity-keuangan.svg)

- **Pemasukan dari booking masuk sendiri** saat tiket divalidasi — mitra tidak
  perlu mencatat ulang. Yang dicatat manual hanya yang di luar booking: sewa
  tempat, gaji, pembelian pomade, dan sejenisnya.
- **Kategori dibatasi per jenis transaksi.** "Gaji Kapster" tidak bisa dipilih
  sebagai pemasukan. Kategori bebas ketik akan membuat laporan tidak bisa
  dikelompokkan.
- **Laporan disusun saat diminta**, bukan disimpan sebagai berkas. Laporan yang
  disimpan akan basi begitu ada transaksi baru.
