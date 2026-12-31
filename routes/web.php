<?php

use App\Livewire\Vols\Pages\VolsPage;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/'.config('app.locale', 'en'), 301)->name('home');

Route::prefix('{locale}')
    ->whereIn('locale', config('app.available_locales', ['en', 'ca']))
    ->group(function (): void {
        Route::livewire('/', VolsPage::class)->name('flights-page');
    });
