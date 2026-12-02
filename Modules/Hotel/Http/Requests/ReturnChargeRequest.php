<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Returnable pieces (bed sheet, pillow) handed back. */
class ReturnChargeRequest extends FormRequest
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
        ];
    }
}
