<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Models\Concerns\Audited;
use Database\Factories\AttendanceRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    use Audited;

    /** @use HasFactory<AttendanceRecordFactory> */
    use HasFactory;

    protected $fillable = ['enrollment_id', 'class_offering_id', 'attended_on', 'status', 'remarks', 'recorded_by'];

    protected function casts(): array
    {
        return ['attended_on' => 'date', 'status' => AttendanceStatus::class];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function classOffering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
