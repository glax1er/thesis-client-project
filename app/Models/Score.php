<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Score extends Model
{
    use Audited;

    protected $fillable = ['assessment_item_id', 'enrollment_id', 'raw_score', 'is_missing'];

    protected function casts(): array
    {
        return ['raw_score' => 'decimal:2', 'is_missing' => 'boolean'];
    }

    public function assessmentItem(): BelongsTo
    {
        return $this->belongsTo(AssessmentItem::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
