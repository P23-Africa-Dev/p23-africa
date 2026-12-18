<?php

namespace App\Bridge;

use App\Models\ContentTranslation;
use Illuminate\Database\Eloquent\Model;

/**
 * Attached to every pushed model (see BridgeServiceProvider). Records
 * create/update/delete in the outbox; never interferes with the save.
 */
class BridgeObserver
{
    public function saved(Model $model): void
    {
        $this->queue($model, BridgeOutbox::ACTION_UPSERT);
    }

    public function deleted(Model $model): void
    {
        $this->queue($model, BridgeOutbox::ACTION_DELETE);
    }

    private function queue(Model $model, string $action): void
    {
        $resource = BridgeResources::forModel($model::class);

        if ($resource !== null && $model->getKey() !== null) {
            BridgeOutbox::record($resource, (int) $model->getKey(), $action);
        }
    }

    /**
     * Translations are embedded in their parent's payload, so a translation
     * change re-sends the parent (event, blog or category).
     */
    public static function translationChanged(ContentTranslation $translation): void
    {
        $resource = BridgeResources::forModel((string) $translation->translatable_type);

        if ($resource !== null && ($translation->translatable_id ?? null) !== null) {
            BridgeOutbox::record($resource, (int) $translation->translatable_id, BridgeOutbox::ACTION_UPSERT);
        }
    }
}
