<?php

namespace App\Http\Controllers\Developer;

use App\Http\Controllers\Controller;
use App\Http\Requests\CariBarbershopRequest;
use App\Models\Barbershop;
use App\Services\HaversineService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Panel developer: membuka seluruh isi perhitungan Haversine.
 *
 * Halaman pencarian hanya menampilkan jarak akhirnya. Di sini titik asal dan
 * radius bisa diganti-ganti, lalu setiap nilai antara, hasil saringan kotak
 * pembatas, dan perbandingan SQL dengan PHP diperlihatkan apa adanya.
 */
class HaversineController extends Controller
{
    /** Titik acuan Tabel 3.3 proposal: Politeknik Negeri Bengkalis. */
    public const ACUAN = ['lat' => 1.458821, 'lng' => 102.150890];

    /**
     * Koordinat gerai dan jarak hasil hitung manual pada Tabel 3.3 proposal.
     * Ditulis tetap, bukan dibaca dari database: pembuktiannya tidak boleh
     * berubah hanya karena pemilik memindahkan titik gerainya.
     */
    private const TABEL_PROPOSAL = [
        ['Razor Barbershop Bengkalis', 1.469864, 102.114166, 4.262],
        ['MR.CUT Barbershop',          1.471068, 102.112609, 4.464],
        ['Disini Barber Bengkalis',    1.479281, 102.112745, 4.808],
        ['XBarbershop',                1.476143, 102.106441, 5.269],
        ['Hai Barbershop Bengkalis',   1.471681, 102.104399, 5.307],
    ];

    public function __construct(private readonly HaversineService $haversine) {}

    public function index(Request $request): View
    {
        $data = $request->validate([
            'lat'    => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng'    => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
            'gerai'  => ['nullable', 'string', 'max:120'],
        ], [], ['lat' => 'lintang', 'lng' => 'bujur']);

        $titik = [
            'lat' => (float) ($data['lat'] ?? self::ACUAN['lat']),
            'lng' => (float) ($data['lng'] ?? self::ACUAN['lng']),
        ];
        $radius = (float) ($data['radius'] ?? 5);
        $kotak  = $this->haversine->kotakPembatas($titik['lat'], $titik['lng'], $radius);

        $pencarian = Barbershop::aktif()->nearest($titik['lat'], $titik['lng'], $radius);
        $lolos     = (clone $pencarian)->pluck('id');
        $hasil     = $this->hitungSemua($titik, $kotak, $lolos);

        return view('developer.haversine', [
            'titik'         => $titik,
            'radius'        => $radius,
            'kotak'         => $kotak,
            'hasil'         => $hasil,
            'pilih'         => $hasil->firstWhere('gerai.slug', $data['gerai'] ?? null) ?? $hasil->first(),
            'sql'           => $this->rapikan($pencarian->toRawSql()),
            'pilihanRadius' => CariBarbershopRequest::RADIUS,
            'acuan'         => self::ACUAN,
        ]);
    }

    public function validasi(): View
    {
        $baris = collect(self::TABEL_PROPOSAL)->map(function (array $g) {
            [$nama, $lat, $lng, $manual] = $g;
            $sistem = $this->haversine->jarak(self::ACUAN['lat'], self::ACUAN['lng'], $lat, $lng);

            return [
                'nama'    => $nama, 'lat' => $lat, 'lng' => $lng,
                'manual'  => $manual,
                'sistem'  => $sistem,
                'selisih' => abs($sistem - $manual) * 1000,
                'persen'  => abs($sistem - $manual) / $manual * 100,
            ];
        });

        return view('developer.validasi', ['baris' => $baris, 'acuan' => self::ACUAN]);
    }

    /**
     * Semua gerai aktif, termasuk yang di luar radius: justru yang tersaring
     * keluar yang perlu bisa diperiksa alasannya.
     *
     * @return Collection<int, array{gerai: Barbershop, langkah: array, dalamKotak: bool, dalamRadius: bool, selisih: float}>
     */
    private function hitungSemua(array $titik, array $kotak, Collection $lolos): Collection
    {
        return Barbershop::aktif()->nearest($titik['lat'], $titik['lng'])->get()
            ->map(function (Barbershop $b) use ($titik, $kotak, $lolos) {
                $langkah = $this->haversine->langkah($titik['lat'], $titik['lng'], $b->lat, $b->lng);

                return [
                    'gerai'       => $b,
                    'langkah'     => $langkah,
                    'dalamKotak'  => $b->lat >= $kotak['latMin'] && $b->lat <= $kotak['latMax']
                                  && $b->lng >= $kotak['lngMin'] && $b->lng <= $kotak['lngMax'],
                    // diambil dari hasil kueri pencarian yang sebenarnya, bukan
                    // dihitung ulang di sini
                    'dalamRadius' => $lolos->contains($b->id),
                    'selisih'     => abs((float) $b->jarak_km - $langkah['d']),
                ];
            });
    }

    /** Pecah kueri per klausa supaya terbaca. */
    private function rapikan(string $sql): string
    {
        $sql = trim(preg_replace('/\s+/', ' ', $sql));

        return preg_replace('/ (from|where|and (?=`)|having|order by) ?/i', "\n$1 ", $sql);
    }
}
