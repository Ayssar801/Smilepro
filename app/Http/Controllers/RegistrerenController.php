<?php

namespace App\Http\Controllers;

use App\Models\Gebruiker;
use App\Models\Patient;
use App\Models\Rol;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Een bezoeker maakt zelf een account en is daarna meteen een actieve patiënt.
 */
class RegistrerenController extends Controller
{
    public function create(): View|Response
    {
        try {
            $gebruiker = $this->ingelogdeGebruiker();

            if ($gebruiker !== null) {
                return redirect()->route($gebruiker->startroute());
            }

            return view('registreren');
        } catch (Throwable $exception) {
            return $this->vangDatabasefout(request(), $exception);
        }
    }

    public function store(Request $request): RedirectResponse|Response
    {
        try {
            return $this->registreren($request);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function registreren(Request $request): RedirectResponse
    {
        $gebruiker = $this->ingelogdeGebruiker();

        if ($gebruiker !== null) {
            return redirect()->route($gebruiker->startroute());
        }

        $request->merge([
            'emailadres' => strtolower(trim((string) $request->input('emailadres'))),
        ]);

        $gegevens = $request->validate([
            'voornaam' => ['required', 'string', 'max:100'],
            'achternaam' => ['required', 'string', 'max:100'],
            'geboortedatum' => ['required', 'date', 'before:today'],
            'telefoonnummer' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\\s-]{6,20}$/'],
            'emailadres' => ['required', 'email', 'max:150', 'unique:Gebruiker,Emailadres', 'unique:Patient,Emailadres'],
            'straat' => ['required', 'string', 'max:100'],
            'huisnummer' => ['required', 'string', 'max:10'],
            'postcode' => ['required', 'string', 'regex:/^\\d{4}\\s?[A-Za-z]{2}$/'],
            'woonplaats' => ['required', 'string', 'max:100'],
            'wachtwoord' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'voornaam.required' => 'Vul je voornaam in.',
            'achternaam.required' => 'Vul je achternaam in.',
            'geboortedatum.required' => 'Vul je geboortedatum in.',
            'geboortedatum.date' => 'Vul een geldige geboortedatum in.',
            'geboortedatum.before' => 'De geboortedatum moet in het verleden liggen.',
            'telefoonnummer.regex' => 'Vul een geldig telefoonnummer in.',
            'emailadres.required' => 'Vul je e-mailadres in.',
            'emailadres.email' => 'Vul een geldig e-mailadres in.',
            'emailadres.unique' => 'Dit e-mailadres is al in gebruik.',
            'straat.required' => 'Vul de straat in.',
            'huisnummer.required' => 'Vul het huisnummer in.',
            'postcode.required' => 'Vul de postcode in.',
            'postcode.regex' => 'Vul een postcode in als 1234 AB.',
            'woonplaats.required' => 'Vul de woonplaats in.',
            'wachtwoord.required' => 'Vul een wachtwoord in.',
            'wachtwoord.min' => 'Kies een wachtwoord van minstens 8 tekens.',
            'wachtwoord.confirmed' => 'De wachtwoorden komen niet overeen.',
        ]);

        $voornaam = trim($gegevens['voornaam']);
        $achternaam = trim($gegevens['achternaam']);
        $postcode = strtoupper(preg_replace('/\\s+/', '', $gegevens['postcode']) ?? '');
        $postcode = substr($postcode, 0, 4).' '.substr($postcode, 4);

        $alGeregistreerd = Patient::query()
            ->where('Voornaam', $voornaam)
            ->where('Achternaam', $achternaam)
            ->whereDate('Geboortedatum', $gegevens['geboortedatum'])
            ->exists();

        if ($alGeregistreerd) {
            return back()
                ->withInput()
                ->withErrors(['voornaam' => 'Deze patiënt staat al geregistreerd.']);
        }

        $rol = Rol::query()->where('Naam', 'Patiënt')->where('IsActief', true)->first();

        if ($rol === null) {
            return back()
                ->withInput()
                ->withErrors(['emailadres' => 'Registreren is tijdelijk niet mogelijk.']);
        }

        $account = DB::transaction(function () use ($gegevens, $voornaam, $achternaam, $postcode, $rol): Gebruiker {
            $account = Gebruiker::query()->create([
                'RolId' => $rol->Id,
                'Emailadres' => $gegevens['emailadres'],
                'Wachtwoord' => $gegevens['wachtwoord'],
                'IsActief' => true,
            ]);

            Patient::query()->create([
                'GebruikerId' => $account->Id,
                'Patientnummer' => Patient::volgendNummer(),
                'Voornaam' => $voornaam,
                'Achternaam' => $achternaam,
                'Geboortedatum' => $gegevens['geboortedatum'],
                'Telefoonnummer' => $gegevens['telefoonnummer'] ?: null,
                'Emailadres' => $gegevens['emailadres'],
                'Straat' => trim($gegevens['straat']),
                'Huisnummer' => trim($gegevens['huisnummer']),
                'Postcode' => $postcode,
                'Woonplaats' => trim($gegevens['woonplaats']),
                'IsActief' => true,
            ]);

            return $account;
        });

        Auth::login($account);
        $request->session()->regenerate();

        return redirect()->route('patient.dashboard');
    }

    private function ingelogdeGebruiker(): ?Gebruiker
    {
        $gebruiker = Auth::user();

        if (! $gebruiker instanceof Gebruiker) {
            return null;
        }

        $gebruiker->loadMissing('rol');

        return $gebruiker;
    }
}
