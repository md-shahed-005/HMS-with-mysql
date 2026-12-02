<?php

namespace Modules\Hotel\Http\Requests;

use App\Support\ClientContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemCategoryRequest extends FormRequest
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
        $category = $this->route('item_category');
        $clientId = $category?->client_id ?? app(ClientContext::class)->scopedClientId();

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('hotel_item_categories', 'name')->where('client_id', $clientId)->ignore($category?->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
        ];
    }
}
