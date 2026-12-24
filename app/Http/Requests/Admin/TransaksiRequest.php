<?php

namespace App\Http\Requests\Admin;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pencatatan transaksi manual: pemasukan di luar booking, atau pengeluaran.
 */
class TransaksiRequest extends FormRequest
{
    /** Kategori yang ditawarkan untuk pemasukan di luar booking. */
    public const KATEGORI_PEMASUKAN = ['Penjualan Produk', 'Sewa Alat', 'Lainnya'];

    public function rules(): array
    {
        $kategori = $this->input('jenis') === 'pemasukan'
            ? self::KATEGORI_PEMASUKAN
            : Transaction::KATEGORI_PENGELUARAN;

        return [
            'jenis'     => ['required', Rule::in(['pemasukan', 'pengeluaran'])],
            'kategori'  => ['required', Rule::in($kategori)],
            'deskripsi' => ['required', 'string', 'max:255'],
            'nominal'   => ['required', 'integer', 'min:1000', 'max:999999999'],
            // tanggal boleh mundur untuk mencatat nota lama, tapi tidak ke depan
            'tanggal'   => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->toDateString()],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('nominal')) {
            $this->merge(['nominal' => (int) preg_replace('/\D/', '', (string) $this->input('nominal'))]);
        }
    }

    public function messages(): array
    {
        return [
            'jenis.required'            => 'Pilih dulu pemasukan atau pengeluaran.',
            'kategori.required'         => 'Pilih kategorinya.',
            'kategori.in'               => 'Kategori itu tidak tersedia untuk jenis transaksi ini.',
            'deskripsi.required'        => 'Tulis keterangan singkat, misalnya "Bayar listrik Desember".',
            'nominal.required'          => 'Isi nominalnya.',
            'nominal.min'               => 'Nominal minimal Rp 1.000.',
            'tanggal.before_or_equal'   => 'Tanggal tidak boleh melewati hari ini.',
        ];
    }

    public function transaksi(): array
    {
        return [
            'jenis'     => $this->input('jenis'),
            'kategori'  => $this->input('kategori'),
            'deskripsi' => $this->string('deskripsi')->trim()->value(),
            'nominal'   => $this->integer('nominal'),
            'tanggal'   => $this->input('tanggal'),
            'otomatis'  => false,
        ];
    }
}
