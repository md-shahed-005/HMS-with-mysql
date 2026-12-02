# Hotel / Boarding Management Module: Plan

> Status: **v2, client answers applied**. Nothing is built yet. The decisions log (section 2) records every answer and what it changed.

---

## 1. What we are building

A hotel and boarding module that every client on the platform gets. Each client (a hotel, guest house, hostel or mess) sets up its own rooms, inventory, prices and tax, then its staff record bookings, boarders, charges and payments. Boarders do not log in; every entry is made by staff.

| Client request | How the plan handles it |
| --- | --- |
| Book rooms for boarders, entered by staff | A **Booking** has at least one room and runs from a check-in date to a check-out date, or stays open as long as the boarder wants. |
| A boarder in one or many rooms | A reusable **Boarder** profile, placed in rooms through **occupant** rows. One boarder can be in several rooms; one room can hold several boarders. |
| Room CRUD and availability | **Room types** and **Rooms** with a daily rate and capacity. Availability is **worked out from bookings** for any dates. |
| Extra services (bedding, food, swimming …) | A dynamic **Inventory** of items (rice, biryani, bed sheet, pillow, swimming …) with price and optional stock. Staff add items to a booking as **charges**, and may change the price or give a discount on each line. |

Added because the business needs it: running bill with payments, security deposit, interim and final bills, cash receipts, VAT and service charge options, room transfer, room board, dashboard and reports, SMS, audit trail.

---

## 2. Decisions log

| # | Question | Client answer | What it means in the design |
| --- | --- | --- | --- |
| 1 | Room modes | At least one room per booking; everything else is an add-on | Rooms are always booked whole. No per-bed mode. Extra bed, bedding etc. are inventory items. |
| 2 | Rent cycle | Per day, 12:00 to 12:00, for as long as the boarder wants | One **daily rate** per room. A day runs from the client's *day change time* (default 12:00). Check-out date is optional (open stay). No monthly rate. |
| 2a | Early check-in / late check-out | **Staff decide each time** | The system counts whole days by date. Staff add an "Early check-in" or "Late check-out" charge with any amount, and can override the day count on a room line. |
| 3 | Payment methods | Cash only for now; plan bKash, Nagad, card, bank; advance optional | `PaymentMethod` enum lists all methods, but only `cash` is enabled (config). Advance payment at booking is optional. |
| 4 | Security deposit | Keep both refund and adjust | At check-out the deposit can be **adjusted** against the bill, **refunded**, or split between the two. |
| 5 | Food and items | Every meal and item (rice, biryani, bed sheet, pillow) in a dynamic inventory with quantity and price; price editable and discountable when billing | `hotel_items` with categories the client creates. Each charge line copies the price, which staff can change, plus a per-line discount. |
| 5a | Stock | **Per-item choice** | Each item has *track stock* and *returnable* switches. Food lowers stock when billed; bed sheets and pillows go out and come back; untracked items (swimming) are only a price. |
| 6 | ID rules | Optional | NID / passport / photo all optional. |
| 6a | Required boarder fields | **Name + phone** | Only name and phone are required. ID number is unique per client *when given*. |
| 7 | Buildings | Maybe later; one building now | Rooms keep `block` and `floor`. A `hotel_properties` table is planned for later (section 11). |
| 8 | VAT / service charge | Keep as an option | Per-client settings: VAT % and service charge % each with on/off. Rates are copied onto each booking. |
| 9 | SMS | Yes, plan it | SMS phase with gateway driver, templates, logs, queue (section 9). |
| 10 | Module per client | Every client (SaaS) | No per-client switch. Every client gets the module, its permissions and a Hotel Settings page; new clients get defaults automatically. |
| 11 | Long stays | **Running bill + interim bills** | The booking is a running bill (folio). Payments are accepted any time, staff print an interim bill whenever needed, and the final bill comes at check-out. |

---

## 3. Core ideas

1. **Availability is derived.** A room is free for some dates when it is `active` and no `reserved` / `checked_in` booking-room overlaps those dates. `rooms.status` only says whether it *can* be used.
2. **Booking → booking rooms → occupants.** A booking is the stay and the running bill. Each booking-room is one room for a date span; each occupant is one boarder in it. Room transfer closes one booking-room and opens another, so history and the rent for each part stay correct.
3. **The bill is calculated, invoices are snapshots.** The running bill (folio) is always worked out from booking rooms, charges and payments. An interim or final invoice copies those numbers at one moment, for printing and records.
4. **Prices are copied.** Booking rooms copy the daily rate; charges copy the item price; bookings copy VAT and service charge %. Later price changes never rewrite old bills.
5. **Everything is client data.** Every table has `client_id` and every model uses `BelongsToClient`. Other clients' records answer `404`. Super-client users "viewing all clients" can look but not create (same rule as `UserController`).

