<?php

namespace Modules\Hotel\Services;

use App\Models\Client;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingCharge;
use Modules\Hotel\Models\BookingOccupant;
use Modules\Hotel\Models\BookingRoom;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\Payment;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Models\StockMovement;
use Modules\Hotel\Support\Money;
use Modules\Hotel\Support\ReportTable;

/**
 * The hotel reports for one client and a date range (client-local dates).
 * Every query is filtered by client_id explicitly, so a report can also run
 * from the console or a queued export.
 */
class ReportService
{
    public const REPORTS = ['occupancy', 'income', 'dues', 'item_sales', 'stock', 'cash_book'];

    /** Reports that use the date range (dues and stock are "as of now"). */
    public const DATED = ['occupancy', 'income', 'item_sales', 'stock', 'cash_book'];

    public function __construct(private FolioCalculator $folio, private StayCalculator $stay) {}

    public function build(string $report, int $clientId, CarbonImmutable $from, CarbonImmutable $to, string $group = 'day'): ReportTable
    {
        return match ($report) {
            'occupancy' => $this->occupancy($clientId, $from, $to),
            'income' => $this->income($clientId, $from, $to, $group),
            'dues' => $this->dues($clientId),
            'item_sales' => $this->itemSales($clientId, $from, $to),
            'stock' => $this->stock($clientId, $from, $to),
            'cash_book' => $this->cashBook($clientId, $from, $to),
        };
    }

    /** Rooms in use and guests in the house for each night. */
    public function occupancy(int $clientId, CarbonImmutable $from, CarbonImmutable $to): ReportTable
    {
        $today = $this->stay->today($clientId);
        $roomCount = Room::query()->withoutGlobalScopes()->where('client_id', $clientId)->whereNull('deleted_at')->where('status', RoomStatus::Active)->count();

        $spans = BookingRoom::query()->withoutGlobalScopes()
            ->where('client_id', $clientId)
            ->whereHas('booking', fn ($booking) => $booking->withoutGlobalScopes()->whereIn('status', [BookingStatus::CheckedIn, BookingStatus::CheckedOut]))
            ->whereDate('start_date', '<=', $to)
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>', $from))
            ->get(['id', 'room_id', 'start_date', 'end_date']);

        $occupants = BookingOccupant::query()->withoutGlobalScopes()
            ->whereIn('booking_room_id', $spans->pluck('id'))
            ->get(['booking_room_id', 'start_date', 'end_date']);

        $covers = fn ($row, CarbonImmutable $day) => ! $row->start_date->greaterThan($day)
            && ($row->end_date === null ? ! $day->greaterThan($today) : $row->end_date->greaterThan($day));

        $rows = [];
        $nights = 0;

        foreach (CarbonPeriod::create($from, $to) as $date) {
            $day = CarbonImmutable::instance($date);
            $inUse = $spans->filter(fn ($span) => $covers($span, $day))->pluck('room_id')->unique()->count();
            $nights += $inUse;

            $rows[] = [
                'date' => $day->format('Y-m-d'),
                'rooms_in_use' => $inUse,
                'rooms_total' => $roomCount,
                'occupancy' => $roomCount > 0 ? round($inUse / $roomCount * 100, 1).'%' : '—',
                'guests' => $occupants->filter(fn ($occupant) => $covers($occupant, $day))->count(),
            ];
        }

        $possible = $roomCount * count($rows);

        return new ReportTable(
            title: __('hotel::hotel.report.occupancy'),
            columns: [
                'date' => __('hotel::hotel.date'),
                'rooms_in_use' => __('hotel::hotel.rooms_in_use'),
                'rooms_total' => __('hotel::hotel.rooms_total'),
                'occupancy' => __('hotel::hotel.occupancy'),
                'guests' => __('hotel::hotel.guests_in_house'),
            ],
            rows: $rows,
            totals: [
                'date' => __('hotel::hotel.total'),
                'rooms_in_use' => $nights,
                'rooms_total' => $possible,
                'occupancy' => $possible > 0 ? round($nights / $possible * 100, 1).'%' : '—',
            ],
            numericColumns: ['rooms_in_use', 'rooms_total', 'occupancy', 'guests'],
        );
    }

