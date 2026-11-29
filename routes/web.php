<?php

use App\Http\Controllers\InloggenController;
use App\Http\Controllers\MedewerkersBekijkenController;
use App\Http\Controllers\MondhygienistAfspraakController;
use App\Http\Controllers\MondhygienistAfsprakenController;
use App\Http\Controllers\MondhygienistPatientenController;
use App\Http\Controllers\PatientBekijkenController;
use App\Http\Controllers\PatientToevoegenController;
use App\Http\Controllers\PatientZoekenController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/inloggen');

Route::get('/inloggen', [InloggenController::class, 'create'])->name('login');
Route::post('/inloggen', [InloggenController::class, 'store'])->name('login.store');
Route::get('/wachtwoord-vergeten', [InloggenController::class, 'wachtwoordVergeten'])->name('wachtwoord');

Route::middleware('auth')->group(function () {
    require __DIR__.'/afspraken.php';
    Route::post('/uitloggen', [InloggenController::class, 'destroy'])->name('logout');
    Route::get('/tandarts', [InloggenController::class, 'tandarts'])->name('tandarts.dashboard');
    Route::get('/mondhygienist', [MondhygienistAfsprakenController::class, 'index'])->name('mondhygienist.dashboard');
    Route::get('/mondhygienist/patienten', [MondhygienistPatientenController::class, 'index'])->name('mondhygienist.patienten');
    Route::get('/mondhygienist/patienten/{patientnummer}', [MondhygienistPatientenController::class, 'show'])
        ->where('patientnummer', 'P-[0-9]{5}')
        ->name('mondhygienist.patient');
    Route::get('/mondhygienist/afspraken', [MondhygienistAfspraakController::class, 'index'])
        ->name('mondhygienist.afspraken');
    Route::get('/mondhygienist/afspraken/{id}', [MondhygienistAfspraakController::class, 'show'])
        ->where('id', '[0-9]+')
        ->name('mondhygienist.afspraak');
    Route::get('/patient', [InloggenController::class, 'patient'])->name('patient.dashboard');

    Route::get('/assistent/patienten', [PatientZoekenController::class, 'index'])->name('assistent.patienten');
    Route::get('/assistent/patienten/toevoegen', [PatientToevoegenController::class, 'create'])->name('assistent.toevoegen');
    Route::post('/assistent/patienten/toevoegen', [PatientToevoegenController::class, 'store'])->name('assistent.toevoegen.opslaan');
    Route::get('/assistent/patienten/{patientnummer}', [PatientBekijkenController::class, 'show'])
        ->where('patientnummer', 'P-[0-9]{5}')
        ->name('assistent.patient');

    Route::get('/beheerder/medewerkers', [MedewerkersBekijkenController::class, 'index'])->name('beheerder.medewerkers');
});
