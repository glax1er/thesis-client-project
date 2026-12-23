<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\SchoolYearFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolYear extends Model
{
    use Audited;

    /** @use HasFactory<SchoolYearFactory> */
    use HasFactory;

    protected $fillable = ['name', 'is_current'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }
}
