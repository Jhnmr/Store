<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['weekday', 'opens_at', 'closes_at'])]
class BusinessHour extends Model
{
    /** Nombres de los días, empezando en domingo como en PHP (date('w')). */
    public const WEEKDAYS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }
}
