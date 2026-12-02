<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Beschikbaarheidsdag;
use App\Models\Gebruiker;
use App\Models\Medewerker;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Plant een controle bij een tandarts of een gebitsreiniging bij een mondhygiënist.
 * Een patiënt boekt alleen een controle voor zichzelf. Een assistent plant beide types en vult een patiëntnummer in.
 * Vrije tijden zijn werkdagen van 09:00 tot 17:00, in blokken van 30 minuten, op de klok van Amsterdam.
 * Heeft een behandelaar voor een dag zelf tijden opgeslagen, dan gelden alleen die tijden.
 */
class AfspraakInplannenController extends Controller
{
    private const BEHANDELAARS = [
        'Controle' => 'Tandarts',
        'Gebitsreiniging' => 'Mondhygiënist',
    ];

    private const PRAKTIJKTIJDZONE = 'Europe/Amsterdam';

    private const SLOTMINUTEN = 30;

    private const OVERZICHT_WERKDAGEN = 10;

    public function create(Request $request): View|Response
    {
        try {
            return $this->formulier($request);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function formulier(Request $request): View|RedirectResponse
    {
        $gebruiker = $this->boekendeGebruiker($request);
        $assistent = $gebruiker->rol->Naam === 'Assistent';
        $typen = $this->afspraaktypen($assistent);
        $behandeling = $assistent || $request->filled('behandeling') ? null : 'Controle';
        $dagen = [];
        $heeftBehandelaar = false;

        if ($request->filled('behandeling') || $behandeling !== null) {
            $validator = Validator::make(
                ['behandeling' => $request->filled('behandeling') ? $request->query('behandeling') : $behandeling],
                ['behandeling' => ['required', 'string', Rule::in(array_keys($typen))]],
                $this->keuzemeldingen($assistent),
            );

            if ($validator->fails()) {
                return redirect()->route('afspraken.inplannen')->withErrors($validator);
            }

            $behandeling = $validator->validated()['behandeling'];
            $behandelaren = $this->behandelaren($behandeling)->orderBy('Achternaam')->orderBy('Voornaam')->get();
            $heeftBehandelaar = $behandelaren->isNotEmpty();
            $patientId = $assistent ? null : $gebruiker->patient->Id;
            $dagen = $this->beschikbareDagen($behandelaren, $patientId, today(self::PRAKTIJKTIJDZONE));
        }

        $gekozen = $this->gekozenSlot($dagen, $request->string('slot')->toString());

        return view('afspraak-inplannen', [
            'assistent' => $assistent,
            'afspraaktypen' => array_keys($typen),
            'behandeling' => $behandeling,
            'dagen' => $dagen,
            'heeftBehandelaar' => $heeftBehandelaar,
            'gekozen' => $gekozen,
            'slotOnbekend' => $request->filled('slot') && $gekozen === null && $behandeling !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse|Response
    {
        try {
            return $this->boeken($request);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    private function boeken(Request $request): RedirectResponse
    {
        $gebruiker = $this->boekendeGebruiker($request);
        $assistent = $gebruiker->rol->Naam === 'Assistent';
        $regels = $this->keuzeregels($assistent) + [
            'medewerker_id' => ['required', 'integer', 'min:1'],
            'tijd' => ['required', 'date_format:H:i'],
        ];

        if ($assistent) {
            $regels['patientnummer'] = ['required', 'string', 'regex:/^P-[0-9]{5}$/D'];
        }

        // Het bevestigingsformulier stuurt één slot. Een post met losse velden blijft geldig.
        if ($request->filled('slot')) {
            $delen = explode('|', (string) $request->string('slot'), 3);
            $request->merge([
                'datum' => $delen[0] ?? '',
                'medewerker_id' => $delen[1] ?? '',
                'tijd' => $delen[2] ?? '',
            ]);
        }

        $gegevens = $request->validate($regels, $this->keuzemeldingen($assistent) + [
            'medewerker_id.*' => 'Kies een geldige behandelaar.',
            'tijd.*' => 'Kies een geldig tijdstip.',
            'patientnummer.*' => 'Vul een patiëntnummer in zoals P-10248.',
        ]);
        $keuze = ['behandeling' => $gegevens['behandeling']];
        $bevestiging = null;

        try {
            DB::transaction(function () use ($gegevens, $assistent, $gebruiker, &$bevestiging): void {
                $patienten = Patient::query()->where('IsActief', true);
                $patient = $assistent
                    ? $patienten->where('Patientnummer', $gegevens['patientnummer'])->lockForUpdate()->first()
                    : $patienten->whereKey($gebruiker->patient->Id)->lockForUpdate()->first();

                if ($patient === null) {
                    throw ValidationException::withMessages(['patientnummer' => 'Er is geen actieve patiënt gevonden.']);
                }

                $medewerker = $this->behandelaren($gegevens['behandeling'])
                    ->whereKey($gegevens['medewerker_id'])
                    ->lockForUpdate()
                    ->first();

                if ($medewerker === null) {
                    throw ValidationException::withMessages(['medewerker_id' => 'Deze behandelaar is niet beschikbaar voor dit afspraaktype.']);
                }

                $vrijeTijden = $this->vrijeTijden($gegevens['datum'], $medewerker->Id, $patient->Id, vergrendelen: true);

                if (! in_array($gegevens['tijd'], $vrijeTijden, true)) {
                    throw ValidationException::withMessages(['tijd' => 'Dit tijdstip is niet (meer) beschikbaar. Kies een ander tijdstip.']);
                }

                $afspraak = $medewerker->afspraken()->create([
                    'PatientId' => $patient->Id,
                    'Datum' => $gegevens['datum'],
                    'Tijd' => $gegevens['tijd'].':00',
                    'Behandeling' => $gegevens['behandeling'],
                    'Status' => Afspraak::GEPLAND,
                ]);
                $bevestiging = [
                    'behandeling' => $afspraak->Behandeling,
                    'behandelaar' => $medewerker->volledigeNaam(),
                    'wanneer' => ucfirst($afspraak->Datum->timezone(self::PRAKTIJKTIJDZONE)->locale((string) config('app.locale'))->translatedFormat('l j F Y')).' om '.$gegevens['tijd'],
                ];
            }, attempts: 3);
        } catch (ValidationException $exception) {
            return redirect()->route('afspraken.inplannen', $keuze)->withErrors($exception->errors())->withInput();
        }

        return redirect()->route('afspraken.inplannen', $keuze)->with('bevestigd', $bevestiging);
    }

    /**
     * Alleen een actieve patiënt of assistent mag boeken. De rol én het persoonsrecord moeten actief zijn.
     */
    private function boekendeGebruiker(Request $request): Gebruiker
    {
        $gebruiker = $request->user();
        abort_unless($gebruiker instanceof Gebruiker && $gebruiker->IsActief && $gebruiker->rol?->IsActief, 403);

        $magBoeken = match ($gebruiker->rol->Naam) {
            'Patiënt' => $gebruiker->patient?->IsActief,
            'Assistent' => $gebruiker->medewerker?->IsActief,
            default => false,
        };
        abort_unless($magBoeken, 403);

        return $gebruiker;
    }

    /** @return Builder<Medewerker> */
    private function behandelaren(string $behandeling): Builder
    {
        return Medewerker::query()
            ->where('IsActief', true)
            ->whereHas('gebruiker', function (Builder $query) use ($behandeling): void {
                $query->where('IsActief', true)
                    ->whereHas('rol', fn (Builder $rol) => $rol
                        ->where('IsActief', true)
                        ->where('Naam', self::BEHANDELAARS[$behandeling]));
            });
    }

    /**
     * Dagen en behandelaren zonder vrij moment worden weggelaten.
     * Een afspraak van de patiënt zelf blokkeert dat tijdstip bij elke behandelaar.
     *
     * @param  Collection<int, Medewerker>  $behandelaren
     * @return list<array{datum: string, label: string, behandelaren: list<array{medewerker: Medewerker, tijden: list<string>}>}>
     */
    private function beschikbareDagen(Collection $behandelaren, ?int $patientId, Carbon $vanaf): array
    {
        if ($behandelaren->isEmpty()) {
            return [];
        }

        $werkdagen = $this->werkdagen($vanaf, self::OVERZICHT_WERKDAGEN);
        $ingesteld = Beschikbaarheidsdag::query()
            ->with('tijden')
            ->whereIn('MedewerkerId', $behandelaren->modelKeys())
            ->whereBetween('Datum', [$werkdagen[0]->toDateString(), $werkdagen[array_key_last($werkdagen)]->toDateString()])
            ->get()
            ->keyBy(fn (Beschikbaarheidsdag $dag): string => $dag->MedewerkerId.'|'.$dag->Datum->toDateString());
        $afspraken = Afspraak::query()
            ->whereBetween('Datum', [$werkdagen[0]->toDateString(), $werkdagen[array_key_last($werkdagen)]->toDateString()])
            ->where(function (Builder $query) use ($behandelaren, $patientId): void {
                $query->whereIn('MedewerkerId', $behandelaren->modelKeys());
                if ($patientId !== null) {
                    $query->orWhere('PatientId', $patientId);
                }
            })
            ->get(['MedewerkerId', 'PatientId', 'Datum', 'Tijd']);

        $dagen = [];

        foreach ($werkdagen as $dag) {
            $rij = [];

            foreach ($behandelaren as $medewerker) {
                $beperking = $ingesteld->get($medewerker->Id.'|'.$dag->toDateString());
                $tijden = $this->openTijden($dag, $afspraken
                    ->filter(fn (Afspraak $afspraak): bool => $afspraak->Datum->toDateString() === $dag->toDateString()
                        && ((int) $afspraak->MedewerkerId === $medewerker->Id
                            || ($patientId !== null && (int) $afspraak->PatientId === $patientId)))
                    ->pluck('Tijd'), $beperking === null ? null : $beperking->tijden->pluck('Tijd'));

                if ($tijden !== []) {
                    $rij[] = ['medewerker' => $medewerker, 'tijden' => $tijden];
                }
            }

            if ($rij !== []) {
                $dagen[] = [
                    'datum' => $dag->toDateString(),
                    'label' => ucfirst($dag->locale((string) config('app.locale'))->translatedFormat('l j F Y')),
                    'behandelaren' => $rij,
                ];
            }
        }

        return $dagen;
    }

    /**
     * Een slot uit de url telt alleen als het nog in het vrije overzicht staat.
     *
     * @param  list<array{datum: string, label: string, behandelaren: list<array{medewerker: Medewerker, tijden: list<string>}>}>  $dagen
     * @return array{slot: string, label: string, tijd: string, medewerker: Medewerker}|null
     */
    private function gekozenSlot(array $dagen, string $slot): ?array
    {
        if ($slot === '') {
            return null;
        }

        foreach ($dagen as $dag) {
            foreach ($dag['behandelaren'] as $rij) {
                foreach ($rij['tijden'] as $tijd) {
                    $waarde = $dag['datum'].'|'.$rij['medewerker']->Id.'|'.$tijd;

                    if ($waarde === $slot) {
                        return [
                            'slot' => $waarde,
                            'label' => $dag['label'],
                            'tijd' => $tijd,
                            'medewerker' => $rij['medewerker'],
                        ];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Weekenddagen tellen niet mee, dus tien dagen zijn tien werkdagen.
     *
     * @return list<Carbon>
     */
    private function werkdagen(Carbon $vanaf, int $aantal): array
    {
        $cursor = $vanaf->copy()->timezone(self::PRAKTIJKTIJDZONE)->startOfDay();
        $dagen = [];

        while (count($dagen) < $aantal) {
            if (! $cursor->isWeekend()) {
                $dagen[] = $cursor->copy();
            }

            $cursor->addDay();
        }

        return $dagen;
    }

    /**
     * Tijdens het opslaan worden de bestaande rijen vergrendeld, zodat twee verzoeken hetzelfde moment niet allebei kunnen pakken.
     *
     * @return list<string>
     */
    private function vrijeTijden(string $datum, int $medewerkerId, ?int $patientId, bool $vergrendelen = false): array
    {
        $dag = Carbon::parse($datum, self::PRAKTIJKTIJDZONE)->startOfDay();

        if ($dag->isWeekend()) {
            return [];
        }

        $afspraken = Afspraak::query()
            ->whereDate('Datum', $datum)
            ->where(function (Builder $query) use ($medewerkerId, $patientId): void {
                $query->where('MedewerkerId', $medewerkerId);
                if ($patientId !== null) {
                    $query->orWhere('PatientId', $patientId);
                }
            });

        if ($vergrendelen) {
            $afspraken->lockForUpdate();
        }

        $beperking = Beschikbaarheidsdag::query()
            ->with('tijden')
            ->where('MedewerkerId', $medewerkerId)
            ->whereDate('Datum', $datum)
            ->first();

        return $this->openTijden(
            $dag,
            $afspraken->pluck('Tijd'),
            $beperking === null ? null : $beperking->tijden->pluck('Tijd'),
        );
    }

    /**
     * Een bezet blok van 30 minuten overlapt de buren: 09:15 blokkeert 09:00 en 09:30.
     * Een tijdstip dat al begonnen is, wordt niet meer aangeboden.
     *
     * @param  \Illuminate\Support\Collection<int, mixed>  $tijden
     * @param  \Illuminate\Support\Collection<int, mixed>|null  $toegestaan  null houdt het standaard rooster
     * @return list<string>
     */
    private function openTijden(Carbon $dag, \Illuminate\Support\Collection $tijden, ?\Illuminate\Support\Collection $toegestaan = null): array
    {
        if ($toegestaan !== null && $toegestaan->isEmpty()) {
            return [];
        }

        $toegestaneTijden = $toegestaan?->map(fn (mixed $tijd): string => substr((string) $tijd, 0, 5));
        $geboekteTijden = $tijden->map(
            fn (mixed $tijd): Carbon => Carbon::parse($dag->toDateString().' '.$tijd, self::PRAKTIJKTIJDZONE),
        );
        $nu = now(self::PRAKTIJKTIJDZONE);
        $start = $dag->copy()->setTime(9, 0);
        $sluiting = $dag->copy()->setTime(17, 0);
        $vrijeTijden = [];

        for (; $start < $sluiting; $start->addMinutes(self::SLOTMINUTEN)) {
            if ($toegestaneTijden !== null && ! $toegestaneTijden->contains($start->format('H:i'))) {
                continue;
            }

            $einde = $start->copy()->addMinutes(self::SLOTMINUTEN);
            $overlap = $geboekteTijden->contains(
                fn (Carbon $geboekt): bool => $geboekt < $einde && $geboekt->copy()->addMinutes(self::SLOTMINUTEN) > $start,
            );

            if ($start > $nu && ! $overlap) {
                $vrijeTijden[] = $start->format('H:i');
            }
        }

        return $vrijeTijden;
    }

    /**
     * Een patiënt plant zelf alleen een controle. De assistent plant ook een gebitsreiniging.
     *
     * @return array<string, string>
     */
    private function afspraaktypen(bool $assistent): array
    {
        if ($assistent) {
            return self::BEHANDELAARS;
        }

        return ['Controle' => 'Tandarts'];
    }

    /** @return array{behandeling: array, datum: array} */
    private function keuzeregels(bool $assistent): array
    {
        return [
            'behandeling' => ['required', 'string', Rule::in(array_keys($this->afspraaktypen($assistent)))],
            'datum' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.today(self::PRAKTIJKTIJDZONE)->toDateString()],
        ];
    }

    /** @return array<string, string> */
    private function keuzemeldingen(bool $assistent): array
    {
        return [
            'behandeling.required' => 'Kies een geldig afspraaktype.',
            'behandeling.in' => $assistent
                ? 'Kies een geldig afspraaktype.'
                : 'Je kunt alleen een controle inplannen.',
            'behandeling.*' => 'Kies een geldig afspraaktype.',
            'datum.*' => 'Kies een geldige datum vanaf vandaag.',
        ];
    }
}
