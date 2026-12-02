<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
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
            ->assertSee('Je plant een controle bij de tandarts.')
            ->assertSee('Controle')
            ->assertDontSee('Gebitsreiniging')
            ->assertSee('Terug naar dashboard')
            ->assertSee('href="'.route('patient.dashboard').'"', false)
            ->assertDontSee('name="datum"', false);

        $tandarts = $gegevens['medewerker_id'];
        $slot = fn (string $datum, string $tijd): string => route('afspraken.inplannen', [
            'behandeling' => 'Controle',
            'slot' => $datum.'|'.$tandarts.'|'.$tijd,
        ]);

        $this->get(route('afspraken.inplannen', ['behandeling' => 'Controle']))
            ->assertOk()
            ->assertSee('Sara Veldman')
            ->assertDontSee('Omar Hassan')
            ->assertSee('datetime="2026-11-27"', false)
            ->assertSee('datetime="2026-11-30"', false)
            ->assertSee($slot('2026-11-30', '10:00'))
            ->assertDontSee($slot('2026-11-30', '09:00'))
            ->assertDontSee($slot('2026-11-30', '09:30'));

        $this->get($slot('2026-11-30', '10:00'))
            ->assertOk()
            ->assertSee('Annuleren')
            ->assertSee('href="'.route('afspraken.inplannen').'"', false);
    }

    public function test_patient_kan_geen_gebitsreiniging_boeken(): void
    {
        $this->agendaVoorbereiden();
        $aantal = Afspraak::query()->count();
        $gegevens = $this->keuze('Gebitsreiniging');

        $this->actingAs($this->gebruiker('jan.jansen@example.nl'))
            ->get(route('afspraken.inplannen', ['behandeling' => 'Gebitsreiniging']))
            ->assertRedirect(route('afspraken.inplannen'))
            ->assertSessionHasErrors(['behandeling' => 'Je kunt alleen een controle inplannen.']);

        $this->post(route('afspraken.opslaan'), $gegevens)
            ->assertSessionHasErrors(['behandeling' => 'Je kunt alleen een controle inplannen.']);

        $this->assertDatabaseCount('Afspraak', $aantal);
    }

    public function test_assistent_boekt_een_gebitsreiniging_voor_een_patient(): void
    {
        $this->agendaVoorbereiden();
        $gegevens = $this->keuze('Gebitsreiniging');
        $url = route('afspraken.inplannen', ['behandeling' => 'Gebitsreiniging']);

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))->get($url)
            ->assertOk()
            ->assertSee('Lina de Groot')
            ->assertDontSee('Sara Veldman')
            ->assertDontSee('Tess Mulder')
            ->assertDontSee('id="bevestigen-titel"', false);

        $keuze = route('afspraken.inplannen', [
            'behandeling' => 'Gebitsreiniging',
            'slot' => '2026-11-30|'.$gegevens['medewerker_id'].'|09:00',
        ]);
        $aantal = Afspraak::query()->count();

        $this->get($keuze)
            ->assertOk()
            ->assertSee('Afspraak bevestigen')
            ->assertSee('Annuleren')
            ->assertSee('href="'.$url.'"', false)
            ->assertSee('Lina de Groot')
            ->assertSee('09:00')
            ->assertDontSee('Afspraak bevestigd');

        $this->get($url)
            ->assertOk()
            ->assertDontSee('id="bevestigen-titel"', false);
        $this->assertDatabaseCount('Afspraak', $aantal);

        $this->from($keuze)->post(route('afspraken.opslaan'), $gegevens + ['patientnummer' => 'P-10302'])
            ->assertRedirect($url)
            ->assertSessionHas('bevestigd');

        $this->assertDatabaseHas('Afspraak', [
            'PatientId' => $this->gebruiker('eva.devries@example.nl')->patient->Id,
            'MedewerkerId' => $gegevens['medewerker_id'],
            'Tijd' => '09:00:00',
            'Behandeling' => 'Gebitsreiniging',
        ]);
        $this->get($url)
            ->assertSee('Afspraak bevestigd')
            ->assertSee('Je gebitsreiniging bij Lina de Groot is ingepland.')
            ->assertSee('09:00');
    }

    public function test_assistent_boekt_een_controle_voor_een_patient(): void
    {
        $this->agendaVoorbereiden();
        $gegevens = $this->keuze();
        $url = route('afspraken.inplannen', ['behandeling' => 'Controle']);

        $keuze = route('afspraken.inplannen', [
            'behandeling' => 'Controle',
            'slot' => '2026-11-30|'.$gegevens['medewerker_id'].'|09:00',
        ]);

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))->get($keuze)
            ->assertOk()
            ->assertSee('Patiëntnummer')
            ->assertSee('Afspraak bevestigen')
            ->assertDontSee('Terug naar dashboard');

        $this->from($url)->post(route('afspraken.opslaan'), $gegevens + ['patientnummer' => 'P-10302'])
            ->assertRedirect($url)
            ->assertSessionHas('bevestigd');

        $this->assertDatabaseHas('Afspraak', [
            'PatientId' => $this->gebruiker('eva.devries@example.nl')->patient->Id,
            'MedewerkerId' => $gegevens['medewerker_id'],
            'Tijd' => '09:00:00',
            'Behandeling' => 'Controle',
        ]);
        $this->get($url)
            ->assertSee('Afspraak bevestigd')
            ->assertSee('Je controle bij Sara Veldman is ingepland.');
    }

    public function test_assistent_krijgt_foutmeldingen_bij_ongeldige_invoer(): void
    {
        $this->agendaVoorbereiden();
        $aantal = Afspraak::query()->count();

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))
            ->from(route('afspraken.inplannen'))
            ->post(route('afspraken.opslaan'), [
                'behandeling' => 'Onbekend',
                'datum' => '2026-02-30',
                'tijd' => '25:00',
                'patientnummer' => 'ongeldig',
            ])
            ->assertRedirect(route('afspraken.inplannen'))
            ->assertSessionHasErrors([
                'behandeling' => 'Kies een geldig afspraaktype.',
                'datum' => 'Kies een geldige datum vanaf vandaag.',
                'medewerker_id' => 'Kies een geldige behandelaar.',
                'tijd' => 'Kies een geldig tijdstip.',
                'patientnummer' => 'Vul een patiëntnummer in zoals P-10248.',
            ]);

        $this->assertDatabaseCount('Afspraak', $aantal);
    }

    public function test_assistent_opent_afspraakpagina_via_zijmenu(): void
    {
        $this->seed();
        $url = route('afspraken.inplannen');

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))
            ->get(route('assistent.patienten'))
            ->assertOk()
            ->assertSee('href="'.$url.'"', false)
            ->assertSee('Afspraak inplannen');

        $this->get($url)
            ->assertOk()
            ->assertSee('class="nav-item is-active" href="'.$url.'"', false)
            ->assertSee('aria-current="page"', false);
    }

    #[TestWith(['GET'])]
    #[TestWith(['POST'])]
    public function test_lege_databasenaam_toont_een_melding_op_de_afspraakroute(string $methode): void
    {
        config([
            'database.connections.afspraken_zonder_database' => [
                'driver' => 'sqlite',
                'database' => '',
            ],
            'session.driver' => 'database',
            'session.connection' => 'afspraken_zonder_database',
        ]);

        $this->call($methode, route('afspraken.inplannen'))
            ->assertServiceUnavailable()
            ->assertSee('Database niet gekoppeld')
            ->assertSee('De pagina Afspraak inplannen kan niet worden geladen omdat de database niet is gekoppeld.')
            ->assertDontSee('Toon beschikbaarheid');
    }

    public function test_assistent_kan_geen_reiniging_bij_een_tandarts_boeken(): void
    {
        $this->agendaVoorbereiden();
        $aantal = Afspraak::query()->count();
        $gegevens = $this->keuze();
        $gegevens['behandeling'] = 'Gebitsreiniging';

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))
            ->post(route('afspraken.opslaan'), $gegevens + ['patientnummer' => 'P-10302'])
            ->assertSessionHasErrors(['medewerker_id' => 'Deze behandelaar is niet beschikbaar voor dit afspraaktype.']);

        $this->assertDatabaseCount('Afspraak', $aantal);
    }

    public function test_vrij_tijdstip_wordt_bij_opslaan_geweigerd_als_het_intussen_bezet_is(): void
    {
        $this->agendaVoorbereiden();
        $gegevens = $this->keuze();
        $url = route('afspraken.inplannen', ['behandeling' => 'Controle']);
        $slot = route('afspraken.inplannen', [
            'behandeling' => 'Controle',
            'slot' => '2026-11-30|'.$gegevens['medewerker_id'].'|09:00',
        ]);

        $this->actingAs($this->gebruiker('jan.jansen@example.nl'))->get($url)
            ->assertOk()
            ->assertSee($slot);

        $bestaand = $this->bestaandeAfspraak($gegevens, '09:00:00');
        $aantal = Afspraak::query()->count();

        $this->post(route('afspraken.opslaan'), $gegevens)
            ->assertRedirect($url)
            ->assertSessionHasErrors(['tijd' => 'Dit tijdstip is niet (meer) beschikbaar. Kies een ander tijdstip.']);

        $this->assertDatabaseCount('Afspraak', $aantal);
        $this->assertModelExists($bestaand);
    }

    public function test_weekend_toont_geen_vrije_tijden_en_een_geforceerde_boeking_wordt_geweigerd(): void
    {
        $this->agendaVoorbereiden();
        $gegevens = $this->keuze();
        $gegevens['datum'] = '2026-12-05';
        $aantal = Afspraak::query()->count();

        $this->actingAs($this->gebruiker('jan.jansen@example.nl'))
            ->get(route('afspraken.inplannen', ['behandeling' => 'Controle']))
            ->assertOk()
            ->assertDontSee('datetime="2026-12-05"', false)
            ->assertSee('datetime="2026-11-30"', false);

        $this->post(route('afspraken.opslaan'), $gegevens)->assertSessionHasErrors('tijd');

        $this->assertDatabaseCount('Afspraak', $aantal);
    }

    public function test_assistent_kan_geen_afspraak_voor_een_inactieve_patient_boeken(): void
    {
        $this->agendaVoorbereiden();
        $aantal = Afspraak::query()->count();

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))
            ->post(route('afspraken.opslaan'), $this->keuze() + ['patientnummer' => 'P-10521'])
            ->assertSessionHasErrors(['patientnummer' => 'Er is geen actieve patiënt gevonden.']);

        $this->assertDatabaseCount('Afspraak', $aantal);
    }

    public function test_assistent_kan_geen_overlappende_afspraken_voor_dezelfde_patient_maken(): void
    {
        $this->agendaVoorbereiden();
        $this->bestaandeAfspraak($this->keuze('Gebitsreiniging'), '09:00:00');
        $aantal = Afspraak::query()->count();

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))
            ->post(route('afspraken.opslaan'), $this->keuze() + ['patientnummer' => 'P-10302'])
            ->assertSessionHasErrors(['tijd' => 'Dit tijdstip is niet (meer) beschikbaar. Kies een ander tijdstip.']);

        $this->assertDatabaseCount('Afspraak', $aantal);
    }

    public function test_gast_wordt_naar_inloggen_gestuurd(): void
    {
        $this->get(route('afspraken.inplannen'))->assertRedirect(route('login'));
        $this->post(route('afspraken.opslaan'))->assertRedirect(route('login'));
    }

    public function test_onbevoegde_rol_kan_beschikbaarheid_niet_bekijken_of_boeken(): void
    {
        $this->agendaVoorbereiden();
        $aantal = Afspraak::query()->count();

        $this->actingAs($this->gebruiker('beheerder@smilepro.nl'))
            ->get(route('afspraken.inplannen'))->assertForbidden();
        $this->post(route('afspraken.opslaan'), $this->keuze())->assertForbidden();

        $this->assertDatabaseCount('Afspraak', $aantal);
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
