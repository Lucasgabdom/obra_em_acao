<?php

namespace App\Enums;

enum LoanSystem: string
{
    case Sac = 'sac';
    case Price = 'price';

    public function label(): string
    {
        return match ($this) {
            self::Sac => 'SAC',
            self::Price => 'Price',
        };
    }
}
