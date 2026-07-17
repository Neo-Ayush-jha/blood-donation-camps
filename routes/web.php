<?php

use App\Http\Controllers\BloodCampController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BloodCampController::class, 'index'])->name('dashboard');
Route::get('/api/camps', [BloodCampController::class, 'getCamps'])->name('api.camps');
Route::get('/api/districts', [BloodCampController::class, 'getDistricts'])->name('api.districts');
Route::post('/api/sync', [BloodCampController::class, 'sync'])->name('api.sync');
