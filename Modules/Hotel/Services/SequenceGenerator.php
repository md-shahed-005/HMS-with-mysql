<?php

namespace Modules\Hotel\Services;

use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Hands out document numbers per client: BRD-00001, BK-2026-00001, ...
 *
 * The counter row is locked while it is read and increased, so two staff
 * saving at the same moment never get the same number.
 */
class SequenceGenerator
{
    /** Keys whose numbers start again at 1 every year. */
    private const YEARLY = ['booking', 'invoice', 'receipt'];

    public function next(string $key, int $clientId): string
    {
        $year = in_array($key, self::YEARLY, true) ? $this->currentYear($clientId) : 0;

        $value = DB::transaction(function () use ($key, $clientId, $year): int {
            $where = ['client_id' => $clientId, 'key' => $key, 'year' => $year];

            // For Mysql: Create the row if missing. The unique index prevents two concurrent requests from creating it twice.
            DB::table('hotel_sequences')->insertOrIgnore($where + ['next_value' => 1, 'created_at' => now(), 'updated_at' => now()]);
            // =========================================
            // SQL Server has no INSERT IGNORE: create the row only if missing; the catch covers two requests racing to create it
            // $row = [
            //     'client_id' => $clientId,
            //     'key'       => $key,
            //     'last_number' => 0, // use the real counter column from hotel_sequences
            // ];

            // if (! DB::table('hotel_sequences')->where('client_id', $row['client_id'])->where('key', $row['key'])->exists()) {
            //     try {
            //         DB::table('hotel_sequences')->insert($row);
            //     } catch (UniqueConstraintViolationException) {
            //         // another request created it first, which is fine
            //     }
            // }
            // =========================================

            $sequence = DB::table('hotel_sequences')->where($where)->lockForUpdate()->first();

            DB::table('hotel_sequences')->where('id', $sequence->id)->update([
                'next_value' => $sequence->next_value + 1,
                'updated_at' => now(),
            ]);

            return (int) $sequence->next_value;
        });

        $prefix = config("hotel.number_prefixes.{$key}", strtoupper($key));

        return $year === 0
            ? sprintf('%s-%05d', $prefix, $value)
            : sprintf('%s-%d-%05d', $prefix, $year, $value);
    }

    /** The year in the client's own time zone (a booking at 00:30 on 1 January belongs to the new year). */
    private function currentYear(int $clientId): int
    {
        $timezone = Client::query()->whereKey($clientId)->value('timezone') ?? config('app.timezone');

        return (int) now($timezone)->format('Y');
    }
}
