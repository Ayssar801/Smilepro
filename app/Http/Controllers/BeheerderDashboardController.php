<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Medewerker;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Cijfers van vandaag voor de praktijkmanager. Er worden geen afspraken verzonnen.
 */
class BeheerderDashboardController extends Controller
{
    private const PRAKTIJKTIJDZONE = 'Europe/Amsterdam';

    public function index(Request $request): View|Response
    {
        try {
            $this->beheerder($request);
            $vandaag = today(self::PRAKTIJKTIJDZONE)->toDateString();

            return view('beheerder.dashboard', [
                'vandaag' => Carbon::parse($vandaag)->locale((string) config('app.locale'))->translatedFormat('l j F Y'),
                'afsprakenVandaag' => Afspraak::query()->whereDate('Datum', $vandaag)->count(),
                'actievePatienten' => Patient::query()->where('IsActief', true)->count(),
                'medewerkers' => Medewerker::query()->where('IsActief', true)->count(),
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
