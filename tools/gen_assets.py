#!/usr/bin/env python3
"""Generator aset SVG untuk platform BarberGo.
Jalankan: python3 tools/gen_assets.py
"""
import os, textwrap

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
A = lambda *p: os.path.join(ROOT, "public", "assets", *p)

INK, INK2, GOLD, GOLD_L, CREAM = "#0F1419", "#1F2A36", "#C8A253", "#EBD6A8", "#F6F1E8"

# ---------------------------------------------------------------- glyphs 24x24
G = {
"scissors": '<line x1="19" y1="3.5" x2="8.4" y2="14.1"/><line x1="13.9" y1="13.9" x2="19" y2="19"/>'
            '<line x1="8.4" y1="8.4" x2="11.6" y2="11.6"/><circle cx="6" cy="6" r="2.8"/><circle cx="6" cy="17" r="2.8"/>',
"crown":    '<path d="M3 18 L4.6 7.5 L9 12.5 L12 5.5 L15 12.5 L19.4 7.5 L21 18 Z"/><line x1="4" y1="20.5" x2="20" y2="20.5"/>',
"razor":    '<path d="M3.2 19.6 L12 10.8 L14.2 13 L5.4 21.8 Z" transform="translate(0 -2)"/>'
            '<line x1="13.5" y1="9.8" x2="21" y2="2.4"/><circle cx="21.2" cy="2.2" r="1.4"/>',
"spray":    '<rect x="7" y="10" width="8.5" height="11.5" rx="2.2"/><path d="M9.6 10 V6.6 h4 V10"/>'
            '<line x1="14" y1="4.5" x2="18.6" y2="4.5"/><line x1="15.2" y1="7" x2="20" y2="7"/><line x1="14.6" y1="2" x2="19.4" y2="2"/>',
"droplet":  '<path d="M12 2.6 C12 2.6 5 10.6 5 15 a7 7 0 0 0 14 0 C19 10.6 12 2.6 12 2.6 Z"/>'
            '<path d="M9.2 15.6 a2.8 2.8 0 0 0 2.8 2.8" stroke-opacity=".55"/>',
"shower":   '<path d="M4.5 10.5 h15 a7.5 7.5 0 0 0 -15 0 Z"/><line x1="12" y1="3" x2="12" y2="1.6"/>'
            '<line x1="7.5" y1="14" x2="7.5" y2="17"/><line x1="12" y1="14.5" x2="12" y2="19.5"/>'
            '<line x1="16.5" y1="14" x2="16.5" y2="17"/>',
"star":     '<path d="M12 2.4 L14.7 8.2 L21 9.1 L16.5 13.5 L17.6 19.8 L12 16.8 L6.4 19.8 L7.5 13.5 L3 9.1 L9.3 8.2 Z"/>',
"jar":      '<rect x="5" y="8.5" width="14" height="12.5" rx="2.6"/><path d="M7.6 8.5 V5.4 h8.8 V8.5"/>'
            '<line x1="5" y1="12.6" x2="19" y2="12.6" stroke-opacity=".5"/>',
"comb":     '<rect x="3" y="6" width="18" height="4.4" rx="1.6"/><line x1="6" y1="10.4" x2="6" y2="19"/>'
            '<line x1="10" y1="10.4" x2="10" y2="19"/><line x1="14" y1="10.4" x2="14" y2="19"/>'
            '<line x1="18" y1="10.4" x2="18" y2="19"/>',
"pin":      '<path d="M12 2.2 C8.3 2.2 5.3 5.2 5.3 8.9 C5.3 14 12 21.8 12 21.8 S18.7 14 18.7 8.9 C18.7 5.2 15.7 2.2 12 2.2 Z"/>'
            '<circle cx="12" cy="9" r="2.6"/>',
"chair":    '<path d="M5 9 h14 v6 a3 3 0 0 1 -3 3 h-8 a3 3 0 0 1 -3 -3 Z"/><path d="M7.5 9 V5.6 a2 2 0 0 1 2 -2 h5 a2 2 0 0 1 2 2 V9"/>'
            '<line x1="12" y1="18" x2="12" y2="21.4"/><line x1="8" y1="21.6" x2="16" y2="21.6"/>',
}