    /** Money in and out per day or month. Deposit used for a bill is not cash and is left out. */
    public function income(int $clientId, CarbonImmutable $from, CarbonImmutable $to, string $group = 'day'): ReportTable
    {
        $timezone = $this->timezone($clientId);
        $format = $group === 'month' ? 'Y-m' : 'Y-m-d';

        $rows = $this->paymentsBetween($clientId, $from, $to)
            ->groupBy(fn (Payment $payment) => $payment->paid_at->setTimezone($timezone)->format($format))
            ->map(function (Collection $payments, string $period) {
                $sum = fn (PaymentType ...$types) => Money::add(...$payments->filter(fn (Payment $payment) => in_array($payment->type, $types, true))->pluck('amount')->all());

                $billIn = $sum(PaymentType::Advance, PaymentType::Payment);
                $refunds = $sum(PaymentType::Refund);
                $depositIn = $sum(PaymentType::Deposit);
                $depositOut = $sum(PaymentType::DepositRefund);

                return [
                    'period' => $period,
                    'bill_in' => $billIn,
                    'refunds' => $refunds,
                    'deposit_in' => $depositIn,
                    'deposit_out' => $depositOut,
                    'net_cash' => Money::subtract(Money::add($billIn, $depositIn), Money::add($refunds, $depositOut)),
                ];
            })
            ->sortKeys()
            ->values()
            ->all();

        return new ReportTable(
            title: __('hotel::hotel.report.income'),
            columns: [
                'period' => $group === 'month' ? __('hotel::hotel.month') : __('hotel::hotel.date'),
                'bill_in' => __('hotel::hotel.bill_payments'),
                'refunds' => __('hotel::hotel.payment_type.refund'),
                'deposit_in' => __('hotel::hotel.payment_type.deposit'),
                'deposit_out' => __('hotel::hotel.payment_type.deposit_refund'),
                'net_cash' => __('hotel::hotel.net_cash'),
            ],
            rows: $rows,
            totals: ['period' => __('hotel::hotel.total')] + $this->sumColumns($rows, ['bill_in', 'refunds', 'deposit_in', 'deposit_out', 'net_cash']),
            moneyColumns: ['bill_in', 'refunds', 'deposit_in', 'deposit_out', 'net_cash'],
        );
    }

    /** Bookings in the house or checked out that still owe money. */
    public function dues(int $clientId): ReportTable
    {
        $rows = Booking::query()->withoutGlobalScopes()
            ->where('client_id', $clientId)
            ->whereNull('deleted_at')
            ->whereIn('status', [BookingStatus::CheckedIn, BookingStatus::CheckedOut])
            ->with(['primaryBoarder' => fn ($boarder) => $boarder->withoutGlobalScopes()])
            ->orderBy('check_in_date')
            ->get()
            ->map(fn (Booking $booking) => ['booking' => $booking, 'folio' => $this->folio->calculate($booking)])
            ->filter(fn (array $entry) => $entry['folio']->owesMoney())
            ->map(fn (array $entry) => [
                'booking_no' => $entry['booking']->booking_no,
                'boarder' => $entry['booking']->primaryBoarder?->name,
                'phone' => $entry['booking']->primaryBoarder?->phone,
                'status' => $entry['booking']->status->label(),
                'total' => $entry['folio']->total,
                'paid' => $entry['folio']->paid,
                'balance' => $entry['folio']->balance,
            ])
            ->values()
            ->all();

        return new ReportTable(
            title: __('hotel::hotel.report.dues'),
            columns: [
                'booking_no' => __('hotel::hotel.booking_no'),
                'boarder' => __('hotel::hotel.boarder'),
                'phone' => __('admin.phone'),
                'status' => __('admin.status'),
                'total' => __('hotel::hotel.total'),
                'paid' => __('hotel::hotel.paid'),
                'balance' => __('hotel::hotel.balance_due'),
            ],
            rows: $rows,
            totals: ['booking_no' => __('hotel::hotel.total')] + $this->sumColumns($rows, ['total', 'paid', 'balance']),
            moneyColumns: ['total', 'paid', 'balance'],
        );
    }

