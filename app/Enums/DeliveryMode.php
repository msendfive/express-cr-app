<?php

namespace App\Enums;

enum DeliveryMode: string
{
    case Expedition = 'expedition';
    case Direct = 'direct';

    public function label(): string
    {
        return match ($this) {
            self::Expedition => 'Via Ekspedisi',
            self::Direct => 'Antar Langsung (Travel)',
        };
    }
}
