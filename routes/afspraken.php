<?php

use App\Http\Controllers\AfspraakInplannenController;
use Illuminate\Support\Facades\Route;

// Geladen binnen de auth-groep van web.php, dus een gast komt hier niet.
Route::get('/afspraken/inplannen', [AfspraakInplannenController::class, 'create'])->name('afspraken.inplannen');
Route::post('/afspraken/inplannen', [AfspraakInplannenController::class, 'store'])->name('afspraken.opslaan');
