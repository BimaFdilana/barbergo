<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\KapsterController;
use App\Http\Controllers\Admin\LayananController;
use App\Http\Controllers\Admin\KeuanganController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Super\DashboardController as SuperDashboardController;
use App\Http\Controllers\Super\MitraController;
use App\Http\Controllers\Super\PenggunaController;
use App\Http\Controllers\Super\PetaController;
use App\Http\Controllers\Admin\ValidasiTiketController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PartnerRegisterController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BarbershopController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Developer\HaversineController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/
Route::get('/',        [PageController::class, 'home'])->name('home');
Route::get('/tentang', [PageController::class, 'tentang'])->name('tentang');

// pencarian terbuka untuk umum — pengguna baru boleh lihat dulu sebelum daftar
Route::get('/cari', SearchController::class)->name('cari');

// profil gerai — pemesanan slot dipasang pada Fase 5
Route::get('/gerai/{gerai}', [BarbershopController::class, 'show'])->name('gerai.show');

/*
|--------------------------------------------------------------------------
| Tamu: masuk & daftar
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk',  [LoginController::class, 'create'])->name('masuk');
    Route::post('/masuk', [LoginController::class, 'store']);

    Route::get('/daftar',  [RegisterController::class, 'create'])->name('daftar');
    Route::post('/daftar', [RegisterController::class, 'store']);

    Route::get('/daftar-mitra',  [PartnerRegisterController::class, 'create'])->name('mitra.daftar');
    Route::post('/daftar-mitra', [PartnerRegisterController::class, 'store']);
});

Route::post('/keluar', [LoginController::class, 'destroy'])
    ->middleware('auth')->name('keluar');

/*
|--------------------------------------------------------------------------
| Pelanggan
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/beranda', [CustomerController::class, 'beranda'])->name('beranda');
    Route::get('/booking', [CustomerController::class, 'booking'])->name('booking.index');

    // pemesanan slot di satu gerai
    Route::get('/gerai/{gerai}/booking',  [BookingController::class, 'create'])->name('booking.create');
    Route::post('/gerai/{gerai}/booking', [BookingController::class, 'store'])->name('booking.store');

    Route::post('/booking/{booking}/batal', [BookingController::class, 'batal'])->name('booking.batal');

    Route::get('/booking/{booking}/ulasan',  [ReviewController::class, 'create'])->name('ulasan.create');
    Route::post('/booking/{booking}/ulasan', [ReviewController::class, 'store'])->name('ulasan.store');
});

// tiket bisa dibuka pemesan maupun pemilik gerai, jadi di luar grup pelanggan
Route::get('/tiket/{kode}', [BookingController::class, 'tiket'])
    ->middleware('auth')->name('tiket');

/*
|--------------------------------------------------------------------------
| Panel mitra (admin barbershop)
|--------------------------------------------------------------------------
*/
// hanya pemilik gerai: seluruh halaman di sini bertumpu pada
// auth()->user()->barbershop, yang tidak dimiliki super admin
Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'role:owner'])
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::post('/validasi', [ValidasiTiketController::class, 'cari'])->name('validasi');
        Route::post('/validasi/{booking}/selesai', [ValidasiTiketController::class, 'selesai'])
            ->name('validasi.selesai');

        // Layanan
        Route::resource('layanan', LayananController::class)->except('show');
        Route::patch('/layanan/{layanan}/aktif', [LayananController::class, 'aktif'])
            ->name('layanan.aktif');

        // Kapster
        Route::resource('kapster', KapsterController::class)->except('show');
        Route::patch('/kapster/{kapster}/aktif', [KapsterController::class, 'aktif'])
            ->name('kapster.aktif');

        // Jam operasional & hari libur
        Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal');
        Route::put('/jadwal', [JadwalController::class, 'update'])->name('jadwal.update');
        Route::post('/jadwal/libur', [JadwalController::class, 'simpanLibur'])->name('jadwal.libur');
        Route::delete('/jadwal/libur/{libur}', [JadwalController::class, 'hapusLibur'])
            ->name('jadwal.libur.hapus');

        // Keuangan — laporan didaftarkan lebih dulu supaya "laporan" tidak
        // tertangkap sebagai {transaksi}
        Route::get('/keuangan/laporan', [LaporanController::class, 'index'])->name('keuangan.laporan');
        Route::get('/keuangan/laporan/pdf', [LaporanController::class, 'pdf'])->name('keuangan.laporan.pdf');
        Route::get('/keuangan/laporan/excel', [LaporanController::class, 'excel'])->name('keuangan.laporan.excel');

        Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan');
        Route::get('/keuangan/baru', [KeuanganController::class, 'create'])->name('keuangan.create');
        Route::post('/keuangan', [KeuanganController::class, 'store'])->name('keuangan.store');
        Route::get('/keuangan/{transaksi}/ubah', [KeuanganController::class, 'edit'])->name('keuangan.edit');
        Route::put('/keuangan/{transaksi}', [KeuanganController::class, 'update'])->name('keuangan.update');
        Route::delete('/keuangan/{transaksi}', [KeuanganController::class, 'destroy'])->name('keuangan.destroy');

        // Booking
        Route::get('/booking', [AdminBookingController::class, 'index'])->name('booking');
        Route::patch('/booking/{booking}/status', [AdminBookingController::class, 'status'])
            ->name('booking.status');
    });

/*
|--------------------------------------------------------------------------
| Panel super admin (pengelola platform)
|--------------------------------------------------------------------------
*/
Route::prefix('super')->name('super.')
    ->middleware(['auth', 'role:superadmin'])
    ->group(function () {
        Route::get('/', SuperDashboardController::class)->name('dashboard');

        Route::get('/mitra', [MitraController::class, 'index'])->name('mitra');
        Route::get('/mitra/{mitra}', [MitraController::class, 'show'])->name('mitra.show');
        Route::patch('/mitra/{mitra}/status', [MitraController::class, 'status'])->name('mitra.status');

        Route::get('/peta', PetaController::class)->name('peta');
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
    });

/*
|--------------------------------------------------------------------------
| Panel developer (rincian Algoritma Haversine)
|--------------------------------------------------------------------------
*/
Route::prefix('developer')->name('dev.')
    ->middleware(['auth', 'role:developer'])
    ->group(function () {
        Route::get('/', [HaversineController::class, 'index'])->name('haversine');
        Route::get('/validasi', [HaversineController::class, 'validasi'])->name('validasi');
    });