def glyph(name, color, sw=1.9, op=1.0):
    return (f'<g fill="none" stroke="{color}" stroke-width="{sw}" stroke-linecap="round" '
            f'stroke-linejoin="round" opacity="{op}">{G[name]}</g>')

def write(path, body):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w") as f:
        f.write(body.strip() + "\n")
    print("  +", os.path.relpath(path, ROOT))

def esc(s):
    return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")

# ---------------------------------------------------------------- 1. partner logos
PARTNERS = [
    ("disini-barber",  "DB", "Disini Barber",     "#1F4E79", "scissors"),
    ("razor-barber",   "RZ", "Razor Barbershop",  "#B3342B", "razor"),
    ("x-barbershop",   "X",  "XBarbershop",       "#0D7A6E", "comb"),
    ("mrcut-barber",   "MC", "MR.CUT Barbershop", "#6B3FA0", "crown"),
    ("hai-barber",     "HB", "Hai Barbershop",    "#A8651A", "chair"),
]

def partner_logo(slug, mono, name, color, gl):
    fs = 30 if len(mono) == 1 else 25
    return f'''
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" width="96" height="96" role="img" aria-label="{esc(name)}">
  <defs>
    <linearGradient id="g-{slug}" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{color}"/>
      <stop offset="1" stop-color="{INK}"/>
    </linearGradient>
  </defs>
  <circle cx="48" cy="48" r="48" fill="url(#g-{slug})"/>
  <circle cx="48" cy="48" r="42.5" fill="none" stroke="{GOLD}" stroke-opacity=".55" stroke-width="1.6"/>
  <g transform="translate(36 10) scale(1.0)">{glyph(gl, GOLD_L, 2.0, .95)}</g>
  <text x="48" y="72" text-anchor="middle" font-family="Poppins, Inter, Helvetica, Arial, sans-serif"
        font-size="{fs}" font-weight="700" letter-spacing="0.5" fill="{CREAM}">{mono}</text>
</svg>'''

print("Logo mitra:")
for p in PARTNERS:
    write(A("partners", f"{p[0]}.svg"), partner_logo(*p))

# ---------------------------------------------------------------- 2. service images
SERVICES = [
    ("regular-hair-cut", "Regular Hair Cut", "Potong rapi standar",   "scissors", "#A87A14"),
    ("premium-hair-cut", "Premium Hair Cut", "Potong + pijat + styling","crown",  "#9333EA"),
    ("cukur-jenggot",    "Cukur Jenggot",    "Rapikan brewok & kumis", "razor",   "#DC2626"),
    ("hair-coloring",    "Hair Coloring",    "Pewarnaan rambut",       "spray",   "#2563EB"),
    ("creambath",        "Creambath",        "Perawatan + pijat kepala","droplet","#0D9488"),
    ("hair-wash",        "Hair Wash",        "Cuci + blow kering",     "shower",  "#16A34A"),
    ("kids-hair-cut",    "Kids Hair Cut",    "Khusus anak-anak",       "star",    "#B45309"),
    ("pomade-styling",   "Pomade Styling",   "Tata rambut + pomade",   "jar",     "#6B3FA0"),
]

