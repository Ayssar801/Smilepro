<?php

namespace App\Models;

use App\Models\Concerns\VangtDatabasefout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Een opgeslagen dag betekent dat de tandarts zelf tijden heeft gekozen.
 * Zonder zo'n dag blijft het standaard rooster van de praktijk gelden.
 */
#[Fillable(['MedewerkerId', 'Datum'])]
class Beschikbaarheidsdag extends Model
{
    use VangtDatabasefout;

    public const CREATED_AT = 'DatumAangemaakt';

    public const UPDATED_AT = 'DatumGewijzigd';

    protected $table = 'Beschikbaarheidsdag';

    protected $primaryKey = 'Id';

    protected function casts(): array
    {
        return [
            'Datum' => 'date',
        ];
    }

    public function medewerker(): BelongsTo
    {
        return $this->vang(fn (): BelongsTo => $this->belongsTo(Medewerker::class, 'MedewerkerId', 'Id'));
    }

    public function tijden(): HasMany
    {
        return $this->vang(fn (): HasMany => $this->hasMany(Beschikbaarheid::class, 'BeschikbaarheidsdagId', 'Id'));
    }
}
