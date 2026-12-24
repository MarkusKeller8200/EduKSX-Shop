<?php

namespace App\Models\Concerns;

use EduKSX\Core\Data\DataChanges;

/**
 * Historie (DB-Standard A7) erst ab dem Einreichen: Was jemand in den Warenkorb legt und wieder entfernt, geht niemanden
 * etwas an und liesse sich sonst nach dem Leeren noch nachlesen.
 */
trait RecordsSubmittedChanges
{
    /** Gehörte der Datensatz vor und nach der Änderung zu einem Entwurf? */
    abstract protected function isDraftOnly(): bool;

    public static function bootRecordsSubmittedChanges(): void
    {
        foreach (['created', 'updated', 'deleted'] as $action) {
            static::registerModelEvent($action, function (self $model) use ($action): void {
                if (! $model->isDraftOnly()) {
                    DataChanges::record($model, $action);
                }
            });
        }
    }
}
