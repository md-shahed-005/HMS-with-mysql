<?php

namespace Modules\Hotel\Enums;

enum InvoiceType: string
{
    case Interim = 'interim';
    case Final = 'final';

    public function label(): string
    {
        return __('hotel::hotel.invoice_type.'.$this->value);
    }
}
