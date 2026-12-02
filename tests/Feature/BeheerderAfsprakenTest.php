<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeheerderAfsprakenTest extends TestCase
{
    use RefreshDatabase;

    public function test_beheerder_ziet_afspraakgegevens_en_kan_filteren(): void
    {
        $this->seed();
        $sara = Gebruiker::query()->with('medewerker')->where('Emailadres', 'tandarts@smilepro.nl')->firstOrFail();
        $lina = Gebruiker::query()->with('medewerker')->where('Emailadres', 'mondhygienist@smilepro.nl')->firstOrFail();
        $jan = Gebruiker::query()->with('patient')->where('Emailadres', 'jan.jansen@example.nl')->firstOrFail();

        Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $sara->medewerker->Id,
            'Datum' => '2026-12-02',
            'Tijd' => '09:30:00',
            'Behandeling' => 'Controle filter',
        ]);
        Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $lina->medewerker->Id,
            'Datum' => '2026-12-02',
            'Tijd' => '11:00:00',
            'Behandeling' => 'Reiniging filter',
        ]);

        $this->actingAs(Gebruiker::query()->where('Emailadres', 'beheerder@smilepro.nl')->firstOrFail())
            ->get(route('beheerder.afspraken'))
            ->assertOk()
            ->assertSee('Controle filter')
            ->assertSee('Sara Veldman')
            ->assertSee('09:30');

        $this->get(route('beheerder.afspraken', ['medewerker' => $sara->medewerker->Id]))
            ->assertOk()
            ->assertSee('Controle filter')
            ->assertDontSee('Reiniging filter');

        $this->get(route('beheerder.afspraken', ['datum' => '2020-01-06']))
            ->assertOk()
            ->assertSee('Geen afspraken gevonden voor deze filter.');
    }

    public function test_andere_rol_krijgt_geen_toegang(): void
    {
        $this->seed();

        $this->actingAs(Gebruiker::query()->where('Emailadres', 'assistent@smilepro.nl')->firstOrFail())
            ->get(route('beheerder.afspraken'))
            ->assertForbidden();
    }
}
