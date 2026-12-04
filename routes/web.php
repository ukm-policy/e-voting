<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::middleware('no-cache')->group(function (): void {
    Route::get('/', [VoteController::class, 'index'])->name('voting.index');
    Route::post('/vote', [VoteController::class, 'store'])->name('voting.store');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::middleware('guest')->group(function (): void {
            Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
            Route::post('/login', [AuthController::class, 'login'])
                ->middleware('throttle:admin-login')
                ->name('login.store');
        });

        Route::middleware('auth')->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

            Route::get('/candidates', [CandidateController::class, 'index'])->name('candidates.index');
            Route::get('/candidates/create', [CandidateController::class, 'create'])->name('candidates.create');
            Route::post('/candidates', [CandidateController::class, 'store'])->name('candidates.store');
            Route::get('/candidates/{candidate}/edit', [CandidateController::class, 'edit'])->name('candidates.edit');
            Route::put('/candidates/{candidate}', [CandidateController::class, 'update'])->name('candidates.update');
            Route::patch('/candidates/{candidate}', [CandidateController::class, 'update']);
            Route::delete('/candidates/{candidate}', [CandidateController::class, 'destroy'])->name('candidates.destroy');

            Route::patch('/voting/status', [SettingController::class, 'updateStatus'])->name('voting.status');
            Route::post('/votes/reset', [SettingController::class, 'resetVotes'])
                ->middleware('throttle:admin-reset')
                ->name('votes.reset');
        });
    });
});
