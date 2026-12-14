<?php

namespace App\Livewire\Concerns;

trait HasFormValidationMessages
{
    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return array_merge([
            'required' => 'Please complete the :attribute field.',
            'email' => 'Enter a valid email address.',
            'max' => 'The :attribute must not exceed :max.',
            'min' => 'The :attribute must be at least :min.',
            'date' => 'Enter a valid :attribute.',
            'after' => 'The end date must be after the start date.',
            'numeric' => 'Enter a valid number for :attribute.',
            'exists' => 'Select a valid :attribute.',
            'unique' => 'That :attribute is already in use.',
            'in' => 'Choose a valid :attribute.',
            'integer' => 'Choose a valid :attribute.',
            'boolean' => 'Choose a valid :attribute.',
            'array' => 'Choose valid :attribute.',
            'distinct' => 'Remove duplicate :attribute.',
        ], $this->customValidationMessages());
    }

    /**
     * @return array<string, string>
     */
    protected function customValidationMessages(): array
    {
        return [];
    }
}
