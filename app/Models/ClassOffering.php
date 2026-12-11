<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassOffering extends Model
{
    protected $fillable = ['semester_id', 'section_id', 'subject_id', 'teacher_id', 'room'];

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
}