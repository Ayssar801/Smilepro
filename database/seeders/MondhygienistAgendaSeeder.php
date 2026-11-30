<?php

namespace Database\Seeders;

use App\Models\Afspraak;
use App\Models\Medewerker;
use App\Models\Patient;
use Illuminate\Database\Seeder;

/**
 * Voorbeeldafspraken van vandaag voor de agenda, plus oudere afspraken in het dossier van één patiënt.
 * Deze patiënten hebben geen inlogaccount.
 */
class MondhygienistAgendaSeeder extends Seeder
{
    public function run(): void
    {
        $medewerker = Medewerker::query()
            ->whereHas('gebruiker', function ($query): void {
                $query->where('Emailadres', 'mondhygienist@smilepro.nl');
            })
            ->firstOrFail();

        $afspraken = [
            ['P-08912', 'Dhr. J.', 'Bakker', '1988-03-12', '09:00:00', 'Gebitsreiniging'],
            ['P-09341', 'Dhr. T.', 'de Vries', '1995-11-04', '10:00:00', 'Gebitsreiniging (Grondig)'],
            ['P-11204', 'Dhr. B.', 'Jansen', '1981-05-21', '11:00:00', 'Controle & Preventie'],
            ['P-11880', 'Mevr. F.', 'El-Amrani', '1990-08-16', '13:30:00', 'Gebitsreiniging'],
            ['P-07653', 'Mevr. S.', 'Meijer', '1977-12-03', '14:30:00', 'Mondhygiëne Instructie'],
        ];

        foreach ($afspraken as [$patientnummer, $voornaam, $achternaam, $geboortedatum, $tijd, $behandeling]) {
            $patient = Patient::query()->updateOrCreate(
                ['Patientnummer' => $patientnummer],
                [
                    'Voornaam' => $voornaam,
                    'Achternaam' => $achternaam,
                    'Geboortedatum' => $geboortedatum,
                    'Emailadres' => strtolower(str_replace('-', '.', $patientnummer)).'@example.nl',
                    'Straat' => 'Voorbeeldstraat',
                    'Huisnummer' => '1',
                    'Postcode' => '1012 AB',
                    'Woonplaats' => 'Amsterdam',
                    'IsActief' => true,
                ],
            );

            Afspraak::query()->firstOrCreate(
                [
                    'PatientId' => $patient->Id,
                    'MedewerkerId' => $medewerker->Id,
                    'Datum' => today()->toDateString(),
                    'Tijd' => $tijd,
                ],
                ['Behandeling' => $behandeling],
            );
        }

        $deVries = Patient::query()
            ->where('Patientnummer', 'P-09341')
            ->firstOrFail();
        $deVries->update([
            'Voornaam' => 'Thomas',
            'Geboortedatum' => '1982-05-14',
            'Telefoonnummer' => '+31 6 1234 5678',
            'Emailadres' => 't.devries@gmail.com',
            'Opmerking' => "Allergieën: Geen allergieën bekend.\nMondgezondheid: Goede algemene mondhygiëne. Nauwelijks plaquevorming, tandvlees oogt rustig.",
        ]);

        foreach ([
            ['2024-04-12', '09:00:00', 'Gebitsreiniging & polijsten'],
            ['2023-10-18', '10:00:00', 'Periodieke controle & reiniging'],
        ] as [$datum, $tijd, $behandeling]) {
            Afspraak::query()->firstOrCreate(
                [
                    'PatientId' => $deVries->Id,
                    'MedewerkerId' => $medewerker->Id,
                    'Datum' => $datum,
                    'Tijd' => $tijd,
                ],
                ['Behandeling' => $behandeling],
            );
        }
    }
}
