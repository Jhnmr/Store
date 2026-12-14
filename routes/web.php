<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PreferencesController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/preferencias', [PreferencesController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('preferences.update');
