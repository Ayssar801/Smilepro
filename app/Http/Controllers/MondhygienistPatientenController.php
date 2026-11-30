<?php

namespace App\Http\Controllers;

use App\Models\Gebruiker;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

/**
 * Patiëntenlijst en dossier voor de mondhygiënist.
 */
class MondhygienistPatientenController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            $gebruiker = $this->mondhygienist($request);

            return view('mondhygienist.patienten.index', [
                'naam' => $gebruiker->weergavenaam(),
                'datumWeergave' => $this->datumWeergave(),
                'patienten' => Patient::query()
                    ->where('IsActief', true)
                    ->orderBy('Achternaam')
                    ->orderBy('Voornaam')
                    ->get(),
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    public function show(Request $request, string $patientnummer): View|Response
    {
        try {
            $gebruiker = $this->mondhygienist($request);
            $patient = Patient::query()
                ->where('Patientnummer', $patientnummer)
                ->where('IsActief', true)
                ->first();

            if ($patient === null) {
                return response()->view('mondhygienist.patienten.ontbreekt', [
                    'naam' => $gebruiker->weergavenaam(),
                    'datumWeergave' => $this->datumWeergave(),
                ], 404);
            }

            // Het dossier toont alleen afspraken van voor vandaag.
            $patient->load(['afspraken' => function (HasMany $query): void {
                $query->with('medewerker')
                    ->whereDate('Datum', '<', today())
                    ->orderByDesc('Datum')
                    ->orderByDesc('Tijd');
            }]);

            return view('mondhygienist.patienten.bekijken', [
                'naam' => $gebruiker->weergavenaam(),
                'datumWeergave' => $this->datumWeergave(),
                'patient' => $patient,
                'afspraken' => $patient->afspraken,
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function mondhygienist(Request $request): Gebruiker
    {
        $gebruiker = $request->user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->loadMissing('rol');
        abort_unless($gebruiker->rol?->Naam === 'Mondhygiënist', 403);

        return $gebruiker;
    }

    private function datumWeergave(): string
    {
        return ucfirst(today()
            ->locale((string) config('app.locale'))
            ->translatedFormat('l j F Y'));
    }
}
