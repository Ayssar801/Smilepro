<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TandartsDossierTest extends TestCase
{
    use RefreshDatabase;

    public function test_tandarts_ziet_gegevens_notitie_en_eerdere_behandeling(): void
    {
        $this->seed();
        $sara = $this->gebruiker('tandarts@smilepro.nl');
        $jan = $this->gebruiker('jan.jansen@example.nl');

        Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $sara->medewerker->Id,
            'Datum' => '2024-01-10',
            'Tijd' => '09:00:00',
            'Behandeling' => 'Controle vorig jaar',
        ]);

        $this->actingAs($sara)
            ->get(route('tandarts.dossier', 'P-10248'))
            ->assertOk()
            ->assertSee('Jan Jansen')
            ->assertSee('12-03-1988')
            ->assertSee('Geen medicatie bekend.')
            ->assertSee('Controle vorig jaar')
            ->assertDontSee('Eva de Vries');
    }

    public function test_onbekende_patient_toont_geen_gegevens(): void
    {
        $this->seed();

        $this->actingAs($this->gebruiker('tandarts@smilepro.nl'))
            ->get(route('tandarts.dossier', 'P-99999'))
            ->assertNotFound()
            ->assertSee('Er worden geen patiëntgegevens getoond.')
            ->assertDontSee('jan.jansen@example.nl');
    }

    public function test_andere_rol_krijgt_geen_toegang(): void
    {
        $this->seed();

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))
            ->get(route('tandarts.dossier', 'P-10248'))
            ->assertForbidden();
    }

    private function gebruiker(string $email): Gebruiker
    {
        return Gebruiker::query()->with(['patient', 'medewerker'])->where('Emailadres', $email)->firstOrFail();
    }
}