---

## 4. Database design

All tables: `id`, `client_id` (FK `clients`, cascade, indexed), `timestamps`. Money is `decimal(12,2)`, quantities `decimal(10,2)`. *(soft)* = also `softDeletes`.

### 4.1 Settings

**`hotel_settings`**: one row per client, created automatically

| Column | Type | Notes |
| --- | --- | --- |
| day_change_time | time | default `12:00:00`; when one billing day ends |
| currency_symbol | string(5) | default `৳` |
| vat_enabled, vat_percent | bool, decimal(5,2) | default off, 15.00 |
| service_charge_enabled, service_charge_percent | bool, decimal(5,2) | default off, 10.00 |
| vat_on_service_charge | bool | VAT also on the service charge amount |
| default_security_deposit | decimal | prefilled on new bookings, editable |
| allow_negative_stock | bool | default false |
| invoice_footer | text, null | printed on bills and receipts |
| sms_enabled | bool | default false |
| sms_driver | string, null | `log` (dev), BD gateway later |
| sms_credentials | text, null | **encrypted** cast |
| sms_sender_id | string, null | |
| | unique | (`client_id`) |

### 4.2 Rooms

**`hotel_room_types`** *(soft)*: name (unique per client), description, default_capacity (guests), default_daily_rate, is_active.

**`hotel_rooms`** *(soft)*

| Column | Type | Notes |
| --- | --- | --- |
| room_type_id | FK | |
| room_number | string(20) | unique (`client_id`, `room_number`) |
| block, floor | string, null | building wing / floor |
| capacity | unsignedTinyInt | max guests; copied from type |
| daily_rate | decimal, null | null → room type rate |
| features | json, null | `["ac","attached_bath","balcony"]` |
| status | enum `RoomStatus` | `active`, `maintenance`, `inactive` |
| notes | text, null | |

### 4.3 Boarders

**`hotel_boarders`** *(soft)*

| Column | Type | Notes |
| --- | --- | --- |
| code | string(20) | `BRD-00001`, generated, unique per client |
| name | string | **required** |
| phone | string(20) | **required**, indexed, used for SMS |
| alt_phone, email | null | |
| gender, date_of_birth | null | |
| id_type | enum `IdType`, null | `nid`, `passport`, `birth_certificate`, `driving_license` |
| id_number | string(30), null | unique (`client_id`, `id_type`, `id_number`) when present |
| present_address, permanent_address | text, null | |
| occupation | string, null | |
| emergency_contact_name, emergency_contact_phone | null | |
| photo | string, null | `FileUploadService` |
| is_blacklisted, blacklist_reason | bool, string null | warning on booking |
| notes | text, null | |

ID scans use the core `attachments` table through `HasAttachments`.

### 4.4 Bookings

**`hotel_bookings`** *(soft)*

| Column | Type | Notes |
| --- | --- | --- |
| booking_no | string(20) | `BK-2026-00001`, unique per client |
| primary_boarder_id | FK boarders | the person who pays |
| check_in_date | date | planned |
| check_out_date | date, null | planned; **null = open stay** |
| checked_in_at, checked_out_at | datetime, null | actual times |
| status | enum `BookingStatus` | `reserved`, `checked_in`, `checked_out`, `cancelled`, `no_show` |
| source | enum, null | `walk_in`, `phone`, `referral`, `online` |
| discount | decimal | whole-bill discount |
| vat_percent, service_charge_percent | decimal(5,2) | **copied** from settings (0 when off) |
| vat_on_service_charge | bool | copied |
| cancel_reason, notes | null | |
| created_by | FK users, null | |
| | index | (`client_id`, `status`), (`client_id`, `check_in_date`) |

**`hotel_booking_rooms`**

| Column | Type | Notes |
| --- | --- | --- |
| booking_id | FK, cascade | |
| room_id | FK | |
| start_date | date | |
| end_date | date, null | null = still in the room |
| daily_rate | decimal | **copied**, editable by permission |
| billed_days_override | unsignedSmallInt, null | staff override of the day count |
| released_at | datetime, null | transfer / check-out |
| | index | (`room_id`, `start_date`, `end_date`) |