    /** What was charged, by item or charge line, with quantity and money. */
    public function itemSales(int $clientId, CarbonImmutable $from, CarbonImmutable $to): ReportTable
    {
        [$start, $end] = $this->utcBounds($clientId, $from, $to);

        $rows = BookingCharge::query()->withoutGlobalScopes()
            ->where('client_id', $clientId)
            ->whereNull('voided_at')
            ->whereBetween('charged_at', [$start, $end])
            ->get()
            ->groupBy(fn (BookingCharge $charge) => $charge->type->value.'|'.$charge->description)
            ->map(fn (Collection $charges) => [
                'description' => $charges->first()->description,
                'type' => $charges->first()->type->label(),
                'quantity' => $this->quantity(Money::add(...$charges->pluck('quantity')->all())),
                'gross' => Money::add(...$charges->map(fn (BookingCharge $charge) => Money::multiply($charge->quantity, $charge->unit_price))->all()),
                'discount' => Money::add(...$charges->pluck('discount')->all()),
                'amount' => Money::add(...$charges->pluck('amount')->all()),
            ])
            ->sortByDesc(fn (array $row) => (float) $row['amount'])
            ->values()
            ->all();

        return new ReportTable(
            title: __('hotel::hotel.report.item_sales'),
            columns: [
                'description' => __('hotel::hotel.description'),
                'type' => __('hotel::hotel.type'),
                'quantity' => __('hotel::hotel.qty'),
                'gross' => __('hotel::hotel.gross'),
                'discount' => __('hotel::hotel.discount'),
                'amount' => __('hotel::hotel.amount'),
            ],
            rows: $rows,
            totals: ['description' => __('hotel::hotel.total')] + $this->sumColumns($rows, ['gross', 'discount', 'amount']),
            numericColumns: ['quantity'],
            moneyColumns: ['gross', 'discount', 'amount'],
        );
    }

    /** Tracked items: what came in and went out in the range, and the stock now. */
    public function stock(int $clientId, CarbonImmutable $from, CarbonImmutable $to): ReportTable
    {
        [$start, $end] = $this->utcBounds($clientId, $from, $to);

        $movements = StockMovement::query()->withoutGlobalScopes()
            ->where('client_id', $clientId)
            ->whereBetween('created_at', [$start, $end])
            ->get(['item_id', 'quantity'])
            ->groupBy('item_id');

        $rows = Item::query()->withoutGlobalScopes()
            ->where('client_id', $clientId)
            ->whereNull('deleted_at')
            ->where('track_stock', true)
            ->with(['category' => fn ($category) => $category->withoutGlobalScopes()])
            ->orderBy('name')
            ->get()
            ->map(function (Item $item) use ($movements) {
                $lines = $movements->get($item->id, collect());

                return [
                    'item' => $item->name,
                    'category' => $item->category?->name,
                    'in' => $this->quantity(Money::add(...$lines->filter(fn ($line) => (float) $line->quantity > 0)->pluck('quantity')->all())),
                    'out' => $this->quantity(Money::negate(Money::add(...$lines->filter(fn ($line) => (float) $line->quantity < 0)->pluck('quantity')->all()))),
                    'stock' => $this->quantity($item->stock_qty),
                    'unit' => $item->unit,
                    'reorder_level' => $item->reorder_level !== null ? $this->quantity($item->reorder_level) : null,
                    'low' => $item->isLowOnStock() ? __('hotel::hotel.low_stock') : '',
                ];
            })
            ->all();

        return new ReportTable(
            title: __('hotel::hotel.report.stock'),
            columns: [
                'item' => __('hotel::hotel.item'),
                'category' => __('hotel::hotel.category'),
                'in' => __('hotel::hotel.stock_in'),
                'out' => __('hotel::hotel.stock_out'),
                'stock' => __('hotel::hotel.stock'),
                'unit' => __('hotel::hotel.unit'),
                'reorder_level' => __('hotel::hotel.reorder_level'),
                'low' => '',
            ],
            rows: $rows,
            numericColumns: ['in', 'out', 'stock', 'reorder_level'],
        );
    }

