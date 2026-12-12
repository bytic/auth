<?php

namespace ByTIC\Auth\Services;

use DateTimeImmutable;
use DateTimeZone;
use Lcobucci\Clock\Clock;
use Psr\Clock\ClockInterface;

final class JwtClock implements Clock, ClockInterface
{
    private DateTimeZone $timezone;

    public function __construct(DateTimeZone $timezone)
    {
        $this->timezone = $timezone;
    }

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', $this->timezone);
    }
}
