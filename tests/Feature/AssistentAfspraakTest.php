<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Gebruiker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistentAfspraakTest extends TestCase
{
    use RefreshDatabase;

    public function test_assistent_bevestigt_een_geplande_afspraak(): void
    {
        $this->seed();
        $afspraak = $this->afspraak(Afspraak::GEPLAND);

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))
            ->from(route('assistent.afspraken'))
            ->post(route('assistent.afspraken.bevestigen', $afspraak))
            ->assertRedirect(route('assistent.afspraken'))
            ->assertSessionHas('status', 'De afspraak is bevestigd.');

        $this->assertSame(Afspraak::BEVESTIGD, $afspraak->fresh()->Status);
    }

    public function test_geannuleerde_afspraak_blijft_geannuleerd(): void
    {
        $this->seed();
        $afspraak = $this->afspraak(Afspraak::GEANNULEERD);

        $this->actingAs($this->gebruiker('assistent@smilepro.nl'))
            ->from(route('assistent.afspraken'))
            ->post(route('assistent.afspraken.bevestigen', $afspraak))
            ->assertRedirect(route('assistent.afspraken'))
            ->assertSessionHasErrors('afspraak');

        $this->assertSame(Afspraak::GEANNULEERD, $afspraak->fresh()->Status);
    }

    public function test_andere_rol_krijgt_geen_toegang(): void
    {
        $this->seed();

        $this->actingAs($this->gebruiker('jan.jansen@example.nl'))
            ->get(route('assistent.afspraken'))
            ->assertForbidden();
    }

    private function gebruiker(string $email): Gebruiker
    {
        return Gebruiker::query()->with(['patient', 'medewerker'])->where('Emailadres', $email)->firstOrFail();
    }

    private function afspraak(string $status): Afspraak
    {
        $jan = $this->gebruiker('jan.jansen@example.nl');
        $sara = $this->gebruiker('tandarts@smilepro.nl');

        return Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $sara->medewerker->Id,
            'Datum' => '2026-12-02',
            'Tijd' => '09:00:00',
            'Behandeling' => 'Controle',
            'Status' => $status,
        ]);
    }
}
