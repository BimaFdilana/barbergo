# Algoritma Haversine

Dokumen ini menjelaskan rumus yang dipakai sistem untuk menghitung jarak
pengguna ke tiap barbershop, membuktikan hasilnya lewat perhitungan manual,
dan menerangkan kenapa perhitungannya dikerjakan di dua tempat sekaligus.

Berkas terkait:

| Berkas | Isi |
|---|---|
| [`app/Services/HaversineService.php`](../app/Services/HaversineService.php) | Implementasi PHP + rincian tiap langkah |
| [`app/Models/Barbershop.php`](../app/Models/Barbershop.php) | `scopeNearest()` — versi SQL yang dipakai pencarian |
| [`app/Http/Controllers/Developer/HaversineController.php`](../app/Http/Controllers/Developer/HaversineController.php) | Panel developer: seluruh langkah, saringan radius, dan kueri untuk titik mana pun |
| [`tests/Feature/HaversineTest.php`](../tests/Feature/HaversineTest.php) | Pembuktian otomatis: sistem vs hitungan manual |

---

## 1. Kenapa bukan rumus jarak biasa

Rumus jarak Euclidean (`√(Δx² + Δy²)`) berlaku untuk bidang datar. Koordinat
GPS bukan titik di bidang datar — keduanya sudut pada permukaan bola. Satu
derajat bujur di khatulistiwa panjangnya ±111 km, tapi di lintang 60° hanya
±55 km. Menghitung selisih derajat lalu menganggapnya jarak akan salah, dan
salahnya makin besar makin jauh dari khatulistiwa.

**Haversine** menghitung jarak *great-circle*: panjang busur terpendek antara
dua titik di permukaan bola. Untuk jarak dalam satu kota kesalahannya di bawah
0,5% dibanding model bumi elips (WGS-84) — jauh lebih teliti daripada yang
dibutuhkan untuk mengurutkan barbershop dari yang terdekat.

---

## 2. Rumus

$$
\begin{aligned}
\Delta\varphi &= \varphi_2 - \varphi_1 \\
\Delta\lambda &= \lambda_2 - \lambda_1 \\
a &= \sin^2\!\left(\frac{\Delta\varphi}{2}\right)
   + \cos\varphi_1 \cdot \cos\varphi_2 \cdot \sin^2\!\left(\frac{\Delta\lambda}{2}\right) \\
c &= 2 \cdot \operatorname{atan2}\!\left(\sqrt{a},\ \sqrt{1-a}\right) \\
d &= R \cdot c
\end{aligned}
$$

| Lambang | Arti | Satuan |
|---|---|---|
| φ₁, φ₂ | garis lintang titik asal dan tujuan | radian |
| λ₁, λ₂ | garis bujur titik asal dan tujuan | radian |
| Δφ, Δλ | selisih lintang dan bujur | radian |
| *a* | kuadrat setengah panjang tali busur | — |
| *c* | sudut pusat antara kedua titik | radian |
| *R* | jari-jari rata-rata bumi | 6.371 km |
| *d* | jarak hasil perhitungan | km |

**Koordinat harus diubah ke radian lebih dulu.** Fungsi trigonometri di PHP
(`sin`, `cos`) dan di MySQL menerima radian, bukan derajat; `deg2rad()` dan
`RADIANS()` yang melakukannya.

**Kenapa `atan2`, bukan `asin`.** Keduanya memberi hasil sama untuk jarak
dekat. Tapi untuk dua titik yang hampir berseberangan di bumi, nilai *a*
mendekati 1 dan `asin(√a)` kehilangan ketelitian. `atan2(√a, √(1−a))` tetap
stabil di seluruh rentang. Biayanya nol, jadi dipakai yang stabil.

---

## 3. Pembuktian manual

Contoh memakai satu titik posisi pengguna dan satu gerai dari data sistem.

**Diketahui**

| | Lintang (φ) | Bujur (λ) |
|---|---|---|
| Titik A — posisi pengguna | 1,485000° | 102,120000° |
| Titik B — Razor Barbershop Bengkalis | 1,469864° | 102,114166° |

**Langkah 1 — ubah ke radian**

