import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Ikon bawaan Leaflet memakai path relatif yang rusak setelah di-bundle,
// jadi penanda digambar sendiri sebagai divIcon.
const penanda = L.divIcon({
    className: '',
    html: `<svg width="34" height="46" viewBox="0 0 34 46" xmlns="http://www.w3.org/2000/svg">
             <path d="M17 1C8.7 1 2 7.7 2 16c0 11.2 15 29 15 29s15-17.8 15-29C32 7.7 25.3 1 17 1Z"
                   fill="#C8A253" stroke="#0F1419" stroke-width="2"/>
             <circle cx="17" cy="16" r="5.5" fill="#0F1419"/>
           </svg>`,
    iconSize: [34, 46],
    iconAnchor: [17, 45],
});

/**
 * Peta pemilih titik koordinat untuk pendaftaran mitra.
 * Menyetir dua input tersembunyi (lat & lng) dan satu baris pembacaan.
 */
export function mapPicker({ el, lat, lng, zoom = 14, onChange }) {
    const peta = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], zoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; Kontributor OpenStreetMap',
        maxZoom: 19,
    }).addTo(peta);

    // scroll halaman tetap lancar; zoom roda aktif hanya setelah peta diklik
    peta.on('click', () => peta.scrollWheelZoom.enable());
    peta.on('mouseout', () => peta.scrollWheelZoom.disable());

    const marker = L.marker([lat, lng], { draggable: true, icon: penanda, keyboard: true })
        .addTo(peta);

    // Leaflet mengukur petanya sekali saat dipasang. Di langkah yang masih
    // tersembunyi ukurannya nol, dan petaknya abu-abu sampai diukur ulang.
    new ResizeObserver(() => peta.invalidateSize({ animate: false })).observe(peta.getContainer());

    const kabari = (pos) => onChange?.(+pos.lat.toFixed(6), +pos.lng.toFixed(6));

    marker.on('dragend', () => kabari(marker.getLatLng()));
    peta.on('click', (e) => {
        marker.setLatLng(e.latlng);
        kabari(e.latlng);
    });

    return {
        pindah(la, ln, z = 17) {
            marker.setLatLng([la, ln]);
            peta.setView([la, ln], z);
            kabari(marker.getLatLng());
        },
    };
}

window.mapPicker = mapPicker;
export default L;

/** Penanda posisi pengguna: titik biru dengan lingkaran akurasi. */
const penandaSaya = L.divIcon({
    className: '',
    html: `<span style="display:block;width:18px;height:18px;border-radius:9999px;
                        background:#2563EB;border:3px solid #fff;
                        box-shadow:0 0 0 2px rgba(37,99,235,.35)"></span>`,
    iconSize: [18, 18],
    iconAnchor: [9, 9],
});

/**
 * Nama dan alamat gerai diketik sendiri oleh pendaftar mitra, sedangkan ikon
 * dan popup Leaflet menerima HTML mentah. Tanpa ini, nama gerai berisi tag
 * akan dijalankan di peramban siapa pun yang membuka petanya.
 */
const aman = (teks) => String(teks ?? '').replace(/[&<>"']/g, (h) => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[h]
));

/** Penanda bernomor/berhuruf: dipakai peta sebaran mitra di panel super admin. */
function ikonBulat(g, i) {
    return L.divIcon({
        className: '',
        html: `<span style="display:flex;align-items:center;justify-content:center;
                            width:30px;height:30px;border-radius:9999px;
                            background:${g.warna ?? '#C8A253'};color:#0F1419;border:2px solid #0F1419;
                            font:600 13px/1 system-ui,sans-serif">${aman(g.label ?? i + 1)}</span>`,
        iconSize: [30, 30],
        iconAnchor: [15, 15],
    });
}

/** Penanda bergambar: logo gerai dalam bingkai, berdiri di atas titiknya. */
function ikonGambar(g) {
    return L.divIcon({
        className: 'pin-gerai',
        html: `<span class="pin-bingkai"><img src="${aman(g.gambar)}" alt=""></span>
               <span class="pin-titik"></span>`,
        iconSize: [48, 66],
        iconAnchor: [24, 58],
        popupAnchor: [0, 4],
    });
}

function isiPopup(g) {
    if (! g.gambar) {
        return `<strong>${aman(g.nama)}</strong><br>${aman(g.alamat)}`
            + (g.status ? `<br>Status: ${aman(g.status)}` : '')
            + (g.jarak ? `<br>Jarak: ${aman(g.jarak)}` : '')
            + `<br><a href="${aman(g.url)}">Lihat gerai</a>`;
    }

    return `<a href="${aman(g.url)}" class="kartu-pin">
                <span class="kartu-pin-gambar${g.foto ? ' foto' : ''}"><img src="${aman(g.gambar)}" alt=""></span>
                <span class="kartu-pin-isi">
                    <strong>${aman(g.nama)}</strong>
                    ${g.harga ? `<b>${aman(g.harga)}</b>` : ''}
                    ${g.jarak ? `<span>${aman(g.jarak)} dari titik kamu</span>` : ''}
                </span>
            </a>`;
}

