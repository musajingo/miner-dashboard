<?php

use App\Http\Controllers\MinerPoolController;
use App\Livewire\Dashboard;
use App\Livewire\Miners\Create as MinersCreate;
use App\Livewire\Miners\Index as MinersIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
});

// Miners control where earnings go, so every miner page needs confirmed 2FA.
Route::middleware(['auth', 'verified', 'two-factor.enabled'])->group(function () {
    Route::livewire('miners', MinersIndex::class)->name('miners.index');
    Route::livewire('miners/create', MinersCreate::class)->name('miners.create');

    Route::get('miners/{miner}/pool', [MinerPoolController::class, 'edit'])
        ->whereUuid('miner')
        ->name('miners.pool.edit');
    Route::patch('miners/{miner}/pool', [MinerPoolController::class, 'update'])
        ->whereUuid('miner')
        ->middleware('throttle:pool-updates')
        ->name('miners.pool.update');
});

require __DIR__.'/settings.php';
