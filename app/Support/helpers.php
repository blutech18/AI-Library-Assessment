<?php

if (! function_exists('library_money')) {
    function library_money(float|int|null $amount, int $decimals = 2): string
    {
        return '₱' . number_format((float) $amount, $decimals);
    }
}
