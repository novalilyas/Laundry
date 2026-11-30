<?php

use App\Http\Controllers\Api\LayananApiController;
use App\Http\Controllers\Api\TrackingApiController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\PetugasController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Klean Glass Laundry
|--------------------------------------------------------------------------
*/

// Public API Endpoints
Route::get('/tracking/{kode_invoice}', [TrackingApiController::class, 'show'])->name('api.tracking.show');
Route::get('/layanan', [LayananApiController::class, 'index'])->name('api.layanan.index');

// Customer Real-Time Polling (authenticated session / Sanctum / web session)
Route::middleware(['web', 'auth', 'role:pelanggan'])->group(function () {
    Route::get('/pelanggan/cucian-aktif', [TrackingApiController::class, 'pelangganCucianAktif'])->name('api.pelanggan.cucian_aktif');
});

// Operational Real-Time Fallback Polling Endpoints
Route::middleware(['web', 'auth', 'role:petugas'])->group(function () {
    Route::get('/petugas/antrean', [PetugasController::class, 'ordersApi'])->name('api.petugas.antrean');
});

Route::middleware(['web', 'auth', 'role:kasir'])->group(function () {
    Route::get('/kasir/dashboard', [KasirController::class, 'dashboardApi'])->name('api.kasir.dashboard');
});
