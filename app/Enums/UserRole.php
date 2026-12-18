<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Vendor = 'vendor';
    case Client = 'client';
    case Delivery = 'delivery';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
