<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AfspraakInplannenControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_ziet_typen_en_vrije_tijden_van_een_actieve_tandarts(): void
    {
        $this->agendaVoorbereiden();
        $patient = $this->gebruiker('jan.jansen@example.nl');
        $gegevens = $this->keuze();
        $this->bestaandeAfspraak($gegevens, '09:15:00');

        $this->actingAs($patient)->get(route('afspraken.inplannen'))
            ->assertOk()
            ->assertSee('Controle')
            ->assertSee('Gebitsreiniging');

        $this->get(route('afspraken.inplannen', ['behandeling' => 'Controle', 'datum' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Sara Veldman')
            ->assertDontSee('Omar Hassan')
            ->assertSee('value="10:00"', false)
            ->assertDontSee('value="09:00"', false)
            ->assertDontSee('value="09:30"', false);
    }

    public function test_patient_boekt_een_gebitsreiniging_voor_zichzelf(): void
    {
        $this->agendaVoorbereiden();
        $patient = $this->gebruiker('jan.jansen@example.nl');
        $gegevens = $this->keuze('Gebitsreiniging');
        $url = route('afspraken.inplannen', ['behandeling' => 'Gebitsreiniging', 'datum' => '2026-11-30']);

        $this->actingAs($patient)->get($url)
            ->assertOk()
            ->assertSee('Lina de Groot')
            ->assertDontSee('Sara Veldman')
            ->assertDontSee('Tess Mulder');

        $this->from($url)->post(route('afspraken.opslaan'), $gegevens + ['patientnummer' => 'P-10302'])
            ->assertRedirect($url)
            ->assertSessionHas('status', 'Afspraak ingepland voor 2026-11-30 om 09:00.');

        $this->assertDatabaseHas('Afspraak', [
            'PatientId' => $patient->patient->Id,
            'MedewerkerId' => $gegevens['medewerker_id'],
            'Tijd' => '09:00:00',
            'Behandeling' => 'Gebitsreiniging',
        ]);
        $this->get($url)->assertSee('Afspraak ingepland voor 2026-11-30 om 09:00.');
    }

    public function test_assistent_boekt_een_controle_voor_een_patient(): void
    {
        $this->agendaVoorbereiden();
        $gegevens = $this->keuze();
        $url = route('afspraken.inplannen', ['behandeling' => 'Controle', 'datum' => '2026-11-30']);

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))->get($url)
            ->assertOk()
            ->assertSee('Patiëntnummer');

        $this->from($url)->post(route('afspraken.opslaan'), $gegevens + ['patientnummer' => 'P-10302'])
            ->assertRedirect($url)
            ->assertSessionHas('status', 'Afspraak ingepland voor 2026-11-30 om 09:00.');

        $this->assertDatabaseHas('Afspraak', [
            'PatientId' => $this->gebruiker('eva.devries@example.nl')->patient->Id,
            'MedewerkerId' => $gegevens['medewerker_id'],
            'Tijd' => '09:00:00',
            'Behandeling' => 'Controle',
        ]);
    }

    private function agendaVoorbereiden(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 08:00', 'Europe/Amsterdam'));
        $this->seed();
    }

    private function gebruiker(string $email): Gebruiker
    {
        return Gebruiker::query()->where('Emailadres', $email)->firstOrFail();
    }

    /** @return array{behandeling: string, datum: string, medewerker_id: int, tijd: string} */
    private function keuze(string $behandeling = 'Controle'): array
    {
        $email = $behandeling === 'Controle' ? 'tandarts@smilepro.nl' : 'mondhygienist@smilepro.nl';

        return [
            'behandeling' => $behandeling,
            'datum' => '2026-11-30',
            'medewerker_id' => $this->gebruiker($email)->medewerker->Id,
            'tijd' => '09:00',
        ];
    }

    /** @param array{behandeling: string, datum: string, medewerker_id: int, tijd: string} $gegevens */
    private function bestaandeAfspraak(array $gegevens, string $tijd): Afspraak
    {
        return Afspraak::query()->create([
            'PatientId' => Patient::query()->where('Patientnummer', 'P-10302')->firstOrFail()->Id,
            'MedewerkerId' => $gegevens['medewerker_id'],
            'Datum' => $gegevens['datum'],
            'Tijd' => $tijd,
            'Behandeling' => $gegevens['behandeling'],
        ]);
    }
}
