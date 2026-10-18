<?php

namespace App\Enums;

enum PaymentAdjustmentType: string
{
    case Discount = 'discount';
    case Tax = 'tax';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Discount => 'Diskon',
            self::Tax => 'Pajak',
            self::Other => 'Penyesuaian lain',
        };
    }
}
