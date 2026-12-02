<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Medewerker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Alle afspraken van de praktijk, te filteren op behandelaar of dag.
 */
class BeheerderAfsprakenController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            $this->beheerder($request);
            $gegevens = $request->validate([
                'medewerker' => ['nullable', 'integer'],
                'datum' => ['nullable', 'date_format:Y-m-d'],
            ]);
            $medewerker = isset($gegevens['medewerker']) ? (int) $gegevens['medewerker'] : null;
            $datum = $gegevens['datum'] ?? '';
            $afspraken = Afspraak::query()
                ->with(['patient', 'medewerker'])
                ->when($medewerker, fn (Builder $query): Builder => $query->where('MedewerkerId', $medewerker))
                ->when($datum !== '', fn (Builder $query): Builder => $query->whereDate('Datum', $datum))
                ->orderBy('Datum')
                ->orderBy('Tijd')
                ->get();

            return view('beheerder.afspraken', [
                'afspraken' => $afspraken,
                'medewerkers' => Medewerker::query()->orderBy('Achternaam')->orderBy('Voornaam')->get(),
                'medewerker' => $medewerker,
                'datum' => $datum,
                'gefilterd' => $medewerker !== null || $datum !== '',
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function beheerder(Request $request): Gebruiker
    {
        $gebruiker = $request->user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->loadMissing('rol');
        abort_unless($gebruiker->rol?->Naam === 'Beheerder', 403);

        return $gebruiker;
    }
}
