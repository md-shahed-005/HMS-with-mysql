<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** A discount on the whole bill of a booking. */
class BookingDiscountRequest extends FormRequest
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
            'discount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }
}
