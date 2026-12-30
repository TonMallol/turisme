<?php

use App\Livewire\Vols\Pages\VolsPage;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::livewire('/flights', VolsPage::class)->name('flights-page');
