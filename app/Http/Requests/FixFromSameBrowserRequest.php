<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class FixFromSameBrowserRequest extends Request
{
    /**
     * Get the validation rules that apply to the request.
     */
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + [
            'email' => 'required|string|max:255|email',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     */
    public function messages(): array
    {
        return [
            'email.required' => __('validation.custom.fixOrganizer.email.required'),
            'email.email' => __('validation.custom.organizer.email.format'),
        ];
    }
}
