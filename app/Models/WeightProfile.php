<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WeightProfile extends Model
{
    protected $fillable = ['grading_scheme_id', 'name'];

    public function scheme(): BelongsTo { return $this->belongsTo(GradingScheme::class, 'grading_scheme_id'); }

    public function components(): BelongsToMany
    {
        return $this->belongsToMany(GradeComponent::class, 'weight_profile_items')->withPivot('weight');
    }
}
