<?php

namespace Modules\Hotel\Http\Requests;

use App\Support\ClientContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $roomType = $this->route('room_type');
        $clientId = $roomType?->client_id ?? app(ClientContext::class)->scopedClientId();

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('hotel_room_types', 'name')->where('client_id', $clientId)->ignore($roomType?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'default_daily_rate' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
