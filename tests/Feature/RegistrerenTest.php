<?php

namespace Tests\Feature;

use App\Models\Gebruiker;
use App\Models\Patient;
use App\Models\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrerenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_registratiepagina_is_bereikbaar_vanaf_inloggen(): void
    {
        $this->get('/inloggen')
            ->assertOk()
            ->assertSee('Nog geen account? Registreren')
            ->assertSee('href="'.route('registreren').'"', false);

        $this->get('/registreren')
            ->assertOk()
            ->assertSee('Je bent daarna meteen patiënt.');
    }

    public function test_geldige_registratie_maakt_een_ingelogde_patient(): void
    {
        $this->post('/registreren', $this->geldigeGegevens())
            ->assertRedirect(route('patient.dashboard'));

        $account = Gebruiker::query()->where('Emailadres', 'mila.smit@example.nl')->firstOrFail();
        $patient = Patient::query()->where('Emailadres', 'mila.smit@example.nl')->firstOrFail();

        $this->assertTrue($account->IsActief);
        $this->assertSame('Patiënt', $account->rol?->Naam);
        $this->assertTrue(Hash::check('geheim123', $account->Wachtwoord));
        $this->assertSame($account->Id, $patient->GebruikerId);
        $this->assertSame('P-10001', $patient->Patientnummer);
        $this->assertSame('3511 AB', $patient->Postcode);
        $this->assertAuthenticatedAs($account);

        $this->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Welkom, Mila Smit')
            ->assertSee('Je bent ingelogd als patiënt.');
    }

    public function test_extra_velden_maken_geen_medewerker_of_inactief_account(): void
    {
        $this->post('/registreren', [
            ...$this->geldigeGegevens(),
            'IsActief' => false,
            'RolId' => Rol::query()->where('Naam', 'Beheerder')->value('Id'),
            'Opmerking' => 'beheerder',
        ])->assertRedirect(route('patient.dashboard'));

        $account = Gebruiker::query()->where('Emailadres', 'mila.smit@example.nl')->firstOrFail();

        $this->assertTrue($account->IsActief);
        $this->assertSame('Patiënt', $account->rol?->Naam);
        $this->assertNull($account->medewerker);
    }

    public function test_naam_met_script_wordt_geescaped_op_het_dashboard(): void
    {
        $this->post('/registreren', [
            ...$this->geldigeGegevens(),
            'voornaam' => '<script>alert(1)</script>',
        ])->assertRedirect(route('patient.dashboard'));

        $this->get(route('patient.dashboard'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_ontbrekende_gegevens_maken_geen_account(): void
    {
        $this->from('/registreren')
            ->post('/registreren', [
                ...$this->geldigeGegevens(),
                'voornaam' => '',
            ])
            ->assertRedirect('/registreren')
            ->assertSessionHasErrors('voornaam');

        $this->assertGuest();
        $this->assertDatabaseMissing('Gebruiker', ['Emailadres' => 'mila.smit@example.nl']);
        $this->assertDatabaseMissing('Patient', ['Emailadres' => 'mila.smit@example.nl']);
    }

    public function test_wachtwoorden_die_niet_overeenkomen_maken_geen_account(): void
    {
        $this->from('/registreren')
            ->post('/registreren', [
                ...$this->geldigeGegevens(),
                'wachtwoord_confirmation' => 'anders123',
            ])
            ->assertRedirect('/registreren')
            ->assertSessionHasErrors(['wachtwoord' => 'De wachtwoorden komen niet overeen.']);

        $this->assertDatabaseMissing('Patient', ['Emailadres' => 'mila.smit@example.nl']);
    }

    public function test_emailadres_van_een_medewerker_wordt_geweigerd(): void
    {
        $this->from('/registreren')
            ->post('/registreren', [
                ...$this->geldigeGegevens(),
                'emailadres' => 'Tandarts@smilepro.nl',
            ])
            ->assertRedirect('/registreren')
            ->assertSessionHasErrors(['emailadres' => 'Dit e-mailadres is al in gebruik.']);

        $this->assertDatabaseMissing('Patient', ['Voornaam' => 'Mila', 'Achternaam' => 'Smit']);
    }

    public function test_emailadres_van_een_kaart_zonder_account_wordt_geweigerd(): void
    {
        $this->from('/registreren')
            ->post('/registreren', [
                ...$this->geldigeGegevens(),
                'emailadres' => 't.devries@gmail.com',
            ])
            ->assertRedirect('/registreren')
            ->assertSessionHasErrors(['emailadres' => 'Dit e-mailadres is al in gebruik.']);

        $this->assertNull(Patient::query()->where('Emailadres', 't.devries@gmail.com')->value('GebruikerId'));
    }

    public function test_bekende_persoon_wordt_niet_opnieuw_geregistreerd(): void
    {
        $this->from('/registreren')
            ->post('/registreren', [
                ...$this->geldigeGegevens(),
                'voornaam' => 'Jan',
                'achternaam' => 'Jansen',
                'geboortedatum' => '1988-03-12',
            ])
            ->assertRedirect('/registreren')
            ->assertSessionHasErrors(['voornaam' => 'Deze patiënt staat al geregistreerd.']);

        $this->assertDatabaseMissing('Gebruiker', ['Emailadres' => 'mila.smit@example.nl']);
    }

    public function test_ingelogde_medewerker_blijft_op_de_eigen_pagina(): void
    {
        $tandarts = Gebruiker::query()->where('Emailadres', 'tandarts@smilepro.nl')->firstOrFail();

        $this->actingAs($tandarts)
            ->post('/registreren', $this->geldigeGegevens())
            ->assertRedirect(route('tandarts.dashboard'));

        $this->assertDatabaseMissing('Patient', ['Emailadres' => 'mila.smit@example.nl']);
    }

    /**
     * @return array<string, string>
     */
    private function geldigeGegevens(): array
    {
        return [
            'voornaam' => 'Mila',
            'achternaam' => 'Smit',
            'geboortedatum' => '1992-05-14',
            'telefoonnummer' => '0612345678',
            'emailadres' => 'mila.smit@example.nl',
            'straat' => 'Voorbeeldstraat',
            'huisnummer' => '12',
            'postcode' => '3511ab',
            'woonplaats' => 'Utrecht',
            'wachtwoord' => 'geheim123',
            'wachtwoord_confirmation' => 'geheim123',
        ];
    }
}
