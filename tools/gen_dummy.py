#!/usr/bin/env python3
"""Generator data dummy BarberGo -> data/dummy.json + data/seed.sql
Semua nama/alamat/kontak bersifat fiktif. Seed tetap => hasil reproducible.
"""
import json, os, random, hashlib
from datetime import date, datetime, timedelta

random.seed(20261223)
ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
TODAY = date(2026, 12, 23)
START = TODAY - timedelta(days=180)

# ---------------------------------------------------------------- barbershops
SHOPS = [
 dict(id=1, slug="disini-barber",  nama="Disini Barber Bengkalis",
      alamat="Jl. Antara, Damon, Kec. Bengkalis, Kabupaten Bengkalis, Riau 28713",
      lat=1.479281, lng=102.112745, telp="0812-7000-1101", buka="09:00", tutup="21:00",
      logo="assets/partners/disini-barber.svg", owner="Rahmat Hidayat"),
 dict(id=2, slug="razor-barber",   nama="Razor Barbershop Bengkalis",
      alamat="Jl. Hangtuah, Bengkalis Kota, Kec. Bengkalis, Kabupaten Bengkalis, Riau 28712",
      lat=1.469864, lng=102.114166, telp="0812-7000-1102", buka="10:00", tutup="22:00",
      logo="assets/partners/razor-barber.svg", owner="Teguh Prasetya"),
 dict(id=3, slug="x-barbershop",   nama="XBarbershop",
      alamat="Jl. Laksamana, Damon, Kec. Bengkalis, Kabupaten Bengkalis, Riau 28711",
      lat=1.476143, lng=102.106441, telp="0812-7000-1103", buka="09:30", tutup="21:30",
      logo="assets/partners/x-barbershop.svg", owner="Irwan Syahputra"),
 dict(id=4, slug="mrcut-barber",   nama="MR.CUT Barbershop",
      alamat="Jl. Hangtuah, Bengkalis Kota, Kec. Bengkalis, Kabupaten Bengkalis, Riau 28713",
      lat=1.471068, lng=102.112609, telp="0812-7000-1104", buka="10:00", tutup="21:00",
      logo="assets/partners/mrcut-barber.svg", owner="Doni Setiawan"),
 dict(id=5, slug="hai-barber",     nama="Hai Barbershop Bengkalis",
      alamat="Jl. Jend. Sudirman, Parit Bangkung, Kec. Bengkalis, Kabupaten Bengkalis, Riau 28711",
      lat=1.471681, lng=102.104399, telp="0812-7000-1105", buka="09:00", tutup="20:30",
      logo="assets/partners/hai-barber.svg", owner="Yusuf Maulana"),
]

# ---------------------------------------------------------------- services
CATALOG = [
 ("regular-hair-cut","Regular Hair Cut","Potong rambut standar, keramas, rapikan.",     25000, 30),
 ("premium-hair-cut","Premium Hair Cut","Potong + cuci + pijat kepala + styling pomade.",50000, 45),
 ("cukur-jenggot",   "Cukur Jenggot",   "Rapikan brewok, kumis, dan garis rahang.",      20000, 20),
 ("hair-coloring",   "Hair Coloring",   "Pewarnaan rambut, termasuk bleaching ringan.",150000, 90),
 ("creambath",       "Creambath",       "Perawatan rambut + pijat kepala & pundak.",    60000, 45),
 ("hair-wash",       "Hair Wash",       "Cuci rambut + blow kering.",                   15000, 15),
 ("kids-hair-cut",   "Kids Hair Cut",   "Potong rambut khusus anak di bawah 12 tahun.", 20000, 25),
 ("pomade-styling",  "Pomade Styling",  "Tata rambut dengan pomade pilihan.",           35000, 20),
]
# tiap gerai punya kombinasi & harga sendiri
SHOP_SERVICES = {1:[0,1,2,4,5,7], 2:[0,1,2,3,4,7], 3:[0,1,2,3,6,7], 4:[0,1,2,3,4,5,6,7], 5:[0,1,2,4,6,7]}
PRICE_FACTOR  = {1:1.00, 2:1.20, 3:0.90, 4:1.10, 5:0.95}
# tingkat keramaian relatif tiap gerai (Razor paling ramai, Hai paling sepi)
SHOP_TRAFFIC  = {1:1.05, 2:1.30, 3:0.95, 4:1.15, 5:0.80}

services, sid = [], 1
for s in SHOPS:
    for idx in SHOP_SERVICES[s["id"]]:
        slug, nama, desc, base, dur = CATALOG[idx]
        harga = int(round(base * PRICE_FACTOR[s["id"]] / 1000) * 1000)
        services.append(dict(id=sid, barbershop_id=s["id"], slug=slug, nama=nama,
                             deskripsi=desc, harga=harga, durasi_menit=dur,
                             foto=f"assets/services/{slug}.svg", aktif=True))
        sid += 1

