<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Hotel\Http\Requests\Concerns\ChargeLineRules;

/**
 * An inventory item on the bill. The price is the item's own unless the
 * user may override prices; a discount needs its own permission.
 */
class StoreItemChargeRequest extends FormRequest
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
            'item_id' => ['required', 'integer', Rule::exists('hotel_items', 'id')->where('client_id', $this->route('booking')->client_id)->whereNull('deleted_at')],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            ...$this->lineRules(),
        ];
    }

    /**
     * @return array{quantity: string, discount: string, booking_room_id: ?int, boarder_id: ?int, unit_price: ?string}
     */
    public function chargeData(): array
    {
        $mayOverridePrice = $this->user()->can('charges.override_price') && $this->filled('unit_price');

        return $this->lineData() + ['unit_price' => $mayOverridePrice ? (string) $this->validated('unit_price') : null];
    }
}
