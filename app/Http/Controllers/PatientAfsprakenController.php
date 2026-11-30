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
 * Toont een patiënt alleen de eigen afspraken die nog moeten beginnen.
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

            return view('patient.dashboard', [
                'naam' => $gebruiker->weergavenaam(),
                'afspraken' => $this->aankomend($gebruiker->patient, now(self::PRAKTIJKTIJDZONE)),
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    /**
     * Datum en tijd staan in aparte kolommen. De vergelijking gebruikt de klok van de praktijk, niet UTC.
     * Een afspraak van vandaag die al begonnen is, valt daarom af.
     *
     * @return Collection<int, Afspraak>
     */
    private function aankomend(Patient $patient, Carbon $nu): Collection
    {
        $datum = $nu->toDateString();
        $tijd = $nu->format('H:i:s');

        return $patient->afspraken()
            ->with('medewerker')
            ->where(function (Builder $query) use ($datum, $tijd): void {
                $query->whereDate('Datum', '>', $datum)
                    ->orWhere(function (Builder $query) use ($datum, $tijd): void {
                        $query->whereDate('Datum', $datum)
                            ->where('Tijd', '>=', $tijd);
                    });
            })
            ->orderBy('Datum')
            ->orderBy('Tijd')
            ->get();
    }
}
