<?php

namespace App\Exports;

use App\Models\Barbershop;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Buku kas dalam satu berkas .xlsx: dua lembar, "Transaksi" dan "Laba Rugi".
 *
 * Nominal ditulis sebagai angka, bukan teks "Rp 45.000", supaya pemilik bisa
 * langsung menjumlah atau membuat pivot sendiri di Excel.
 */
class BukuKasExcel
{
    private const EMAS  = 'FFA87A14';
    private const KRIM  = 'FFF7F3EA';
    private const RUPIAH  = '_-"Rp" * #,##0_-;-"Rp" * #,##0_-;_-"Rp" * "-"_-';
    private const TANGGAL = 'dd mmm yyyy';

    public function __construct(
        private Barbershop $gerai,
        private string $periode,
        private Collection $transaksi,
        private array $labaRugi,
    ) {}

    public function unduh(string $namaBerkas): StreamedResponse
    {
        $buku = new Spreadsheet;
        $buku->getProperties()
            ->setCreator('BarberGo')
            ->setTitle('Buku Kas '.$this->gerai->nama)
            ->setDescription('Periode '.$this->periode);

        $this->lembarTransaksi($buku->getActiveSheet());
        $this->lembarLabaRugi($buku->createSheet());
        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, $namaBerkas, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function lembarTransaksi($lembar): void
    {
        $lembar->setTitle('Transaksi');

        $this->judul($lembar, 'BUKU KAS — '.$this->gerai->nama, 'F');

        $kepala = ['Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Sumber', 'Nominal'];
        $lembar->fromArray($kepala, null, 'A4');
        $this->gayaKepala($lembar, 'A4:F4');

        $baris = 5;

        foreach ($this->transaksi as $t) {
            $lembar->fromArray([
                // nilai tanggal asli, bukan teks: pemilik bisa mengurutkan
                // dan menyaring per bulan di Excel
                TanggalExcel::PHPToExcel($t->tanggal),
                ucfirst($t->jenis),
                $t->kategori,
                $t->deskripsi,
                $t->otomatis ? 'Otomatis' : 'Manual',
                // pemasukan positif, pengeluaran negatif: satu kolom bisa dijumlah
                $t->jenis === 'pemasukan' ? $t->nominal : -$t->nominal,
            ], null, 'A'.$baris);

            $baris++;
        }

        $akhir = $baris - 1;

        if ($this->transaksi->isEmpty()) {
            $lembar->setCellValue('A5', 'Tidak ada transaksi pada periode ini.');
            $lembar->mergeCells('A5:F5');
            $akhir = 5;
        } else {
            $lembar->getStyle("A5:A{$akhir}")->getNumberFormat()->setFormatCode(self::TANGGAL);
            $lembar->getStyle("F5:F{$akhir}")->getNumberFormat()->setFormatCode(self::RUPIAH);

            $lembar->setCellValue('E'.($akhir + 2), 'Saldo periode');
            $lembar->setCellValue('F'.($akhir + 2), "=SUM(F5:F{$akhir})");
            $lembar->getStyle('E'.($akhir + 2).':F'.($akhir + 2))->getFont()->setBold(true);
            $lembar->getStyle('F'.($akhir + 2))->getNumberFormat()->setFormatCode(self::RUPIAH);
        }

        $lembar->getStyle("A4:F{$akhir}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE4DCCB');

        foreach (['A' => 14, 'B' => 14, 'C' => 22, 'D' => 48, 'E' => 11, 'F' => 16] as $kolom => $lebar) {
            $lembar->getColumnDimension($kolom)->setWidth($lebar);
        }

        $lembar->freezePane('A5');
        $lembar->setAutoFilter("A4:F{$akhir}");
    }

    private function lembarLabaRugi($lembar): void
    {
        $lembar->setTitle('Laba Rugi');

        $this->judul($lembar, 'LAPORAN LABA RUGI — '.$this->gerai->nama, 'D');

        $baris = 4;

        $bagian = function (string $nama, $data, int $total) use ($lembar, &$baris) {
            $lembar->setCellValue('A'.$baris, $nama);
            $lembar->getStyle('A'.$baris)->getFont()->setBold(true);
            $baris++;

            $lembar->fromArray(['Kategori', 'Jumlah transaksi', 'Nominal', 'Porsi'], null, 'A'.$baris);
            $this->gayaKepala($lembar, "A{$baris}:D{$baris}");
            $baris++;

            foreach ($data as $d) {
                $lembar->fromArray([$d->kategori, $d->jumlah, $d->total, $d->persen / 100], null, 'A'.$baris);
                $lembar->getStyle('C'.$baris)->getNumberFormat()->setFormatCode(self::RUPIAH);
                $lembar->getStyle('D'.$baris)->getNumberFormat()->setFormatCode('0.0%');
                $baris++;
            }

            $lembar->fromArray(['Total '.strtolower($nama), '', $total, ''], null, 'A'.$baris);
            $lembar->getStyle("A{$baris}:D{$baris}")->getFont()->setBold(true);
            $lembar->getStyle('C'.$baris)->getNumberFormat()->setFormatCode(self::RUPIAH);
            $baris += 2;
        };

        $bagian('PENDAPATAN', $this->labaRugi['pendapatan'], $this->labaRugi['totalPendapatan']);
        $bagian('BEBAN', $this->labaRugi['beban'], $this->labaRugi['totalBeban']);

        $lembar->setCellValue('A'.$baris, 'LABA BERSIH');
        $lembar->setCellValue('C'.$baris, $this->labaRugi['laba']);
        $lembar->getStyle("A{$baris}:D{$baris}")->getFont()->setBold(true)->setSize(12);
        $lembar->getStyle('C'.$baris)->getNumberFormat()->setFormatCode(self::RUPIAH);
        $lembar->getStyle("A{$baris}:D{$baris}")->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::KRIM);

        if ($this->labaRugi['margin'] !== null) {
            $baris++;
            $lembar->setCellValue('A'.$baris, 'Margin laba');
            $lembar->setCellValue('C'.$baris, $this->labaRugi['margin'] / 100);
            $lembar->getStyle('C'.$baris)->getNumberFormat()->setFormatCode('0.0%');
        }

        foreach (['A' => 32, 'B' => 18, 'C' => 18, 'D' => 10] as $kolom => $lebar) {
            $lembar->getColumnDimension($kolom)->setWidth($lebar);
        }
    }

    private function judul($lembar, string $teks, string $kolomAkhir): void
    {
        $lembar->setCellValue('A1', $teks);
        $lembar->mergeCells("A1:{$kolomAkhir}1");
        $lembar->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $lembar->setCellValue('A2', 'Periode '.$this->periode.'  ·  dicetak '.tanggal_id(now(), 'j F Y, H.i'));
        $lembar->mergeCells("A2:{$kolomAkhir}2");
        $lembar->getStyle('A2')->getFont()->getColor()->setARGB('FF6B6257');
    }

    private function gayaKepala($lembar, string $rentang): void
    {
        $gaya = $lembar->getStyle($rentang);
        $gaya->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::EMAS);
        $gaya->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }
}