# ---------------------------------------------------------------- kapster
KAPSTER_NAMES = ["Agus Riyanto","Bayu Firmansyah","Candra Wibowo","Dimas Aryo","Erik Saputra",
                 "Fahmi Ardiansyah","Galih Permana","Hafiz Alfarizi","Ilham Kurnia","Joko Susanto",
                 "Kevin Mahendra","Lutfi Hakim"]
SPEC = ["Fade & Undercut","Classic Cut","Coloring","Shaving","Kids Specialist","Pomade Styling"]
barbers, bid = [], 1
for s in SHOPS:
    for _ in range(random.choice([2,2,3])):
        if bid > len(KAPSTER_NAMES): break
        barbers.append(dict(id=bid, barbershop_id=s["id"], nama=KAPSTER_NAMES[bid-1],
                            spesialisasi=random.choice(SPEC),
                            telp=f"0813-5500-{2000+bid:04d}", aktif=True))
        bid += 1

# ---------------------------------------------------------------- users
FIRST = ["Ahmad","Budi","Rizky","Dedi","Eko","Fajar","Gilang","Hendra","Indra","Jefri",
         "Krisna","Lukman","Mahendra","Novan","Oscar","Putra","Qodri","Rendi","Satria","Taufik",
         "Umar","Vino","Wahyu","Yoga","Zaki","Arif","Bagas","Cahyo","Danu","Elang",
         "Farid","Guntur","Hanif","Ikhsan","Jalu","Kiki","Lingga","Maulana","Nanda","Okta"]
LAST  = ["Fauzi","Santoso","Pratama","Kurniawan","Saputra","Nugroho","Ramadhan","Wijaya",
         "Hidayat","Maulana","Permana","Syahputra","Anggara","Setiawan","Firdaus"]
AVATARS = ["ahmad-fauzi","budi-santoso","rizky-pratama","dedi-kurniawan","eko-saputra",
           "fajar-nugroho","gilang-ramadhan","hendra-wijaya"]

users, uid = [], 1
# superadmin
users.append(dict(id=uid, nama="Super Admin", email="admin@barbergo.test", role="superadmin",
                  telp="0811-0000-0001", barbershop_id=None,
                  avatar="assets/avatars/ahmad-fauzi.svg", password="password")); uid += 1
# owner tiap gerai
for s in SHOPS:
    users.append(dict(id=uid, nama=s["owner"], email=f"owner.{s['slug'].split('-')[0]}@barbergo.test",
                      role="owner", telp=s["telp"], barbershop_id=s["id"],
                      avatar=f"assets/avatars/{AVATARS[(uid-1)%8]}.svg", password="password")); uid += 1
# pelanggan
customers = []
for i in range(40):
    nama = f"{FIRST[i]} {random.choice(LAST)}"
    u = dict(id=uid, nama=nama,
             email=f"{FIRST[i].lower()}{i+1:02d}@mail.test", role="customer",
             telp=f"0852-{random.randint(1000,9999)}-{random.randint(1000,9999)}",
             barbershop_id=None, avatar=f"assets/avatars/{AVATARS[i%8]}.svg", password="password")
    users.append(u); customers.append(u); uid += 1

# ---------------------------------------------------------------- operating hours
HARI = ["Senin","Selasa","Rabu","Kamis","Jumat","Sabtu","Minggu"]
op_hours = []
for s in SHOPS:
    for h in HARI:
        libur = (h == "Minggu" and s["id"] in (3,5))
        op_hours.append(dict(barbershop_id=s["id"], hari=h,
                             jam_buka=None if libur else s["buka"],
                             jam_tutup=None if libur else s["tutup"], tutup=libur))

# ---------------------------------------------------------------- bookings
def ticket(n):
    return "BRG-" + hashlib.md5(f"brg{n}".encode()).hexdigest()[:6].upper()

STATUS_W = ["selesai"]*72 + ["batal"]*8 + ["hangus"]*7 + ["menunggu"]*13
bookings, bkid = [], 1
SVC_WEIGHT = {"regular-hair-cut":30,"premium-hair-cut":24,"pomade-styling":12,"cukur-jenggot":12,
              "creambath":8,"kids-hair-cut":8,"hair-wash":6,"hair-coloring":5}
svc_by_shop, svc_w = {}, {}
for sv in services:
    svc_by_shop.setdefault(sv["barbershop_id"], []).append(sv)
for k, v in svc_by_shop.items():
    svc_w[k] = [SVC_WEIGHT[x["slug"]] for x in v]
brb_by_shop = {}
for b in barbers:
    brb_by_shop.setdefault(b["barbershop_id"], []).append(b)

