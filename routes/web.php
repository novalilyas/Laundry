<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerApprovalController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\MidtransPaymentController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PelangganDashboardController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\StaffApprovalController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Klean Glass Laundry
|--------------------------------------------------------------------------
| Strict Role-Based Architecture (MVC & PTM 12-16 compliant)
*/

// --- Public Routes ---
Route::get('/', function () {
    return redirect()->route('tracking.index');
});

Route::get('/cek-status', [TrackingController::class, 'index'])->name('tracking.index');
Route::get('/nota/{kode_invoice}', [TrackingController::class, 'notaPublic'])->name('nota.public');

// --- Guest Authentication Routes ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/karyawan/login', [AuthController::class, 'showEmployeeLogin'])->name('karyawan.login');
    Route::post('/karyawan/login', [AuthController::class, 'employeeLogin'])->name('karyawan.login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
    Route::get('/verifikasi-email', [AuthController::class, 'showOtp'])->name('otp.show');
    Route::post('/verifikasi-email', [AuthController::class, 'verifyOtp'])->middleware('throttle:5,1')->name('otp.verify');
    Route::post('/verifikasi-email/kirim-ulang', [AuthController::class, 'resendOtp'])->middleware('throttle:3,1')->name('otp.resend');
});

// Pendaftaran karyawan publik ditutup total (404 untuk GET & POST)
Route::match(['get', 'post'], '/karyawan/register', static function () {
    return response()->view('errors.404', [], 404);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// --- Midtrans Gateway Endpoints (Authorized for Owner, Kasir, or owning Pelanggan) ---
Route::prefix('pembayaran/midtrans')->name('midtrans.')->middleware('auth')->group(function () {
    Route::post('/transaksi/{transaction}/initiate', [MidtransPaymentController::class, 'initiate'])
        ->middleware('throttle:30,1')
        ->name('initiate');
    Route::get('/attempt/{attempt}/status', [MidtransPaymentController::class, 'status'])
        ->middleware('throttle:60,1')
        ->name('status');
});

// Endpoint JSON khusus Owner untuk polling daftar persetujuan (403 bagi non-Owner & tamu)
Route::get('/owner/pendaftar-karyawan/data', [StaffApprovalController::class, 'data'])
    ->name('owner.staff-applications.data');

// --- 1. Role: OWNER (Fokus Keuangan, Layanan, Karyawan) ---
Route::prefix('owner')->name('owner.')->middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/pendaftar-karyawan', [StaffApprovalController::class, 'index'])->name('staff-applications.index');
    Route::patch('/pendaftar-karyawan/{user}', [StaffApprovalController::class, 'update'])->name('staff-applications.update');
    Route::patch('/pendaftar-pelanggan/{user}', [CustomerApprovalController::class, 'update'])->name('customer-applications.update');
    Route::get('/dashboard', [OwnerController::class, 'dashboard'])->name('dashboard');

    // CRUD Karyawan (Kasir & Petugas)
    Route::get('/karyawan', [OwnerController::class, 'karyawanIndex'])->name('karyawan.index');
    Route::post('/karyawan', [OwnerController::class, 'karyawanStore'])->name('karyawan.store');
    Route::put('/karyawan/{user}', [OwnerController::class, 'karyawanUpdate'])->name('karyawan.update');
    Route::delete('/karyawan/{user}', [OwnerController::class, 'karyawanDestroy'])->name('karyawan.destroy');

    // CRUD Master Data Layanan & Paket
    Route::get('/layanan', [LayananController::class, 'index'])->name('layanan.index');
    Route::post('/layanan', [LayananController::class, 'storeService'])->name('layanan.store');
    Route::put('/layanan/{service}', [LayananController::class, 'updateService'])->name('layanan.update');
    Route::delete('/layanan/{service}', [LayananController::class, 'destroyService'])->name('layanan.destroy');
    Route::put('/layanan/multiplier/{multiplier}', [LayananController::class, 'updateMultiplier'])->name('layanan.multiplier.update');
    Route::post('/layanan/addon', [LayananController::class, 'storeAddon'])->name('layanan.addon.store');
    Route::put('/layanan/addon/{addon}', [LayananController::class, 'updateAddon'])->name('layanan.addon.update');
    Route::delete('/layanan/addon/{addon}', [LayananController::class, 'destroyAddon'])->name('layanan.addon.destroy');

    // Laporan Keuangan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export-csv', [LaporanController::class, 'exportCsv'])->name('laporan.export');
    Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
});

// --- 2. Role: KASIR (Front Office, POS, Struk & Verifikasi) ---
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'role:kasir'])->group(function () {
    Route::get('/dashboard', [KasirController::class, 'dashboard'])->name('dashboard');
    Route::patch('/pendaftar-pelanggan/{user}', [CustomerApprovalController::class, 'update'])->name('customer-applications.update');

    // POS & Transaksi
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/pos', [TransaksiController::class, 'pos'])->name('transaksi.pos');
    Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
    Route::get('/transaksi/{transaction}', [TransaksiController::class, 'show'])->name('transaksi.show');
    Route::get('/transaksi/{transaction}/nota', [TransaksiController::class, 'nota'])->name('transaksi.nota');

    // Pembayaran & Pengambilan
    Route::post('/transaksi/{transaction}/verifikasi-pembayaran', [TransaksiController::class, 'verifikasiPembayaran'])->name('transaksi.verifikasi');
    Route::post('/transaksi/{transaction}/pelunasan', [TransaksiController::class, 'pelunasan'])->name('transaksi.pelunasan');
    Route::post('/transaksi/{transaction}/tandai-lunas-tunai', [TransaksiController::class, 'tandaiLunasTunai'])->name('transaksi.lunas_tunai');
    Route::post('/transaksi/{transaction}/diambil', [TransaksiController::class, 'tandaiDiambil'])->name('transaksi.diambil');

    // CRUD Pelanggan Kasir
    Route::resource('pelanggan', CustomerController::class);
});

// --- 3. Role: PETUGAS (Workspace Produksi Fleksibel / Non-Linear) ---
Route::prefix('petugas')->name('petugas.')->middleware(['auth', 'role:petugas'])->group(function () {
    Route::get('/dashboard', [PetugasController::class, 'dashboard'])->name('dashboard');
    Route::post('/transaksi/{transaction}/tugas', [PetugasController::class, 'tugasToggle'])->name('transaksi.tugas');
});

// --- 4. Role: PELANGGAN (Dashboard Real-Time & Pembayaran Online) ---
Route::prefix('pelanggan')->name('pelanggan.')->middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/dashboard', [PelangganDashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/transaksi/{kode_invoice}', [PelangganDashboardController::class, 'showTransaksi'])->name('transaksi.show');
    Route::get('/pembayaran/{kode_invoice}', [PembayaranController::class, 'showPembayaran'])->name('pembayaran.show');
    Route::post('/pembayaran/{kode_invoice}', [PembayaranController::class, 'prosesPembayaran'])->name('pembayaran.proses');
});

// Fallback Route
Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
