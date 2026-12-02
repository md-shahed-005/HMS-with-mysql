<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** How the held deposit and the remaining balance are settled at check-out (all cash). */
class CheckOutRequest extends FormRequest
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
            'deposit_adjustment' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'deposit_refund' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'payment' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'refund' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    /**
     * @return array{deposit_adjustment: string, deposit_refund: string, payment: string, refund: string}
     */
    public function settlement(): array
    {
        return collect(['deposit_adjustment', 'deposit_refund', 'payment', 'refund'])
            ->mapWithKeys(fn (string $field) => [$field => (string) ($this->validated($field) ?? '0')])
            ->all();
    }
}
