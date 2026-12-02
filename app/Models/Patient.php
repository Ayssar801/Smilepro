<?php

namespace App\Models;

use App\Models\Concerns\VangtDatabasefout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Patiëntkaart. Patientnummer, zoals P-10248, is het nummer dat de assistent intoetst.
 * GebruikerId hoort bij een inlogaccount en ontbreekt bij een kaart zonder account.
 */
#[Fillable([
    'GebruikerId',
    'Patientnummer',
    'Voornaam',
    'Achternaam',
    'Geboortedatum',
    'Telefoonnummer',
    'Emailadres',
    'Straat',
    'Huisnummer',
    'Postcode',
    'Woonplaats',
    'IsActief',
    'Opmerking',
    'MedischeNotitie',
])]
class Patient extends Model
{
    use VangtDatabasefout;

    public const CREATED_AT = 'DatumAangemaakt';

    public const UPDATED_AT = 'DatumGewijzigd';

    protected $table = 'Patient';

    protected $primaryKey = 'Id';

    protected function casts(): array
    {
        return [
            'Geboortedatum' => 'date',
            'IsActief' => 'boolean',
        ];
    }

    public function volledigeNaam(): string
    {
        return $this->vang(fn (): string => trim($this->Voornaam.' '.$this->Achternaam));
    }

    public function afspraken(): HasMany
    {
        return $this->vang(fn (): HasMany => $this->hasMany(Afspraak::class, 'PatientId', 'Id'));
    }

    public function adres(): string
    {
        return $this->vang(fn (): string => trim($this->Straat.' '.$this->Huisnummer).', '.trim($this->Postcode.' '.$this->Woonplaats));
    }

    /**
     * Het eerstvolgende vrije nummer vanaf P-10001. Nummers die al bestaan, worden overgeslagen.
     */
    public static function volgendNummer(): string
    {
        $bezet = static::query()->pluck('Patientnummer')->flip();
        $nummer = 10001;

        while ($bezet->has(sprintf('P-%05d', $nummer))) {
            $nummer++;
        }

        return sprintf('P-%05d', $nummer);
    }
}