    /** Every cash movement in order, with a running balance. */
    public function cashBook(int $clientId, CarbonImmutable $from, CarbonImmutable $to): ReportTable
    {
        $timezone = $this->timezone($clientId);
        $running = '0.00';
        $rows = [];

        foreach ($this->paymentsBetween($clientId, $from, $to)->reject(fn (Payment $payment) => $payment->type === PaymentType::DepositAdjustment) as $payment) {
            $outgoing = $payment->type->isOutgoing();
            $running = $outgoing ? Money::subtract($running, $payment->amount) : Money::add($running, $payment->amount);

            $rows[] = [
                'when' => $payment->paid_at->setTimezone($timezone)->format('Y-m-d H:i'),
                'receipt' => $payment->receipt_no,
                'booking' => $payment->booking?->booking_no,
                'boarder' => $payment->boarder?->name,
                'type' => $payment->type->label(),
                'in' => $outgoing ? null : $payment->amount,
                'out' => $outgoing ? $payment->amount : null,
                'balance' => $running,
            ];
        }

        return new ReportTable(
            title: __('hotel::hotel.report.cash_book'),
            columns: [
                'when' => __('hotel::hotel.when'),
                'receipt' => __('hotel::hotel.receipt'),
                'booking' => __('hotel::hotel.booking'),
                'boarder' => __('hotel::hotel.boarder'),
                'type' => __('hotel::hotel.type'),
                'in' => __('hotel::hotel.money_in'),
                'out' => __('hotel::hotel.money_out'),
                'balance' => __('hotel::hotel.balance'),
            ],
            rows: $rows,
            totals: ['when' => __('hotel::hotel.total')] + $this->sumColumns($rows, ['in', 'out']) + ['balance' => $running],
            moneyColumns: ['in', 'out', 'balance'],
        );
    }

    /** Net cash (money in − money out) for one client-local day. */
    public function netCashOn(int $clientId, CarbonImmutable $day): string
    {
        $payments = $this->paymentsBetween($clientId, $day, $day)->reject(fn (Payment $payment) => $payment->type === PaymentType::DepositAdjustment);

        return Money::subtract(
            Money::add(...$payments->reject(fn (Payment $payment) => $payment->type->isOutgoing())->pluck('amount')->all()),
            Money::add(...$payments->filter(fn (Payment $payment) => $payment->type->isOutgoing())->pluck('amount')->all()),
        );
    }

    /** @return Collection<int, Payment> */
    private function paymentsBetween(int $clientId, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        [$start, $end] = $this->utcBounds($clientId, $from, $to);

        return Payment::query()->withoutGlobalScopes()
            ->where('client_id', $clientId)
            ->whereBetween('paid_at', [$start, $end])
            ->with([
                'booking' => fn ($booking) => $booking->withoutGlobalScopes(),
                'boarder' => fn ($boarder) => $boarder->withoutGlobalScopes(),
            ])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Client-local calendar days as UTC moments for the timestamp columns.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function utcBounds(int $clientId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = $this->timezone($clientId);

        return [
            CarbonImmutable::parse($from->format('Y-m-d').' 00:00:00', $timezone)->utc(),
            CarbonImmutable::parse($to->format('Y-m-d').' 23:59:59', $timezone)->utc(),
        ];
    }

    /** A quantity without trailing zeros: "5.00" → "5", "2.50" → "2.5". */
    private function quantity(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }

    private function timezone(int $clientId): string
    {
        return Client::query()->whereKey($clientId)->value('timezone') ?? config('app.timezone');
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $columns
     * @return array<string, string>
     */
    private function sumColumns(array $rows, array $columns): array
    {
        return collect($columns)
            ->mapWithKeys(fn (string $column) => [$column => Money::add(...array_map(fn (array $row) => $row[$column] ?? '0', $rows))])
            ->all();
    }
}
