<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Agenda van de ingelogde mondhygiënist, gegroepeerd per dag.
 */
class MondhygienistAfsprakenController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            $gebruiker = $request->user();
            abort_unless($gebruiker instanceof Gebruiker, 403);

            $gebruiker->loadMissing(['rol', 'medewerker']);
            abort_unless($gebruiker->rol?->Naam === 'Mondhygiënist' && $gebruiker->medewerker !== null, 403);

            $afspraken = $gebruiker->medewerker
                ->afspraken()
                ->with('patient')
                ->orderBy('Datum')
                ->orderBy('Tijd')
                ->get();
            [$komende, $eerdere] = $this->groepeer($afspraken);

            return view('mondhygienist.dashboard', [
                'naam' => $gebruiker->weergavenaam(),
                'datumWeergave' => ucfirst(today()
                    ->locale((string) config('app.locale'))
                    ->translatedFormat('l j F Y')),
                'komende' => $komende,
                'eerdere' => $eerdere,
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    /**
     * Vandaag hoort bij de komende dagen, ook als een tijdstip al voorbij is.
     * Oudere dagen staan apart, de nieuwste eerst.
     *
     * @param  Collection<int, Afspraak>  $afspraken
     * @return array{0: Collection<string, Collection<int, Afspraak>>, 1: Collection<string, Collection<int, Afspraak>>}
     */
    private function groepeer(Collection $afspraken): array
    {
        $vandaag = today()->toDateString();
        $komende = $afspraken
            ->filter(fn (Afspraak $afspraak): bool => $afspraak->Datum->toDateString() >= $vandaag)
            ->groupBy(fn (Afspraak $afspraak): string => $afspraak->Datum->toDateString())
            ->sortKeys()
            ->map(fn (Collection $dag): Collection => $dag->sortBy('Tijd')->values());
        $eerdere = $afspraken
            ->filter(fn (Afspraak $afspraak): bool => $afspraak->Datum->toDateString() < $vandaag)
            ->groupBy(fn (Afspraak $afspraak): string => $afspraak->Datum->toDateString())
            ->sortKeysDesc()
            ->map(fn (Collection $dag): Collection => $dag->sortBy('Tijd')->values());

        return [$komende, $eerdere];
    }
}
