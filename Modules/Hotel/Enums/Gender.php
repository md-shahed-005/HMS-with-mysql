<?php

namespace Modules\Hotel\Enums;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
    case Other = 'other';

    public function label(): string
    {
        return __('hotel::hotel.gender.'.$this->value);
    }
}
