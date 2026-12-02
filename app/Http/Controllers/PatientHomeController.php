<?php

namespace App\Http\Controllers;

use App\Models\Gebruiker;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Startpagina van de patiënt, los van de volledige afsprakenlijst.
 */
class PatientHomeController extends Controller
{
    private const PRAKTIJKTIJDZONE = 'Europe/Amsterdam';

    public function index(Request $request): View|Response
    {
        try {
            $gebruiker = $request->user();
            abort_unless($gebruiker instanceof Gebruiker, 403);

            $gebruiker->loadMissing(['rol', 'patient']);
            abort_unless($gebruiker->rol?->Naam === 'Patiënt' && $gebruiker->patient !== null, 403);

            return view('patient.home', [
                'naam' => $gebruiker->weergavenaam(),
                'volgende' => $gebruiker->patient->afspraken()
                    ->with('medewerker')
                    ->nogNietBegonnen(now(self::PRAKTIJKTIJDZONE))
                    ->orderBy('Datum')
                    ->orderBy('Tijd')
                    ->first(),
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }
}
