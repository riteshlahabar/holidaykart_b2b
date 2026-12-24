<?php

namespace Modules\Shared\MasterData\Sheets;

/** Excel runs a CSV cell that starts with = + - or @ as a formula. A quote in front stops that. */
final class FormulaGuard
{
    public static function protect(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }

    public static function remove(string $value): string
    {
        return preg_match('/^\'[=+\-@\t\r]/', $value) ? substr($value, 1) : $value;
    }
}
