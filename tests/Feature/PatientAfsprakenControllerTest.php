<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use App\Models\Medewerker;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PatientAfsprakenControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_gast_wordt_naar_inloggen_gestuurd(): void
    {
        $this->get(route('patient.dashboard'))->assertRedirect(route('login'));
    }

    public function test_andere_rol_ziet_de_afspraken_niet(): void
    {
        $this->seed();

        $this->actingAs($this->gebruiker('tandarts@smilepro.nl'))
            ->get(route('patient.dashboard'))
            ->assertForbidden();
    }

    public function test_patient_ziet_alleen_de_eigen_aankomende_afspraken(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Europe/Amsterdam'));
        $this->seed();

        $jan = $this->gebruiker('jan.jansen@example.nl');
        $eva = $this->gebruiker('eva.devries@example.nl');
        $sara = $this->gebruiker('tandarts@smilepro.nl')->medewerker;

        $this->afspraak($jan->patient, $sara, '2026-11-30', '09:00:00', 'Controle vanochtend');
        $this->afspraak($jan->patient, $sara, '2026-11-30', '10:00:00', 'Controle <script>alert(1)</script>');
        $this->afspraak($jan->patient, $sara, '2026-12-01', '09:30:00', 'Controle morgen');
        $this->afspraak($eva->patient, $sara, '2026-12-01', '11:00:00', 'Controle van Eva');

        $this->actingAs($jan)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Aankomende afspraken')
            ->assertSeeInOrder([
                'Controle <script>alert(1)</script>',
                'Controle morgen',
            ])
            ->assertSee('Sara Veldman')
            ->assertSee('datetime="2026-11-30T10:00"', false)
            ->assertSee('datetime="2026-12-01T09:30"', false)
            ->assertDontSee('Controle vanochtend')
            ->assertDontSee('Controle van Eva')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_patient_zonder_afspraak_ziet_een_lege_melding(): void
    {
        $this->seed();

        $this->actingAs($this->gebruiker('noah.bakker@example.nl'))
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Je hebt geen aankomende afspraken.')
            ->assertDontSee('<ul class="afspraak-lijst"', false);
    }

    private function gebruiker(string $email): Gebruiker
    {
        return Gebruiker::query()->with(['patient', 'medewerker'])->where('Emailadres', $email)->firstOrFail();
    }

    private function afspraak(Patient $patient, Medewerker $medewerker, string $datum, string $tijd, string $behandeling): void
    {
        Afspraak::query()->create([
            'PatientId' => $patient->Id,
            'MedewerkerId' => $medewerker->Id,
            'Datum' => $datum,
            'Tijd' => $tijd,
            'Behandeling' => $behandeling,
        ]);
    }
}
