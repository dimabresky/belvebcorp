<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\BookingService;
use Belveb\Booking\ReportXlsx;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Web\Json;

Loc::loadMessages(__FILE__);

class BookingMyComponent extends CBitrixComponent implements Controllerable, Errorable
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
        foreach ([
            'add', 'update', 'cancel', 'timeline', 'freeRooms', 'export', 'people',
        ] as $name) {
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
     * @param list<int|string> $participants
     * @return array<string, mixed>|null
     */
    public function updateAction(
        int $originId = 0,
        string $room = '',
        string $date = '',
        string $timeFrom = '',
        string $timeTo = '',
        string $title = '',
        string $description = '',
        array $participants = [],
        string $repeat = 'none',
    ): ?array {
        return $this->save($originId, $room, $date, $timeFrom, $timeTo, $title, $description, $participants, $repeat);
    }

    /**
     * @return array{id: int, status: string}|null
     */
    public function cancelAction(int $id = 0, int $series = 0): ?array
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

    /**
     * Bookings of one room for 1-14 dates from `date` and the server clock, for the edit and rebook dialogs.
     *
     * @return array{bookings: list<array<string, mixed>>, clock: array{date: string, time: string}}|null
     */
    public function timelineAction(string $code = '', string $date = '', int $ignoreId = 0, int $days = 1): ?array
    {
        try {
            $result = BookingService::timeline($code, $date, $days);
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

        return ['bookings' => $rows, 'clock' => $result['clock']];
    }

    /**
     * Rooms that are free for the given range and can hold the participants.
     *
     * @return array{rooms: list<array<string, mixed>>}|null
     */
    public function freeRoomsAction(string $date = '', string $timeFrom = '', string $timeTo = '', int $participants = 0): ?array
    {
        if (!BookingService::allowed()) {
            $this->fail('BELVEB_BOOKING_AUTH_REQUIRED');

            return null;
        }
        if ($date === '' || $timeFrom === '' || $timeTo === '' || $participants < 1) {
            $this->fail('BELVEB_BOOKING_INVALID_VALUE');

            return null;
        }

        try {
            $page = BookingService::roomList($date, $timeFrom, $timeTo, $participants, '', '');
        } catch (InvalidArgumentException) {
            $this->fail('BELVEB_BOOKING_INVALID_VALUE');

            return null;
        } catch (RuntimeException) {
            $this->fail('BELVEB_BOOKING_SAVE_FAILED');

            return null;
        }

        return ['rooms' => $page['rooms']];
    }

    /**
     * The user's bookings (all rows the page holds, as before with CSV) as an .xlsx file; the server only formats
     * what the page sends, it does not reload the bookings.
     *
     * @param string $rows JSON list of {room, date, time, title, organizer, participants, status}
     * @return array{file: string, name: string}|null base64 content and a file name
     */
    public function exportAction(string $rows = ''): ?array
    {
        if (!BookingService::allowed()) {
            $this->fail('BELVEB_BOOKING_AUTH_REQUIRED');

            return null;
        }

        try {
            $list = Json::decode($rows);
        } catch (ArgumentException) {
            $list = null;
        }
        if (!is_array($list)) {
            $this->fail('BELVEB_BOOKING_INVALID_VALUE');

            return null;
        }

        $statuses = [
            'booked' => Loc::getMessage('BELVEB_BOOKING_STATUS_BOOKED'),
            'completed' => Loc::getMessage('BELVEB_BOOKING_STATUS_COMPLETED'),
            'cancelled' => Loc::getMessage('BELVEB_BOOKING_STATUS_CANCELLED'),
        ];
        $table = [];
        foreach (array_slice(array_values($list), 0, ReportXlsx::MAX_ROWS) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $status = (string) ($row['status'] ?? '');
            $table[] = [
                $row['room'] ?? '',
                $row['date'] ?? '',
                $row['time'] ?? '',
                $row['title'] ?? '',
                $row['organizer'] ?? '',
                $row['participants'] ?? '',
                $statuses[$status] ?? $status,
            ];
        }

        try {
            $content = ReportXlsx::render(explode(',', (string) Loc::getMessage('BELVEB_BOOKING_EXPORT_HEADER')), $table);
        } catch (RuntimeException) {
            $this->fail('BELVEB_BOOKING_EXPORT_FAILED');

            return null;
        }

        return ['file' => base64_encode($content), 'name' => 'bookings-' . date('Y-m-d') . '.xlsx'];
    }

    /**
     * Employees and bosses for the edit dialog. An empty query returns the first 100 by surname.
     *
     * @return array{people: list<array{id: int, name: string}>}
     */
    public function peopleAction(string $query = ''): array
    {
        return ['people' => BookingService::searchPeople($query)];
    }

    public function executeComponent(): void
    {
        if (!BookingService::allowed()) {
            return;
        }

        $page = $this->request['page'];
        $page = is_numeric($page) ? max(1, (int) $page) : 1;
        $state = BookingService::screen('my');
        $state['nav'] = ['page' => $page];
        $state['signedParameters'] = $this->getSignedParameters();
        $state['component'] = 'belveb:booking.my';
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

    private function fail(string $code): void
    {
        $this->errors->setError(new Error((string) Loc::getMessage($code), 'ACCESS_DENIED'));
    }
}
