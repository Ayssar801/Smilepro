<?php

use App\Http\Controllers\AssistentAfspraakController;
use App\Http\Controllers\BeheerderAfsprakenController;
use App\Http\Controllers\BeheerderDashboardController;
use App\Http\Controllers\InloggenController;
use App\Http\Controllers\MedewerkersBekijkenController;
use App\Http\Controllers\MondhygienistAfspraakController;
use App\Http\Controllers\MondhygienistAfsprakenController;
use App\Http\Controllers\MondhygienistPatientenController;
use App\Http\Controllers\PatientAfsprakenController;
use App\Http\Controllers\PatientBekijkenController;
use App\Http\Controllers\PatientHomeController;
use App\Http\Controllers\PatientToevoegenController;
use App\Http\Controllers\PatientZoekenController;
use App\Http\Controllers\RegistrerenController;
use App\Http\Controllers\StartpaginaController;
use App\Http\Controllers\TandartsAfsprakenController;
use App\Http\Controllers\TandartsBeschikbaarheidController;
use App\Http\Controllers\TandartsDossierController;
use Illuminate\Support\Facades\Route;

// Bezoekers zonder account beginnen op de praktijkpagina en schrijven zich daar in.
Route::get('/', [StartpaginaController::class, 'index'])->name('home');

Route::get('/inloggen', [InloggenController::class, 'create'])->name('login');
Route::post('/inloggen', [InloggenController::class, 'store'])->name('login.store');
Route::get('/wachtwoord-vergeten', [InloggenController::class, 'wachtwoordVergeten'])->name('wachtwoord');
Route::get('/registreren', [RegistrerenController::class, 'create'])->name('registreren');
Route::post('/registreren', [RegistrerenController::class, 'store'])->name('registreren.opslaan');

Route::middleware('auth')->group(function () {
    require __DIR__.'/afspraken.php';
    Route::post('/uitloggen', [InloggenController::class, 'destroy'])->name('logout');

    // Tandarts: agenda, dossier en eigen beschikbaarheid.
    Route::get('/tandarts', [TandartsAfsprakenController::class, 'index'])->name('tandarts.dashboard');
    Route::get('/tandarts/beschikbaarheid', [TandartsBeschikbaarheidController::class, 'index'])->name('tandarts.beschikbaarheid');
    Route::post('/tandarts/beschikbaarheid', [TandartsBeschikbaarheidController::class, 'store'])->name('tandarts.beschikbaarheid.opslaan');
    Route::get('/tandarts/patienten/{patientnummer}', [TandartsDossierController::class, 'show'])
        ->where('patientnummer', 'P-[0-9]{5}')
        ->name('tandarts.dossier');

    // Mondhygiënist: agenda, patiënten en afspraakdetails.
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
    // Patiënt: homepagina en het eigen afsprakenoverzicht.
    Route::get('/patient', [PatientHomeController::class, 'index'])->name('patient.dashboard');
    Route::get('/patient/afspraken', [PatientAfsprakenController::class, 'index'])->name('patient.afspraken');

    // Assistent: zoeken, toevoegen en bekijken.
    Route::get('/assistent/patienten', [PatientZoekenController::class, 'index'])->name('assistent.patienten');
    Route::get('/assistent/patienten/toevoegen', [PatientToevoegenController::class, 'create'])->name('assistent.toevoegen');
    Route::post('/assistent/patienten/toevoegen', [PatientToevoegenController::class, 'store'])->name('assistent.toevoegen.opslaan');
    Route::get('/assistent/patienten/{patientnummer}', [PatientBekijkenController::class, 'show'])
        ->where('patientnummer', 'P-[0-9]{5}')
        ->name('assistent.patient');
    Route::get('/assistent/afspraken', [AssistentAfspraakController::class, 'index'])->name('assistent.afspraken');
    Route::post('/assistent/afspraken/{afspraak}/bevestigen', [AssistentAfspraakController::class, 'store'])
        ->name('assistent.afspraken.bevestigen');

    // Beheerder: dashboard, afspraken en medewerkers.
    Route::get('/beheerder', [BeheerderDashboardController::class, 'index'])->name('beheerder.dashboard');
    Route::get('/beheerder/afspraken', [BeheerderAfsprakenController::class, 'index'])->name('beheerder.afspraken');
    Route::get('/beheerder/medewerkers', [MedewerkersBekijkenController::class, 'index'])->name('beheerder.medewerkers');
});
