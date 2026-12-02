<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PatientHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_gast_wordt_naar_inloggen_gestuurd(): void
    {
        $this->get(route('patient.dashboard'))->assertRedirect(route('login'));
    }

    public function test_andere_rol_krijgt_geen_toegang(): void
    {
        $this->seed();

        $this->actingAs(Gebruiker::query()->where('Emailadres', 'tandarts@smilepro.nl')->firstOrFail())
            ->get(route('patient.dashboard'))
            ->assertForbidden();
    }

    public function test_patient_ziet_de_home_met_de_volgende_afspraak(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', 'Europe/Amsterdam'));
        $this->seed();

        $jan = Gebruiker::query()->with('patient')->where('Emailadres', 'jan.jansen@example.nl')->firstOrFail();
        $sara = Gebruiker::query()->with('medewerker')->where('Emailadres', 'tandarts@smilepro.nl')->firstOrFail();

        Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $sara->medewerker->Id,
            'Datum' => '2026-12-01',
            'Tijd' => '10:00:00',
            'Behandeling' => 'Controle thuis',
        ]);

        $this->actingAs($jan)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Welkom, Jan Jansen')
            ->assertSee('Je bent ingelogd als patiënt.')
            ->assertSee('Controle thuis')
            ->assertSee('href="'.route('patient.afspraken').'"', false)
            ->assertSee('href="'.route('afspraken.inplannen').'"', false);
    }

    public function test_patient_zonder_afspraak_ziet_een_lege_home(): void
    {
        $this->seed();

        $this->actingAs(Gebruiker::query()->where('Emailadres', 'noah.bakker@example.nl')->firstOrFail())
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Je hebt geen aankomende afspraak.');
    }
}
