<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Medewerker;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MondhygienistAfspraakControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_mondhygienist_kan_afspraakdetails_van_een_reinigingsafspraak_bekijken(): void
    {
        $gebruiker = $this->mondhygienist();
        $patient = Patient::query()->where('Patientnummer', 'P-09341')->firstOrFail();

        $afspraak = Afspraak::query()
            ->where('PatientId', $patient->Id)
            ->where('MedewerkerId', $gebruiker->medewerker->Id)
            ->whereDate('Datum', today())
            ->firstOrFail();

        $verwachteDatum = ucfirst(Carbon::parse($afspraak->Datum)
            ->locale((string) config('app.locale'))
            ->translatedFormat('l j M'));

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.dashboard'))
            ->assertOk()
            ->assertSee(route('mondhygienist.afspraken'))
            ->assertSee(route('mondhygienist.afspraak', $afspraak->Id))
            ->assertSee('Bekijk details');

        $eersteAfspraak = Afspraak::query()
            ->where('MedewerkerId', $gebruiker->medewerker->Id)
            ->whereDate('Datum', today())
            ->orderBy('Tijd')
            ->firstOrFail();

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.afspraken'))
            ->assertOk()
            ->assertSee(route('mondhygienist.afspraak', $eersteAfspraak->Id))
            ->assertDontSee('De afspraakgegevens kunnen niet worden geladen.')
            ->assertDontSee('Er zijn nog geen afspraken om te openen.');

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.afspraak', $afspraak->Id))
            ->assertOk()
            ->assertSee('Afspraakgegevens')
            ->assertSee('Patiëntgegevens')
            ->assertSee('Behandelnotities mondhygiënist')
            ->assertSee($afspraak->Behandeling)
            ->assertSee($verwachteDatum)
            ->assertSee(substr($afspraak->Tijd, 0, 5))
            ->assertSee('Thomas de Vries')
            ->assertSee('+31 6 1234 5678')
            ->assertSee('t.devries@gmail.com')
            ->assertSee('Geen allergieën bekend.')
            ->assertDontSee('Afspraak afronden')
            ->assertDontSee('Automatisch opgeslagen');
    }

    public function test_lege_afspraaklijst_is_geen_laadfout(): void
    {
        $gebruiker = $this->mondhygienist();
        Afspraak::query()->delete();

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.afspraken'))
            ->assertOk()
            ->assertSee('Er zijn nog geen afspraken om te openen.')
            ->assertDontSee('De afspraakgegevens kunnen niet worden geladen.');
    }

    public function test_niet_beschikbare_afspraakgegevens_tonen_alleen_de_foutmelding(): void
    {
        $gebruiker = $this->mondhygienist();

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.afspraak', 999999))
            ->assertNotFound()
            ->assertSee('De afspraakgegevens kunnen niet worden geladen.')
            ->assertDontSee('Afspraakgegevens')
            ->assertDontSee('Patiëntgegevens')
            ->assertDontSee('Thomas de Vries');
    }

    public function test_afspraak_van_andere_mondhygienist_toont_de_foutmelding(): void
    {
        $gebruiker = $this->mondhygienist();
        $patient = Patient::query()->where('Patientnummer', 'P-09341')->firstOrFail();

        $andereGebruiker = Gebruiker::query()->create([
            'RolId' => $gebruiker->RolId,
            'Emailadres' => 'andere.mondhygienist@smilepro.nl',
            'Wachtwoord' => 'password',
            'IsActief' => true,
        ]);
        $andereMedewerker = Medewerker::query()->create([
            'GebruikerId' => $andereGebruiker->Id,
            'Voornaam' => 'Andere',
            'Achternaam' => 'Mondhygiënist',
            'IsActief' => true,
        ]);
        $andereAfspraak = Afspraak::query()->create([
            'PatientId' => $patient->Id,
            'MedewerkerId' => $andereMedewerker->Id,
            'Datum' => today()->toDateString(),
            'Tijd' => '16:00:00',
            'Behandeling' => 'Geheime behandeling',
        ]);

        $this->actingAs($gebruiker)
            ->get(route('mondhygienist.afspraak', $andereAfspraak->Id))
            ->assertNotFound()
            ->assertSee('De afspraakgegevens kunnen niet worden geladen.')
            ->assertDontSee('Geheime behandeling')
            ->assertDontSee('Thomas de Vries');
    }

    public function test_andere_rol_heeft_geen_toegang_tot_afspraakdetails(): void
    {
        $this->seed();
        $afspraak = Afspraak::query()->firstOrFail();
        $patient = Gebruiker::query()
            ->where('Emailadres', 'jan.jansen@example.nl')
            ->firstOrFail();

        $this->actingAs($patient)
            ->get(route('mondhygienist.afspraak', $afspraak->Id))
            ->assertForbidden();
    }

    public function test_gast_wordt_naar_de_inlogpagina_geleid(): void
    {
        $this->seed();
        $afspraak = Afspraak::query()->firstOrFail();

        $this->get(route('mondhygienist.afspraak', $afspraak->Id))
            ->assertRedirect(route('login'));
    }

    public function test_databasefout_toont_popup_en_melding_zonder_afspraakgegevens(): void
    {
        $gebruiker = $this->mondhygienist();
        $afspraak = Afspraak::query()->firstOrFail();

        $this->actingAs($gebruiker);

        $oorspronkelijkeConnectie = config('database.default');
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => '',
        ]);
        DB::purge('mysql');

        try {
            $this->get(route('mondhygienist.afspraak', $afspraak->Id))
                ->assertStatus(503)
                ->assertSee('Database werkt niet')
                ->assertSee('De afspraakgegevens kunnen niet worden geladen.')
                ->assertDontSee('Oké')
                ->assertDontSee('Type behandeling')
                ->assertDontSee('Patiëntgegevens')
                ->assertDontSee('Thomas de Vries');
        } finally {
            config(['database.default' => $oorspronkelijkeConnectie]);
        }
    }

    public function test_databasefout_op_agenda_en_patienten_toont_popup(): void
    {
        $gebruiker = $this->mondhygienist();
        $gebruiker->setConnection('mysql');
        $this->actingAs($gebruiker);

        $oorspronkelijkeConnectie = config('database.default');
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => '',
        ]);
        DB::purge('mysql');

        try {
            $this->get(route('mondhygienist.dashboard'))
                ->assertStatus(503)
                ->assertSee('Database werkt niet')
                ->assertSee('De agenda-informatie kan op dit moment niet worden geladen. Probeer het later opnieuw.')
                ->assertDontSee('Oké');
        } finally {
            config(['database.default' => $oorspronkelijkeConnectie]);
        }
    }

    public function test_databasefout_op_patienten_toont_popup(): void
    {
        $gebruiker = $this->mondhygienist();
        $this->actingAs($gebruiker);

        $oorspronkelijkeConnectie = config('database.default');
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => '',
        ]);
        DB::purge('mysql');

        try {
            $this->get(route('mondhygienist.patienten'))
                ->assertStatus(503)
                ->assertSee('Database werkt niet')
                ->assertSee('De patiëntgegevens kunnen niet worden geladen.')
                ->assertDontSee('Oké');
        } finally {
            config(['database.default' => $oorspronkelijkeConnectie]);
        }
    }

    private function mondhygienist(): Gebruiker
    {
        $this->seed();

        return Gebruiker::query()
            ->where('Emailadres', 'mondhygienist@smilepro.nl')
            ->firstOrFail();
    }
}
