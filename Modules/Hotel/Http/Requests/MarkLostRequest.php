<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Returnable pieces that will not come back, with an optional damage amount to bill. */
class MarkLostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'damage_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }
}
