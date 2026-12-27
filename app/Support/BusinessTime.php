<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class BusinessTime
{
    public const ZONE = 'Asia/Riyadh';

    public static function weekStart(CarbonImmutable $asOf): CarbonImmutable
    {
        return $asOf->setTimezone(self::ZONE)->startOfWeek(CarbonInterface::MONDAY)->utc();
    }

    public static function monthStart(CarbonImmutable $asOf): CarbonImmutable
    {
        return $asOf->setTimezone(self::ZONE)->startOfMonth()->utc();
    }
}