d = START
while d <= TODAY + timedelta(days=7):      # +7 hari utk jadwal mendatang
    weekday = d.weekday()                       # 0=Senin
    base = 9 if weekday < 4 else (14 if weekday < 6 else 11)
    for s in SHOPS:
        n = max(0, int(random.gauss(base * SHOP_TRAFFIC[s["id"]], 1.8)))
        if s["id"] in (3,5) and weekday == 6:   # tutup minggu
            n = 0
        kursi, slots = {}, []
        for _ in range(min(n, 22)):
            jam = random.choices(range(9, 21),
                  [3,4,5,6,7,6,5,7,9,10,8,5])[0]      # ramai sore-malam
            if kursi.get(jam, 0) < 2:
                kursi[jam] = kursi.get(jam, 0) + 1
                slots.append(jam)
        taken = {}
        for jam in sorted(slots):
            sv  = random.choices(svc_by_shop[s["id"]], svc_w[s["id"]])[0]
            # satu kapster tidak boleh dipesan dua kali di jam yang sama
            bebas = [b for b in brb_by_shop[s["id"]] if b["id"] not in taken.get(jam, set())]
            if not bebas:
                continue
            brb = random.choice(bebas)
            taken.setdefault(jam, set()).add(brb["id"])
            cst = random.choice(customers)
            if d > TODAY:                       # jadwal mendatang
                st = "menunggu"
            elif d == TODAY:                    # hari ini: lewat=selesai, sisanya menunggu
                st = "selesai" if jam < 15 else "menunggu"
            elif d >= TODAY - timedelta(days=1):
                st = random.choice(["selesai","selesai","menunggu"])
            else:
                st = random.choice(STATUS_W)
                if st == "menunggu": st = "selesai"
            bookings.append(dict(
                id=bkid, kode_tiket=ticket(bkid), user_id=cst["id"], barbershop_id=s["id"],
                service_id=sv["id"], barber_id=brb["id"], tanggal=d.isoformat(),
                jam=f"{jam:02d}:00", harga=sv["harga"], status=st,
                catatan=random.choice(["", "", "", "Tolong jangan terlalu tipis", "Model fade", "Buru-buru ya bang"]),
                created_at=(datetime.combine(d, datetime.min.time()) - timedelta(days=random.randint(0,3),
                            hours=random.randint(0,20))).isoformat(sep=" ", timespec="seconds")))
            bkid += 1
    d += timedelta(days=1)

# ---------------------------------------------------------------- transactions
KAT_OUT = [("Sewa Tempat",800000,1400000),("Gaji Kapster",2000000,3200000),
           ("Alat & Perlengkapan",150000,650000),("Listrik & Air",250000,550000),
           ("Pomade & Shampo",180000,600000),("Kebersihan",80000,180000),
           ("Promosi",100000,400000)]
trx, tid = [], 1
# pemasukan otomatis dari booking selesai
for b in bookings:
    if b["status"] == "selesai":
        sv = next(s for s in services if s["id"] == b["service_id"])
        trx.append(dict(id=tid, barbershop_id=b["barbershop_id"], jenis="pemasukan",
                        kategori="Layanan", deskripsi=f"{sv['nama']} — tiket {b['kode_tiket']}",
                        nominal=b["harga"], tanggal=b["tanggal"], booking_id=b["id"], otomatis=True))
        tid += 1
# pengeluaran
d = START
while d <= TODAY:
    for s in SHOPS:
        if d.day == 1:
            for kat, lo, hi in KAT_OUT[:2]:
                skala = SHOP_TRAFFIC[s["id"]]
                trx.append(dict(id=tid, barbershop_id=s["id"], jenis="pengeluaran", kategori=kat,
                                deskripsi=f"{kat} bulan {d.strftime('%m/%Y')}",
                                nominal=int(random.randint(lo,hi)*skala/50000)*50000,
                                tanggal=d.isoformat(), booking_id=None, otomatis=False)); tid += 1
        if random.random() < 0.07:
            kat, lo, hi = random.choice(KAT_OUT[2:])
            trx.append(dict(id=tid, barbershop_id=s["id"], jenis="pengeluaran", kategori=kat,
                            deskripsi=f"Pembelian {kat.lower()}",
                            nominal=int(random.randint(lo,hi)/10000)*10000,
                            tanggal=d.isoformat(), booking_id=None, otomatis=False)); tid += 1
    d += timedelta(days=1)

