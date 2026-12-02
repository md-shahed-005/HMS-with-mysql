<?php

namespace Modules\Hotel\Http\Requests;

use App\Support\ClientContext;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Hotel\Enums\BookingSource;
use Modules\Hotel\Http\Requests\Concerns\PicksBoarder;
use Modules\Hotel\Services\StayCalculator;

/**
 * A new booking: dates (check-out optional = open stay), at least one room
 * and the paying boarder, who is placed in the first room.
 */
class StoreBookingRequest extends FormRequest
{
    use PicksBoarder;

    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $clientId = $this->boarderClientId();
        $today = ($clientId ? app(StayCalculator::class)->today($clientId) : today())->format('Y-m-d');

        return [
            'check_in_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'check_out_date' => ['nullable', 'date_format:Y-m-d', 'after:check_in_date'],
            'room_ids' => ['required', 'array', 'min:1'],
            'room_ids.*' => ['integer', 'distinct', Rule::exists('hotel_rooms', 'id')->where('client_id', $this->boarderClientId())->whereNull('deleted_at')],
            'source' => ['nullable', Rule::enum(BookingSource::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'check_in_now' => ['boolean'],
            'deposit' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'advance' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            ...$this->boarderRules(),
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkBlacklist($validator)];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'room_ids.required' => __('hotel::hotel.pick_a_room'),
            'check_in_date.after_or_equal' => __('hotel::hotel.check_in_not_in_past'),
            ...$this->boarderMessages(),
        ];
    }

    /**
     * @return array{check_in_date: CarbonImmutable, check_out_date: ?CarbonImmutable, room_ids: list<int>, source: ?BookingSource, notes: ?string, check_in_now: bool}
     */
    public function bookingData(): array
    {
        return [
            'check_in_date' => CarbonImmutable::parse($this->validated('check_in_date')),
            'check_out_date' => $this->filled('check_out_date') ? CarbonImmutable::parse($this->validated('check_out_date')) : null,
            'room_ids' => array_map('intval', $this->validated('room_ids')),
            'source' => BookingSource::tryFrom((string) $this->validated('source')),
            'notes' => $this->validated('notes'),
            'check_in_now' => (bool) $this->validated('check_in_now'),
        ];
    }

    /**
     * Money taken with the booking ('0' when none).
     *
     * @return array{deposit: string, advance: string}
     */
    public function upfrontMoney(): array
    {
        return [
            'deposit' => (string) ($this->validated('deposit') ?? '0'),
            'advance' => (string) ($this->validated('advance') ?? '0'),
        ];
    }

    public function boarderClientId(): ?int
    {
        return app(ClientContext::class)->scopedClientId();
    }

    protected function prepareForValidation(): void
    {
        $this->prepareBoarderInput();
        $this->merge(['check_in_now' => $this->boolean('check_in_now')]);
    }
}
