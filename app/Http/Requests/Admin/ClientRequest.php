<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Client form used by the super client. Creating a client also creates its
 * first admin account, so those fields are only required on create.
 */
class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is enforced by the route middleware
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = BrandingRequest::brandingRules() + [
            'is_active' => ['boolean'],
        ];

        if ($this->route('client')) {
            return $rules;
        }

        return $rules + [
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return BrandingRequest::brandingMessages();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