**`hotel_booking_occupants`**: booking_room_id (FK cascade), boarder_id (FK), start_date, end_date (null), is_primary. Index (`boarder_id`, `start_date`).

### 4.5 Inventory

**`hotel_item_categories`** *(soft)*: name (unique per client), sort_order. Defaults seeded per client: Food, Linen & Bedding, Recreation, Laundry, Other.

**`hotel_items`** *(soft)*

| Column | Type | Notes |
| --- | --- | --- |
| item_category_id | FK | |
| name | string | unique per client: Rice, Biryani, Bed sheet, Pillow, Swimming (1 hr) |
| unit | string(20) | plate, piece, hour, kg |
| price | decimal | default selling price |
| track_stock | bool | keep a stock count |
| is_returnable | bool | goes out and comes back (bed sheet, pillow) |
| stock_qty | decimal(10,2) | cached; changed only through movements |
| reorder_level | decimal(10,2), null | low-stock warning |
| is_active | bool | |

**`hotel_stock_movements`**: the stock ledger

| Column | Type | Notes |
| --- | --- | --- |
| item_id | FK | |
| type | enum `StockMovementType` | `purchase` +, `sale` −, `issue` −, `return` +, `adjustment` ±, `damage` − |
| quantity | decimal(10,2) | signed |
| unit_cost | decimal, null | for purchases |
| booking_charge_id | FK, null | the charge that caused it |
| note | string, null | |
| created_by | FK users | |

### 4.6 Charges

**`hotel_booking_charges`**: every add-on line on a running bill

| Column | Type | Notes |
| --- | --- | --- |
| booking_id | FK, cascade | |
| booking_room_id | FK, null | the room it is for (optional) |
| boarder_id | FK, null | the boarder it is for (optional) |
| item_id | FK, null | null for a manual charge |
| type | enum `ChargeType` | `item`, `early_check_in`, `late_check_out`, `damage`, `other` |
| description | string | copied item name, or typed |
| quantity | decimal(10,2) | |
| unit_price | decimal | **copied from item, editable** |
| discount | decimal | per-line discount amount |
| amount | decimal | quantity × unit_price − discount |
| returned_qty | decimal(10,2) | returnable items |
| charged_at | datetime | |
| voided_at, void_reason | null | a line is voided, never deleted |
| created_by | FK users | |

### 4.7 Payments

**`hotel_payments`**

| Column | Type | Notes |
| --- | --- | --- |
| receipt_no | string(20) | `RC-2026-00001` |
| booking_id | FK | |
| boarder_id | FK, null | who paid |
| type | enum `PaymentType` | `advance`, `payment`, `deposit`, `deposit_adjustment`, `deposit_refund`, `refund` |
| method | enum `PaymentMethod` | `cash` (enabled); `bkash`, `nagad`, `card`, `bank` (planned) |
| amount | decimal | always positive; the type decides the direction |
| reference_no | string, null | transaction id (for future methods) |
| paid_at | datetime | |
| received_by | FK users | |
| notes | string, null | |

### 4.8 Invoices (snapshots)

**`hotel_invoices`**: invoice_no (`INV-2026-00001`), booking_id, type (`interim` / `final`), period_start, period_end, room_total, charges_total, discount, service_charge, vat, total, paid_to_date, balance, deposit_held, issued_at, issued_by, voided_at.

**`hotel_invoice_lines`**: invoice_id (cascade), kind (`room`, `charge`), description, quantity, unit_price, discount, amount, sort_order.

### 4.9 Numbering and SMS

**`hotel_sequences`**: key (`boarder`, `booking`, `invoice`, `receipt`), year (null for boarder), next_value. Unique (`client_id`, `key`, `year`), read under `lockForUpdate()`.

**`hotel_sms_templates`**: event (`booking_confirmed`, `checked_in`, `checked_out`, `payment_received`, `due_reminder`), body (placeholders such as `{name}`, `{booking_no}`, `{room}`, `{amount}`, `{balance}`), is_active. Unique (`client_id`, `event`).

**`hotel_sms_logs`**: to, body, event, status (`queued`, `sent`, `failed`), provider_message_id, error, related_type / related_id (morph), sent_at.

### 4.10 Relationships

