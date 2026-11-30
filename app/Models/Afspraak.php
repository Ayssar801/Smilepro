<?php

namespace App\Models;

use App\Models\Concerns\VangtDatabasefout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Datum en tijd zijn aparte kolommen. Tijd blijft tekst, zodat 09:00:00 als tijdstip vergeleken kan worden.
 * Er is geen status: een afspraak is ingepland of niet.
 */
#[Fillable(['PatientId', 'MedewerkerId', 'Datum', 'Tijd', 'Behandeling'])]
class Afspraak extends Model
{
    use VangtDatabasefout;

    public const CREATED_AT = 'DatumAangemaakt';

    public const UPDATED_AT = 'DatumGewijzigd';

    protected $table = 'Afspraak';

    protected $primaryKey = 'Id';

    protected function casts(): array
    {
        return [
            'Datum' => 'date',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->vang(fn (): BelongsTo => $this->belongsTo(Patient::class, 'PatientId', 'Id'));
    }

    public function medewerker(): BelongsTo
    {
        return $this->vang(fn (): BelongsTo => $this->belongsTo(Medewerker::class, 'MedewerkerId', 'Id'));
    }
}
