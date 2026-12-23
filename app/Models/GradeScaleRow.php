<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One band of a scheme's grade scale, looked up by lower bound
 * (highest min_score <= value). Two kinds share the table
 * (decision 12):
 * - transmutation: min_score = initial grade bound,
 *   numeric_equivalent = transmuted term grade.
 * - descriptor: min_score = transmuted grade bound,
 *   descriptive_equivalent = label.
 * `is_passing` is legacy: pass/fail now comes from the scheme's
 * passing grade compared against the transmuted term grade.
 */
class GradeScaleRow extends Model
{
    use Audited;

    public const TYPE_TRANSMUTATION = 'transmutation';

    public const TYPE_DESCRIPTOR = 'descriptor';

    protected $fillable = ['grading_scheme_id', 'type', 'min_score', 'numeric_equivalent', 'descriptive_equivalent', 'is_passing'];

    protected function casts(): array
    {
        return ['min_score' => 'decimal:2', 'numeric_equivalent' => 'decimal:2', 'is_passing' => 'boolean'];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }
}
