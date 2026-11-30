<?php

namespace Tests\Feature;

use App\Models\Gebruiker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseFoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_onbekende_databaseverbinding_toont_een_melding_op_het_inloggen(): void
    {
        $this->metKapotteVerbinding(['database.default' => 'sqlit'], function (): void {
            $this->get('/inloggen')
                ->assertStatus(503)
                ->assertSee('Database werkt niet')
                ->assertSee('De verbinding met de database is mislukt. Probeer het later opnieuw.')
                ->assertDontSee('InvalidArgumentException')
                ->assertDontSee('SQLSTATE');
        });
    }

    public function test_mysql_zonder_database_toont_een_melding_op_het_inloggen(): void
    {
        $this->metKapotteVerbinding([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => '',
        ], function (): void {
            DB::purge('mysql');

            $this->get('/inloggen')
                ->assertStatus(503)
                ->assertSee('Database werkt niet')
                ->assertSee('De verbinding met de database is mislukt. Probeer het later opnieuw.')
                ->assertDontSee('SQLSTATE');
        });
    }

    public function test_databasefout_op_patient_zoeken_toont_geen_persoonsgegevens(): void
    {
        $this->seed();

        $this->alsRolMetKapotteDatabase('assistent@smilepro.nl', function (): void {
            $this->get('/assistent/patienten')
                ->assertStatus(503)
                ->assertSee('Database werkt niet')
                ->assertSee('Patiënt zoeken')
                ->assertSee('De patiëntgegevens kunnen niet worden geladen.')
                ->assertDontSee('Jan Jansen')
                ->assertDontSee('P-10248')
                ->assertDontSee('jan.jansen@example.nl');
        });
    }

    public function test_databasefout_op_patient_bekijken_toont_geen_persoonsgegevens(): void
    {
        $this->seed();

        $this->alsRolMetKapotteDatabase('assistent@smilepro.nl', function (): void {
            $this->get('/assistent/patienten/P-10248')
                ->assertStatus(503)
                ->assertSee('Database werkt niet')
                ->assertSee('Patiënt bekijken')
                ->assertSee('De patiëntgegevens kunnen niet worden geladen.')
                ->assertDontSee('Jan Jansen')
                ->assertDontSee('jan.jansen@example.nl');
        });
    }

    public function test_databasefout_op_medewerkers_toont_geen_medewerkersgegevens(): void
    {
        $this->seed();

        $this->alsRolMetKapotteDatabase('beheerder@smilepro.nl', function (): void {
            $this->get('/beheerder/medewerkers')
                ->assertStatus(503)
                ->assertSee('Database werkt niet')
                ->assertSee('Medewerkers bekijken')
                ->assertSee('De medewerkersgegevens kunnen niet worden geladen.')
                ->assertDontSee('Sara Veldman')
                ->assertDontSee('Milan Jansen')
                ->assertDontSee('tandarts@smilepro.nl')
                ->assertDontSee('beheerder@smilepro.nl');
        });
    }

    /**
     * @param  array<string, mixed>  $configuratie
     */
    private function metKapotteVerbinding(array $configuratie, callable $controle): void
    {
        $verbinding = config('database.default');
        $sessie = config('session.driver');

        config(['session.driver' => 'database', ...$configuratie]);
        $this->app->forgetInstance('session');
        $this->app->forgetInstance('session.store');

        try {
            $controle();
        } finally {
            config([
                'database.default' => $verbinding,
                'session.driver' => $sessie,
            ]);
            $this->app->forgetInstance('session');
            $this->app->forgetInstance('session.store');
        }
    }

    private function alsRolMetKapotteDatabase(string $email, callable $controle): void
    {
        $gebruiker = Gebruiker::query()->where('Emailadres', $email)->firstOrFail();
        $gebruiker->setConnection('mysql');
        $this->actingAs($gebruiker);

        $verbinding = config('database.default');
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => '',
        ]);
        DB::purge('mysql');

        try {
            $controle();
        } finally {
            config(['database.default' => $verbinding]);
        }
    }
}
