<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use Audited;

    /** @use HasFactory<SubjectFactory> */
    use HasFactory;

    protected $fillable = ['code', 'title', 'is_active', 'weight_profile_id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function classOfferings(): HasMany
    {
        return $this->hasMany(ClassOffering::class);
    }

    public function weightProfile(): BelongsTo
    {
        return $this->belongsTo(WeightProfile::class);
    }
}