/**
 * Peta hasil: posisi pengguna, lingkaran radius, dan satu penanda per gerai.
 *
 * Dipakai tiga halaman — pencarian, peta sebaran, dan perhitungan Haversine
 * super admin. Bentuk penandanya mengikuti data: gerai yang membawa `gambar`
 * digambar sebagai bingkai logo, selebihnya sebagai bulatan.
 *
 * @param {object}   o
 * @param {number}   o.radiusKm     lingkaran radius, dalam km
 * @param {object}   o.kotak        kotak pembatas {latMin,latMax,lngMin,lngMax}
 * @param {Function} o.onKlik       peta diklik → (lat, lng)
 * @param {Function} o.onGeserTitik titik pengguna selesai digeser → (lat, lng)
 * @param {Function} o.onPilih      penanda gerai dipilih → (indeks)
 */
export function petaHasil({
    el, pusat, titik = null, gerai = [], radiusKm = null, kotak = null,
    onKlik = null, onGeserTitik = null, onPilih = null,
}) {
    const peta = L.map(el, { scrollWheelZoom: false, zoomControl: false })
        .setView([pusat.lat, pusat.lng], titik ? 14 : 13);

    L.control.zoom({
        position: 'bottomright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil',
    }).addTo(peta);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; Kontributor OpenStreetMap',
        maxZoom: 19,
    }).addTo(peta);

    peta.on('mouseout', () => peta.scrollWheelZoom.disable());

    const batas = L.latLngBounds([]);
    const pin = [];
    let penandaManual = null;
    let garis = null;
    let terbuka = null;
    let anggota = [];

    // klik yang maksudnya hanya menutup kartu gerai tidak ikut memindahkan titik
    let sedangMenutup = false;
    peta.on('preclick', () => { sedangMenutup = terbuka !== null; });

    // tanpa izin lokasi, pengguna boleh menunjuk titiknya sendiri di peta
    peta.on('click', (e) => {
        peta.scrollWheelZoom.enable();

        if (! onKlik || sedangMenutup) return;

        penandaManual
            ? penandaManual.setLatLng(e.latlng)
            : (penandaManual = L.marker(e.latlng, { icon: penanda, draggable: true })
                .addTo(peta)
                .on('dragend', () => {
                    const p = penandaManual.getLatLng();
                    onKlik(+p.lat.toFixed(6), +p.lng.toFixed(6));
                }));

        onKlik(+e.latlng.lat.toFixed(6), +e.latlng.lng.toFixed(6));
    });

    if (titik) {
        const saya = L.marker([titik.lat, titik.lng], {
            icon: penandaSaya,
            title: onGeserTitik ? 'Posisi kamu — geser untuk memindahkan' : 'Posisi kamu',
            alt: 'Posisi kamu',
            draggable: Boolean(onGeserTitik),
            zIndexOffset: 500,
        }).addTo(peta).bindPopup('<strong>Posisi kamu</strong>');

        if (onGeserTitik) {
            saya.on('dragend', () => {
                const p = saya.getLatLng();
                onGeserTitik(+p.lat.toFixed(6), +p.lng.toFixed(6));
            });
        }

        batas.extend([titik.lat, titik.lng]);

        if (radiusKm) {
            // L.circle memakai jari-jari bumi 6.371 km dan jarak Haversine, sama
            // dengan rumus di server — jadi garis tepinya tepat di batas saringan
            const lingkaran = L.circle([titik.lat, titik.lng], {
                radius: radiusKm * 1000,
                color: '#A87A14',
                weight: 2,
                fillColor: '#C8A253',
                fillOpacity: 0.12,
                interactive: false,
            }).addTo(peta);

            const b = lingkaran.getBounds();
            batas.extend(b);

            // di tepi bawah: tepi atasnya tertutup tombol lokasi di layar ponsel
            L.marker([b.getSouth(), titik.lng], {
                interactive: false,
                keyboard: false,
                icon: L.divIcon({
                    className: 'label-radius',
                    html: `<span>Radius ${radiusKm} km</span>`,
                    iconSize: [0, 0],
                }),
            }).addTo(peta);
        }
    }

    if (kotak) {
        const sudut = [[kotak.latMin, kotak.lngMin], [kotak.latMax, kotak.lngMax]];
        L.rectangle(sudut, {
            color: '#2563EB', weight: 1.5, dashArray: '6 5', fill: false, interactive: false,
        }).addTo(peta);
        batas.extend(sudut);
    }

    /** Garis lurus dari posisi pengguna ke gerai — jarak inilah yang dihitung. */
    function tarikGaris(g) {
        garis?.remove();
        garis = titik
            ? L.polyline([[titik.lat, titik.lng], [g.lat, g.lng]], {
                color: '#0F1419', weight: 2, dashArray: '5 6', interactive: false,
            }).addTo(peta)
            : null;
    }

    /**
     * Gerai di pusat kota hanya berjarak ratusan meter, jadi saat radius 10 km
     * terlihat utuh penandanya bertumpuk. Yang berdempetan diwakili satu
     * penanda dengan tanda "+4"; sisanya muncul begitu peta diperbesar.
     */
    function kelompokkan(utama = terbuka) {
        const wakil = [];
        anggota = [];

        gerai.map((_, i) => i)
            .sort((a, b) => (b === utama) - (a === utama) || a - b)
            .forEach((i) => {
                if (! gerai[i].gambar) return;

                const p = peta.latLngToLayerPoint(pin[i].getLatLng());
                const w = wakil.find((x) => x.p.distanceTo(p) < 46);

                w ? anggota[w.i].push(i) : (wakil.push({ i, p }), anggota[i] = []);
                pin[i].getElement()?.classList.toggle('tersembunyi', Boolean(w));
            });

        wakil.forEach(({ i }) => {
            const elemen = pin[i].getElement();
            if (! elemen) return;

            const lain = anggota[i].length;
            lain ? elemen.dataset.lain = `+${lain}` : delete elemen.dataset.lain;
            elemen.setAttribute('aria-label', gerai[i].nama + (lain ? ` dan ${lain} gerai lain di dekatnya` : ''));
        });
    }

    function buka(i) {
        if (anggota[i]?.length && peta.getZoom() < 17) {
            const semua = [i, ...anggota[i]].map((k) => pin[k].getLatLng());
            peta.closePopup();
            peta.fitBounds(L.latLngBounds(semua), { padding: [70, 70], maxZoom: 17 });
            return;
        }

        pin[i].openPopup();
    }

    gerai.forEach((g, i) => {
        const judul = g.status ? `${g.nama} — ${g.status}` : g.nama;

        pin[i] = L.marker([g.lat, g.lng], {
            icon: g.gambar ? ikonGambar(g) : ikonBulat(g, i),
            title: judul, alt: judul, riseOnHover: true,
        })
            .addTo(peta)
            .bindPopup(isiPopup(g), g.gambar
                ? { className: 'popup-gerai', closeButton: false, minWidth: 236, maxWidth: 236 }
                : {})
            // klik ditangani sendiri: penanda yang mewakili beberapa gerai
            // harus memperbesar peta dulu, bukan langsung membuka satu kartu
            .off('click keypress')
            .on('click', () => buka(i))
            .on('keypress', (e) => { if (e.originalEvent.key === 'Enter') buka(i); })
            .on('popupopen', () => {
                terbuka = i;
                pin[i].getElement()?.classList.add('terpilih');
                if (g.gambar) tarikGaris(g);
                onPilih?.(i);
            })
            .on('popupclose', () => {
                terbuka = null;
                pin[i].getElement()?.classList.remove('terpilih');
                garis?.remove();
                garis = null;
                onPilih?.(null);
            });

        batas.extend([g.lat, g.lng]);
    });

    const muat = () => {
        if (batas.isValid() && (gerai.length + (titik ? 1 : 0) > 1 || radiusKm)) {
            peta.fitBounds(batas, { padding: [28, 28], maxZoom: 15, animate: false });
        }
    };
    muat();
    kelompokkan();
    peta.on('zoomend', () => kelompokkan());

    return {
        sorot(lat, lng) {
            peta.setView([lat, lng], 16, { animate: true });
        },
        /** Buka kartu satu gerai di peta; petanya bergeser seperlunya. */
        pilih(i) {
            if (! pin[i]) return;
            if (peta.getZoom() < 15) peta.setView(pin[i].getLatLng(), 15, { animate: false });

            kelompokkan(i);
            pin[i].openPopup();
        },
        /** Tandai penanda tanpa membuka kartunya, mis. saat kartu daftar disorot. */
        tandai(i, nyala) {
            pin[i]?.getElement()?.classList.toggle('disorot', nyala);
            pin[i]?.setZIndexOffset(nyala ? 1000 : 0);
        },
        muat,
        ukurUlang: () => peta.invalidateSize(),
    };
}

window.petaHasil = petaHasil;

// app.js memulai Alpine lebih dulu, jadi komponen yang butuh peta menunggu
// sinyal ini alih-alih mengandalkan urutan pemuatan skrip.
window.dispatchEvent(new Event('peta:siap'));
