<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\BookingService;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class BookingMyComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private const PAGE_SIZE = 3;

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
    public function cancelAction(int $id = 0): ?array
    {
        try {
            $result = BookingService::cancel($id);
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
     * Employees and bosses for the edit dialog. An empty query returns the first 100 by surname.
     *
     * @return array{people: list<array{id: int, name: string}>}
     */
    public function peopleAction(string $query = ''): array
    {
        return ['people' => BookingService::searchPeople($query)];
    }

    /**
     * @return array{bookings: list<array<string, mixed>>}
     */
    public function myAction(): array
    {
        $state = BookingService::screen('my');
        $split = $this->split($state, 1);

        return ['bookings' => $split['activeBookings']];
    }

    public function executeComponent(): void
    {
        $page = $this->request['page'];
        $page = is_numeric($page) ? max(1, (int) $page) : 1;
        $state = BookingService::screen('my');
        $state = array_merge($state, $this->split($state, $page));
        $state['signedParameters'] = $this->getSignedParameters();
        $state['component'] = 'belveb:booking.my';
        $this->arResult = $state;
        $this->includeComponentTemplate();
    }

    /**
     * @param array<string, mixed> $state
     * @return array{activeBookings: list<array<string, mixed>>, previousBookings: list<array<string, mixed>>, previousPage: list<array<string, mixed>>, nav: array{page: int, pages: int}}
     */
    private function split(array $state, int $page): array
    {
        $userId = (int) $state['user']['id'];
        $active = [];
        $previous = [];
        foreach ($state['bookings'] as $booking) {
            if (!$this->involves($booking, $userId)) {
                continue;
            }
            if ($booking['status'] === 'booked' && !BookingService::past($booking, $state['clock'])) {
                $active[] = $booking;
                continue;
            }
            if ($booking['status'] === 'booked' || $booking['status'] === 'completed' || $booking['status'] === 'cancelled') {
                $previous[] = $booking;
            }
        }

        $pages = max(1, (int) ceil(count($previous) / self::PAGE_SIZE));
        $page = min(max($page, 1), $pages);

        return [
            'activeBookings' => $active,
            'previousBookings' => $previous,
            'previousPage' => array_slice($previous, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE),
            'nav' => ['page' => $page, 'pages' => $pages],
        ];
    }

    /**
     * @param array<string, mixed> $booking
     */
    private function involves(array $booking, int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }
        if ((int) $booking['organizer']['id'] === $userId) {
            return true;
        }
        foreach ($booking['participants'] as $person) {
            if ((int) $person['id'] === $userId) {
                return true;
            }
        }

        return false;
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
