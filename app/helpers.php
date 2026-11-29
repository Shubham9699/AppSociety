<?php

if (! function_exists('inr')) {
    /**
     * Format an amount in Indian Rupees with Indian-style digit grouping (12,34,567.00).
     */
    function inr($amount, int $decimals = 2): string
    {
        $amount = (float) $amount;
        $negative = $amount < 0;
        $parts = explode('.', number_format(abs($amount), $decimals, '.', ''));
        $int = $parts[0];

        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3));
            $int = $rest.','.$last3;
        }

        return ($negative ? '-' : '').'₹'.$int.($decimals > 0 ? '.'.$parts[1] : '');
    }
}

if (! function_exists('indian_number')) {
    /**
     * Format a whole number with Indian-style digit grouping.
     */
    function indian_number($number): string
    {
        return ltrim(inr($number, 0), '₹');
    }
}
