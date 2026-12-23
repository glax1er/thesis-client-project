<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Pagination\LengthAwarePaginator;

class AuditLogQuery
{
    /** @param array{event?: string|null, type?: string|null} $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('user:id,name')
            ->when($filters['event'] ?? null, fn ($query, $event) => $query->where('event', $event))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('auditable_type', $type))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'at' => $log->created_at?->toIso8601String(),
                'user' => $log->user->name,
                'event' => $log->event,
                'record' => $log->auditable_type.' #'.$log->auditable_id,
                'changes' => $this->describe($log->old_values ?? [], $log->new_values ?? []),
            ]);
    }

    /** @return array<int, string> */
    public function types(): array
    {
        return AuditLog::query()->distinct()->orderBy('auditable_type')->pluck('auditable_type')->all();
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array<int, string>
     */
    private function describe(array $old, array $new): array
    {
        $lines = [];

        foreach (array_keys($old + $new) as $key) {
            $before = array_key_exists($key, $old) ? $this->text($old[$key]) : null;
            $after = array_key_exists($key, $new) ? $this->text($new[$key]) : null;

            $lines[] = $key.': '.match (true) {
                $before === null => $after,
                $after === null => $before,
                default => $before.' → '.$after,
            };
        }

        return $lines;
    }

    private function text(mixed $value): string
    {
        return match (true) {
            $value === null => 'empty',
            is_array($value) => (string) json_encode($value),
            default => (string) $value,
        };
    }
}
