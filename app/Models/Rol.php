<?php

namespace App\Models;

use App\Models\Concerns\VangtDatabasefout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rolnaam waarop de toegang wordt gecontroleerd. Een inactieve rol blokkeert het inloggen.
 */
#[Fillable(['Naam', 'IsActief', 'Opmerking'])]
class Rol extends Model
{
    use VangtDatabasefout;

    public const CREATED_AT = 'DatumAangemaakt';

    public const UPDATED_AT = 'DatumGewijzigd';

    protected $table = 'Rol';

    protected $primaryKey = 'Id';

    protected function casts(): array
    {
        return [
            'IsActief' => 'boolean',
        ];
    }

    public function gebruikers(): HasMany
    {
        return $this->vang(fn (): HasMany => $this->hasMany(Gebruiker::class, 'RolId', 'Id'));
    }
}
