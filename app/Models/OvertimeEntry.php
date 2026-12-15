<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'worked_on', 'hours', 'reason', 'status', 'reviewed_by', 'reviewed_at', 'review_note'])]
class OvertimeEntry extends Model
{
    public const STATUSES = [
        'pending' => 'Por revisar',
        'approved' => 'Aprobada',
        'rejected' => 'Rechazada',
    ];

    protected function casts(): array
    {
        return [
            'worked_on' => 'date',
            'hours' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    /** Horas en formato corto: 1,5 → "1.5". */
    public function hoursLabel(): string
    {
        return rtrim(rtrim(number_format((float) $this->hours, 2, '.', ''), '0'), '.');
    }
}
