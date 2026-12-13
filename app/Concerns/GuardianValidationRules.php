<?php

namespace App\Concerns;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Validation\Rule;

trait GuardianValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a guardian.
     * ASSUMPTION: guardians have no ID-number column to derive a login
     * username from, so the admin enters the username explicitly; it is
     * stored lowercase (decision 2).
     * ASSUMPTION: contact_no format is free-form, only presence/length are
     * checked (same as students).
     *
     * Note: `is_active` is deliberately NOT an accepted field here. A
     * guardian's active state changes only through the dedicated
     * deactivate/reactivate actions (which flip the login too), never by
     * submitting it with the profile form.
     */
    protected function guardianRules(?Guardian $guardian = null): array
    {
        return [
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique(User::class, 'username')->ignore($guardian?->user_id),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'contact_no' => ['nullable', 'string', 'max:255'],
        ];
    }
}
