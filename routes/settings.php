<?php

use App\Http\Controllers\AvatarController;
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Security;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', Profile::class)->name('profile.edit');

    Route::post('settings/avatar', [AvatarController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('avatar.update');
    Route::get('settings/avatar', [AvatarController::class, 'show'])->name('avatar.show');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('settings/appearance', Appearance::class)->name('appearance.edit');

    Route::livewire('settings/security', Security::class)
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});
