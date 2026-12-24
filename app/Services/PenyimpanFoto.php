<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan foto unggahan mitra ke disk publik.
 *
 * Aset bawaan (assets/…) dan foto unggahan (storage/…) hidup berdampingan:
 * keduanya dipanggil lewat asset(), tapi hanya yang di bawah storage/ yang
 * boleh dihapus — menghapus aset bawaan akan merusak gerai lain.
 */
class PenyimpanFoto
{
    private const PREFIKS = 'storage/';

    /**
     * Simpan berkas baru dan hapus yang lama bila ada.
     *
     * @return string Jalur relatif siap pakai untuk asset(), misalnya
     *                "storage/layanan/abc123.jpg".
     */
    public function simpan(UploadedFile $berkas, string $folder, ?string $lama = null): string
    {
        $nama = Str::random(24).'.'.($berkas->extension() ?: 'jpg');

        $berkas->storeAs($folder, $nama, 'public');
        $this->hapus($lama);

        return self::PREFIKS.$folder.'/'.$nama;
    }

    /** Hapus foto unggahan; aset bawaan dibiarkan. */
    public function hapus(?string $jalur): void
    {
        if (! $jalur || ! str_starts_with($jalur, self::PREFIKS)) {
            return;
        }

        Storage::disk('public')->delete(Str::after($jalur, self::PREFIKS));
    }
}
