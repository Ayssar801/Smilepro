<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Models\Beschikbaarheidsdag;
use App\Models\Gebruiker;
use App\Models\Medewerker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * De tandarts bepaalt per werkdag welke tijden patiënten en de assistent mogen kiezen.
 */
class TandartsBeschikbaarheidController extends Controller
{
    private const PRAKTIJKTIJDZONE = 'Europe/Amsterdam';

    public function index(Request $request): View|Response
    {
        try {
            $gebruiker = $this->tandarts($request);
            $datum = $this->datum($request);
            $bezet = $this->bezetteTijden($gebruiker->medewerker, $datum);
            $opgeslagen = Beschikbaarheidsdag::query()
                ->with('tijden')
                ->where('MedewerkerId', $gebruiker->medewerker->Id)
                ->whereDate('Datum', $datum->toDateString())
                ->first();
            $gekozen = $opgeslagen === null
                ? collect($this->rooster())
                : $opgeslagen->tijden->map(fn ($tijd): string => substr((string) $tijd->Tijd, 0, 5));

            return view('tandarts.beschikbaarheid', [
                'naam' => $gebruiker->weergavenaam(),
                'datum' => $datum->toDateString(),
                'rooster' => $this->rooster(),
                'gekozen' => $gekozen,
                'bezet' => $bezet,
            ]);
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }

    public function store(Request $request): RedirectResponse|Response
    {
        try {
            $gebruiker = $this->tandarts($request);
            $gegevens = $request->validate([
                'datum' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today(self::PRAKTIJKTIJDZONE)->toDateString()],
                'tijden' => ['array'],
                'tijden.*' => ['string', 'date_format:H:i'],
            ], [
                'datum.*' => 'Kies een datum vanaf vandaag.',
            ]);
            $datum = Carbon::parse($gegevens['datum'], self::PRAKTIJKTIJDZONE)->startOfDay();

            if ($datum->isWeekend()) {
                return back()->withErrors(['datum' => 'Kies een werkdag.'])->withInput();
            }

            $gekozen = collect($gegevens['tijden'] ?? [])
                ->intersect($this->rooster())
                ->unique()
                ->values();
            $bezet = $this->bezetteTijden($gebruiker->medewerker, $datum);
            $bezetGemist = $bezet->diff($gekozen);

            DB::transaction(function () use ($gebruiker, $datum, $gekozen, $bezet): void {
                $dag = Beschikbaarheidsdag::query()->updateOrCreate(
                    [
                        'MedewerkerId' => $gebruiker->medewerker->Id,
                        'Datum' => $datum->toDateString(),
                    ],
                );
                $dag->tijden()->delete();

                foreach ($gekozen->merge($bezet)->unique()->sort() as $tijd) {
                    $dag->tijden()->create(['Tijd' => $tijd.':00']);
                }
            });

            $melding = 'De beschikbaarheid is opgeslagen.';

            if ($bezetGemist->isNotEmpty()) {
                $melding .= ' '.implode(', ', $bezetGemist->all()).' is bezet. De afspraak blijft staan.';
            }

            return redirect()
                ->route('tandarts.beschikbaarheid', ['datum' => $datum->toDateString()])
                ->with('status', $melding);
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

    private function datum(Request $request): Carbon
    {
        $datum = Carbon::parse(
            $request->string('datum')->toString() ?: today(self::PRAKTIJKTIJDZONE)->toDateString(),
            self::PRAKTIJKTIJDZONE,
        )->startOfDay();

        if ($datum->lt(today(self::PRAKTIJKTIJDZONE)) || $datum->isWeekend()) {
            return today(self::PRAKTIJKTIJDZONE)->startOfDay();
        }

        return $datum;
    }

    /**
     * @return list<string>
     */
    private function rooster(): array
    {
        $tijden = [];
        $start = Carbon::parse('09:00', self::PRAKTIJKTIJDZONE);

        while ($start->format('H:i') < '17:00') {
            $tijden[] = $start->format('H:i');
            $start->addMinutes(30);
        }

        return $tijden;
    }

    /**
     * Een afspraak van 30 minuten bezet ook het overlappende blok ernaast.
     *
     * @return Collection<int, string>
     */
    private function bezetteTijden(Medewerker $medewerker, Carbon $datum): Collection
    {
        $afspraken = $medewerker->afspraken()
            ->whereDate('Datum', $datum->toDateString())
            ->where('Status', '!=', Afspraak::GEANNULEERD)
            ->pluck('Tijd');

        return collect($this->rooster())->filter(function (string $slot) use ($datum, $afspraken): bool {
            $start = Carbon::parse($datum->toDateString().' '.$slot, self::PRAKTIJKTIJDZONE);
            $einde = $start->copy()->addMinutes(30);

            return $afspraken->contains(function (mixed $tijd) use ($datum, $start, $einde): bool {
                $geboekt = Carbon::parse($datum->toDateString().' '.$tijd, self::PRAKTIJKTIJDZONE);

                return $geboekt < $einde && $geboekt->copy()->addMinutes(30) > $start;
            });
        })->values();
    }
}