```
Client 1─1 HotelSetting
RoomType 1─* Room
Booking *─1 Boarder (primary)
Booking 1─* BookingRoom *─1 Room
BookingRoom 1─* BookingOccupant *─1 Boarder
Booking 1─* BookingCharge *─0..1 Item          (optional → BookingRoom, → Boarder)
ItemCategory 1─* Item 1─* StockMovement *─0..1 BookingCharge
Booking 1─* Payment
Booking 1─* Invoice 1─* InvoiceLine
```

---

## 5. Business rules

### 5.1 Days and room rent

- A **billing day** runs from the client's `day_change_time` (12:00) to the same time the next day.
- **Days for a booking-room** = `end_date − start_date` in days, at least 1. For an open stay the end is "today's" billing date (a time before 12:00 counts as the previous day).
- **Room rent** = days × daily_rate, or `billed_days_override` × daily_rate when staff set it.
- **Early check-in / late check-out**: no automatic charge. On the booking page staff click *Add early check-in* or *Add late check-out*. The amount box is prefilled with half a day's rent as a hint, and staff change it to whatever they decide, including 0.

### 5.2 Availability (`AvailabilityService`)

- Spans overlap when `a.start < b.end AND b.start < a.end`. End dates are check-out days and do not count; a null end counts as open.
- A room is free when it is `active` and no booking-room of a `reserved` / `checked_in` booking overlaps.
- An open stay blocks the room from its start onwards, so a future reservation for that room is refused until a check-out date is set.
- Booking, adding a room and transfer run in `DB::transaction()` with `lockForUpdate()` on the room rows, and check again before saving.
- Occupants per room may not exceed `capacity`.

### 5.3 Booking lifecycle

```
            ┌──── cancel ────► cancelled
reserved ───┤
            ├──── no-show ───► no_show
            └──── check-in ──► checked_in ──── check-out ──► checked_out
                                   │
                                   └─ add room · transfer · occupants · charges · payments · interim bill
```

- **Walk-in**: create and check in at once.
- **Check-in**: sets `checked_in_at`; warns about blacklisted boarders; can take the deposit and an optional advance.
- **Add room**: a booking may take more rooms at any time (family or group).
- **Transfer**: closes the current booking-room (end = today), opens a new one with the new room's rate, moves the occupants.
- **Check-out**: (1) lists unreturned returnable items (mark returned, or charge as damage); (2) shows the final bill; (3) settles the deposit (adjust, refund, or both); (4) takes cash for the balance; (5) issues the final invoice. Blocked while a balance is owed unless the user has `bookings.checkout_with_due`.
- **Cancel**: only from `reserved`, reason required; an advance can be refunded.

### 5.4 Charges and stock

- Adding an item copies its name and price; staff may change `unit_price` (`charges.override_price`) and set a discount (`charges.discount`).
- **Track stock** items: a consumable creates a `sale` movement; a **returnable** item creates an `issue` movement and later a `return` movement.
- Stock cannot go below zero unless `allow_negative_stock` is on. Item rows are locked while stock changes.
- A wrong line is **voided** with a reason (its stock movement is reversed), never deleted.
- Stock-in screen: purchases, adjustments and damage, each a movement.

### 5.5 The running bill (`FolioCalculator`)

```
room_total     = Σ booking-rooms  (days × daily_rate)
charges_total  = Σ charges not voided (amount)
subtotal       = room_total + charges_total − booking discount
service_charge = subtotal × service_charge_percent
vat            = (subtotal + (vat_on_service_charge ? service_charge : 0)) × vat_percent
total          = subtotal + service_charge + vat

paid           = advance + payment + deposit_adjustment − refund
balance        = total − paid                       (negative → money to give back)
deposit_held   = deposit − deposit_adjustment − deposit_refund
cash_in_hand   = advance + payment + deposit − refund − deposit_refund
```

- **Interim bill**: an `interim` invoice snapshot at any time, printable as PDF. It changes nothing.
- **Final bill**: one `final` invoice at check-out, after deposit settlement.
- **Receipt**: every payment has a receipt number and a printable receipt.
- **Cash only** for now: `config('hotel.payment_methods')` = `['cash']`. Other methods switch on later with no schema change.

### 5.6 Validation

- Boarder: name and phone required; phone is an 11-digit BD mobile (`01XXXXXXXXX`); if `id_type = nid`, the number is 10, 13 or 17 digits; `id_number` unique per client when given.
- Booking: at least one room; check-out date (if given) after check-in date; at least one occupant at check-in.
- A boarder cannot be in the same room twice at the same time.
- Rooms with current or future bookings, and items with stock movements, can only be deactivated, not deleted.

