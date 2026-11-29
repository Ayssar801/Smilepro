<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Medewerker;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MondhygienistAfsprakenTest extends TestCase
{
    use RefreshDatabase;

    public function test_mondhygienist_ziet_eigen_afspraken_per_dag_zonder_datumkeuze(): void
    {
        $gebruiker = $this->mondhygienist();
        $patienten = Patient::query()->orderBy('Id')->get();
        $vandaag = today()->toDateString();
        $morgen = today()->addDay()->toDateString();

        $this->afspraak($gebruiker, $patienten[0], $vandaag, '10:30', 'Controle en preventie');
        $this->afspraak($gebruiker, $patienten[1], $vandaag, '09:00', 'Gebitsreiniging');
        $this->afspraak($gebruiker, $patienten[2], $morgen, '11:00', 'Andere dag');

        $andereMondhygienist = Gebruiker::query()->create([
            'RolId' => $gebruiker->RolId,
            'Emailadres' => 'andere.mondhygienist@smilepro.nl',
            'Wachtwoord' => 'password',
            'IsActief' => true,
        ]);
        $andereMedewerker = Medewerker::query()->create([
            'GebruikerId' => $andereMondhygienist->Id,
            'Voornaam' => 'Andere',
            'Achternaam' => 'Mondhygiënist',
            'IsActief' => true,
        ]);
        Afspraak::query()->create([
            'PatientId' => $patienten[2]->Id,
            'MedewerkerId' => $andereMedewerker->Id,
            'Datum' => $vandaag,
            'Tijd' => '11:00',
            'Behandeling' => 'Andere mondhygiënist',
        ]);

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.dashboard'))
            ->assertOk()
            ->assertSee('Agenda')
            ->assertSee('Komende afspraken')
            ->assertDontSee('Kies een datum')
            ->assertSee('Gebitsreiniging')
            ->assertSee('Controle en preventie')
            ->assertSee('Andere dag')
            ->assertSeeInOrder(['09:00', 'Eva de Vries', 'Gebitsreiniging', '10:30', 'Jan Jansen', 'Controle en preventie', '11:00', 'Andere dag'])
            ->assertDontSee('Andere mondhygiënist');
    }

    public function test_mondhygienist_ziet_melding_als_er_geen_afspraken_zijn(): void
    {
        $gebruiker = $this->mondhygienist();
        Afspraak::query()->delete();

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.dashboard'))
            ->assertOk()
            ->assertSee('Er zijn nog geen afspraken.');
    }

    public function test_andere_rollen_kunnen_het_afsprakenoverzicht_niet_bekijken(): void
    {
        $this->seed();
        $patient = Gebruiker::query()
            ->where('Emailadres', 'jan.jansen@example.nl')
            ->firstOrFail();

        $this->actingAs($patient)
            ->get(route('mondhygienist.dashboard'))
            ->assertForbidden();
    }

    public function test_eerdere_afspraak_staat_in_het_overzicht(): void
    {
        $gebruiker = $this->mondhygienist();
        $patient = Patient::query()->orderBy('Id')->firstOrFail();
        $this->afspraak($gebruiker, $patient, '2024-04-12', '09:00', 'Eerdere reiniging');

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.dashboard'))
            ->assertOk()
            ->assertSee('Eerdere afspraken')
            ->assertSee('datetime="2024-04-12"', false)
            ->assertSee('Eerdere reiniging');
    }

    public function test_gast_wordt_naar_de_inlogpagina_geleid(): void
    {
        $this->get(route('mondhygienist.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_agenda_seeder_vult_de_voorbeeldafspraken_van_vandaag(): void
    {
        $this->seed();
        $gebruiker = Gebruiker::query()
            ->where('Emailadres', 'mondhygienist@smilepro.nl')
            ->firstOrFail();

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.dashboard'))
            ->assertOk()
            ->assertSee('Dhr. J. Bakker')
            ->assertSee('P-08912')
            ->assertSee('09:00')
            ->assertSee('Gebitsreiniging (Grondig)')
            ->assertSee('Controle &amp; Preventie', false)
            ->assertSee('Mevr. S. Meijer')
            ->assertSee('P-07653');
    }

    public function test_mondhygienist_kan_patientgegevens_dossier_en_behandelhistorie_bekijken(): void
    {
        $gebruiker = $this->mondhygienist();

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.patienten'))
            ->assertOk()
            ->assertSee('Thomas de Vries')
            ->assertSee(route('mondhygienist.patient', 'P-09341'));

        $this->get(route('mondhygienist.patient', 'P-09341'))
            ->assertOk()
            ->assertSee('14-05-1982')
            ->assertSee('+31 6 1234 5678')
            ->assertSee('t.devries@gmail.com')
            ->assertSee('Geen allergieën bekend.')
            ->assertSee('Nauwelijks plaquevorming')
            ->assertSee('12 april 2024')
            ->assertSee('Gebitsreiniging &amp; polijsten', false)
            ->assertSee('18 oktober 2023')
            ->assertSee('Lina de Groot');
    }

    public function test_niet_beschikbare_patientgegevens_tonen_alleen_de_foutmelding(): void
    {
        $gebruiker = $this->mondhygienist();

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.patient', 'P-99999'))
            ->assertNotFound()
            ->assertSee('De patiëntgegevens kunnen niet worden geladen.')
            ->assertDontSee('Thomas de Vries');
    }

    public function test_andere_rol_heeft_geen_toegang_tot_patientdossiers(): void
    {
        $this->seed();
        $patient = Gebruiker::query()
            ->where('Emailadres', 'jan.jansen@example.nl')
            ->firstOrFail();

        $this->actingAs($patient)
            ->get(route('mondhygienist.patienten'))
            ->assertForbidden();
    }

    private function mondhygienist(): Gebruiker
    {
        $this->seed();

        return Gebruiker::query()
            ->where('Emailadres', 'mondhygienist@smilepro.nl')
            ->firstOrFail();
    }

    private function afspraak(Gebruiker $gebruiker, Patient $patient, string $datum, string $tijd, string $behandeling): Afspraak
    {
        return Afspraak::query()->create([
            'PatientId' => $patient->Id,
            'MedewerkerId' => $gebruiker->medewerker()->firstOrFail()->Id,
            'Datum' => $datum,
            'Tijd' => $tijd,
            'Behandeling' => $behandeling,
        ]);
    }
}
