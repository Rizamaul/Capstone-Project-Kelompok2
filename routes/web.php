<?php

use App\Http\Controllers\Dosen\DashboardController as DosenDashboard;
use App\Http\Controllers\Dosen\KelolaKerjaController as DosenKelolaKerja;
use App\Http\Controllers\Dosen\LowonganController as DosenLowongan;
use App\Http\Controllers\Dosen\PendaftaranController as DosenPendaftaran;
use App\Http\Controllers\Dosen\TimesheetController as DosenTimesheet;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboard;
use App\Http\Controllers\Mahasiswa\KelolaKerjaController as MahasiswaKelolaKerja;
use App\Http\Controllers\Mahasiswa\LowonganController as MahasiswaLowongan;
use App\Http\Controllers\Mahasiswa\PendaftaranController as MahasiswaPendaftaran;
use App\Http\Controllers\Mahasiswa\StatusController as MahasiswaStatus;
use App\Http\Controllers\Mahasiswa\TimesheetController as MahasiswaTimesheet;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function (): RedirectResponse {
    $user = auth()->user();

    return $user
        ? redirect()->route($user->portalHomeRoute())
        : redirect()->route('login');
})->name('home');

Route::view('/ketentuan-layanan', 'legal.terms')->name('legal.terms');
Route::view('/kebijakan-privasi', 'legal.privacy')->name('legal.privacy');

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user?->isDosen()) {
        return redirect()->route('dosen.dashboard');
    }

    if ($user?->isMahasiswa()) {
        return redirect()->route('mahasiswa.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Route Mahasiswa
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {

    Route::get('/dashboard', [MahasiswaDashboard::class, 'index'])
        ->name('dashboard');

    Route::get('/lowongan', [MahasiswaLowongan::class, 'index'])
        ->name('lowongan.index');

    Route::get('/lowongan/{id}', [MahasiswaLowongan::class, 'show'])
        ->name('lowongan.show');

    Route::get('/pendaftaran/{id}', [MahasiswaPendaftaran::class, 'create'])
        ->name('pendaftaran.create');

    Route::post('/pendaftaran', [MahasiswaPendaftaran::class, 'store'])
        ->name('pendaftaran.store');

    Route::get('/pendaftaran/{id}/edit', [MahasiswaPendaftaran::class, 'edit'])
        ->name('pendaftaran.edit');

    Route::put('/pendaftaran/{id}', [MahasiswaPendaftaran::class, 'update'])
        ->name('pendaftaran.update');

    Route::get('/status', [MahasiswaStatus::class, 'index'])
        ->name('status');

    Route::get('/status/{id}', [MahasiswaStatus::class, 'show'])
        ->name('status.show');

    Route::get('/status/{id}/edit', [MahasiswaPendaftaran::class, 'edit'])
        ->name('status.edit');

    Route::put('/status/{id}', [MahasiswaPendaftaran::class, 'update'])
        ->name('status.update');

    Route::get('/pendaftar', [MahasiswaPendaftaran::class, 'index'])
        ->name('pendaftar.index');

    Route::get('/timesheet', [MahasiswaTimesheet::class, 'index'])
        ->name('timesheet');

    Route::post('/timesheet', [MahasiswaTimesheet::class, 'store'])
        ->name('timesheet.store');

    Route::get('/timesheet/{timesheet}', [MahasiswaTimesheet::class, 'show'])
        ->name('timesheet.show');

    Route::get('/timesheet/{timesheet}/edit', [MahasiswaTimesheet::class, 'edit'])
        ->name('timesheet.edit');

    Route::put('/timesheet/{timesheet}', [MahasiswaTimesheet::class, 'update'])
        ->name('timesheet.update');

    Route::get('/kelola-kerja', [MahasiswaKelolaKerja::class, 'index'])
        ->name('kelola-kerja.index');

    Route::get('/kelola-kerja/{lowongan}', [MahasiswaKelolaKerja::class, 'show'])
        ->name('kelola-kerja.show');

    Route::post('/kelola-kerja/{lowongan}/timesheet', [MahasiswaKelolaKerja::class, 'storeTimesheet'])
        ->name('kelola-kerja.timesheet.store');

    Route::get('/pembayaran/{pembayaran}/bukti', [MahasiswaKelolaKerja::class, 'showBukti'])
        ->name('pembayaran.bukti');
});

/*
|--------------------------------------------------------------------------
| Route Dosen
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:dosen'])->prefix('dosen')->name('dosen.')->group(function () {

    Route::get('/dashboard', [DosenDashboard::class, 'index'])
        ->name('dashboard');

    Route::get('/lowongan', [DosenLowongan::class, 'index'])
        ->name('lowongan.index');

    Route::get('/lowongan/create', [DosenLowongan::class, 'create'])
        ->name('lowongan.create');

    Route::post('/lowongan', [DosenLowongan::class, 'store'])
        ->name('lowongan.store');

    Route::get('/lowongan/{id}', [DosenLowongan::class, 'show'])
        ->name('lowongan.show');

    Route::get('/lowongan/{id}/edit', [DosenLowongan::class, 'edit'])
        ->name('lowongan.edit');

    Route::put('/lowongan/{id}', [DosenLowongan::class, 'update'])
        ->name('lowongan.update');

    Route::patch('/lowongan/{id}/status', [DosenLowongan::class, 'toggleStatus'])
        ->name('lowongan.toggle-status');

    Route::delete('/lowongan/{id}', [DosenLowongan::class, 'destroy'])
        ->name('lowongan.destroy');

    Route::get('/pendaftar', [DosenPendaftaran::class, 'index'])
        ->name('pendaftar.index');

    Route::get('/pendaftar/{pendaftaran}', [DosenPendaftaran::class, 'show'])
        ->name('pendaftar.show');

    Route::get('/pendaftar/{pendaftaran}/berkas/{jenis}', [DosenPendaftaran::class, 'showBerkas'])
        ->whereIn('jenis', ['cv', 'transkrip'])
        ->name('pendaftar.berkas');

    Route::post('/pendaftar/{pendaftaran}/verifikasi-berkas', [DosenPendaftaran::class, 'verifikasiBerkas'])
        ->name('pendaftar.verifikasi-berkas');

    Route::post('/pendaftar/{pendaftaran}/wawancara', [DosenPendaftaran::class, 'aturWawancara'])
        ->name('pendaftar.wawancara');

    Route::post('/pendaftar/{pendaftaran}/hasil-wawancara', [DosenPendaftaran::class, 'simpanHasilWawancara'])
        ->name('pendaftar.hasil-wawancara');

    Route::post('/pendaftar/{pendaftaran}/keputusan-akhir', [DosenPendaftaran::class, 'simpanKeputusanAkhir'])
        ->name('pendaftar.keputusan-akhir');

    Route::get('/notifikasi', fn () => view('dosen.notifikasi.index'))
        ->name('notifikasi');

    Route::get('/timesheet', [DosenTimesheet::class, 'index'])
        ->name('timesheet');

    Route::get('/timesheet/daftar', [DosenTimesheet::class, 'index'])
        ->name('timesheet.index');

    Route::get('/timesheet/export/pdf', [DosenTimesheet::class, 'exportPdf'])
        ->name('timesheet.export-pdf');

    Route::get('/timesheet/{id}', [DosenTimesheet::class, 'show'])
        ->name('timesheet.show');

    Route::patch('/timesheet/{id}/status', [DosenTimesheet::class, 'updateStatus'])
        ->name('timesheet.status');

    Route::patch('/timesheet/approve-pending', [DosenTimesheet::class, 'approvePending'])
        ->name('timesheet.approve-pending');

    Route::get('/kelola-kerja', [DosenKelolaKerja::class, 'index'])
        ->name('kelola-kerja.index');

    Route::get('/kelola-kerja/{lowongan}', [DosenKelolaKerja::class, 'show'])
        ->name('kelola-kerja.show');

    Route::patch('/kelola-kerja/{lowongan}/approve-pending', [DosenKelolaKerja::class, 'approvePending'])
        ->name('kelola-kerja.approve-pending');

    Route::post('/kelola-kerja/{lowongan}/pembayaran', [DosenKelolaKerja::class, 'storePembayaran'])
        ->name('kelola-kerja.pembayaran.store');

    Route::get('/pembayaran/{pembayaran}/bukti', [DosenKelolaKerja::class, 'showBukti'])
        ->name('pembayaran.bukti');
});
