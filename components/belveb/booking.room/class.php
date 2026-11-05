<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\Domain\AcceptedDraft;
use Belveb\Booking\Domain\RejectedDraft;
use Belveb\Booking\Service\BookingDesk;
use Belveb\Booking\View\ScreenData;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class BookingRoomComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        return [];
    }

    /**
     * @return list<Error>
     */
    public function getErrors(): array
    {
        return $this->errors->toArray();
    }

    public function getErrorByCode($code): ?Error
    {
        return $this->errors->getErrorByCode($code);
    }

    /**
     * @return list<string>
     */
    protected function listKeysSignedParameters(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function timelineAction(string $code = '', string $date = '', int $ignoreId = 0): ?array
    {
        try {
            $timeline = BookingDesk::open()->timeline($code, $date, $ignoreId);
        } catch (InvalidArgumentException) {
            $this->fail('BELVEB_BOOKING_INVALID_VALUE');

            return null;
        }

        if ($timeline === null) {
            $this->fail('BELVEB_BOOKING_ROOM_NOT_FOUND');

            return null;
        }

        return $timeline;
    }

    /**
     * @param list<int|string> $participants
     * @return array<string, mixed>|null
     */
    public function addAction(
        string $room = '',
        string $date = '',
        string $timeFrom = '',
        string $timeTo = '',
        string $title = '',
        string $description = '',
        array $participants = [],
        string $repeat = 'none',
    ): ?array {
        return $this->save(0, $room, $date, $timeFrom, $timeTo, $title, $description, $participants, $repeat);
    }

    /**
     * @return array{id: int, status: string}|null
     */
    public function cancelAction(int $id = 0): ?array
    {
        $desk = BookingDesk::open();
        $booking = $desk->booking($id);
        if ($booking === null || !$desk->mayCancel($booking)) {
            $this->fail('BELVEB_BOOKING_CANCEL_DENIED');

            return null;
        }

        try {
            $desk->cancel($booking);
        } catch (RuntimeException) {
            $this->fail('BELVEB_BOOKING_SAVE_FAILED');

            return null;
        }

        return ['id' => $id, 'status' => 'cancelled'];
    }

    public function executeComponent(): void
    {
        $code = (string) ($this->arParams['ROOM_CODE'] ?? '');
        $state = ScreenData::open()->pages()->room($code);
        if (!$state['found']) {
            if (!defined('ERROR_404')) {
                define('ERROR_404', 'Y');
            }
            \CHTTP::SetStatus('404 Not Found');
        }

        $state['signedParameters'] = $this->getSignedParameters();
        $state['component'] = 'belveb:booking.room';
        $this->arResult = $state;
        $this->includeComponentTemplate();
    }

    /**
     * @param list<int|string> $participants
     * @return array<string, mixed>|null
     */
    private function save(
        int $originId,
        string $room,
        string $date,
        string $timeFrom,
        string $timeTo,
        string $title,
        string $description,
        array $participants,
        string $repeat,
    ): ?array {
        try {
            $result = BookingDesk::open()->confirm(
                $room,
                $date,
                $timeFrom,
                $timeTo,
                $title,
                $description,
                $participants,
                $repeat,
                $originId,
            );
        } catch (InvalidArgumentException) {
            $this->fail('BELVEB_BOOKING_INVALID_VALUE');

            return null;
        }

        if ($result instanceof RejectedDraft) {
            $this->errors->setError(new Error($result->view()['message'], $result->code()));

            return null;
        }

        if (!$result instanceof AcceptedDraft) {
            $this->fail('BELVEB_BOOKING_SAVE_FAILED');

            return null;
        }

        $desk = BookingDesk::open();
        $booking = $result->booking();

        return [
            'message' => $result->view()['message'],
            'booking' => $desk->catalog()->present($booking),
            'timeline' => $desk->timeline($booking->room()->code(), $booking->date()->text(), 0),
        ];
    }

    private function fail(string $code): void
    {
        $this->errors->setError(new Error((string) Loc::getMessage($code), 'ACCESS_DENIED'));
    }
}
