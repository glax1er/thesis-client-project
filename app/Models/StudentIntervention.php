<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentIntervention extends Model
{
    use Audited;

    protected $fillable = ['period_grade_id', 'intervention_type_id', 'remarks', 'recorded_by'];

    public function periodGrade(): BelongsTo
    {
        return $this->belongsTo(PeriodGrade::class);
    }

    public function interventionType(): BelongsTo
    {
        return $this->belongsTo(InterventionType::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
