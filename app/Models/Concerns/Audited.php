<?php

namespace App\Models\Concerns;

use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an audit entry when a signed-in user creates, changes or deletes
 * the model. Query-builder writes skip model events, so audited records
 * must be changed through model instances.
 */
trait Audited
{
    public static function bootAudited(): void
    {
        static::created(fn (Model $model) => app(AuditLogger::class)->created($model));
        static::updated(fn (Model $model) => app(AuditLogger::class)->updated($model));
        static::deleted(fn (Model $model) => app(AuditLogger::class)->deleted($model));
    }
}