# ---------------------------------------------------------------- reviews
KOMEN = ["Rapi banget, kapsternya ramah.","Hasil potong sesuai request, recommended.",
         "Tempat bersih dan nyaman, antrean jelas.","Harga sesuai kualitas.",
         "Agak lama nunggu tapi hasilnya bagus.","Pomade-nya wangi, hasil rapi.",
         "Mantap, bakal balik lagi.","Pelayanan cepat, tidak perlu antre lama.",
         "Kapster paham model yang saya mau.","Lumayan, tapi AC kurang dingin."]
reviews, rid = [], 1
for b in random.sample([x for x in bookings if x["status"]=="selesai"], 120):
    reviews.append(dict(id=rid, booking_id=b["id"], user_id=b["user_id"],
                        barbershop_id=b["barbershop_id"],
                        rating=random.choices([5,4,3,2],[62,27,8,3])[0],
                        komentar=random.choice(KOMEN), tanggal=b["tanggal"])); rid += 1

# ---------------------------------------------------------------- output JSON
data = dict(
    meta=dict(generated=TODAY.isoformat(), periode=f"{START} s/d {TODAY}",
              catatan="Seluruh nama, kontak, dan transaksi bersifat fiktif untuk keperluan demo."),
    barbershops=SHOPS, operating_hours=op_hours, services=services, barbers=barbers,
    users=users, bookings=bookings, transactions=trx, reviews=reviews)

os.makedirs(os.path.join(ROOT,"data"), exist_ok=True)
with open(os.path.join(ROOT,"data","dummy.json"),"w") as f:
    json.dump(data, f, ensure_ascii=False, indent=1)

# ---------------------------------------------------------------- output SQL
def q(v):
    if v is None: return "NULL"
    if isinstance(v,bool): return "1" if v else "0"
    if isinstance(v,(int,float)): return str(v)
    return "'" + str(v).replace("\\","\\\\").replace("'","''") + "'"

def insert(table, rows, cols):
    if not rows: return ""
    out = [f"-- {table} ({len(rows)} baris)"]
    for i in range(0, len(rows), 100):
        chunk = rows[i:i+100]
        vals = ",\n".join("(" + ",".join(q(r.get(c)) for c in cols) + ")" for r in chunk)
        out.append(f"INSERT INTO `{table}` (" + ",".join(f"`{c}`" for c in cols) + f") VALUES\n{vals};")
    return "\n".join(out) + "\n"

sql = ["-- Data dummy BarberGo — generated " + TODAY.isoformat(),
       "-- Semua data fiktif. Jalankan setelah migration Laravel.",
       "SET FOREIGN_KEY_CHECKS=0;\n"]
sql.append(insert("barbershops", SHOPS,
    ["id","slug","nama","alamat","lat","lng","telp","buka","tutup","logo"]))
sql.append(insert("operating_hours", op_hours, ["barbershop_id","hari","jam_buka","jam_tutup","tutup"]))
sql.append(insert("services", services,
    ["id","barbershop_id","slug","nama","deskripsi","harga","durasi_menit","foto","aktif"]))
sql.append(insert("barbers", barbers, ["id","barbershop_id","nama","spesialisasi","telp","aktif"]))
sql.append(insert("users", users, ["id","nama","email","role","telp","barbershop_id","avatar"]))
sql.append(insert("bookings", bookings,
    ["id","kode_tiket","user_id","barbershop_id","service_id","barber_id","tanggal","jam","harga","status","catatan","created_at"]))
sql.append(insert("transactions", trx,
    ["id","barbershop_id","jenis","kategori","deskripsi","nominal","tanggal","booking_id","otomatis"]))
sql.append(insert("reviews", reviews, ["id","booking_id","user_id","barbershop_id","rating","komentar","tanggal"]))
sql.append("SET FOREIGN_KEY_CHECKS=1;")
with open(os.path.join(ROOT,"data","seed.sql"),"w") as f:
    f.write("\n".join(sql))

# ---------------------------------------------------------------- ringkasan
sel = [b for b in bookings if b["status"]=="selesai"]
masuk = sum(t["nominal"] for t in trx if t["jenis"]=="pemasukan")
keluar= sum(t["nominal"] for t in trx if t["jenis"]=="pengeluaran")
print(f"  barbershops  : {len(SHOPS)}")
print(f"  jam operasi  : {len(op_hours)}")
print(f"  services     : {len(services)}")
print(f"  kapster      : {len(barbers)}")
print(f"  users        : {len(users)}  (1 superadmin, {len(SHOPS)} owner, {len(customers)} pelanggan)")
print(f"  bookings     : {len(bookings)}  (selesai {len(sel)})")
print(f"  transactions : {len(trx)}")
print(f"  reviews      : {len(reviews)}")
print(f"  pemasukan    : Rp {masuk:,}".replace(",","."))
print(f"  pengeluaran  : Rp {keluar:,}".replace(",","."))
print(f"  saldo        : Rp {masuk-keluar:,}".replace(",","."))
