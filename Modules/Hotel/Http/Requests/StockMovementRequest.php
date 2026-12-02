<?php

namespace Modules\Hotel\Http\Requests;

use App\Support\ClientContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Hotel\Enums\StockMovementType;

/**
 * Stock in (purchase), a count correction (adjustment, + or −) or a write-off (damage).
 */
class StockMovementRequest extends FormRequest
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
        $isAdjustment = $this->input('type') === StockMovementType::Adjustment->value;

        return [
            'item_id' => [
                'required', 'integer',
                Rule::exists('hotel_items', 'id')->where('client_id', app(ClientContext::class)->scopedClientId())->where('track_stock', true)->whereNull('deleted_at'),
            ],
            'type' => ['required', Rule::in(array_map(fn (StockMovementType $type) => $type->value, StockMovementType::manual()))],
            'quantity' => ['required', 'numeric', 'not_in:0', $isAdjustment ? 'min:-99999999' : 'min:0.01', 'max:99999999'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['item_id.exists' => __('hotel::hotel.item_must_track_stock')];
    }

    public function movementType(): StockMovementType
    {
        return StockMovementType::from($this->validated('type'));
    }
}
