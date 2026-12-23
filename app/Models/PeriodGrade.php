<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodGrade extends Model
{
    use Audited;

    protected $fillable = [
        'class_period_id', 'enrollment_id', 'total_grade', 'initial_grade', 'numeric_equivalent',
        'descriptive_equivalent', 'status_color', 'status_label', 'breakdown',
        'computed_at', 'is_posted', 'posted_at', 'posted_by',
    ];

    protected function casts(): array
    {
        return [
            'total_grade' => 'decimal:2',
            'initial_grade' => 'decimal:2',
            'numeric_equivalent' => 'decimal:2',
            'breakdown' => 'array',
            'computed_at' => 'datetime',
            'is_posted' => 'boolean',
            'posted_at' => 'datetime',
        ];
    }

    public function classPeriod(): BelongsTo
    {
        return $this->belongsTo(ClassPeriod::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(StudentIntervention::class);
    }
}