---

## 6. Permissions and roles

Every client's `admin` gets all of these; clients can build their own roles from them.

| Area | Permissions |
| --- | --- |
| Settings | `hotel_settings.manage` (includes SMS settings and templates) |
| Rooms | `rooms.view`, `rooms.manage` |
| Boarders | `boarders.view`, `boarders.create`, `boarders.update`, `boarders.delete` |
| Bookings | `bookings.view`, `bookings.create`, `bookings.update`, `bookings.cancel`, `bookings.checkin`, `bookings.checkout`, `bookings.checkout_with_due`, `bookings.override_rent` |
| Inventory | `inventory.view`, `inventory.manage`, `inventory.stock` |
| Charges | `charges.create`, `charges.override_price`, `charges.discount`, `charges.void` |
| Payments | `payments.view`, `payments.create`, `payments.refund` |
| Invoices | `invoices.view`, `invoices.create`, `invoices.void` |
| Reports | `hotel_reports.view` |

Suggested default roles for every client: **admin** (all), **manager** (all but `hotel_settings.manage`), **receptionist** (view rooms and inventory; boarders, bookings except `checkout_with_due` / `override_rent`; `charges.create`, `payments.create`, `invoices.view` / `create`).

---

## 7. Code structure

```
Modules/Hotel/
├── HotelServiceProvider.php
├── config/hotel.php                    # payment_methods, number prefixes, sms drivers
├── Enums/                              # RoomStatus, IdType, BookingStatus, BookingSource, ChargeType,
│                                       # StockMovementType, PaymentType, PaymentMethod, InvoiceType, SmsEvent
├── Models/                             # HotelSetting, RoomType, Room, Boarder, Booking, BookingRoom,
│                                       # BookingOccupant, ItemCategory, Item, StockMovement, BookingCharge,
│                                       # Payment, Invoice, InvoiceLine, Sequence, SmsTemplate, SmsLog
├── Services/
│   ├── AvailabilityService.php         # isFree(), freeRooms(), board()
│   ├── BookingService.php              # create(), checkIn(), addRoom(), transfer(), addOccupant(), cancel()
│   ├── CheckOutService.php             # preview(), settleDeposit(), complete()
│   ├── StayCalculator.php              # billing date, days for a span (day_change_time)
│   ├── FolioCalculator.php             # the running bill (5.5)
│   ├── ChargeService.php               # add(), void(), markReturned()
│   ├── StockService.php                # move() with locking
│   ├── PaymentService.php              # receive(), refund(), adjustDeposit()
│   ├── InvoiceService.php              # interim(), final()
│   ├── SequenceGenerator.php           # next('booking') → BK-2026-00001
│   └── Sms/                            # SmsGateway (contract), LogSmsGateway, SmsChannel, TemplateRenderer
├── Notifications/                      # BookingConfirmed, CheckedIn, CheckedOut, PaymentReceived, DueReminder
├── Listeners/ProvisionHotelForClient.php   # default settings, categories, SMS templates for new clients
├── Http/Controllers/                   # Settings, RoomType, Room, RoomBoard, Availability, Boarder, Booking,
│                                       # BookingCheckIn, BookingCheckOut, BookingRoom, BookingOccupant,
│                                       # BookingCharge, ItemCategory, Item, StockMovement, Payment, Invoice,
│                                       # HotelDashboard, Report, SmsTemplate
├── Http/Requests/                      # one Form Request per form
├── Console/SendDueReminders.php        # hotel:send-due-reminders (daily)
├── Exports/                            # Boarders, Bookings, Dues, Stock (Excel)
├── Database/Migrations/ · Factories/ · Seeders/HotelDatabaseSeeder.php
├── routes/admin.php                    # /admin/hotel/*  →  admin.hotel.*
├── resources/views/                    # settings, dashboard, board, rooms, room-types, boarders, bookings,
│                                       # inventory, stock, payments, invoices, reports, pdf/
└── lang/{en,bn}/hotel.php
tests/Feature/Hotel/                    # found by the current phpunit.xml
```

Kept from the core: `Gate::authorize()` in controllers; `BelongsToClient`, `Searchable`, `LogsActivity` on models; list pages with search, filters, sort, pagination like `admin/users`; `FileUploadService`; en + bn texts; `<x-app-layout>` and the existing Blade components.

