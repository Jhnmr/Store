<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una versión anterior de algo que se editó en el panel (ver App\Services\History\RevisionRecorder). */
#[Fillable(['area', 'subject_id', 'data', 'removed', 'user_id', 'restored_from_id', 'created_at'])]
class Revision extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'removed' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
