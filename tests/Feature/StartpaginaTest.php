<?php

namespace Tests\Feature;

use App\Models\Gebruiker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartpaginaTest extends TestCase
{
    use RefreshDatabase;

    public function test_bezoeker_ziet_de_praktijkpagina_en_kan_zich_inschrijven(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Welkom bij SmilePro')
            ->assertSee('Account maken')
            ->assertSee('Inschrijven')
            ->assertSee('smilepro-praktijk.jpg', false)
            ->assertSee('href="'.route('registreren').'"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_ingelogde_patient_gaat_naar_de_eigen_home(): void
    {
        $this->seed();

        $this->actingAs(Gebruiker::query()->where('Emailadres', 'jan.jansen@example.nl')->firstOrFail())
            ->get(route('home'))
            ->assertRedirect(route('patient.dashboard'));
    }
}
