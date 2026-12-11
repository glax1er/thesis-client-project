<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeScaleRow extends Model
{
    protected $fillable = ['grading_scheme_id', 'min_score', 'numeric_equivalent', 'descriptive_equivalent', 'is_passing'];

    protected function casts(): array
    {
        return ['min_score' => 'decimal:2', 'numeric_equivalent' => 'decimal:2', 'is_passing' => 'boolean'];
    }
}
