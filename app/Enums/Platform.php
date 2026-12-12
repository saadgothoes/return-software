<?php

namespace App\Enums;

enum Platform: string
{
    case Daraz = 'daraz';
    case DigiDukaan = 'digidukaan';
    case Markaz = 'markaz';

    public function label(): string
    {
        return match ($this) {
            self::Daraz => 'Daraz',
            self::DigiDukaan => 'DigiDukaan',
            self::Markaz => 'Markaz',
        };
    }
}
