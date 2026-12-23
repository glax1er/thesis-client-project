<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\GradingPeriodFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingPeriod extends Model
{
    use Audited;

    /** @use HasFactory<GradingPeriodFactory> */
    use HasFactory;

    protected $fillable = ['grading_scheme_id', 'parent_id', 'name', 'sequence', 'final_weight'];

    protected function casts(): array
    {
        return ['final_weight' => 'decimal:2'];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(GradingPeriod::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(GradingPeriod::class, 'parent_id');
    }

    public function classPeriods(): HasMany
    {
        return $this->hasMany(ClassPeriod::class);
    }
}
