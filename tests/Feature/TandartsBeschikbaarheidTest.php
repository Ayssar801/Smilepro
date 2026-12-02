<?php

namespace Tests\Feature;

use App\Models\Afspraak;
use App\Models\Beschikbaarheid;
use App\Models\Gebruiker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TandartsBeschikbaarheidTest extends TestCase
{
    use RefreshDatabase;

    public function test_andere_rol_krijgt_geen_toegang(): void
    {
        $this->seed();

        $this->actingAs($this->gebruiker('jan.jansen@example.nl'))
            ->get(route('tandarts.beschikbaarheid'))
            ->assertForbidden();
    }

    public function test_opgeslagen_tijd_is_daarna_kiesbaar_en_een_andere_tijd_niet(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', 'Europe/Amsterdam'));
        $this->seed();
        $sara = $this->gebruiker('tandarts@smilepro.nl');

        $this->actingAs($sara)
            ->post(route('tandarts.beschikbaarheid.opslaan'), [
                'datum' => '2026-12-02',
                'tijden' => ['10:00'],
            ])
            ->assertRedirect(route('tandarts.beschikbaarheid', ['datum' => '2026-12-02']));

        $this->assertDatabaseHas('Beschikbaarheid', ['Tijd' => '10:00:00']);

        $this->actingAs($this->gebruiker('jan.jansen@example.nl'))
            ->get(route('afspraken.inplannen', ['behandeling' => 'Controle']))
            ->assertOk()
            ->assertSee('2026-12-02%7C1%7C10%3A00', false)
            ->assertDontSee('2026-12-02%7C1%7C11%3A00', false);
    }

    public function test_bezet_tijdstip_blijft_staan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', 'Europe/Amsterdam'));
        $this->seed();
        $sara = $this->gebruiker('tandarts@smilepro.nl');
        $jan = $this->gebruiker('jan.jansen@example.nl');

        Afspraak::query()->create([
            'PatientId' => $jan->patient->Id,
            'MedewerkerId' => $sara->medewerker->Id,
            'Datum' => '2026-12-02',
            'Tijd' => '09:00:00',
            'Behandeling' => 'Controle',
        ]);

        $this->actingAs($sara)
            ->from(route('tandarts.beschikbaarheid', ['datum' => '2026-12-02']))
            ->post(route('tandarts.beschikbaarheid.opslaan'), [
                'datum' => '2026-12-02',
                'tijden' => ['10:00'],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('Afspraak', [
            'MedewerkerId' => $sara->medewerker->Id,
            'Datum' => '2026-12-02 00:00:00',
            'Tijd' => '09:00:00',
        ]);
        $this->assertTrue(
            Beschikbaarheid::query()->where('Tijd', '09:00:00')->exists(),
        );
    }

    private function gebruiker(string $email): Gebruiker
    {
        return Gebruiker::query()->with(['patient', 'medewerker'])->where('Emailadres', $email)->firstOrFail();
    }
}
