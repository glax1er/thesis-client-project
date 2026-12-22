<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AttendanceMonthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('teach', $this->route('classOffering'));
    }

    public function rules(): array
    {
        return ['month' => ['nullable', 'date_format:Y-m']];
    }

    public function month(): string
    {
        return $this->validated('month') ?? now()->format('Y-m');
    }
}
