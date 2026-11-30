<?php

if (!function_exists('inr')) {
    function inr(int|float|null $minorAmount): string
    {
        if ($minorAmount === null) {
            return 'Price to be confirmed';
        }
        $amount = $minorAmount / 100;
        // Format with Indian Rupee symbol and standard Indian numbering representation if desired, or ₹ symbol
        return '₹' . number_format($amount, 2);
    }
}
