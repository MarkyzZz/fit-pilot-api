<?php

namespace App\Enums;

enum PerPage: int
{
    case Twelve = 12;
    case TwentyFive = 25;
    case Fifty = 50;
    case OneHundred = 100;

    public static function default(): self
    {
        return self::Twelve;
    }
}
