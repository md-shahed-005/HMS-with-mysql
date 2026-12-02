<?php

namespace Modules\Hotel\Http\Requests;

use App\Support\ClientContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An inventory item. A returnable item must track stock. The opening stock
 * (new tracked items only) becomes the first stock ledger line.
 */
class ItemRequest extends FormRequest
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
        $item = $this->route('item');
        $clientId = $item?->client_id ?? app(ClientContext::class)->scopedClientId();

        return [
            'item_category_id' => ['required', 'integer', Rule::exists('hotel_item_categories', 'id')->where('client_id', $clientId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150', Rule::unique('hotel_items', 'name')->where('client_id', $clientId)->ignore($item?->id)],
            'unit' => ['required', 'string', 'max:20'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'track_stock' => ['boolean'],
            'is_returnable' => ['boolean', 'declined_if:track_stock,false'],
            'reorder_level' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['boolean'],
            'opening_stock' => [Rule::prohibitedIf($item !== null), 'nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['is_returnable.declined_if' => __('hotel::hotel.returnable_needs_stock')];
    }

    /**
     * @return array<string, mixed>
     */
    public function itemAttributes(): array
    {
        return collect($this->validated())->except('opening_stock')->all();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'track_stock' => $this->boolean('track_stock'),
            'is_returnable' => $this->boolean('is_returnable'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
