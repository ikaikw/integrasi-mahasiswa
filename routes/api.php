<?php

use App\Http\Controllers\Api\MembershipController;
use App\Http\Controllers\Api\MembershipPlanController;
use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\V1\MahasiswaController;
use Illuminate\Support\Facades\Route;

// Bab 1: REST API mahasiswa
Route::prefix('v1')->group(function () {
    Route::apiResource('mahasiswa', MahasiswaController::class);
});

// Bab 3: alamat tanpa prefix versi sesuai tabel endpoint job sheet
Route::get('mahasiswa', [MahasiswaController::class, 'index'])->name('api.mahasiswa.index');
Route::get('membership-plans', [MembershipPlanController::class, 'index']);
Route::post('memberships', [MembershipController::class, 'store']);
Route::get('memberships/{membership}', [MembershipController::class, 'show']);
Route::post('memberships/{membership}/pay', [MembershipController::class, 'pay']);

// Dipanggil oleh Midtrans, bukan oleh aplikasi mahasiswa
Route::post('webhooks/midtrans', [MidtransWebhookController::class, 'handle']);
