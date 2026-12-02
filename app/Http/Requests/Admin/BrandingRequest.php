<?php

namespace App\Http\Requests\Admin;

use App\Services\FileUploadService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Profile and branding fields a client can edit about itself.
 * Shared by the client settings page and the super client's client form.
 */
class BrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::brandingRules();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function brandingRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'timezone' => ['required', 'timezone'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['nullable', ...FileUploadService::IMAGE_RULES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::brandingMessages();
    }

    /**
     * @return array<string, string>
     */
    public static function brandingMessages(): array
    {
        return [
            'primary_color.regex' => 'The primary color must be a hex color like #4f46e5.',
        ];
    }
}
