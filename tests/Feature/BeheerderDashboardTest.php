<?php

namespace Tests\Feature;

use App\Models\Gebruiker;
use App\Models\Medewerker;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BeheerderDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_beheerder_ziet_de_aantallen(): void
    {
        $this->seed();

        $this->actingAs($this->beheerder())
            ->get(route('beheerder.dashboard'))
            ->assertOk()
            ->assertSee('Afspraken vandaag')
            ->assertSee((string) Patient::query()->where('IsActief', true)->count())
            ->assertSee((string) Medewerker::query()->where('IsActief', true)->count());
    }

    public function test_dag_zonder_afspraken_toont_nul(): void
    {
        $this->seed();
        $this->travelTo(Carbon::parse('2020-01-06 09:00:00', 'Europe/Amsterdam'));

        $this->actingAs($this->beheerder())
            ->get(route('beheerder.dashboard'))
            ->assertOk()
            ->assertSee('Er zijn vandaag geen afspraken.')
            ->assertDontSee('Dhr. J. Bakker');
    }

    public function test_andere_rol_krijgt_geen_toegang(): void
    {
        $this->seed();

        $this->actingAs(Gebruiker::query()->where('Emailadres', 'tandarts@smilepro.nl')->firstOrFail())
            ->get(route('beheerder.dashboard'))
            ->assertForbidden();
    }

    private function beheerder(): Gebruiker
    {
        return Gebruiker::query()->where('Emailadres', 'beheerder@smilepro.nl')->firstOrFail();
    }
}
