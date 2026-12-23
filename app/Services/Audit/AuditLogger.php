<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    private const IGNORED = ['created_at', 'updated_at', 'remember_token', 'two_factor_recovery_codes'];

    /** Values that are recorded as changed but never stored. */
    private const SECRET = ['password', 'two_factor_secret'];

    public function created(Model $model): void
    {
        $this->record('created', $model, null, $this->clean($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $new = $this->clean($model->getChanges());

        if ($new === []) {
            return;
        }

        $old = [];

        foreach (array_keys($new) as $key) {
            $old[$key] = $model->getRawOriginal($key);
        }

        $this->record('updated', $model, $this->clean($old), $new);
    }

    public function deleted(Model $model): void
    {
        $this->record('deleted', $model, $this->clean($model->getRawOriginal()), null);
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(string $event, Model $model, ?array $old, ?array $new): void
    {
        // ASSUMPTION: only actions by a signed-in user are audited; seeders, commands and jobs are not.
        if (! Auth::check()) {
            return;
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => class_basename($model),
            'auditable_id' => $model->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function clean(array $values): array
    {
        $values = array_diff_key($values, array_flip(self::IGNORED));

        foreach (self::SECRET as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '[changed]';
            }
        }

        return $values;
    }
}
