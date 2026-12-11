<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subject extends Model
{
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