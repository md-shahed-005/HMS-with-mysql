<?php

namespace Modules\Hotel\Services;

use App\Models\Client;
use Modules\Hotel\Enums\SmsEvent;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\ItemCategory;
use Modules\Hotel\Models\SmsTemplate;

/**
 * Creates the hotel data every client starts with. Safe to run repeatedly:
 * anything the client already has is left as it is.
 */
class HotelProvisioner
{
    public function provision(Client $client): void
    {
        HotelSetting::forClient($client);

        $this->provisionItemCategories($client);
        $this->provisionSmsTemplates($client);
    }

    /** One template per SMS event; events the client already has are left alone. */
    private function provisionSmsTemplates(Client $client): void
    {
        $existing = SmsTemplate::query()->withoutGlobalScopes()->where('client_id', $client->id)->pluck('event')->map->value->all();

        foreach (SmsEvent::cases() as $event) {
            if (in_array($event->value, $existing, true)) {
                continue;
            }

            $template = new SmsTemplate(['body' => $event->defaultBody(), 'is_active' => true]);
            $template->client_id = $client->id;
            $template->event = $event;
            $template->save();
        }
    }

    /** Default inventory categories, only for a client that has none yet. */
    private function provisionItemCategories(Client $client): void
    {
        if (ItemCategory::query()->withoutGlobalScopes()->withTrashed()->where('client_id', $client->id)->exists()) {
            return;
        }

        foreach (ItemCategory::DEFAULTS as $position => $name) {
            $category = new ItemCategory(['name' => $name, 'sort_order' => $position + 1]);
            $category->client_id = $client->id;
            $category->save();
        }
    }
}
