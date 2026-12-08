<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/scan', [ScanController::class, 'create'])->name('scan.create');
Route::post('/scan', [ScanController::class, 'store'])->name('scan.store');
Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
Route::get('/scans/{scan}', [ScanController::class, 'show'])->name('scans.show');
Route::delete('/scans/{scan}', [ScanController::class, 'destroy'])->name('scans.destroy');

Route::get('/account', [AccountController::class, 'index'])->name('account.index');
Route::redirect('/login', '/account')->name('login');
Route::post('/account/login', [AccountController::class, 'login'])->name('account.login');
Route::post('/account/register', [AccountController::class, 'register'])->name('account.register');
Route::post('/account/logout', [AccountController::class, 'logout'])->name('account.logout');

Route::middleware('auth')->group(function () {
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
});
