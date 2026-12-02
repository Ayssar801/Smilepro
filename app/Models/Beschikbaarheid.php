<?php

namespace App\Models;

use App\Models\Concerns\VangtDatabasefout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['BeschikbaarheidsdagId', 'Tijd'])]
class Beschikbaarheid extends Model
{
    use VangtDatabasefout;

    public const CREATED_AT = 'DatumAangemaakt';

    public const UPDATED_AT = 'DatumGewijzigd';

    protected $table = 'Beschikbaarheid';

    protected $primaryKey = 'Id';

    public function dag(): BelongsTo
    {
        return $this->vang(fn (): BelongsTo => $this->belongsTo(Beschikbaarheidsdag::class, 'BeschikbaarheidsdagId', 'Id'));
    }
}
