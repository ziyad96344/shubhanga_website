<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The sale shown on the CBSE Class 10 pages. It is the gap between MRP and
 * selling price, so nothing is typed in and every price shown is the price
 * charged. It runs to the night before the 2027 boards start (16 February);
 * after that the pages drop the countdown on their own. Put the selling
 * prices back to MRP in the admin the same day.
 */
class BoardSale
{
    public const NAME = 'Board Exam Sale';

    private const ENDS = '2027-02-15 23:59:59';

    public static function ends(): Carbon
    {
        return Carbon::parse(self::ENDS, 'Asia/Kolkata');
    }

    public static function on(): bool
    {
        return now()->lt(self::ends());
    }
}
