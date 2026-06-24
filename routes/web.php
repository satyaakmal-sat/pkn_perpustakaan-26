<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SkripsiController;

Route::get('/skripsi', function () {
    return view('skripsi.index');
});
Route::get('/skripsi', [SkripsiController::class, 'index']);
Route::get('/staff', [App\Http\Controllers\StaffController::class, 'index']);
Route::get('/koha', [App\Http\Controllers\KohaController::class, 'index']);
Route::get('/monitoring', [App\Http\Controllers\MonitoringController::class, 'index']);
Route::get('/monitoring/detail-eprints', [App\Http\Controllers\MonitoringController::class, 'detailEprints']);
Route::get('/monitoring/detail-koha', [App\Http\Controllers\MonitoringController::class, 'detailKoha']);
Route::get('/monitoring/breakdown-filter', [App\Http\Controllers\MonitoringController::class, 'breakdownFilter']);
