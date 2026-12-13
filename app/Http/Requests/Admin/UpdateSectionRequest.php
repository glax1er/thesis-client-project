<?php

namespace App\Http\Requests\Admin;

use App\Concerns\SectionValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionRequest extends FormRequest
{
    use SectionValidationRules;

    public function authorize(): bool
    {
        $section = $this->route('section');

        return $section && $this->user()?->can('update', $section);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->sectionRules($this->route('section'));
    }
}
