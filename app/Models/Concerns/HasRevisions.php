<?php

namespace App\Models\Concerns;

use App\Services\History\RevisionRecorder;

/**
 * Guarda cómo estaba el registro antes de cada cambio, para poder volver atrás desde el panel.
 * El modelo indica qué columnas se guardan con revisionFields() (sin fotos: los archivos no se versionan).
 */
trait HasRevisions
{
    public static function bootHasRevisions(): void
    {
        static::updating(function (self $model) {
            app(RevisionRecorder::class)->recordModel($model);
        });
    }

    /** @return list<string> */
    abstract public function revisionFields(): array;
}
