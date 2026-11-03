<?php

namespace Belveb\Booking\Controller;

use Belveb\Booking\Service\BookingDesk;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Error;
use Bitrix\Main\Localization\Loc;
use InvalidArgumentException;

/**
 * Room card and day timeline for the booking screens.
 *
 * This file stays on a lowercase path: Bitrix resolves belveb:booking.room.get to lib/controller/room.php.
 */
class Room extends Controller
{
    /**
     * One room by symbolic code.
     *
     * @return array<string, mixed>|null
     */
    public function getAction(string $code = ''): ?array
    {
        $room = BookingDesk::open()->room($code);
        if ($room === null) {
            $this->addError(new Error($this->text('BELVEB_BOOKING_ROOM_NOT_FOUND'), 'ACCESS_DENIED'));

            return null;
        }

        return $room;
    }

    /**
     * Occupied slots of a room on one day.
     *
     * @return array<string, mixed>|null
     */
    public function timelineAction(string $code = '', string $date = '', int $ignoreId = 0): ?array
    {
        try {
            $timeline = BookingDesk::open()->timeline($code, $date, $ignoreId);
        } catch (InvalidArgumentException) {
            $this->addError(new Error($this->text('BELVEB_BOOKING_INVALID_VALUE'), 'ACCESS_DENIED'));

            return null;
        }

        if ($timeline === null) {
            $this->addError(new Error($this->text('BELVEB_BOOKING_ROOM_NOT_FOUND'), 'ACCESS_DENIED'));

            return null;
        }

        return $timeline;
    }

    private function text(string $code): string
    {
        Loc::loadMessages(__FILE__);

        return (string) Loc::getMessage($code);
    }
}
