<?php

namespace App\Support;

class Money
{
    public static function rupiah(mixed $value, bool $preserveFraction = false): string
    {
        $number = (float) $value;
        $decimals = $preserveFraction && round($number, 2) !== round($number) ? 2 : 0;
        return 'Rp'.number_format($number, $decimals, ',', '.');
    }

    public static function number(mixed $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }
}
