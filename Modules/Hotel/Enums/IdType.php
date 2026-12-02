<?php

namespace Modules\Hotel\Enums;

/**
 * Kind of identity document a boarder may show. All optional.
 */
enum IdType: string
{
    case Nid = 'nid';
    case Passport = 'passport';
    case BirthCertificate = 'birth_certificate';
    case DrivingLicense = 'driving_license';

    public function label(): string
    {
        return __('hotel::hotel.id_type.'.$this->value);
    }
}
