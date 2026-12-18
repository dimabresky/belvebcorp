<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\BookingService;
use Bitrix\Main\Engine\ActionFilter;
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
        $default = [
            'prefilters' => [
                new ActionFilter\Authentication(),
                new ActionFilter\HttpMethod([
                    ActionFilter\HttpMethod::METHOD_GET,
                    ActionFilter\HttpMethod::METHOD_POST,
                ]),
                new ActionFilter\Csrf(),
            ],
        ];
        $actions = [];
        foreach (['timeline', 'add', 'people', 'cancel'] as $name) {
            $actions[$name] = $default;
        }

        return $actions;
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
     * Bookings of one room on one date. The page paints the scale itself.
     *
     * @return array{bookings: list<array<string, mixed>>}|null
     */
    public function timelineAction(string $code = '', string $date = '', int $ignoreId = 0): ?array
    {
        try {
            $result = BookingService::timeline($code, $date);
        } catch (InvalidArgumentException) {
            $this->fail('BELVEB_BOOKING_INVALID_VALUE');

            return null;
        }
        if (isset($result['error'])) {
            $this->errors->setError(new Error((string) $result['message'], (string) $result['error']));

            return null;
        }

        $rows = [];
        foreach ($result['bookings'] as $booking) {
            if ((int) $booking['id'] !== $ignoreId) {
                $rows[] = $booking;
            }
        }

        return ['bookings' => $rows];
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
     * Employees and bosses for the confirm dialog. An empty query returns the first 100 by surname.
     *
     * @return array{people: list<array{id: int, name: string}>}
     */
    public function peopleAction(string $query = ''): array
    {
        return ['people' => BookingService::searchPeople($query)];
    }

    /**
     * @return array{id: int, status: string}|null
     */
    public function cancelAction(int $id = 0, int $series = 0): ?array
    {
        return $this->cancel($id, $series);
    }

    public function executeComponent(): void
    {
        if (!BookingService::allowed()) {
            return;
        }

        $code = (string) ($this->arParams['ROOM_CODE'] ?? '');
        $state = BookingService::screen('room', $code);
        $room = $this->room($state['rooms'], $code);
        $state['found'] = $room !== null;
        $state['room'] = $room;
        $state['day'] = $state['clock']['date'];
        if ($room === null) {
            if (!defined('ERROR_404')) {
                define('ERROR_404', 'Y');
            }
            \CHTTP::SetStatus('404 Not Found');
        } else {
            global $APPLICATION;
            $APPLICATION->AddChainItem((string) $room['title']);
        }

        $state['signedParameters'] = $this->getSignedParameters();
        $state['component'] = 'belveb:booking.room';
        $state['refreshSeconds'] = $this->refreshSeconds();
        $this->arResult = $state;
        $this->includeComponentTemplate();
    }

    /**
     * @param list<array<string, mixed>> $rooms
     * @return array<string, mixed>|null
     */
    private function room(array $rooms, string $code): ?array
    {
        foreach ($rooms as $room) {
            if ($room['code'] === $code) {
                return $room;
            }
        }

        return null;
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
            $result = BookingService::save(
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
        } catch (RuntimeException) {
            $this->fail('BELVEB_BOOKING_SAVE_FAILED');

            return null;
        }

        if (isset($result['error'])) {
            $this->errors->setError(new Error((string) $result['message'], (string) $result['error']));

            return null;
        }

        return [
            'message' => $result['message'],
            'booking' => $result['booking'],
            'bookings' => $result['bookings'],
        ];
    }

    /**
     * @return array{id: int, status: string}|null
     */
    private function cancel(int $id, int $series = 0): ?array
    {
        try {
            $result = BookingService::cancel($id, $series);
        } catch (RuntimeException) {
            $this->fail('BELVEB_BOOKING_SAVE_FAILED');

            return null;
        }

        if (isset($result['error'])) {
            $this->errors->setError(new Error((string) $result['message'], (string) $result['error']));

            return null;
        }

        return $result;
    }

    private function refreshSeconds(): int
    {
        $seconds = (int) ($this->arParams['REFRESH_SECONDS'] ?? 0);

        return $seconds > 0 ? $seconds : 10;
    }

    private function fail(string $code): void
    {
        $this->errors->setError(new Error((string) Loc::getMessage($code), 'ACCESS_DENIED'));
    }
}
