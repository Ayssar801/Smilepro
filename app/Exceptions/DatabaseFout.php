<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use PDOException;
use Throwable;

/**
 * Herkent een mislukte databaseverbinding en toont daarvoor een pagina.
 * De sessie staat zelf in de database en wordt daarom losgekoppeld voordat die pagina wordt opgebouwd.
 */
class DatabaseFout
{
    /** Laravel wikkelt de oorspronkelijke fout in, dus de hele keten wordt bekeken. */
    public static function van(Throwable $exception): bool
    {
        $huidige = $exception;

        while ($huidige !== null) {
            if (self::isVerbindingsfout($huidige)) {
                return true;
            }

            $huidige = $huidige->getPrevious();
        }

        return false;
    }

    /**
     * Een ontbrekende tabel komt ook als queryfout binnen en krijgt dezelfde pagina.
     * Alleen deze InvalidArgumentException-teksten horen bij een lege of onbekende verbinding.
     */
    private static function isVerbindingsfout(Throwable $exception): bool
    {
        if ($exception instanceof QueryException || $exception instanceof PDOException || $exception instanceof SQLiteDatabaseDoesNotExistException) {
            return true;
        }

        if (! $exception instanceof InvalidArgumentException) {
            return false;
        }

        $melding = $exception->getMessage();

        return str_contains($melding, 'Database connection [')
            || str_contains($melding, 'Unsupported driver [')
            || str_contains($melding, 'Database file at path [');
    }

    /** De database-sessie wordt vervangen door een tijdelijke, anders faalt de foutpagina op dezelfde verbinding. */
    public static function antwoord(Request $request): Response
    {
        config(['session.driver' => 'array']);
        app()->forgetInstance('session');
        app()->forgetInstance('session.store');

        $pagina = self::pagina($request);

        return response()->view($pagina['view'], $pagina['data'], 503);
    }

    /**
     * @return array{view: string, data: array<string, mixed>}
     */
    private static function pagina(Request $request): array
    {
        if ($request->is('afspraken/inplannen')) {
            return [
                'view' => 'afspraak-inplannen-database-fout',
                'data' => [
                    'databaseFout' => true,
                ],
            ];
        }

        if ($request->is('mondhygienist/patienten*')) {
            return self::mondhygienist(
                'patienten',
                'Patiënten',
                'De patiëntgegevens kunnen niet worden geladen.',
            );
        }

        if ($request->is('mondhygienist/afspraken*')) {
            return self::mondhygienist(
                'afspraken',
                'Afspraakdetails',
                'De afspraakgegevens kunnen niet worden geladen.',
            );
        }

        if ($request->is('mondhygienist')) {
            return self::mondhygienist(
                'agenda',
                'Agenda',
                'De agenda-informatie kan op dit moment niet worden geladen. Probeer het later opnieuw.',
            );
        }

        if ($request->is('assistent/patienten')) {
            return self::overzicht(
                'Assistent',
                'Patiënt zoeken',
                'Zoek op naam of patiëntnummer',
                'De patiëntgegevens kunnen niet worden geladen.',
            );
        }

        if ($request->is('assistent/patienten/*') && ! $request->is('assistent/patienten/toevoegen')) {
            return self::overzicht(
                'Assistent',
                'Patiënt bekijken',
                'Gegevens van de geselecteerde patiënt',
                'De patiëntgegevens kunnen niet worden geladen.',
            );
        }

        if ($request->is('beheerder/medewerkers')) {
            return self::overzicht(
                'Beheerder',
                'Medewerkers bekijken',
                'Overzicht van medewerkers, rol en status',
                'De medewerkersgegevens kunnen niet worden geladen.',
            );
        }

        return self::algemeen('De verbinding met de database is mislukt. Probeer het later opnieuw.');
    }

    /**
     * @return array{view: string, data: array<string, mixed>}
     */
    private static function mondhygienist(string $activeSection, string $titel, string $melding): array
    {
        return [
            'view' => 'mondhygienist.database-fout',
            'data' => [
                'naam' => 'Mondhygiënist',
                'datumWeergave' => ucfirst(today()
                    ->locale((string) config('app.locale'))
                    ->translatedFormat('l j F Y')),
                'activeSection' => $activeSection,
                'titel' => $titel,
                'melding' => $melding,
                'databaseFout' => true,
                'home' => route('login'),
            ],
        ];
    }

    /**
     * @return array{view: string, data: array<string, mixed>}
     */
    private static function overzicht(string $rol, string $titel, string $lead, string $melding): array
    {
        return [
            'view' => 'fouten.overzicht',
            'data' => [
                'huidigeRol' => $rol,
                'home' => route('login'),
                'databaseFout' => true,
                'titel' => $titel,
                'lead' => $lead,
                'melding' => $melding,
            ],
        ];
    }

    /**
     * @return array{view: string, data: array<string, mixed>}
     */
    private static function algemeen(string $melding): array
    {
        return [
            'view' => 'fouten.database',
            'data' => [
                'home' => route('login'),
                'databaseFout' => true,
                'melding' => $melding,
            ],
        ];
    }
}
