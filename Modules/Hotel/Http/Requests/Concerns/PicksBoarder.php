<?php

namespace Modules\Hotel\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Support\PhoneNumber;

/**
 * For forms that pick an existing boarder (`boarder_id`) or quick-add a new
 * one with only `new_boarder_name` and `new_boarder_phone`.
 *
 * A blacklisted boarder is only accepted with `acknowledge_blacklist`.
 */
trait PicksBoarder
{
    /** The client the boarder must belong to. */
    abstract protected function boarderClientId(): ?int;

    /**
     * @return array<string, list<mixed>>
     */
    protected function boarderRules(): array
    {
        return [
            'boarder_id' => [
                'nullable', 'required_without:new_boarder_name', 'integer',
                Rule::exists('hotel_boarders', 'id')->where('client_id', $this->boarderClientId())->whereNull('deleted_at'),
            ],
            'new_boarder_name' => ['nullable', 'required_without:boarder_id', 'string', 'max:255'],
            'new_boarder_phone' => ['nullable', 'required_with:new_boarder_name', 'string', 'regex:'.PhoneNumber::BD_MOBILE_PATTERN],
            'acknowledge_blacklist' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function boarderMessages(): array
    {
        return [
            'boarder_id.required_without' => __('hotel::hotel.pick_or_add_boarder'),
            'new_boarder_name.required_without' => __('hotel::hotel.pick_or_add_boarder'),
            'new_boarder_phone.regex' => __('hotel::hotel.invalid_bd_mobile'),
        ];
    }

    protected function prepareBoarderInput(): void
    {
        $this->merge([
            'new_boarder_phone' => PhoneNumber::normalize($this->input('new_boarder_phone')),
            'acknowledge_blacklist' => $this->boolean('acknowledge_blacklist'),
        ]);
    }

    /** Stop when the picked boarder is blacklisted and staff did not confirm the warning. */
    protected function checkBlacklist(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty() || ! $this->filled('boarder_id') || $this->boolean('acknowledge_blacklist')) {
            return;
        }

        $boarder = Boarder::query()->withoutGlobalScopes()->find($this->integer('boarder_id'));

        if ($boarder?->is_blacklisted) {
            $validator->errors()->add('acknowledge_blacklist', __('hotel::hotel.blacklist_warning', [
                'name' => $boarder->name,
                'reason' => $boarder->blacklist_reason,
            ]));
        }
    }

    /** The picked boarder, or a new one created with only name and phone. */
    public function boarder(): Boarder
    {
        if ($this->filled('boarder_id')) {
            return Boarder::query()->withoutGlobalScopes()->findOrFail($this->integer('boarder_id'));
        }

        $boarder = new Boarder(['name' => $this->input('new_boarder_name'), 'phone' => $this->input('new_boarder_phone')]);
        $boarder->client_id = $this->boarderClientId();
        $boarder->save();

        return $boarder;
    }
}