def service_card(slug, title, sub, gl, accent):
    return f'''
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 320" width="480" height="320" role="img" aria-label="{esc(title)}">
  <defs>
    <linearGradient id="sg-{slug}" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#232F3C"/><stop offset="1" stop-color="#0B0F14"/>
    </linearGradient>
    <radialGradient id="sr-{slug}" cx="0.75" cy="0.2" r="0.9">
      <stop offset="0" stop-color="{accent}" stop-opacity=".40"/>
      <stop offset="1" stop-color="{accent}" stop-opacity="0"/>
    </radialGradient>
    <clipPath id="sc-{slug}"><rect width="480" height="320" rx="20"/></clipPath>
  </defs>
  <g clip-path="url(#sc-{slug})">
    <rect width="480" height="320" fill="url(#sg-{slug})"/>
    <rect width="480" height="320" fill="url(#sr-{slug})"/>
    <g opacity=".07" stroke="{GOLD}" stroke-width="16">
      <line x1="-60" y1="340" x2="120" y2="-20"/><line x1="10" y1="340" x2="190" y2="-20"/>
      <line x1="80" y1="340" x2="260" y2="-20"/>
    </g>
    <circle cx="240" cy="132" r="68" fill="{accent}" fill-opacity=".14"/>
    <circle cx="240" cy="132" r="68" fill="none" stroke="{GOLD}" stroke-opacity=".3" stroke-width="1.5"/>
    <g transform="translate(204 96) scale(3.0)">{glyph(gl, GOLD_L, 1.45)}</g>
    <text x="240" y="248" text-anchor="middle" font-family="Poppins, Inter, Helvetica, Arial, sans-serif"
          font-size="27" font-weight="700" fill="{CREAM}">{esc(title)}</text>
    <text x="240" y="276" text-anchor="middle" font-family="Inter, Helvetica, Arial, sans-serif"
          font-size="15" font-weight="500" fill="#9AA8B8">{esc(sub)}</text>
  </g>
  <rect x="0.75" y="0.75" width="478.5" height="318.5" rx="19.25" fill="none" stroke="{GOLD}" stroke-opacity=".22" stroke-width="1.5"/>
</svg>'''

print("Gambar layanan:")
for s in SERVICES:
    write(A("services", f"{s[0]}.svg"), service_card(*s))

# ---------------------------------------------------------------- 3. avatars
AVATARS = [
    ("ahmad-fauzi","AF","#1F4E79"), ("budi-santoso","BS","#B3342B"),
    ("rizky-pratama","RP","#0D7A6E"), ("dedi-kurniawan","DK","#6B3FA0"),
    ("eko-saputra","ES","#A8651A"), ("fajar-nugroho","FN","#2F5D3A"),
    ("gilang-ramadhan","GR","#7A3B5D"), ("hendra-wijaya","HW","#3A4D8F"),
]

def avatar(slug, mono, color):
    return f'''
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80" width="80" height="80" role="img" aria-label="{mono}">
  <defs><linearGradient id="av-{slug}" x1="0" y1="0" x2="0.6" y2="1">
    <stop offset="0" stop-color="{color}"/><stop offset="1" stop-color="{INK}"/></linearGradient></defs>
  <circle cx="40" cy="40" r="40" fill="url(#av-{slug})"/>
  <text x="40" y="51.5" text-anchor="middle" font-family="Inter, Helvetica, Arial, sans-serif"
        font-size="29" font-weight="600" letter-spacing="0.5" fill="{CREAM}">{mono}</text>
</svg>'''

print("Avatar:")
for a in AVATARS:
    write(A("avatars", f"{a[0]}.svg"), avatar(*a))