### Routes (prefix `admin/hotel`, middleware `web, auth, verified, active`)

| Path | Name | Purpose |
| --- | --- | --- |
| GET `/` | `admin.hotel.dashboard` | today |
| GET `/board`, `/availability` | `…board`, `…availability` | room grid, free-room search |
| GET/PUT `/settings` | `…settings.edit/update` | hotel settings |
| resource `room-types`, `rooms`, `boarders`, `item-categories`, `items` | `admin.hotel.*` | CRUD |
| GET/POST `stock` | `…stock.index/store` | stock ledger, stock in / adjust |
| resource `bookings` (+ show) | `…bookings.*` | booking form and running bill |
| POST `bookings/{booking}/check-in`, `cancel`, `no-show` | | state changes |
| POST `bookings/{booking}/rooms`, `rooms/{bookingRoom}/transfer` | | add room, transfer |
| POST/DELETE `bookings/{booking}/occupants` | | |
| POST `bookings/{booking}/charges`, `charges/{charge}/void`, `charges/{charge}/return` | | charges |
| POST `bookings/{booking}/payments`, GET `payments/{payment}/receipt` | | cash in / out, receipt PDF |
| POST `bookings/{booking}/invoices`, GET `invoices/{invoice}/pdf` | | interim bill, PDF |
| GET/POST `bookings/{booking}/check-out` | | settlement + confirm |
| GET `payments`, `invoices` | | lists |
| GET `reports/{report}` | `…reports.show` | occupancy, income, dues, stock, cash book |
| resource `sms-templates` (index, edit, update), GET `sms-logs` | | SMS |

---

## 8. Screens

| Screen | Contents |
| --- | --- |
| **Dashboard** | rooms occupied / free tonight, arrivals and departures today, open stays, total dues, cash received today, low-stock items |
| **Room board** | rooms by block and floor: free, reserved, occupied, maintenance; click a room to open its booking or start one |
| **New booking** | dates (check-out optional) → free rooms → boarders per room (search by phone or quick-add name + phone) → deposit and optional advance → save as reserved, or check in now |
| **Booking (running bill)** | header with status, rooms and actions; tabs: Rooms & occupants · Charges (quick add: search item, qty, price, discount) · Payments · Bills · Activity; side box with the live total, paid, balance and deposit held |
| **Check-out** | unreturned items → final bill → deposit adjust / refund → take cash → final invoice |
| **Boarders** | search by name, phone or NID; profile with stays, rooms, balance, documents |
| **Inventory** | categories, items with stock and low-stock badge; stock ledger and stock-in form |
| **Payments / Bills** | lists; receipt and bill PDFs (dompdf) |
| **Reports** | occupancy by day, income by day/month, dues, item sales, stock, daily cash book; Excel/PDF export |
| **Hotel settings** | day change time, VAT, service charge, deposit default, bill footer, SMS settings and templates |

---

## 9. SMS plan

- `SmsGateway` contract: `send(string $to, string $message): SmsResult`. Drivers: `log` (writes to the log, for development and tests) now; one Bangladeshi provider later (❓ which one the client uses). The driver and credentials come from each client's `hotel_settings`, encrypted.
- A custom notification channel `SmsChannel` sends queued notifications to the boarder's phone and writes `hotel_sms_logs`.
- Events: booking confirmed, checked in, checked out (with total), payment received (with balance), due reminder.
- `hotel:send-due-reminders` runs daily (scheduled from the module provider) for open stays whose balance is above zero, at most once every N days.
- Templates are editable per client, in Bangla or English. Bangla SMS uses Unicode, so the template screen shows the character count and SMS parts.
- Nothing is sent when `sms_enabled` is off or the boarder has no phone.

---

## 10. Changes in the core (need your approval)

