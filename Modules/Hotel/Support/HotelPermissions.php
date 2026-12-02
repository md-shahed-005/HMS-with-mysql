<?php

namespace Modules\Hotel\Support;

/**
 * Permissions of the hotel module and the default roles that receive them.
 * Every client's "admin" role gets all of them (see PermissionCatalog::DEFAULT_ROLES).
 */
final class HotelPermissions
{
    /** @var list<string> */
    public const ALL = [
        'hotel_settings.manage',
        'rooms.view', 'rooms.manage',
        'boarders.view', 'boarders.create', 'boarders.update', 'boarders.delete',
        'bookings.view', 'bookings.create', 'bookings.update', 'bookings.cancel',
        'bookings.checkin', 'bookings.checkout', 'bookings.checkout_with_due', 'bookings.override_rent',
        'inventory.view', 'inventory.manage', 'inventory.stock',
        'charges.create', 'charges.override_price', 'charges.discount', 'charges.void',
        'payments.view', 'payments.create', 'payments.refund',
        'invoices.view', 'invoices.create', 'invoices.void',
        'hotel_reports.view',
    ];

    private const RECEPTIONIST = [
        'rooms.view', 'inventory.view',
        'boarders.view', 'boarders.create', 'boarders.update', 'boarders.delete',
        'bookings.view', 'bookings.create', 'bookings.update', 'bookings.cancel', 'bookings.checkin', 'bookings.checkout',
        'charges.create',
        'payments.view', 'payments.create',
        'invoices.view', 'invoices.create',
    ];

    /**
     * Role name => the hotel permissions it gets when it is created.
     *
     * @return array<string, list<string>>
     */
    public static function defaultRoles(): array
    {
        return [
            'manager' => array_values(array_diff(self::ALL, ['hotel_settings.manage'])),
            'receptionist' => self::RECEPTIONIST,
        ];
    }
}
