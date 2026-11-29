<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/inloggen');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $renderDatabaseError = function (Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            if ($request->is('afspraken/inplannen')) {
                return response()->view('afspraak-inplannen-database-fout', ['databaseFout' => true], 503);
            }

            $datumWeergave = ucfirst(today()
                ->locale((string) config('app.locale'))
                ->translatedFormat('l j F Y'));

            if ($request->is('mondhygienist/patienten*')) {
                $activeSection = 'patienten';
                $titel = 'Patiënten';
                $melding = 'De patiëntgegevens kunnen niet worden geladen.';
            } elseif ($request->is('mondhygienist/afspraken*')) {
                $activeSection = 'afspraken';
                $titel = 'Afspraakdetails';
                $melding = 'De afspraakgegevens kunnen niet worden geladen.';
            } else {
                $activeSection = 'agenda';
                $titel = 'Agenda vandaag';
                $melding = 'De agenda-informatie kan op dit moment niet worden geladen. Probeer het later opnieuw.';
            }

            return response()->view('mondhygienist.database-fout', [
                'naam' => 'Mondhygiënist',
                'datumWeergave' => $datumWeergave,
                'activeSection' => $activeSection,
                'titel' => $titel,
                'melding' => $melding,
                'databaseFout' => true,
            ], 503);
        };

        $exceptions->render(function (QueryException $exception, Request $request) use ($renderDatabaseError) {
            return $renderDatabaseError($request);
        });

        $exceptions->render(function (PDOException $exception, Request $request) use ($renderDatabaseError) {
            return $renderDatabaseError($request);
        });

        $exceptions->render(function (SQLiteDatabaseDoesNotExistException $exception, Request $request) use ($renderDatabaseError) {
            return $renderDatabaseError($request);
        });
    })->create();
