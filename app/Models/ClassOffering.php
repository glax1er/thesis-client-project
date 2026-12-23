<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\ClassOfferingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ClassOffering extends Model
{
    use Audited;

    /** @use HasFactory<ClassOfferingFactory> */
    use HasFactory;

    protected $fillable = ['semester_id', 'section_id', 'subject_id', 'teacher_id', 'room', 'grading_scheme_id', 'weight_profile_id'];

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function enrollments()
    {
        return Enrollment::query()
            ->where('section_id', $this->section_id)
            ->where('semester_id', $this->semester_id);
    }

    public function statusRuleOverrides(): HasMany
    {
        return $this->hasMany(ClassStatusRule::class);
    }

    public function gradingScheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class);
    }

    public function weightProfile(): BelongsTo
    {
        return $this->belongsTo(WeightProfile::class);
    }

    public function effectiveScheme(): GradingScheme
    {
        return $this->gradingScheme
            ?? GradingScheme::where('is_default', true)->firstOrFail();
    }

    public function effectiveWeightProfile(): WeightProfile
    {
        $profile = $this->weightProfile ?? $this->subject->weightProfile;

        if (! $profile) {
            throw new \RuntimeException("Class offering {$this->id} has no weight profile.");
        }

        $scheme = $this->effectiveScheme();

        if ((int) $profile->grading_scheme_id !== (int) $scheme->id) {
            throw new \RuntimeException(
                "Class offering {$this->id} weight profile {$profile->id} belongs to grading scheme {$profile->grading_scheme_id}, not the effective scheme {$scheme->id}."
            );
        }

        return $profile;
    }

    public function effectiveStatusRules(): Collection
    {
        $overrides = $this->statusRuleOverrides;

        return $overrides->isNotEmpty()
            ? $overrides
            : $this->effectiveScheme()->statusRules;
    }

    public function statusFor(float|int|string $grade): ?string
    {
        return $this->effectiveStatusRules()
            ->where('min_score', '<=', $grade)
            ->sortByDesc('min_score')
            ->first()?->color;
    }

    public function classPeriods(): HasMany
    {
        return $this->hasMany(ClassPeriod::class);
    }
}
