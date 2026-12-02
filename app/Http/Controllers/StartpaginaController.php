<?php

namespace App\Http\Controllers;

use App\Models\Gebruiker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Publieke startpagina voor bezoekers zonder account.
 */
class StartpaginaController extends Controller
{
    public function index(Request $request): View|RedirectResponse|Response
    {
        try {
            $gebruiker = $request->user();

            if ($gebruiker instanceof Gebruiker) {
                $gebruiker->loadMissing('rol');

                return redirect()->route($gebruiker->startroute());
            }

            return view('startpagina');
        } catch (Throwable $exception) {
            return $this->vangDatabasefout($request, $exception);
        }
    }
}
