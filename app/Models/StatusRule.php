<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StatusRule extends Model
{
    use Audited;

    /** The canonical status colors every scheme's set must contain. */
    public const COLORS = ['Green', 'Yellow', 'Red'];

    protected $fillable = ['grading_scheme_id', 'color', 'label', 'min_score'];

    protected function casts(): array
    {
        return ['min_score' => 'decimal:2'];
    }

    public function interventionTypes(): BelongsToMany
    {
        return $this->belongsToMany(InterventionType::class, 'status_rule_actions');
    }
}
