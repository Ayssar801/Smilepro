<?php

namespace App\Models;

use App\Models\Concerns\VangtDatabasefout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Persoonsgegevens van een medewerker. Elk record hoort bij precies één inlogaccount.
 */
#[Fillable(['GebruikerId', 'Voornaam', 'Achternaam', 'IsActief', 'Opmerking'])]
class Medewerker extends Model
{
    use VangtDatabasefout;

    public const CREATED_AT = 'DatumAangemaakt';

    public const UPDATED_AT = 'DatumGewijzigd';

    protected $table = 'Medewerker';

    protected $primaryKey = 'Id';

    protected function casts(): array
    {
        return [
            'IsActief' => 'boolean',
        ];
    }

    public function volledigeNaam(): string
    {
        return $this->vang(fn (): string => trim($this->Voornaam.' '.$this->Achternaam));
    }

    public function gebruiker(): BelongsTo
    {
        return $this->vang(fn (): BelongsTo => $this->belongsTo(Gebruiker::class, 'GebruikerId', 'Id'));
    }

    public function afspraken(): HasMany
    {
        return $this->vang(fn (): HasMany => $this->hasMany(Afspraak::class, 'MedewerkerId', 'Id'));
    }

    public function beschikbaarheidsdagen(): HasMany
    {
        return $this->vang(fn (): HasMany => $this->hasMany(Beschikbaarheidsdag::class, 'MedewerkerId', 'Id'));
    }
}
