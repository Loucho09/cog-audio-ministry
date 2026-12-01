<?php

namespace App\Enums;

enum ReturnCondition: string
{
    case Ok = 'ok';
    case Damaged = 'damaged';
    case MissingParts = 'missing_parts';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'OK',
            self::Damaged => 'Damaged',
            self::MissingParts => 'Missing parts',
        };
    }
}