```
φ₁ = 1,485000° × π/180 = 0,025918139392 rad
φ₂ = 1,469864° × π/180 = 0,025653966357 rad
Δφ = (1,469864 − 1,485000)° × π/180 = −0,000264173036 rad
Δλ = (102,114166 − 102,120000)° × π/180 = −0,000101822509 rad
```

**Langkah 2 — hitung suku pertama**

```
sin(Δφ/2)   = sin(−0,000132086518) = −0,00013208651741
sin²(Δφ/2)  = 0,00000001744685
```

**Langkah 3 — hitung suku kedua**

```
cos φ₁      = 0,99966414382680
cos φ₂      = 0,99967095505177
sin(Δλ/2)   = −0,00005091125426
sin²(Δλ/2)  = 0,00000000259194

cos φ₁ · cos φ₂ · sin²(Δλ/2) = 0,00000000259023
```

**Langkah 4 — jumlahkan jadi *a***

```
a = 0,00000001744685 + 0,00000000259023
  = 0,00000002003708
```

**Langkah 5 — hitung *c***

```
√a      = 0,00014155239589
√(1−a)  = 0,99999998998146
c       = 2 × atan2(0,00014155239589 ; 0,99999998998146)
        = 0,00028310479273 rad
```

**Langkah 6 — kalikan jari-jari bumi**

```
d = 6.371 × 0,00028310479273
  = 1,80366063448910 km
```

**Hasil: 1,80 km** — persis yang ditampilkan sistem di halaman pencarian.

---

## 4. Perbandingan tiga perhitungan

Nilai di bawah dihasilkan dari data gerai yang sebenarnya ada di sistem,
dihitung dari titik yang sama (1,485000° / 102,120000°), dengan tiga cara
berbeda: query SQL yang dipakai aplikasi, kelas PHP, dan skrip Python terpisah
sebagai pembanding independen.

| Barbershop | Koordinat | SQL (MySQL) | PHP | Python | Selisih |
|---|---|---|---|---|---|
| Disini Barber Bengkalis | 1,479281 / 102,112745 | 1,027015 | 1,027015 | 1,027015 | 6 × 10⁻¹⁴ |
| MR.CUT Barbershop | 1,471068 / 102,112609 | 1,753538 | 1,753538 | 1,753538 | 8 × 10⁻¹⁴ |
| XBarbershop | 1,476143 / 102,106441 | 1,800432 | 1,800432 | 1,800432 | 8 × 10⁻¹⁴ |
| Razor Barbershop Bengkalis | 1,469864 / 102,114166 | 1,803661 | 1,803661 | 1,803661 | 3 × 10⁻¹³ |
| Hai Barbershop Bengkalis | 1,471681 / 102,104399 | 2,280513 | 2,280513 | 2,280513 | 3 × 10⁻¹³ |

Selisih sebesar 10⁻¹³ km adalah **0,0000001 milimeter** — itu batas ketelitian
bilangan pecahan 64-bit, bukan perbedaan algoritma. Ketiganya menghitung hal
yang sama.

Pembuktian ini dijalankan ulang tiap kali test dijalankan:

```bash
php artisan test --filter=HaversineTest
```

---

## 5. Perhitungan di SQL, bukan di PHP

Pencarian menghitung jarak **di dalam query**, bukan dengan mengambil semua
gerai lalu menghitung satu per satu di PHP:

```php
$haversine = "(2 * 6371 * ASIN(SQRT(
    POWER(SIN(RADIANS(barbershops.lat - ?) / 2), 2) +
    COS(RADIANS(?)) * COS(RADIANS(barbershops.lat)) *
    POWER(SIN(RADIANS(barbershops.lng - ?) / 2), 2)
)))";

$query->selectRaw("{$haversine} AS jarak_km", [$lat, $lat, $lng])
      ->orderBy('jarak_km');
```

Alasannya pengurutan. Kalau jaraknya dihitung di PHP, database harus
mengirimkan **seluruh** baris gerai lebih dulu, baru PHP bisa mengurutkan dan
memotongnya. Dengan 5 gerai itu tidak terasa; dengan 5.000 gerai, satu
pencarian menarik 5.000 baris untuk menampilkan 10. Menghitung di SQL membuat
`ORDER BY jarak_km LIMIT 10` dikerjakan database, yang memang pekerjaannya.

