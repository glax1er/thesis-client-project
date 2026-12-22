<?php

namespace App\Http\Requests\Teacher;

use App\Models\ClassOffering;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AttendanceDateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('teach', $this->route('classOffering'));
    }

    public function rules(): array
    {
        return ['date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']];
    }

    public function attendanceDate(): Carbon
    {
        return Carbon::parse($this->validated('date') ?? today()->toDateString());
    }
}