| # | Change | Why |
| --- | --- | --- |
| C1 | Add `Modules\Hotel\HotelServiceProvider` to `bootstrap/providers.php` and create `Modules/` | load the module (the core README already plans this folder) |
| C2 | New `App\Support\ModulePermissions` registry; `PermissionCatalog::all()` merges it; `ClientProvisioner` syncs it | `PermissionCatalog` refers to `ModulePermissions::sync()`, which does not exist |
| C3 | `ClientProvisioner` gives *new* module permissions to every client's `admin` role, and creates module default roles (receptionist) | today only newly created roles get permissions, so existing clients' admins would never see the module |
| C4 | Dispatch a `ClientCreated` event from `ClientProvisioner::create()` | the module listens and creates the client's hotel settings, categories and SMS templates |
| C5 | Fix `DatabaseSeeder`: `"Modules\{$name}\…"` produces `Modules\{Hotel}\…` (checked with PHP), so module seeders never run | |
| C6 | Add `config/modules.php` → `['enabled' => ['Hotel' => …]]` | read by `DatabaseSeeder` |
| C7 | `MenuRegistry` items get optional `group` and `icon`; the menu partial renders groups | the hotel needs ~10 links under its own heading, not one flat "Modules" list |
| C8 | Add `'./Modules/**/*.blade.php'` to `tailwind.config.js` `content` | otherwise classes used only in module views are missing from the CSS build |

---

## 11. Later (planned, not built now)

- **More payment methods**: enable bKash, Nagad, card, bank in config; add reference number validation; later gateway integration.
- **More buildings**: `hotel_properties` table; `property_id` on rooms, bookings, items, settings; a property switcher like the client switcher.
- **API v1** endpoints for a mobile front desk.
- Housekeeping (room cleaning status), purchase suppliers, staff cash closing.

---

## 12. Delivery phases

| Phase | Scope | Done when |
| --- | --- | --- |
| **0. Setup** | core changes C1–C8, module skeleton, enums, config, hotel settings + auto-provisioning | Hotel menu shows for every client; permissions in role editor; new client gets settings |
| **1. Rooms** | room types, rooms, room status | CRUD + client isolation tests |
| **2. Boarders** | boarders, documents, blacklist, phone search | CRUD + validation tests |
| **3. Bookings** | availability, booking form, check-in, add room, transfer, occupants, cancel, no-show, room board | overlap, double-booking, open-stay and capacity tests |
| **4. Inventory & charges** | categories, items, stock ledger, stock in, charges with price override, discount, void, returns | stock and returnable tests |
| **5. Billing** | running bill, VAT / service charge, cash payments, deposit, interim and final bills, receipts, check-out | folio math tests, check-out tests |
| **6. Dashboard & reports** | dashboard, reports, exports, Bangla texts | |
| **7. SMS** | gateway contract, log driver, templates, logs, notifications, due reminders | notification tests with the log driver |

Each phase ships with factories, feature tests, Pint and `npm run build`.

---

## 13. Step-by-step: building the module in this project

Commands use PowerShell in the project root. Tests run with `php -d extension=pdo_sqlite vendor/phpunit/phpunit/phpunit` (the Laragon CLI has `pdo_sqlite` off, so `php artisan test` fails).

### Step 1: Core changes (Phase 0)

1. **Fix the seeder string** in `database/seeders/DatabaseSeeder.php`:
   `$seeder = "Modules\\{$name}\\Database\\Seeders\\{$name}DatabaseSeeder";`
2. **Create `config/modules.php`**:
   ```php
   return ['enabled' => ['Hotel' => \Modules\Hotel\HotelServiceProvider::class]];
   ```
3. **Module permissions registry**: `php artisan make:class Support/ModulePermissions --no-interaction`, holding `register(array $permissions, array $roles = [])`, `all()` and `rolesFor()`. Add `PermissionCatalog::all()` = core + module permissions, and use it in `ClientProvisioner::syncPermissions()` and `assignableTo()`.
4. **Give module permissions to existing admins**: in `ClientProvisioner::provisionRoles()`, after creating roles, `givePermissionTo()` any module permission the client's `admin` role is missing, and create module default roles (receptionist) when absent.
5. **Client event**: `php artisan make:event ClientCreated --no-interaction`; dispatch it at the end of `ClientProvisioner::create()`.
6. **Grouped menu**: extend `MenuRegistry::add()` with optional `group` and `icon`; group items in `resources/views/admin/partials/menu.blade.php`.
7. **Tailwind**: add `'./Modules/**/*.blade.php'` to `content` in `tailwind.config.js`.
8. Run the existing tests: nothing in the core should break.

### Step 2: Module skeleton

