<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileScannerController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PhishingController;
use App\Http\Controllers\QrController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/phishing', [PhishingController::class, 'index'])->name('phishing.index');
Route::post('/phishing', [PhishingController::class, 'check'])->name('phishing.check');

Route::get('/password', [PasswordController::class, 'index'])->name('password.index');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// CyberShield modules
Route::view('/phishing/demo', 'phishing.demo')->name('phishing.demo');

Route::get('/files', [FileScannerController::class, 'index'])->name('files.index');
Route::post('/files', [FileScannerController::class, 'scan'])->middleware('throttle:10,1')->name('files.scan');
Route::post('/files/sample', [FileScannerController::class, 'sample'])->middleware('throttle:20,1')->name('files.sample');

Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
Route::post('/messages', [MessageController::class, 'analyze'])->middleware('throttle:30,1')->name('messages.analyze');

Route::get('/qr', [QrController::class, 'index'])->name('qr.index');
Route::post('/qr/analyze', [QrController::class, 'analyze'])->middleware('throttle:30,1')->name('qr.analyze');

Route::view('/guide', 'guide')->name('guide');
Route::view('/malware', 'malware.index')->name('malware.index');
Route::view('/awareness', 'awareness.index')->name('awareness.index');
Route::view('/about', 'about')->name('about');