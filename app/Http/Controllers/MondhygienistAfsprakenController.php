<?php

namespace App\Http\Controllers;

use App\Models\Gebruiker;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MondhygienistAfsprakenController extends Controller
{
    public function index(Request $request): View
    {
        $gebruiker = $request->user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->loadMissing(['rol', 'medewerker']);
        abort_unless($gebruiker->rol?->Naam === 'Mondhygiënist' && $gebruiker->medewerker !== null, 403);

        $gegevens = $request->validate([
            'datum' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ], [
            'datum.required' => 'Selecteer een datum.',
            'datum.date_format' => 'Selecteer een geldige datum.',
        ]);

        $datum = $gegevens['datum'] ?? today()->toDateString();
        $afspraken = $gebruiker->medewerker
            ->afspraken()
            ->with('patient')
            ->whereDate('Datum', $datum)
            ->orderBy('Tijd')
            ->get();

        return view('mondhygienist.dashboard', [
            'naam' => $gebruiker->weergavenaam(),
            'datum' => $datum,
            'datumWeergave' => Carbon::parse($datum)
                ->locale((string) config('app.locale'))
                ->translatedFormat('l j F Y'),
            'afspraken' => $afspraken,
        ]);
    }
}
