<?php

namespace App\Http\Requests\Admin;

use App\Services\FileUploadService;
use App\Support\ClientContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'locale' => ['required', Rule::in(array_keys(config('app.supported_locales')))],
            'is_active' => ['boolean'],
            'role' => ['required', Rule::exists('roles', 'name')->where('client_id', $this->targetClientId())],
            'avatar' => ['nullable', ...FileUploadService::IMAGE_RULES],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }

    /** The client the user belongs to (or will be created in); roles must come from it. */
    private function targetClientId(): ?int
    {
        return $this->route('user')?->client_id ?? app(ClientContext::class)->scopedClientId();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
