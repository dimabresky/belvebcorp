<?php

namespace Belveb\Booking;

final class CompleteAgent
{
    private const CALL = '\\Belveb\\Booking\\CompleteAgent::run();';

    private const BATCH_LIMIT = 500;

    private const INTERVAL_SECONDS = 900;

    public static function run(): string
    {
        try {
            if (BookingService::iblockReady()) {
                BookingService::completePastBookings(self::BATCH_LIMIT);
            }
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.booking');
        }

        return self::CALL;
    }

    public static function getCall(): string
    {
        return self::CALL;
    }

    public static function getInterval(): int
    {
        return self::INTERVAL_SECONDS;
    }
}