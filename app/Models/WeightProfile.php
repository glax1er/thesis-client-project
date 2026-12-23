<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\WeightProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WeightProfile extends Model
{
    use Audited;

    /** @use HasFactory<WeightProfileFactory> */
    use HasFactory;

    protected $fillable = ['grading_scheme_id', 'name'];

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }

    public function components(): BelongsToMany
    {
        return $this->belongsToMany(GradeComponent::class, 'weight_profile_items')->withPivot('weight');
    }

    /**
     * Class offerings that resolve to this profile: directly linked,
     * or unlinked offerings whose subject defaults to it (the same
     * resolution ClassOffering::effectiveWeightProfile() uses).
     *
     * @return int[]
     */
    public function resolvingOfferingIds(): array
    {
        return ClassOffering::query()
            ->where('weight_profile_id', $this->id)
            ->orWhere(fn (Builder $query) => $query
                ->whereNull('weight_profile_id')
                ->whereHas('subject', fn (Builder $subject) => $subject->where('weight_profile_id', $this->id)))
            ->pluck('id')
            ->all();
    }

    /** How many class offerings use this profile. */
    public function offeringCount(): int
    {
        return count($this->resolvingOfferingIds());
    }

    /** How many posted period grades were computed with this profile. */
    public function postedGradeCount(): int
    {
        $offeringIds = $this->resolvingOfferingIds();

        if ($offeringIds === []) {
            return 0;
        }

        return PeriodGrade::query()
            ->where('is_posted', true)
            ->whereHas('classPeriod', fn (Builder $query) => $query->whereIn('class_offering_id', $offeringIds))
            ->count();
    }

    /**
     * Decision 13: a profile with any posted grade using it is
     * locked — its weights can no longer be edited, only copied.
     */
    public function isLocked(): bool
    {
        return $this->postedGradeCount() > 0;
    }
}
