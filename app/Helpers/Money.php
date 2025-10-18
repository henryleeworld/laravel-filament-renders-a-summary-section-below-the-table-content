<?php

namespace App\Helpers;

class Money
{
    public static function format(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }
}
