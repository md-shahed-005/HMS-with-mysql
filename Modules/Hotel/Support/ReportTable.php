<?php

namespace Modules\Hotel\Support;

/**
 * A report or export as plain rows, so one screen, one Excel export and one
 * PDF template can show any of them.
 */
final readonly class ReportTable
{
    /**
     * @param  array<string, string>  $columns  Key => heading
     * @param  list<array<string, scalar|null>>  $rows
     * @param  array<string, scalar|null>|null  $totals  Key => total (missing keys stay empty)
     * @param  list<string>  $numericColumns  Keys shown right-aligned
     * @param  list<string>  $moneyColumns  Keys shown as money (2 decimals)
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
        public ?array $totals = null,
        public array $numericColumns = [],
        public array $moneyColumns = [],
    ) {}

    public function isNumeric(string $column): bool
    {
        return in_array($column, $this->numericColumns, true) || $this->isMoney($column);
    }

    public function isMoney(string $column): bool
    {
        return in_array($column, $this->moneyColumns, true);
    }

    /** A cell as shown on screen and in PDFs. */
    public function format(string $column, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return $this->isMoney($column) ? number_format((float) $value, 2) : (string) $value;
    }

    /**
     * Rows (and the totals row) as plain lists in column order, for Excel.
     *
     * @return list<list<scalar|null>>
     */
    public function toArray(): array
    {
        $keys = array_keys($this->columns);
        $lines = array_map(fn (array $row) => array_map(fn (string $key) => $row[$key] ?? null, $keys), $this->rows);

        if ($this->totals !== null) {
            $lines[] = array_map(fn (string $key) => $this->totals[$key] ?? null, $keys);
        }

        return $lines;
    }
}
