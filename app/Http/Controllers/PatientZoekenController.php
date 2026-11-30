<?php

namespace App\Http\Controllers;

use App\Models\Gebruiker;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Zoekpagina van de assistent. Zonder zoekterm staan de eerste vijf actieve patiënten als overzicht.
 * Een lege zoekterm toont een melding en geen persoonsgegevens.
 */
class PatientZoekenController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            return $this->zoekpagina($request);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function zoekpagina(Request $request): View
    {
        $this->controleerAssistent();

        $zoekterm = trim((string) $request->query('zoekterm', ''));
        $zoektype = $request->query('zoektype', 'naam') === 'patientnummer' ? 'patientnummer' : 'naam';
        $gezocht = $request->exists('zoekterm');
        $overzicht = false;
        $patienten = collect();
        $melding = null;

        if ($gezocht && $zoekterm === '') {
            $melding = 'Vul een naam of patiëntnummer in. Er worden geen patiëntgegevens getoond.';
        } elseif ($gezocht) {
            $patienten = $this->zoek($zoekterm, $zoektype);

            if ($patienten->isEmpty()) {
                $melding = 'Geen patiënt gevonden. Er worden geen patiëntgegevens getoond.';
            }
        } else {
            $patienten = $this->overzicht();
            $overzicht = true;
        }

        return view('patienten.zoeken', [
            'zoekterm' => $zoekterm,
            'zoektype' => $zoektype,
            'gezocht' => $gezocht,
            'overzicht' => $overzicht,
            'patienten' => $patienten,
            'melding' => $melding,
        ]);
    }

    private function controleerAssistent(): void
    {
        $gebruiker = Auth::user();
        abort_unless($gebruiker instanceof Gebruiker, 403);

        $gebruiker->load('rol');
        abort_unless($gebruiker->rol?->Naam === 'Assistent', 403);
    }

    /**
     * @return Collection<int, Patient>
     */
    private function overzicht(): Collection
    {
        return Patient::query()
            ->where('IsActief', true)
            ->orderBy('Achternaam')
            ->orderBy('Voornaam')
            ->limit(5)
            ->get();
    }

    /**
     * % en _ in de zoekterm blijven letterlijk, anders wordt elk teken een jokerteken.
     * De volledige naam wordt mee gezocht. SQLite heeft geen CONCAT.
     *
     * @return Collection<int, Patient>
     */
    private function zoek(string $zoekterm, string $zoektype): Collection
    {
        $like = '%'.addcslashes($zoekterm, '%_\\').'%';

        $query = Patient::query()
            ->where('IsActief', true)
            ->orderBy('Achternaam')
            ->orderBy('Voornaam');

        if ($zoektype === 'patientnummer') {
            return $query->where('Patientnummer', 'like', $like)->get();
        }

        $concat = DB::getDriverName() === 'sqlite'
            ? "Voornaam || ' ' || Achternaam"
            : "CONCAT(Voornaam, ' ', Achternaam)";

        return $query
            ->where(function (Builder $builder) use ($like, $concat): void {
                $builder->where('Voornaam', 'like', $like)
                    ->orWhere('Achternaam', 'like', $like)
                    ->orWhereRaw($concat.' like ?', [$like]);
            })
            ->get();
    }
}
