<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentItem extends Model
{
    use Audited;

    protected $fillable = ['class_period_id', 'grade_component_id', 'title', 'given_on', 'max_score', 'sequence'];

    protected function casts(): array
    {
        return ['given_on' => 'date', 'max_score' => 'decimal:2'];
    }

    public function classPeriod(): BelongsTo
    {
        return $this->belongsTo(ClassPeriod::class);
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(GradeComponent::class, 'grade_component_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}
