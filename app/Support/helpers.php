<?php

if (! function_exists('num_tr')) {
    function num_tr(float|int|string|null $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, ',', '.');
    }
}

if (! function_exists('tco2')) {
    /**
     * Emisyon kayıtları kg CO2e olarak saklanır; arayüzde ton CO2e gösterilir.
     */
    function tco2(float|int|string|null $kg, int $decimals = 2): string
    {
        return num_tr(((float) $kg) / 1000, $decimals);
    }
}

if (! function_exists('percent_of')) {
    function percent_of(float|int|string|null $part, float|int|string|null $total, int $decimals = 0): string
    {
        $total = (float) $total;

        return $total > 0 ? num_tr(((float) $part) / $total * 100, $decimals) : '0';
    }
}
