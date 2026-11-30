<?php

namespace App\Models;

use App\Models\Concerns\VangtDatabasefout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Account waarmee wordt ingelogd. Het wachtwoord staat in Wachtwoord en de sleutel is Id, niet de Laravel-standaard.
 */
#[Fillable(['RolId', 'Emailadres', 'Wachtwoord', 'IsActief', 'Opmerking'])]
#[Hidden(['Wachtwoord'])]
class Gebruiker extends Authenticatable
{
    use VangtDatabasefout;

    public const CREATED_AT = 'DatumAangemaakt';

    public const UPDATED_AT = 'DatumGewijzigd';

    protected $table = 'Gebruiker';

    protected $primaryKey = 'Id';

    public function getAuthIdentifierName(): string
    {
        return 'Id';
    }

    public function getAuthPasswordName(): string
    {
        return 'Wachtwoord';
    }

    protected function casts(): array
    {
        return [
            'IsActief' => 'boolean',
            'Wachtwoord' => 'hashed',
        ];
    }

    public function rol(): BelongsTo
    {
        return $this->vang(fn (): BelongsTo => $this->belongsTo(Rol::class, 'RolId', 'Id'));
    }

    public function medewerker(): HasOne
    {
        return $this->vang(fn (): HasOne => $this->hasOne(Medewerker::class, 'GebruikerId', 'Id'));
    }

    public function patient(): HasOne
    {
        return $this->vang(fn (): HasOne => $this->hasOne(Patient::class, 'GebruikerId', 'Id'));
    }

    /** Onbekende rollen komen op de patiëntenpagina van de assistent uit. */
    public function startroute(): string
    {
        return $this->vang(fn (): string => match ($this->rol?->Naam) {
            'Tandarts' => 'tandarts.dashboard',
            'Mondhygiënist' => 'mondhygienist.dashboard',
            'Beheerder' => 'beheerder.medewerkers',
            'Patiënt' => 'patient.dashboard',
            default => 'assistent.patienten',
        });
    }

    public function weergavenaam(): string
    {
        return $this->vang(function (): string {
            $persoon = $this->medewerker ?? $this->patient;

            if ($persoon === null) {
                return $this->Emailadres;
            }

            return trim($persoon->Voornaam.' '.$persoon->Achternaam);
        });
    }
}
