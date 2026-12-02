<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TandartsAfsprakenTest extends TestCase
{
    use RefreshDatabase;

    public function test_andere_rol_krijgt_geen_toegang(): void
    {
        $this->seed();

        $this->actingAs($this->gebruiker('jan.jansen@example.nl'))
            ->get(route('tandarts.dashboard'))
            ->assertForbidden();
    }

    public function test_tandarts_ziet_eigen_afspraken_zonder_een_dag_te_kiezen(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', 'Europe/Amsterdam'));
        $this->seed();
        $sara = $this->gebruiker('tandarts@smilepro.nl');
        $lina = $this->gebruiker('mondhygienist@smilepro.nl');
        $jan = $this->gebruiker('jan.jansen@example.nl');

        Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $sara->medewerker->Id,
            'Datum' => '2026-12-01',
            'Tijd' => '09:00:00',
            'Behandeling' => 'Controle dinsdag',
        ]);
        Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $sara->medewerker->Id,
            'Datum' => '2026-12-03',
            'Tijd' => '11:00:00',
            'Behandeling' => 'Controle donderdag',
        ]);
        Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $lina->medewerker->Id,
            'Datum' => '2026-12-01',
            'Tijd' => '15:00:00',
            'Behandeling' => 'Reiniging van Lina',
        ]);

        $this->actingAs($sara)
            ->get(route('tandarts.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Controle dinsdag', 'Controle donderdag'])
            ->assertSee('Jan Jansen')
            ->assertDontSee('Reiniging van Lina')
            ->assertDontSee('Kies een dag');
    }

    public function test_tandarts_zonder_afspraak_ziet_een_lege_melding(): void
    {
        $this->seed();

        $this->actingAs($this->gebruiker('tandarts@smilepro.nl'))
            ->get(route('tandarts.dashboard'))
            ->assertOk()
            ->assertSee('Er zijn nog geen afspraken.');
    }

    private function gebruiker(string $email): Gebruiker
    {
        return Gebruiker::query()->with(['patient', 'medewerker'])->where('Emailadres', $email)->firstOrFail();
    }
}