Versi SQL memakai `ASIN` sedangkan versi PHP memakai `ATAN2`. Untuk jarak di
dalam satu kabupaten keduanya identik sampai digit ke-13 (lihat tabel di atas);
`ASIN` dipilih di SQL karena ekspresinya lebih pendek dan terbaca, `ATAN2` di
PHP karena kelas itu juga dipakai untuk memverifikasi hasil dan sebaiknya
memakai bentuk yang paling stabil.

---

## 6. Kotak pembatas sebelum Haversine

Fungsi trigonometri tidak bisa memakai index — kalau `WHERE jarak <= 5` dihitung
langsung, MySQL harus menghitung Haversine untuk **setiap baris** tabel sebelum
tahu mana yang lolos. Maka saringan dilakukan dua tahap:

```php
// HaversineService::kotakPembatas()
$sudut    = $radiusKm / 6371;
$deltaLat = rad2deg($sudut);
$deltaLng = rad2deg(asin(min(1, sin($sudut) / max(cos(deg2rad($lat)), 0.00001))));

// Barbershop::scopeNearest()
$query->whereBetween('barbershops.lat', [$kotak['latMin'], $kotak['latMax']])
      ->whereBetween('barbershops.lng', [$kotak['lngMin'], $kotak['lngMax']])
      ->havingRaw('jarak_km <= ?', [$radiusKm]);
```

1. **Saringan kasar** — `WHERE lat BETWEEN … AND lng BETWEEN …` memakai index
   gabungan `barbershops_lat_lng_index`, jadi baris yang jelas di luar jangkauan
   tidak pernah ikut dihitung.
2. **Saringan presisi** — `HAVING jarak_km <= radius` membuang sudut-sudut kotak
   yang sebenarnya di luar lingkaran.

Sisi kotak dihitung dari **jari-jari bumi yang sama** (6.371 km) dengan rumus
jaraknya. Versi awal memakai 111,32 km per derajat, padahal dengan R = 6.371 km
satu derajat hanya 111,19 km; kotaknya jadi 0,1% lebih sempit daripada
lingkarannya, dan gerai tepat di tepi radius ikut terbuang. Untuk bujur dibagi
`cos(lintang)`, karena garis bujur merapat mendekati kutub. Di
Bengkalis (lintang ≈ 1,5°) `cos` hampir 1, jadi kotaknya nyaris persegi —
tapi rumusnya tetap benar kalau sistem ini dipakai di kota lain.

`max(cos(…), 0.00001)` mencegah pembagian dengan nol kalau titiknya tepat di
kutub. Tidak akan terjadi untuk Bengkalis, tapi membiarkan pembagian nol di
dalam kode hanya menunggu giliran.

**Contoh kotak untuk radius 5 km dari titik 1,485 / 102,120:**

```
latMin = 1,440034   latMax = 1,529966
lngMin = 102,075019 lngMax = 102,164981
```

Kotak selalu **melingkupi** lingkaran radius, jadi tidak ada gerai yang
hilang karena saringan kasar — yang kelebihan dibuang tahap kedua.

---

## 7. Batasan yang perlu disebut di laporan

- **Bumi bukan bola sempurna.** Haversine memakai model bola berjari-jari 6.371
  km; bumi sebenarnya elips. Untuk jarak dalam satu kabupaten selisihnya di
  bawah 0,5%, tidak mengubah urutan hasil pencarian.
- **Jarak lurus, bukan jarak tempuh.** Yang dihitung garis lurus di permukaan
  bumi, bukan rute jalan. Gerai 1 km yang terhalang sungai bisa saja lebih lama
  ditempuh daripada gerai 2 km yang searah jalan. Menampilkan jarak tempuh
  butuh layanan routing berbayar (Google Directions, Mapbox, OSRM) dan di luar
  ruang lingkup skripsi.
- **Ketelitian koordinat gerai.** Hasil hitungan hanya seteliti koordinat yang
  dimasukkan mitra. Enam angka di belakang koma setara ±0,1 meter, lebih dari
  cukup — asal titiknya memang ditandai di lokasi gerai, bukan di tengah jalan
  terdekat.
