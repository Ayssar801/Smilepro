<?php

namespace App\Http\Controllers;

use App\Exceptions\DatabaseFout;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

abstract class Controller
{
    /**
     * Een databasefout wordt de bestaande foutpagina.
     * Validatie, 403 en 404 worden niet opgevangen en lopen gewoon door.
     */
    protected function vangDatabasefout(Request $request, Throwable $exception): Response
    {
        if (! DatabaseFout::van($exception)) {
            throw $exception;
        }

        return DatabaseFout::antwoord($request);
    }
}
