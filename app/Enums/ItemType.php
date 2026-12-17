<?php

namespace App\Enums;

enum ItemType: string
{
    case Package = 'package';
    case Document = 'document';

    public function label(): string
    {
        return match ($this) {
            self::Package => 'Paket',
            self::Document => 'Dokumen',
        };
    }
}