# ---------------------------------------------------------------- 4. hero
hero = f'''
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 680" width="1200" height="680" role="img"
     aria-label="Ilustrasi: cari barbershop terdekat lalu booking online">
  <defs>
    <linearGradient id="hb" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#28364A"/><stop offset="0.55" stop-color="#141C26"/><stop offset="1" stop-color="#0B0F14"/>
    </linearGradient>
    <radialGradient id="hg" cx="0.22" cy="0.25" r="0.75">
      <stop offset="0" stop-color="{GOLD}" stop-opacity=".30"/><stop offset="1" stop-color="{GOLD}" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="hgold" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{GOLD_L}"/><stop offset="1" stop-color="#A87A14"/>
    </linearGradient>
    <clipPath id="hc"><rect width="1200" height="680" rx="28"/></clipPath>
  </defs>

  <g clip-path="url(#hc)">
    <rect width="1200" height="680" fill="url(#hb)"/>
    <rect width="1200" height="680" fill="url(#hg)"/>

    <!-- grid peta -->
    <g stroke="{GOLD}" stroke-opacity=".10" stroke-width="1">
      {''.join(f'<line x1="{x}" y1="0" x2="{x}" y2="680"/>' for x in range(0, 1201, 60))}
      {''.join(f'<line x1="0" y1="{y}" x2="1200" y2="{y}"/>' for y in range(0, 681, 60))}
    </g>
    <!-- jalan -->
    <g stroke="{GOLD}" stroke-opacity=".16" stroke-width="12" stroke-linecap="round">
      <path d="M-20 420 C 220 380 320 520 560 470 S 900 330 1230 390" fill="none"/>
      <path d="M180 -20 C 220 180 120 300 260 480 S 420 640 460 720" fill="none"/>
    </g>

    <!-- radius pencarian -->
    <g>
      <circle cx="330" cy="408" r="230" fill="{GOLD}" fill-opacity=".05"/>
      <circle cx="330" cy="408" r="230" fill="none" stroke="{GOLD}" stroke-opacity=".28" stroke-width="1.6" stroke-dasharray="7 9"/>
      <circle cx="330" cy="408" r="150" fill="none" stroke="{GOLD}" stroke-opacity=".22" stroke-width="1.4" stroke-dasharray="5 8"/>
      <circle cx="330" cy="408" r="74"  fill="none" stroke="{GOLD}" stroke-opacity=".18" stroke-width="1.2" stroke-dasharray="4 7"/>
      <circle cx="330" cy="408" r="11" fill="#4A86E8"/>
      <circle cx="330" cy="408" r="20" fill="none" stroke="#4A86E8" stroke-opacity=".6" stroke-width="2.5"/>
      <text x="330" y="462" text-anchor="middle" font-family="Inter, Helvetica, Arial, sans-serif"
            font-size="15" font-weight="600" fill="#9AA8B8">Posisi kamu</text>
    </g>

    <!-- garis ke mitra + pin -->
    <g stroke="{GOLD}" stroke-opacity=".45" stroke-width="1.6" stroke-dasharray="4 6">
      <line x1="330" y1="408" x2="516" y2="300"/>
      <line x1="330" y1="408" x2="208" y2="238"/>
      <line x1="330" y1="408" x2="486" y2="556"/>
    </g>
    <g>
      <g transform="translate(494 262) scale(1.9)">{glyph("pin", GOLD_L, 1.8)}</g>
      <g transform="translate(186 200) scale(1.9)">{glyph("pin", GOLD_L, 1.8)}</g>
      <g transform="translate(464 518) scale(1.9)">{glyph("pin", GOLD_L, 1.8)}</g>
    </g>
    <g font-family="Inter, Helvetica, Arial, sans-serif" font-size="14" font-weight="600" fill="{CREAM}">
      <rect x="546" y="268" width="104" height="30" rx="15" fill="#0B0F14" fill-opacity=".8" stroke="{GOLD}" stroke-opacity=".35"/>
      <text x="598" y="288" text-anchor="middle">4,26 km</text>
      <rect x="238" y="206" width="104" height="30" rx="15" fill="#0B0F14" fill-opacity=".8" stroke="{GOLD}" stroke-opacity=".35"/>
      <text x="290" y="226" text-anchor="middle">4,46 km</text>
      <rect x="516" y="524" width="104" height="30" rx="15" fill="#0B0F14" fill-opacity=".8" stroke="{GOLD}" stroke-opacity=".35"/>
      <text x="568" y="544" text-anchor="middle">4,81 km</text>
    </g>

    <!-- kartu booking -->
    <g transform="translate(758 148)">
      <rect width="352" height="396" rx="22" fill="#0F1620" fill-opacity=".94" stroke="{GOLD}" stroke-opacity=".3"/>
      <g transform="translate(26 26)">
        <rect width="58" height="58" rx="15" fill="{GOLD}" fill-opacity=".14"/>
        <g transform="translate(15 15) scale(1.17)">{glyph("scissors", GOLD_L, 2.0)}</g>
      </g>
      <text x="100" y="52" font-family="Poppins, Inter, Helvetica, Arial, sans-serif" font-size="21"
            font-weight="700" fill="{CREAM}">Razor Barbershop</text>
      <text x="100" y="74" font-family="Inter, Helvetica, Arial, sans-serif" font-size="14"
            fill="#9AA8B8">Jl. Hangtuah · Buka 09.00</text>

      <line x1="26" y1="110" x2="326" y2="110" stroke="{GOLD}" stroke-opacity=".16"/>

      <g font-family="Inter, Helvetica, Arial, sans-serif">
        <text x="26" y="142" font-size="13" font-weight="600" letter-spacing="1.4" fill="#6B7A8B">LAYANAN</text>
        <rect x="26" y="154" width="300" height="52" rx="12" fill="{GOLD}" fill-opacity=".10" stroke="{GOLD}" stroke-opacity=".4"/>
        <text x="44" y="177" font-size="16" font-weight="600" fill="{CREAM}">Premium Hair Cut</text>
        <text x="44" y="196" font-size="13" fill="#9AA8B8">45 menit</text>
        <text x="308" y="186" font-size="16" font-weight="700" text-anchor="end" fill="{GOLD_L}">Rp 50.000</text>

        <text x="26" y="238" font-size="13" font-weight="600" letter-spacing="1.4" fill="#6B7A8B">PILIH JAM</text>
      </g>
      <g font-family="Inter, Helvetica, Arial, sans-serif" font-size="14" font-weight="600">
        <rect x="26"  y="250" width="88" height="38" rx="10" fill="#1C2733" stroke="{GOLD}" stroke-opacity=".2"/>
        <text x="70"  y="274" text-anchor="middle" fill="#9AA8B8">13.00</text>
        <rect x="132" y="250" width="88" height="38" rx="10" fill="{GOLD}" stroke="{GOLD}"/>
        <text x="176" y="274" text-anchor="middle" fill="#0B0F14">14.00</text>
        <rect x="238" y="250" width="88" height="38" rx="10" fill="#1C2733" stroke="{GOLD}" stroke-opacity=".2"/>
        <text x="282" y="274" text-anchor="middle" fill="#9AA8B8">15.00</text>
      </g>

      <rect x="26" y="312" width="300" height="54" rx="14" fill="url(#hgold)"/>
      <text x="176" y="346" text-anchor="middle" font-family="Poppins, Inter, Helvetica, Arial, sans-serif"
            font-size="18" font-weight="700" fill="#0B0F14">Booking Sekarang</text>
    </g>
  </g>
  <rect x="1" y="1" width="1198" height="678" rx="27" fill="none" stroke="{GOLD}" stroke-opacity=".25" stroke-width="2"/>
</svg>'''
print("Hero:")
write(A("hero", "hero-booking.svg"), hero)

# ---------------------------------------------------------------- 5. barber pole pattern
pole = f'''
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" width="40" height="40">
  <defs><pattern id="pole" width="40" height="40" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
    <rect width="40" height="40" fill="{INK}"/>
    <rect width="13" height="40" fill="{GOLD}" fill-opacity=".18"/>
    <rect x="20" width="13" height="40" fill="#B3342B" fill-opacity=".14"/>
  </pattern></defs>
  <rect width="40" height="40" fill="url(#pole)"/>
</svg>'''
write(A("brand", "pattern-barber-pole.svg"), pole)

print("\nSelesai.")
