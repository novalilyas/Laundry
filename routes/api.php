<?php

use App\Http\Controllers\Api\LayananApiController;
use App\Http\Controllers\Api\TrackingApiController;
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
