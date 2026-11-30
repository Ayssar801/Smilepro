<?php

namespace App\Http\Controllers;

use App\Models\Gebruiker;
use App\Models\Patient;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Toont de kaart van een actieve patiënt. Een onbekend of inactief nummer levert geen persoonsgegevens.
 */
class PatientBekijkenController extends Controller
{
    public function show(string $patientnummer): View|Response
    {
        try {
            $this->controleerAssistent();

            $patient = Patient::query()
                ->where('Patientnummer', $patientnummer)
                ->where('IsActief', true)
                ->first();

            if ($patient === null) {
                return view('patienten.ontbreekt');
            }

            return view('patienten.bekijken', ['patient' => $patient]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout(request(), $exception);
        }
    }

    private function controleerAssistent(): void
    {
        $gebruiker = Auth::user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->load('rol');
        abort_unless($gebruiker->rol?->Naam === 'Assistent', 403);
    }
}