1. Create the folders from section 7 under `Modules/Hotel/`.
2. `Modules\` is already mapped in `composer.json`; run `composer dump-autoload`.
3. Write `Modules/Hotel/HotelServiceProvider.php`:
   ```php
   public function register(): void
   {
       $this->mergeConfigFrom(__DIR__.'/config/hotel.php', 'hotel');
   }

   public function boot(MenuRegistry $menu, ModulePermissions $permissions): void
   {
       $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
       $this->loadViewsFrom(__DIR__.'/resources/views', 'hotel');
       $this->loadTranslationsFrom(__DIR__.'/lang', 'hotel');

       Route::middleware(['web', 'auth', 'verified', 'active'])
           ->prefix('admin/hotel')->name('admin.hotel.')
           ->group(__DIR__.'/routes/admin.php');

       $permissions->register(HotelPermissions::ALL, HotelPermissions::DEFAULT_ROLES);
       $menu->add(['group' => 'Hotel', 'label' => 'Room board', 'route' => 'admin.hotel.board', 'permission' => 'rooms.view', 'active' => 'admin.hotel.board']);
       // … one add() per menu link

       Event::listen(ClientCreated::class, ProvisionHotelForClient::class);

       if ($this->app->runningInConsole()) {
           $this->commands([SendDueReminders::class]);
       }
       $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('hotel:send-due-reminders')->dailyAt('10:00'));
   }
   ```
4. Add the provider to `bootstrap/providers.php`.
5. Check: `php artisan route:list --path=admin/hotel` shows the routes, and the menu shows the Hotel group.

### Step 3: For each feature (repeat per phase)

1. **Migration** (generated into the module):
   `php artisan make:migration create_hotel_rooms_table --path=Modules/Hotel/Database/Migrations --no-interaction`
   Every table: `$table->foreignId('client_id')->constrained()->cascadeOnDelete();` and the per-client unique indexes from section 4.
2. **Enum**: `php artisan make:enum` (then move into `Modules/Hotel/Enums` and set the namespace), backed by `string`, TitleCase keys (`CheckedIn`), with a `label()` method using `__('hotel::hotel.…')`.
3. **Model** in `Modules/Hotel/Models`: `use BelongsToClient, HasFactory, LogsActivity, Searchable, SoftDeletes;` `$fillable`, `casts()` (enums, `decimal:2`, dates), relationships with return types, `$searchable` / `$sortable`, and
   `protected static function newFactory(): RoomFactory { return RoomFactory::new(); }`
4. **Factory** in `Modules/Hotel/Database/Factories` with useful states (`maintenance()`, `checkedIn()`, `openStay()`, `returnable()`), creating rows for a given client.
5. **Service class** for any rule beyond plain CRUD (availability, folio, stock): constructor injection, typed methods, `DB::transaction()` + `lockForUpdate()` where money, stock or rooms change.
6. **Form Request** in `Modules/Hotel/Http/Requests`: rules with `Rule::unique(...)->where('client_id', …)` for per-client uniqueness.
7. **Controller** in `Modules/Hotel/Http/Controllers`: `Gate::authorize('rooms.manage')` in each action; block create when the super client is viewing all clients (same as `UserController`); redirect with a translated flash message.
8. **Routes** in `Modules/Hotel/routes/admin.php`, using named routes only.
9. **Views** in `Modules/Hotel/resources/views/rooms/{index,form}.blade.php`, copying the layout and components of `admin/users`; `view('hotel::rooms.index')`.
10. **Translations**: keys in `Modules/Hotel/lang/en/hotel.php` and `lang/bn/hotel.php`.
11. **Tests**: `php artisan make:test --phpunit Hotel/RoomManagementTest --no-interaction` (lands in `tests/Feature/Hotel`). Cover the feature, permissions (403), client isolation (404) and the important rule failures.
12. **Finish**: `vendor/bin/pint --dirty --format agent`, run the tests, `npm run build`, open the page at `http://core-foundation.test/admin/hotel/...`.

### Step 4: Seeder and demo data

`Modules/Hotel/Database/Seeders/HotelDatabaseSeeder.php`: sync module permissions and roles for every client (production-safe), create default settings, categories and SMS templates for each client that has none, and, outside production only, demo room types, rooms, items, boarders and a few bookings for the demo clients. It runs from `php artisan db:seed` once C5 and C6 are done.

### Step 5: Order inside each phase

migration → enum → model + factory → service + its tests → request → controller → routes → views → translations → feature tests → Pint → build → manual check in the browser.

---

## 14. Still open

- **SMS provider**: which Bangladeshi gateway will the client use? (Built with the log driver until then.)
- **VAT order**: is VAT charged on top of the service charge? (A per-client setting, `vat_on_service_charge`, so no answer is needed to start.)
