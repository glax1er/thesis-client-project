<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\GradingSchemeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScheme extends Model
{
    use Audited;

    /** @use HasFactory<GradingSchemeFactory> */
    use HasFactory;

    protected $fillable = ['name', 'passing_grade', 'decimal_places', 'is_default', 'uses_transmutation'];

    protected function casts(): array
    {
        return ['passing_grade' => 'decimal:2', 'is_default' => 'boolean', 'uses_transmutation' => 'boolean'];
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

    /** Initial-grade -> transmuted-grade bands (decision 12). */
    public function transmutationRows(): HasMany
    {
        return $this->hasMany(GradeScaleRow::class)->where('type', GradeScaleRow::TYPE_TRANSMUTATION);
    }

    /** Transmuted-grade -> descriptor label bands (decision 12). */
    public function descriptorRows(): HasMany
    {
        return $this->hasMany(GradeScaleRow::class)->where('type', GradeScaleRow::TYPE_DESCRIPTOR);
    }

    public function statusRules(): HasMany
    {
        return $this->hasMany(StatusRule::class);
    }

    /** The scheme the settings screens open on: the default, else the first by name. */
    public static function defaultOrFirst(): ?static
    {
        return static::query()->where('is_default', true)->first()
            ?? static::query()->orderBy('name')->first();
    }
}
