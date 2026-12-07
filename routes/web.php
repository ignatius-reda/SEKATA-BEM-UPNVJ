<?php

use App\Http\Controllers\Admin\BookingQueueController;
use App\Http\Controllers\Admin\BookingSummaryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\BookingDetailController;
use App\Http\Controllers\BookingHistoryController;
use App\Http\Controllers\BookingProofController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ItemDepositController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\BookingFacilityController;

Route::get('/', function () {
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    return Auth::user()->isAdmin()
        ? redirect()->route('admin.peminjaman.index')
        : redirect()->route('jadwal.index');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/jadwal', [CalendarController::class, 'index'])
    ->middleware('auth')
    ->name('jadwal.index');

Route::get('/booking/create', [BookingController::class, 'create'])
    ->middleware('auth')
    ->name('booking.create');

Route::post('/booking', [BookingController::class, 'store'])
    ->middleware('auth')
    ->name('booking.store');

Route::middleware('auth')->group(function () {
    Route::get('/booking/{booking}/edit', [BookingController::class, 'edit'])
        ->whereNumber('booking')->name('booking.edit');
    Route::patch('/booking/{booking}', [BookingController::class, 'update'])
        ->whereNumber('booking')->name('booking.update');
    Route::delete('/booking/{booking}', [BookingController::class, 'destroy'])
        ->whereNumber('booking')->name('booking.destroy');
});

Route::get('/admin/peminjaman', [BookingQueueController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.peminjaman.index');

Route::patch(
    '/admin/peminjaman/{id}/keputusan',
    [BookingQueueController::class, 'decide']
)->middleware(['auth', 'role:admin'])
    ->whereNumber('id')
    ->name('admin.peminjaman.decide');

Route::get('/admin/ringkasan', [BookingSummaryController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.ringkasan.index');

Route::get('/peminjaman', [BookingHistoryController::class, 'index'])
    ->middleware('auth')
    ->name('peminjaman.index');

Route::get('/peminjaman/{id}', [BookingDetailController::class, 'show'])
    ->middleware('auth')
    ->whereNumber('id')
    ->name('peminjaman.show');

Route::middleware('auth')->group(function () {
    Route::get('/penitipan', [ItemDepositController::class, 'index'])->name('penitipan.index');
    Route::post('/penitipan', [ItemDepositController::class, 'store'])->name('penitipan.store');
    Route::patch('/penitipan/{deposit}/diambil', [ItemDepositController::class, 'collect'])
        ->whereNumber('deposit')->name('penitipan.collect');
    Route::patch('/penitipan/{deposit}/arsip', [ItemDepositController::class, 'archive'])
        ->whereNumber('deposit')->name('penitipan.archive');
    Route::get('/penitipan/foto/{photo}', [ItemDepositController::class, 'photo'])
        ->whereNumber('photo')->name('penitipan.photo');

    Route::post('/peminjaman/{booking}/bukti', [BookingProofController::class, 'store'])
        ->name('peminjaman.bukti.store');

    Route::get('/peminjaman/{booking}/bukti/{category}', [BookingProofController::class, 'show'])
        ->whereIn('category', ['ruangan', 'kunci'])
        ->name('peminjaman.bukti.show');
    Route::get('/peminjaman/{booking}/bukti/{category}/unduh', [BookingProofController::class, 'download'])
        ->whereIn('category', ['ruangan', 'kunci'])
        ->name('peminjaman.bukti.download');
    Route::post('/admin/peminjaman/{booking}/pemeriksaan', [BookingProofController::class, 'inspect'])
        ->middleware('role:admin')
        ->name('admin.peminjaman.pemeriksaan.store');

    Route::get('/notifikasi', [NotificationController::class, 'index'])
        ->name('notifikasi.index');
    Route::patch('/notifikasi/{notification}', [NotificationController::class, 'markAsRead'])
        ->name('notifikasi.read');

    Route::post('/peminjaman/{booking}/fasilitas', [BookingFacilityController::class, 'store'])
        ->whereNumber('booking')
        ->name('peminjaman.fasilitas.store');
    Route::delete('/peminjaman/{booking}/fasilitas/{facility}', [BookingFacilityController::class, 'destroy'])
        ->whereNumber(['booking', 'facility'])
        ->name('peminjaman.fasilitas.destroy');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/fasilitas', [FacilityController::class, 'index'])
            ->name('admin.fasilitas.index');
        Route::post('/admin/fasilitas', [FacilityController::class, 'store'])
            ->name('admin.fasilitas.store');
        Route::get('/admin/fasilitas/{facility}/edit', [FacilityController::class, 'edit'])
            ->whereNumber('facility')
            ->name('admin.fasilitas.edit');
        Route::put('/admin/fasilitas/{facility}', [FacilityController::class, 'update'])
            ->whereNumber('facility')
            ->name('admin.fasilitas.update');
    });
});
