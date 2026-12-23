<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\GradeComponentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeComponent extends Model
{
    use Audited;

    /** @use HasFactory<GradeComponentFactory> */
    use HasFactory;

    protected $fillable = ['grading_scheme_id', 'code', 'name', 'sequence'];

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class, 'grading_scheme_id');
    }
}
