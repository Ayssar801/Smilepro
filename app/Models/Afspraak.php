<?php

namespace App\Models;

use App\Models\Concerns\VangtDatabasefout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Datum en tijd zijn aparte kolommen. Tijd blijft tekst, zodat 09:00:00 als tijdstip vergeleken kan worden.
 * Status is gepland tot een assistent de afspraak bevestigt.
 */
#[Fillable(['PatientId', 'MedewerkerId', 'Datum', 'Tijd', 'Behandeling', 'Status'])]
class Afspraak extends Model
{
    public const GEPLAND = 'gepland';

    public const BEVESTIGD = 'bevestigd';

    public const GEANNULEERD = 'geannuleerd';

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

    /**
     * Een afspraak van vandaag telt alleen mee als het tijdstip nog niet begonnen is.
     * De klok is die van de praktijk, niet UTC.
     */
    public function scopeNogNietBegonnen(Builder $query, Carbon $nu): Builder
    {
        $datum = $nu->toDateString();
        $tijd = $nu->format('H:i:s');

        return $query->where(function (Builder $query) use ($datum, $tijd): void {
            $query->whereDate('Datum', '>', $datum)
                ->orWhere(function (Builder $query) use ($datum, $tijd): void {
                    $query->whereDate('Datum', $datum)
                        ->where('Tijd', '>=', $tijd);
                });
        });
    }
}
