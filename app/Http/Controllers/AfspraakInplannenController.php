<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Medewerker;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AfspraakInplannenController extends Controller
{
    private const BEHANDELAARS = [
        'Controle' => 'Tandarts',
        'Gebitsreiniging' => 'Mondhygiënist',
    ];

    private const PRAKTIJKTIJDZONE = 'Europe/Amsterdam';

    private const SLOTMINUTEN = 30;

    public function create(Request $request): View|RedirectResponse
    {
        $gebruiker = $this->boekendeGebruiker($request);
        $assistent = $gebruiker->rol->Naam === 'Assistent';
        $vandaag = today(self::PRAKTIJKTIJDZONE)->toDateString();
        $behandelaren = [];
        $behandeling = null;
        $datum = $vandaag;

        if ($request->hasAny(['behandeling', 'datum'])) {
            $validator = Validator::make($request->query(), $this->keuzeregels(), $this->keuzemeldingen());

            if ($validator->fails()) {
                return redirect()->route('afspraken.inplannen')->withErrors($validator);
            }

            ['behandeling' => $behandeling, 'datum' => $datum] = $validator->validated();
            $patientId = $assistent ? null : $gebruiker->patient->Id;

            foreach ($this->behandelaren($behandeling)->orderBy('Achternaam')->orderBy('Voornaam')->get() as $medewerker) {
                $behandelaren[] = [
                    'medewerker' => $medewerker,
                    'tijden' => $this->vrijeTijden($datum, $medewerker->Id, $patientId),
                ];
            }
        }

        return view('afspraak-inplannen', [
            'assistent' => $assistent,
            'afspraaktypen' => array_keys(self::BEHANDELAARS),
            'behandeling' => $behandeling,
            'datum' => $datum,
            'vandaag' => $vandaag,
            'behandelaren' => $behandelaren,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $gebruiker = $this->boekendeGebruiker($request);
        $assistent = $gebruiker->rol->Naam === 'Assistent';
        $regels = $this->keuzeregels() + [
            'medewerker_id' => ['required', 'integer', 'min:1'],
            'tijd' => ['required', 'date_format:H:i'],
        ];

        if ($assistent) {
            $regels['patientnummer'] = ['required', 'string', 'regex:/^P-[0-9]{5}$/D'];
        }

        $gegevens = $request->validate($regels, $this->keuzemeldingen() + [
            'medewerker_id.*' => 'Kies een geldige behandelaar.',
            'tijd.*' => 'Kies een geldig tijdstip.',
            'patientnummer.*' => 'Vul een patiëntnummer in zoals P-10248.',
        ]);
        $keuze = ['behandeling' => $gegevens['behandeling'], 'datum' => $gegevens['datum']];

        try {
            DB::transaction(function () use ($gegevens, $assistent, $gebruiker): void {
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

                $medewerker->afspraken()->create([
                    'PatientId' => $patient->Id,
                    'Datum' => $gegevens['datum'],
                    'Tijd' => $gegevens['tijd'].':00',
                    'Behandeling' => $gegevens['behandeling'],
                ]);
            }, attempts: 3);
        } catch (ValidationException $exception) {
            return redirect()->route('afspraken.inplannen', $keuze)->withErrors($exception->errors())->withInput();
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('afspraken.inplannen')->withErrors([
                'opslag' => 'De afspraak kon niet worden opgeslagen. Probeer het later opnieuw.',
            ]);
        }

        return redirect()->route('afspraken.inplannen', $keuze)
            ->with('status', 'Afspraak ingepland voor '.$gegevens['datum'].' om '.$gegevens['tijd'].'.');
    }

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

    /** @return list<string> */
    private function vrijeTijden(string $datum, int $medewerkerId, ?int $patientId, bool $vergrendelen = false): array
    {
        $open = Carbon::parse($datum.' 09:00', self::PRAKTIJKTIJDZONE);
        if ($open->isWeekend()) {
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

        $geboekteTijden = $afspraken->pluck('Tijd')->map(
            fn (string $tijd): Carbon => Carbon::parse($datum.' '.$tijd, self::PRAKTIJKTIJDZONE),
        );
        $nu = now(self::PRAKTIJKTIJDZONE);
        $sluiting = $open->copy()->setTime(17, 0);
        $vrijeTijden = [];

        for ($start = $open; $start < $sluiting; $start->addMinutes(self::SLOTMINUTEN)) {
            $einde = $start->copy()->addMinutes(self::SLOTMINUTEN);
            $overlap = $geboekteTijden->contains(fn (Carbon $geboekt): bool => $geboekt < $einde && $geboekt->copy()->addMinutes(self::SLOTMINUTEN) > $start);

            if ($start > $nu && ! $overlap) {
                $vrijeTijden[] = $start->format('H:i');
            }
        }

        return $vrijeTijden;
    }

    /** @return array{behandeling: array, datum: array} */
    private function keuzeregels(): array
    {
        return [
            'behandeling' => ['required', 'string', Rule::in(array_keys(self::BEHANDELAARS))],
            'datum' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.today(self::PRAKTIJKTIJDZONE)->toDateString()],
        ];
    }

    /** @return array<string, string> */
    private function keuzemeldingen(): array
    {
        return [
            'behandeling.*' => 'Kies een geldig afspraaktype.',
            'datum.*' => 'Kies een geldige datum vanaf vandaag.',
        ];
    }
}
