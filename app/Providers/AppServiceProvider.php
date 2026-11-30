<?php

namespace App\Providers;

use App\Models\Gebruiker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Zet rol en startlink in de layout. Bij een databasefout wordt de database niet opnieuw geraadpleegd,
     * anders kan de foutpagina zelf niet worden opgebouwd.
     */
    public function boot(): void
    {
        View::composer(['layouts.smilepro', 'layouts.praktijk'], function ($view): void {
            $gegevens = $view->getData();

            if (($gegevens['databaseFout'] ?? false) === true) {
                $view->with([
                    'huidigeRol' => $gegevens['huidigeRol'] ?? null,
                    'home' => $gegevens['home'] ?? route('login'),
                ]);

                return;
            }

            $rol = null;
            $home = route('login');

            try {
                $gebruiker = Auth::user();

                if ($gebruiker instanceof Gebruiker) {
                    $gebruiker->loadMissing('rol');
                    $rol = $gebruiker->rol?->Naam;
                    $home = route($gebruiker->startroute());
                }
            } catch (\Throwable) {
                $rol = null;
                $home = route('login');
            }

            $view->with([
                'huidigeRol' => $rol,
                'home' => $home,
            ]);
        });
    }
}
