<?php

namespace App\Http\Controllers;

use App\Models\Gebruiker;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Dossier voor de tandarts: persoonsgegevens, medische notitie en eerdere behandelingen.
 */
class TandartsDossierController extends Controller
{
    public function show(Request $request, string $patientnummer): View|Response
    {
        try {
            $this->tandarts($request);
            $patient = Patient::query()
                ->where('Patientnummer', $patientnummer)
                ->where('IsActief', true)
                ->first();

            if ($patient === null) {
                return response()->view('tandarts.dossier-ontbreekt', status: 404);
            }

            $behandelingen = $patient->afspraken()
                ->with('medewerker')
                ->whereDate('Datum', '<', today())
                ->orderByDesc('Datum')
                ->orderByDesc('Tijd')
                ->get();

            return view('tandarts.dossier', [
                'patient' => $patient,
                'behandelingen' => $behandelingen,
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function tandarts(Request $request): Gebruiker
    {
        $gebruiker = $request->user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->loadMissing('rol');
        abort_unless($gebruiker->rol?->Naam === 'Tandarts', 403);

        return $gebruiker;
    }
}
