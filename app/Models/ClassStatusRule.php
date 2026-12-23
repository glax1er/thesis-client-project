<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassStatusRule extends Model
{
    use Audited;

    protected $fillable = ['class_offering_id', 'color', 'label', 'min_score'];

    protected function casts(): array
    {
        return ['min_score' => 'decimal:2'];
    }

    public function classOffering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class);
    }
}
