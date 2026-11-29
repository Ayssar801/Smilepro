<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MondhygienistAfspraakController extends Controller
{
    public function index(Request $request): RedirectResponse|Response
    {
        $gebruiker = $this->mondhygienist($request);

        $afspraak = Afspraak::query()
            ->whereHas('medewerker', function ($query) use ($gebruiker): void {
                $query->where('GebruikerId', $gebruiker->Id);
            })
            ->whereDate('Datum', today())
            ->orderBy('Tijd')
            ->first();

        if ($afspraak === null) {
            return response()->view('mondhygienist.afspraken.ontbreekt', [
                'naam' => $gebruiker->weergavenaam(),
                'datumWeergave' => $this->datumWeergave(),
            ], 404);
        }

        return redirect()->route('mondhygienist.afspraak', $afspraak->Id);
    }

    public function show(Request $request, int $id): View|Response
    {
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
