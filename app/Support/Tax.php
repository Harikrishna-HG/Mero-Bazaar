<?php

namespace App\Support;

class Tax
{
    /**
     * VAT on a taxable amount in paisa. The rate is stored in basis points (1300 = 13%).
     */
    public static function on(int $taxablePaisa): int
    {
        if (! settings()->boolean('tax_enabled', false)) {
            return 0;
        }

        return intdiv(max(0, $taxablePaisa) * max(0, settings()->integer('tax_rate_bps', 1300)), 10000);
    }
}
