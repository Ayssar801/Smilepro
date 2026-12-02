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
 * Agenda van de ingelogde tandarts, zonder eerst een dag te kiezen.
 */
class TandartsAfsprakenController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            $gebruiker = $this->tandarts($request);
            $afspraken = $gebruiker->medewerker
                ->afspraken()
                ->with('patient')
                ->orderBy('Datum')
                ->orderBy('Tijd')
                ->get();
            [$komende, $eerdere] = $this->groepeer($afspraken);

            return view('tandarts.agenda', [
                'naam' => $gebruiker->weergavenaam(),
                'komende' => $komende,
                'eerdere' => $eerdere,
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function tandarts(Request $request): Gebruiker
    {
        $gebruiker = $request->user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->loadMissing(['rol', 'medewerker']);
        abort_unless($gebruiker->rol?->Naam === 'Tandarts' && $gebruiker->medewerker !== null, 403);

        return $gebruiker;
    }

    /**
     * Vandaag hoort bij de komende dagen. Oudere dagen staan apart, de nieuwste eerst.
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
