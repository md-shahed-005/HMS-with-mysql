<?php

namespace Modules\Hotel\Models;

use App\Models\Client;
use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * One row per client: how its hotel bills (day change, VAT, service charge, ...).
 * Created on demand, so a client never lacks settings.
 */
class HotelSetting extends Model
{
    use BelongsToClient, LogsActivity;

    protected $table = 'hotel_settings';

    protected $fillable = [
        'day_change_time', 'currency_symbol',
        'vat_enabled', 'vat_percent',
        'service_charge_enabled', 'service_charge_percent', 'vat_on_service_charge',
        'default_security_deposit', 'allow_negative_stock', 'invoice_footer',
        'sms_enabled', 'sms_driver', 'sms_credentials', 'sms_sender_id',
    ];

    /** Same defaults as the migration, so a new row is complete before it is reloaded. */
    protected $attributes = [
        'day_change_time' => '12:00:00',
        'currency_symbol' => '৳',
        'vat_enabled' => false,
        'vat_percent' => 15,
        'service_charge_enabled' => false,
        'service_charge_percent' => 10,
        'vat_on_service_charge' => false,
        'default_security_deposit' => 0,
        'allow_negative_stock' => false,
        'sms_enabled' => false,
    ];

    protected $hidden = ['sms_credentials'];

    protected function casts(): array
    {
        return [
            'vat_enabled' => 'boolean',
            'vat_percent' => 'decimal:2',
            'service_charge_enabled' => 'boolean',
            'service_charge_percent' => 'decimal:2',
            'vat_on_service_charge' => 'boolean',
            'default_security_deposit' => 'decimal:2',
            'allow_negative_stock' => 'boolean',
            'sms_enabled' => 'boolean',
            'sms_credentials' => 'encrypted:array',
        ];
    }

    /** The settings of the given client, created with defaults when missing. */
    public static function forClient(Client|int $client): self
    {
        $clientId = $client instanceof Client ? $client->id : $client;

        $setting = static::query()->withoutGlobalScopes()->firstOrNew(['client_id' => $clientId]);

        if (! $setting->exists) {
            $setting->client_id = $clientId;
            $setting->save();
        }

        return $setting;
    }

    /** The currency symbol of a client, or the default one when no single client is in view. */
    public static function currencySymbolFor(?int $clientId): string
    {
        if ($clientId === null) {
            return (new static)->currency_symbol;
        }

        return static::forClient($clientId)->currency_symbol;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'day_change_time', 'currency_symbol', 'vat_enabled', 'vat_percent',
                'service_charge_enabled', 'service_charge_percent', 'vat_on_service_charge',
                'default_security_deposit', 'allow_negative_stock', 'sms_enabled',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
