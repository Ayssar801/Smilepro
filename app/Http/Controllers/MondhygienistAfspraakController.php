<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

/**
 * Afspraakdetails van de ingelogde mondhygiënist.
 */
class MondhygienistAfspraakController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            $gebruiker = $this->mondhygienist($request);
            $afspraken = $gebruiker->medewerker
                ->afspraken()
                ->with('patient')
                ->orderBy('Datum')
                ->orderBy('Tijd')
                ->get();

            return view('mondhygienist.afspraken.index', [
                'naam' => $gebruiker->weergavenaam(),
                'datumWeergave' => $this->datumWeergave(),
                'afspraken' => $afspraken,
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    /**
     * Een afspraak van een andere behandelaar bestaat hier niet en geeft 404.
     */
    public function show(Request $request, int $id): View|Response
    {
        try {
            $gebruiker = $this->mondhygienist($request);

            $afspraak = Afspraak::query()
                ->with(['patient', 'medewerker'])
                ->whereHas('medewerker', function ($query) use ($gebruiker): void {
                    $query->where('GebruikerId', $gebruiker->Id);
                })
                ->find($id);

            if ($afspraak === null) {
                return response()->view('mondhygienist.afspraken.ontbreekt', [
                    'naam' => $gebruiker->weergavenaam(),
                    'datumWeergave' => $this->datumWeergave(),
                ], 404);
            }

            return view('mondhygienist.afspraken.bekijken', [
                'naam' => $gebruiker->weergavenaam(),
                'datumWeergave' => $this->datumWeergave(),
                'afspraak' => $afspraak,
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function mondhygienist(Request $request): Gebruiker
    {
        $gebruiker = $request->user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->loadMissing(['rol', 'medewerker']);
        abort_unless($gebruiker->rol?->Naam === 'Mondhygiënist' && $gebruiker->medewerker !== null, 403);

        return $gebruiker;
    }

    private function datumWeergave(): string
    {
        return ucfirst(today()
            ->locale((string) config('app.locale'))
            ->translatedFormat('l j F Y'));
    }
}
