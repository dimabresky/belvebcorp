<?php

namespace Belveb\Booking\Domain;

use Bitrix\Main\Localization\Loc;

final class AcceptedDraft
{
    public function __construct(private Booking $booking)
    {
    }

    public function accepted(): bool
    {
        return true;
    }

    public function booking(): Booking
    {
        return $this->booking;
    }

    /**
     * @return array{accepted: bool, message: string}
     */
    public function view(): array
    {
        Loc::loadMessages(__FILE__);

        return [
            'accepted' => true,
            'message' => (string) Loc::getMessage('BELVEB_BOOKING_BOOKED'),
        ];
    }
}
