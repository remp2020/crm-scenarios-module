<?php
declare(strict_types=1);

namespace Crm\ScenariosModule\Models;

use DateInterval;

class CalendarInterval
{
    // Whole days are calendar days, as in "-N days" comparisons and SQL "INTERVAL N DAY", so they end at the same
    // local time across a daylight-saving change. Any other span is elapsed minutes.
    public static function fromMinutes(int $minutes): DateInterval
    {
        $minutesInDay = 24 * 60;
        if ($minutes % $minutesInDay === 0) {
            return new DateInterval('P' . intdiv($minutes, $minutesInDay) . 'D');
        }

        return new DateInterval("PT{$minutes}M");
    }
}
