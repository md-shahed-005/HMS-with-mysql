<?php

namespace Modules\Hotel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HotelSettingRequest extends FormRequest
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
            'day_change_time' => ['required', 'date_format:H:i'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'vat_enabled' => ['boolean'],
            'vat_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_charge_enabled' => ['boolean'],
            'service_charge_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'vat_on_service_charge' => ['boolean'],
            'default_security_deposit' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'allow_negative_stock' => ['boolean'],
            'invoice_footer' => ['nullable', 'string', 'max:1000'],
            'sms_enabled' => ['boolean'],
            'sms_driver' => ['nullable', Rule::in(array_keys(config('hotel.sms_drivers', [])))],
            'sms_sender_id' => ['nullable', 'string', 'max:20'],
            'sms_api_key' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The settings columns. A blank API key keeps the stored one; it is saved encrypted.
     *
     * @return array<string, mixed>
     */
    public function settingAttributes(): array
    {
        $data = collect($this->validated())->except('sms_api_key')->all();
        $data['day_change_time'] .= ':00'; // the form sends H:i, the column stores H:i:s

        if ($this->filled('sms_api_key')) {
            $data['sms_credentials'] = ['api_key' => $this->validated('sms_api_key')];
        }

        return $data;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'vat_enabled' => $this->boolean('vat_enabled'),
            'service_charge_enabled' => $this->boolean('service_charge_enabled'),
            'vat_on_service_charge' => $this->boolean('vat_on_service_charge'),
            'allow_negative_stock' => $this->boolean('allow_negative_stock'),
            'sms_enabled' => $this->boolean('sms_enabled'),
        ]);
    }
}
