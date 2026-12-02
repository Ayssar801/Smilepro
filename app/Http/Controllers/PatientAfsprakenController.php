<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Toont een patiënt de eigen komende en eerdere afspraken.
 */
class PatientAfsprakenController extends Controller
{
    private const PRAKTIJKTIJDZONE = 'Europe/Amsterdam';

    public function index(Request $request): View|Response
    {
        try {
            $gebruiker = $request->user();
            abort_unless($gebruiker instanceof Gebruiker, 403);

            $gebruiker->loadMissing(['rol', 'patient']);
            abort_unless($gebruiker->rol?->Naam === 'Patiënt' && $gebruiker->patient !== null, 403);

            $nu = now(self::PRAKTIJKTIJDZONE);

            return view('patient.afspraken', [
                'naam' => $gebruiker->weergavenaam(),
                'komende' => $this->komende($gebruiker->patient, $nu),
                'eerdere' => $this->eerdere($gebruiker->patient, $nu),
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    /**
     * @return Collection<int, Afspraak>
     */
    private function komende(Patient $patient, Carbon $nu): Collection
    {
        return $patient->afspraken()
            ->with('medewerker')
            ->nogNietBegonnen($nu)
            ->orderBy('Datum')
            ->orderBy('Tijd')
            ->get();
    }

    /**
     * @return Collection<int, Afspraak>
     */
    private function eerdere(Patient $patient, Carbon $nu): Collection
    {
        $datum = $nu->toDateString();
        $tijd = $nu->format('H:i:s');

        return $patient->afspraken()
            ->with('medewerker')
            ->where(function (Builder $query) use ($datum, $tijd): void {
                $query->whereDate('Datum', '<', $datum)
                    ->orWhere(function (Builder $query) use ($datum, $tijd): void {
                        $query->whereDate('Datum', $datum)
                            ->where('Tijd', '<', $tijd);
                    });
            })
            ->orderByDesc('Datum')
            ->orderByDesc('Tijd')
            ->get();
    }
}
