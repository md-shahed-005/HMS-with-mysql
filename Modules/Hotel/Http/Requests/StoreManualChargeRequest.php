<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Http\Requests\Concerns\ChargeLineRules;

/**
 * A typed line with no inventory item: early check-in, late check-out,
 * damage or anything else. Staff type the description and amount.
 */
class StoreManualChargeRequest extends FormRequest
{
    use ChargeLineRules;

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
            'type' => ['required', Rule::in(array_map(fn (ChargeType $type) => $type->value, ChargeType::manual()))],
            'description' => ['required', 'string', 'max:255'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            ...$this->lineRules(),
        ];
    }

    /**
     * @return array{type: ChargeType, description: string, unit_price: string, quantity: string, discount: string, booking_room_id: ?int, boarder_id: ?int}
     */
    public function chargeData(): array
    {
        return [
            'type' => ChargeType::from($this->validated('type')),
            'description' => $this->validated('description'),
            'unit_price' => (string) $this->validated('unit_price'),
        ] + $this->lineData();
    }
}
