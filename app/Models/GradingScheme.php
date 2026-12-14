<?php

namespace App\Models;

use Database\Factories\GradingSchemeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScheme extends Model
{
    /** @use HasFactory<GradingSchemeFactory> */
    use HasFactory;

    protected $fillable = ['name', 'passing_grade', 'decimal_places', 'is_default'];

    protected function casts(): array
    {
        return ['passing_grade' => 'decimal:2', 'is_default' => 'boolean'];
    }

    public function periods(): HasMany
    {
        return $this->hasMany(GradingPeriod::class);
    }

    public function components(): HasMany
    {
        return $this->hasMany(GradeComponent::class);
    }

    public function weightProfiles(): HasMany
    {
        return $this->hasMany(WeightProfile::class);
    }

    public function scaleRows(): HasMany
    {
        return $this->hasMany(GradeScaleRow::class);
    }

    public function statusRules(): HasMany
    {
        return $this->hasMany(StatusRule::class);
    }
}
