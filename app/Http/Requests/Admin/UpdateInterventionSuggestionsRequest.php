<?php

namespace App\Http\Requests\Admin;

use App\Models\StatusRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateInterventionSuggestionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $scheme = $this->route('gradingScheme');

        return $scheme && $this->user()?->can('update', $scheme);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'suggestions' => ['nullable', 'array'],
            'suggestions.*' => ['nullable', 'array'],
            'suggestions.*.*' => ['integer', 'exists:intervention_types,id'],
        ];
    }

    /**
     * Suggestion keys are status rule ids, and only this scheme's own
     * rules may be suggested for (whole-set coherence, decision 9).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $suggestions = $validator->getData()['suggestions'] ?? null;

            if (! is_array($suggestions)) {
                return;
            }

            $scheme = $this->route('gradingScheme');
            $ownRuleIds = StatusRule::query()
                ->where('grading_scheme_id', $scheme->id)
                ->pluck('id')
                ->all();

            foreach (array_keys($suggestions) as $ruleId) {
                if (! in_array((int) $ruleId, $ownRuleIds, true)) {
                    $validator->errors()->add(
                        'suggestions',
                        'Suggestions can only be set for this scheme\'s status colors.'
                    );

                    return;
                }
            }
        });
    }
}
