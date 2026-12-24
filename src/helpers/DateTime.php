<?php
declare(strict_types=1);

namespace JCIT\oauth2\helpers;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * All timestamps are generated and compared in PHP (in the default timezone) so the outcome does
 * not depend on the timezone of the database session.
 */
final class DateTime
{
    public const FORMAT = 'Y-m-d H:i:s';

    public static function format(DateTimeInterface $dateTime): string
    {
        return DateTimeImmutable::createFromInterface($dateTime)
            ->setTimezone(new DateTimeZone(date_default_timezone_get()))
            ->format(self::FORMAT);
    }

    public static function now(): string
    {
        return self::format(new DateTimeImmutable());
    }
}
