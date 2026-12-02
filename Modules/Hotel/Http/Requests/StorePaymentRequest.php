<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;

/**
 * Money in (advance, payment, deposit) or out (refund, deposit refund) on a
 * booking. Only the payment methods switched on in config are accepted.
 */
class StorePaymentRequest extends FormRequest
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
        return [
            'type' => ['required', Rule::in(array_map(fn (PaymentType $type) => $type->value, PaymentType::manual()))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'method' => ['required', Rule::in(array_map(fn (PaymentMethod $method) => $method->value, PaymentMethod::enabled()))],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function paymentType(): PaymentType
    {
        return PaymentType::from($this->validated('type'));
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from($this->validated('method'));
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['method' => PaymentMethod::Cash->value]);
    }
}
