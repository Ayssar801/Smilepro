<?php

namespace App\Models\Concerns;

use Throwable;

trait VangtDatabasefout
{
    /**
     * Een model stuurt geen HTML terug. De fout gaat door naar de controller,
     * die er de databasepagina van maakt.
     */
    protected function vang(callable $actie): mixed
    {
        try {
            return $actie();
        } catch (Throwable $exception) {
            throw $exception;
        }
    }
}
