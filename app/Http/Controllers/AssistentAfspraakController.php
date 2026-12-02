<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * De assistent bevestigt een afspraak die nog op gepland staat.
 */
class AssistentAfspraakController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            $this->assistent($request);

            return view('assistent.afspraken', [
                'afspraken' => Afspraak::query()
                    ->with(['patient', 'medewerker'])
                    ->orderBy('Datum')
                    ->orderBy('Tijd')
                    ->get(),
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    public function store(Request $request, Afspraak $afspraak): RedirectResponse|Response
    {
        try {
            $this->assistent($request);

            if ($afspraak->Status === Afspraak::GEANNULEERD) {
                return back()->withErrors([
                    'afspraak' => 'Deze afspraak is geannuleerd. Bevestigen kan niet.',
                ]);
            }

            if ($afspraak->Status === Afspraak::BEVESTIGD) {
                return back()->with('status', 'Deze afspraak was al bevestigd.');
            }

            $afspraak->update(['Status' => Afspraak::BEVESTIGD]);

            return back()->with('status', 'De afspraak is bevestigd.');
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function assistent(Request $request): Gebruiker
    {
        $gebruiker = $request->user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->loadMissing(['rol', 'medewerker']);
        abort_unless($gebruiker->rol?->Naam === 'Assistent' && $gebruiker->medewerker !== null, 403);

        return $gebruiker;
    }
}
