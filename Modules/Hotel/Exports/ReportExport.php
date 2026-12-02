<?php

namespace Modules\Hotel\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Modules\Hotel\Support\ReportTable;

/** Any hotel report or list as an Excel sheet (headings, rows, then the totals row). */
class ReportExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    use Exportable;

    public function __construct(private ReportTable $table) {}

    /** @return list<list<scalar|null>> */
    public function array(): array
    {
        return $this->table->toArray();
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_values($this->table->columns);
    }

    public function title(): string
    {
        return mb_substr($this->table->title, 0, 31); // Excel's sheet name limit
    }
}
