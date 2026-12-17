<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Credit = 'credit';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Kredit',
            self::Cash => 'Tunai',
        };
    }
}
