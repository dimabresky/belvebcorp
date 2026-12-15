<?php

namespace Belveb\Booking;

use Belveb\People\Search;
use Belveb\User\Avatar;
use Bitrix\Iblock\Iblock;
use Bitrix\Iblock\ORM\ValueStorage;
use Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Main\Application;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Event;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Rooms and bookings for the room page and the my-bookings page.
 *
 * shortcut: DATE_FROM/DATE_TO are filtered in PHP because the stand stores d.m.Y H:i:s strings (DateTime::toString()); completePastBookings selects booked rows by STATUS only and applies past() in PHP.
 */
final class BookingService
{
    public const IMAGE_BASE = '/local/components/belveb/booking.rooms/templates/.default/images';

    /**
     * After a successful commit the service sends OnBelvebBookingCreated
     * (empty module id) with ID (first series element), DATE (Y-m-d), TIME_FROM,
     * TIME_TO, TITLE, ROOM_NAME, ORGANIZER_ID, PARTICIPANT_IDS (without organizer),
     * PEOPLE_TOTAL, REPEAT and CREATED_BY.
     * A listener that throws does not roll the booking back and does not change the result.
     */
    public const EVENT_CREATED = 'OnBelvebBookingCreated';

    private const HORIZON_DAYS = 90;
    private const MAX_RANGE_DAYS = 14;
    private const REFRESH_SECONDS = 10;

    private const MIN_DURATION = 30;

    private const MAX_DURATION = 480;

    private const TITLE_MAX = 255;

    private const DESCRIPTION_MAX = 2000;

    private const GRID_FROM = '08:00';

    private const GRID_TO = '20:00';

    private const GRID_STEP = 10;

    /** @var list<string> */
    private const STAFF_GROUPS = ['employer', 'boss'];

    /** @var array<string, array{0: string, 1: string, 2: string}> */
    private const ICONS = [
        'wifi' => ['icon-wifi.svg', '18.6667', '13.6669'],
        'vcs' => ['icon-video.svg', '17.125', '10.875'],
        'projector' => ['icon-projector.svg', '21.5', '16.5'],
        'screen' => ['icon-screen.svg', '20', '20'],
        'usb_c' => ['icon-usb.svg', '22', '10'],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function screen(string $page, string $roomCode = ''): array
    {
        $now = new \DateTimeImmutable('now');
        $scope = $page === 'my'
            ? ['mine' => true]
            : ['room' => $roomCode, 'date' => $now->setTime(0, 0)];
        $loaded = self::load($scope);
        $viewer = self::viewer();
        $manage = self::canManage($viewer['id']);
        $bookings = array_map(
            static fn (array $row): array => self::present($row, $viewer, $now),
            $loaded['bookings'],
        );

        return [
            'page' => $page,
            'urls' => [
                'rooms' => '/booking/',
                'my' => '/booking/my/',
            ],
            'assets' => self::assets(),
            'filter' => [
                'date' => $now->format('d.m.Y'),
                'timeFrom' => '09:00',
                'timeTo' => '11:00',
                'timeLabel' => '09:00 – 11:00',
                'participants' => 1,
                'floor' => '',
                'type' => '',
            ],
            'filterOptions' => [
                'floors' => self::floors($loaded['rooms']),
                'types' => $loaded['types'],
                'dates' => self::dates($now, 7),
                'participants' => [1, 2, 4, 6, 8, 10],
                'durations' => [30, 60, 90, 120],
            ],
            'rooms' => $loaded['rooms'],
            'bookings' => $bookings,
            'people' => self::people($bookings, $viewer),
            'user' => $viewer + ['canManage' => $manage],
            'rules' => [
                'horizonDays' => self::HORIZON_DAYS,
                'minDuration' => self::MIN_DURATION,
                'maxDuration' => self::MAX_DURATION,
                'cancelBefore' => 0,
                'refreshSeconds' => self::REFRESH_SECONDS,
            ],
            'clock' => [
                'date' => $now->format('d.m.Y'),
                'time' => $now->format('H:i'),
            ],
            'grid' => self::grid(),
        ];
    }

    /**
     * Booked rows of one room for `$days` consecutive dates starting at `$date`, plus the server clock.
     *
     * @return array<string, mixed>
     */
    public static function timeline(string $roomCode, string $date, int $days = 1): array
    {
        $viewer = self::viewer();
        if ($viewer['id'] < 1) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_AUTH_REQUIRED');
        }

        $days = max(1, min(self::MAX_RANGE_DAYS, $days));
        $day = $date !== '' ? self::day($date) : (new \DateTimeImmutable('now'))->setTime(0, 0);
        $end = $day->modify('+' . $days . ' day');
        $loaded = self::load(['room' => $roomCode, 'from' => $day, 'to' => $end]);
        if (self::roomByCode($loaded['rooms'], $roomCode) === null) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_ROOM_NOT_FOUND');
        }

        $now = new \DateTimeImmutable('now');
        $rows = [];
        foreach ($loaded['bookings'] as $booking) {
            if ($booking['room']['code'] !== $roomCode || $booking['status'] !== 'booked') {
                continue;
            }
            $bookingDay = self::day($booking['date']);
            if ($bookingDay >= $day && $bookingDay < $end) {
                $rows[] = self::present($booking, $viewer, $now);
            }
        }

        return [
            'bookings' => $rows,
            'clock' => ['date' => $now->format('d.m.Y'), 'time' => $now->format('H:i')],
        ];
    }

    /**
     * Active meeting rooms for the list page.
     *
     * @return array{
     *     rooms: list<array<string, mixed>>,
     *     filter: array<string, int|string>,
     *     filterOptions: array<string, mixed>,
     *     grid: array{workFrom: string, workTo: string, stepMinutes: int},
     *     clock: array{date: string, time: string}
     * }
     */
    public static function roomList(
        string $date,
        string $timeFrom,
        string $timeTo,
        int $participants,
        string $floor,
        string $type,
    ): array {
        $date = trim($date);
        $timeFrom = trim($timeFrom);
        $timeTo = trim($timeTo);
        $floor = trim($floor);
        $type = trim($type);
        if ($participants < 0) {
            throw new \InvalidArgumentException('participants');
        }
        if ($date !== '') {
            self::day($date);
        }
        if ($timeFrom !== '') {
            self::clock($timeFrom);
        }
        if ($timeTo !== '') {
            self::clock($timeTo);
        }
        if ($date !== '' && $timeFrom !== '' && $timeTo !== '' && self::moment($date, $timeTo) <= self::moment($date, $timeFrom)) {
            throw new \InvalidArgumentException('range');
        }
        if (self::dataClass('BELVEB_BOOKING_ROOMS_IBLOCK_ID') === null) {
            throw new RuntimeException((string) Loc::getMessage('BELVEB_BOOKING_ROOMS_UNAVAILABLE'));
        }

        $now = new \DateTimeImmutable('now');
        $scope = ($date !== '' && $timeFrom !== '' && $timeTo !== '')
            ? ['date' => self::day($date)]
            : [];
        $loaded = self::load($scope);
        $rooms = $loaded['rooms'];
        $floors = self::floors($rooms);
        if ($participants > 0) {
            $rooms = array_values(array_filter(
                $rooms,
                static fn (array $room): bool => $room['capacity'] >= $participants,
            ));
        }
        if ($date !== '' && $timeFrom !== '' && $timeTo !== '') {
            $start = self::moment($date, $timeFrom);
            if ($start < $now) {
                $rooms = [];
            } else {
                $fromMinute = self::minutes($timeFrom);
                $toMinute = self::minutes($timeTo);
                $day = self::day($date);
                $rooms = array_values(array_filter(
                    $rooms,
                    static function (array $room) use ($fromMinute, $toMinute, $day, $loaded): bool {
                        $workFrom = self::minutes($room['grid']['workFrom']);
                        $workTo = self::minutes($room['grid']['workTo']);
                        if ($fromMinute < $workFrom || $toMinute > $workTo) {
                            return false;
                        }

                        return !self::clashes($loaded['bookings'], $room['code'], $day, $fromMinute, $toMinute, []);
                    },
                ));
            }
        }

        return [
            'rooms' => $rooms,
            'filter' => [
                'date' => $date,
                'timeFrom' => $timeFrom,
                'timeTo' => $timeTo,
                'timeLabel' => $timeFrom !== '' && $timeTo !== '' ? $timeFrom . ' – ' . $timeTo : '',
                'participants' => $participants > 0 ? $participants : '',
                'floor' => $floor,
                'type' => $type,
            ],
            'filterOptions' => [
                'floors' => $floors,
                'types' => $loaded['types'],
                'dates' => self::dates($now, 7),
                'participants' => [1, 2, 4, 6, 8, 10],
                'durations' => [30, 60, 90, 120],
            ],
            'grid' => self::grid(),
            'clock' => [
                'date' => $now->format('d.m.Y'),
                'time' => $now->format('H:i'),
            ],
        ];
    }

    public static function allowed(): bool
    {
        return self::viewer()['id'] > 0;
    }

    /**
     * @param list<int|string> $participantIds
     * @return array<string, mixed>
     */
    public static function save(
        string $roomCode,
        string $date,
        string $timeFrom,
        string $timeTo,
        string $title,
        string $description,
        array $participantIds,
        string $repeat,
        int $originId = 0,
    ): array {
        $now = new \DateTimeImmutable('now');
        $day = self::day($date);
        self::clock($timeFrom);
        self::clock($timeTo);
        $fromMinute = self::minutes($timeFrom);
        $toMinute = self::minutes($timeTo);
        if ($toMinute <= $fromMinute) {
            throw new \InvalidArgumentException('range');
        }
        if (!in_array($repeat, ['none', 'daily', 'weekly', 'monthly'], true)) {
            throw new \InvalidArgumentException('repeat');
        }

        $viewer = self::viewer();
        if ($viewer['id'] < 1) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_AUTH_REQUIRED');
        }

        $catalog = self::catalog();
        $room = self::roomByCode($catalog['rooms'], $roomCode);
        if ($room === null) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_ROOM_NOT_FOUND');
        }
        $roomId = (int) ($catalog['roomIds'][$room['code']] ?? 0);
        if ($roomId < 1) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_ROOM_NOT_FOUND');
        }
        $lastDay = $now->modify('+' . self::HORIZON_DAYS . ' days')->setTime(0, 0);
        if ($day > $lastDay) {
            return self::reject('HORIZON', 'BELVEB_BOOKING_HORIZON', ['#DAYS#' => (string) self::HORIZON_DAYS]);
        }

        $length = $toMinute - $fromMinute;
        if ($length < self::MIN_DURATION) {
            return self::reject('DURATION_SHORT', 'BELVEB_BOOKING_DURATION_SHORT', ['#MIN#' => (string) self::MIN_DURATION]);
        }
        if ($length > self::MAX_DURATION) {
            return self::reject('DURATION_LONG', 'BELVEB_BOOKING_DURATION_LONG', ['#MAX#' => (string) self::MAX_DURATION]);
        }

        $origin = null;
        if ($originId > 0) {
            $found = self::bookings($catalog['roomsById'], ['ids' => [$originId]], $catalog['roomIds']);
            $origin = self::bookingById($found, $originId);
            if ($origin === null) {
                return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_NOT_FOUND');
            }
            $clock = ['date' => $now->format('d.m.Y'), 'time' => $now->format('H:i')];
            $manage = self::canManage($viewer['id']);
            if (
                $origin['status'] !== 'booked'
                || self::past($origin, $clock)
                || (!$manage && (int) $origin['organizer']['id'] !== $viewer['id'])
            ) {
                return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_EDIT_DENIED');
            }
        }

        $title = mb_substr(trim($title), 0, self::TITLE_MAX);
        $description = mb_substr(trim($description), 0, self::DESCRIPTION_MAX);
        if ($title === '') {
            return self::reject('TITLE_REQUIRED', 'BELVEB_BOOKING_TITLE_REQUIRED');
        }

        $organizer = $origin['organizer'] ?? $viewer;
        $seats = [$organizer['id'] => $organizer['id']];
        foreach ($participantIds as $participantId) {
            $participantId = (int) $participantId;
            if ($participantId > 0) {
                $seats[$participantId] = $participantId;
            }
        }

        $people = self::participants($participantIds, $organizer, $origin['participants'] ?? []);
        if ($people === null) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_PARTICIPANT_NOT_FOUND');
        }

        $workFrom = self::minutes($room['grid']['workFrom']);
        $workTo = self::minutes($room['grid']['workTo']);
        if ($fromMinute < $workFrom || $toMinute > $workTo) {
            return self::reject('TIME_BUSY', 'BELVEB_BOOKING_TIME_BUSY');
        }

        $dates = $origin !== null || $repeat === 'none' ? [$day] : self::seriesDates($day, $repeat, $lastDay);
        $ignoreIds = $originId > 0 ? [$originId] : [];
        $sourceId = (int) ($origin['sourceId'] ?? 0);
        $until = $dates[array_key_last($dates)];
        $keepRepeat = $origin['repeatRule'] ?? $repeat;
        $keepFrom = isset($origin['repeatFrom']) ? self::day((string) $origin['repeatFrom']) : $day;

        $connection = Application::getConnection();
        $lock = 'belveb_booking_room_' . $roomId;
        if (!$connection->lock($lock, 5)) {
            return self::reject('TIME_BUSY', 'BELVEB_BOOKING_SAVE_FAILED');
        }

        $beforeNotify = null;

        try {
            $rangeEnd = $until->modify('+1 day')->setTime(0, 0);
            $bookings = self::bookings($catalog['roomsById'], [
                'room' => $room['code'],
                'from' => $dates[0],
                'to' => $rangeEnd,
            ], $catalog['roomIds']);
            foreach ($dates as $seriesDay) {
                if (self::pastMoment($seriesDay, $fromMinute, $now)) {
                    return self::reject('PAST_TIME', 'BELVEB_BOOKING_PAST_TIME');
                }
                if (self::clashes($bookings, $room['code'], $seriesDay, $fromMinute, $toMinute, $ignoreIds)) {
                    return self::reject('TIME_BUSY', 'BELVEB_BOOKING_TIME_BUSY');
                }
            }

            $beforeNotify = $originId > 0 ? self::notificationSnapshot($originId) : null;

            $connection->startTransaction();
            try {
                $saved = self::store(
                    $catalog,
                    $origin['id'] ?? 0,
                    $room,
                    $organizer,
                    $people,
                    $dates,
                    $timeFrom,
                    $timeTo,
                    $title,
                    $description,
                    $keepRepeat,
                    $keepFrom,
                    $until,
                    $sourceId,
                );
                $connection->commitTransaction();
            } catch (\Throwable $ex) {
                $connection->rollbackTransaction();
                throw $ex;
            }
        } catch (RuntimeException) {
            return self::reject('SAVE_FAILED', 'BELVEB_BOOKING_SAVE_FAILED');
        } finally {
            $connection->unlock($lock);
        }

        if ($originId > 0 && $beforeNotify !== null) {
            $afterNotify = self::notificationSnapshot($originId);
            if ($afterNotify !== null) {
                BookingIblockEvents::dispatch($beforeNotify, $afterNotify, (int) $viewer['id']);
            }
        }

        if ($originId === 0) {
            self::announceCreated(
                $saved[0],
                $room,
                $organizer,
                $people,
                $title,
                $timeFrom,
                $timeTo,
                $repeat,
                (int) $viewer['id'],
            );
        }

        $rows = [];
        foreach ($saved as $item) {
            $rows[] = self::present([
                'id' => $item['id'],
                'room' => $room,
                'status' => 'booked',
                'participants' => $people,
                'timeFrom' => $timeFrom,
                'timeTo' => $timeTo,
                'date' => $item['date']->format('d.m.Y'),
                'organizer' => $organizer,
                'title' => $title,
                'description' => $description,
                'repeatRule' => $keepRepeat,
                'repeatFrom' => $keepFrom->format('d.m.Y'),
                'sourceId' => $sourceId,
            ], $viewer, $now);
        }

        return [
            'message' => (string) Loc::getMessage('BELVEB_BOOKING_BOOKED', [
                '#FROM#' => $timeFrom,
                '#TO#' => $timeTo,
            ]),
            'booking' => $rows[0],
            'bookings' => $rows,
        ];
    }

    /**
     * @param array{id: int, date: \DateTimeImmutable} $first
     * @param array<string, mixed> $room
     * @param array{id: int, name: string} $organizer
     * @param list<array{id: int, name: string}> $people
     */
    private static function announceCreated(
        array $first,
        array $room,
        array $organizer,
        array $people,
        string $title,
        string $timeFrom,
        string $timeTo,
        string $repeat,
        int $createdBy,
    ): void {
        $organizerId = (int) $organizer['id'];
        $participantIds = [];
        foreach ($people as $person) {
            $id = (int) ($person['id'] ?? 0);
            if ($id > 0 && $id !== $organizerId) {
                $participantIds[$id] = $id;
            }
        }

        try {
            (new Event('', self::EVENT_CREATED, [
                'ID' => $first['id'],
                'DATE' => $first['date']->format('Y-m-d'),
                'TIME_FROM' => $timeFrom,
                'TIME_TO' => $timeTo,
                'TITLE' => $title,
                'ROOM_NAME' => (string) $room['title'],
                'ORGANIZER_ID' => $organizerId,
                'PARTICIPANT_IDS' => array_values($participantIds),
                'PEOPLE_TOTAL' => count($people),
                'REPEAT' => $repeat,
                'CREATED_BY' => $createdBy,
            ]))->send();
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.booking');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function cancel(int $id, int $series = 0): array
    {
        $viewer = self::viewer();
        if ($viewer['id'] < 1) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_CANCEL_DENIED');
        }

        $catalog = self::catalog();
        $found = self::bookings($catalog['roomsById'], ['ids' => [$id]], $catalog['roomIds']);
        $booking = self::bookingById($found, $id);
        $now = new \DateTimeImmutable('now');
        $clock = ['date' => $now->format('d.m.Y'), 'time' => $now->format('H:i')];
        $manage = self::canManage($viewer['id']);
        if (
            $booking === null
            || $booking['status'] !== 'booked'
            || (!$manage && (int) $booking['organizer']['id'] !== $viewer['id'])
            || self::past($booking, $clock)
        ) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_CANCEL_DENIED');
        }

        $ids = [$id];
        if ($series > 0) {
            $root = (int) ($booking['seriesId'] ?? 0) > 0 ? (int) $booking['seriesId'] : (int) $booking['id'];
            foreach (self::bookings($catalog['roomsById'], [
                'series' => $root,
                'room' => $booking['room']['code'],
            ], $catalog['roomIds']) as $row) {
                if ($row['status'] === 'booked' && !self::past($row, $clock)) {
                    $ids[] = (int) $row['id'];
                }
            }
            $ids = array_values(array_unique($ids));
        }

        $beforeNotify = [];
        foreach ($ids as $cancelId) {
            $snapshot = self::notificationSnapshot($cancelId);
            if ($snapshot !== null && ($snapshot['status'] ?? '') === 'booked') {
                $beforeNotify[$cancelId] = $snapshot;
            }
        }

        $connection = Application::getConnection();
        $connection->startTransaction();
        try {
            foreach ($ids as $cancelId) {
                self::markCancelled($cancelId, $viewer['id']);
            }
            $connection->commitTransaction();
        } catch (\Throwable $ex) {
            $connection->rollbackTransaction();
            if ($ex instanceof RuntimeException) {
                return self::reject('SAVE_FAILED', 'BELVEB_BOOKING_SAVE_FAILED');
            }
            throw $ex;
        }

        $actorId = (int) $viewer['id'];
        foreach ($beforeNotify as $cancelId => $snapshot) {
            $afterNotify = self::notificationSnapshot($cancelId);
            if ($afterNotify !== null) {
                BookingIblockEvents::dispatch($snapshot, $afterNotify, $actorId);
            }
        }

        return ['id' => $id, 'ids' => $ids, 'status' => 'cancelled'];
    }

    /**
     * @param array<string, mixed> $booking
     * @param array{date: string, time: string} $clock
     */
    public static function past(array $booking, array $clock): bool
    {
        $day = self::day((string) $booking['date']);
        $today = self::day((string) $clock['date']);
        if ($day < $today) {
            return true;
        }
        if ($day > $today) {
            return false;
        }

        return self::minutes((string) $booking['timeTo']) <= self::minutes((string) $clock['time']);
    }

    /**
     * @param array<string, string> $replace
     * @return array{error: string, message: string}
     */
    private static function reject(string $code, string $phrase, array $replace = []): array
    {
        return [
            'error' => $code,
            'message' => (string) Loc::getMessage($phrase, $replace),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rooms
     * @return array<string, mixed>|null
     */
    private static function roomByCode(array $rooms, string $code): ?array
    {
        foreach ($rooms as $room) {
            if ($room['code'] === $code) {
                return $room;
            }
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $bookings
     * @return array<string, mixed>|null
     */
    private static function bookingById(array $bookings, int $id): ?array
    {
        foreach ($bookings as $booking) {
            if ((int) $booking['id'] === $id) {
                return $booking;
            }
        }

        return null;
    }

    /**
     * @param list<int|string> $ids
     * @param array{id: int, name: string} $organizer
     * @param list<array{id: int, name: string}> $known
     * @return list<array{id: int, name: string}>|null
     */
    private static function participants(array $ids, array $organizer, array $known = []): ?array
    {
        $wanted = [$organizer['id'] => $organizer['id']];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $wanted[$id] = $id;
            }
        }

        $allowed = [$organizer['id'] => $organizer];
        foreach ($known as $person) {
            $personId = (int) $person['id'];
            if ($personId > 0) {
                $allowed[$personId] = $person;
            }
        }

        $missing = [];
        foreach ($wanted as $id) {
            if (!isset($allowed[$id])) {
                $missing[] = $id;
            }
        }
        if ($missing !== []) {
            foreach (self::staff(['@ID' => $missing]) as $id => $person) {
                $allowed[$id] = $person;
            }
        }

        $people = [$organizer];
        foreach ($wanted as $id) {
            if ($id === $organizer['id']) {
                continue;
            }
            if (!isset($allowed[$id])) {
                return null;
            }
            $people[] = $allowed[$id];
        }

        return $people;
    }

    /**
     * @return list<\DateTimeImmutable>
     */
    private static function seriesDates(\DateTimeImmutable $start, string $repeat, \DateTimeImmutable $lastDay): array
    {
        if ($repeat === 'none') {
            return [$start];
        }

        $dates = [];
        $cursor = $start;
        while ($cursor <= $lastDay) {
            $sameWeekday = $cursor->format('N') === $start->format('N');
            $sameMonthDay = $cursor->format('d') === $start->format('d');
            $hits = match ($repeat) {
                'daily' => true,
                'weekly' => $sameWeekday,
                'monthly' => $sameMonthDay,
                default => false,
            };
            if ($hits) {
                $dates[] = $cursor;
            }
            $cursor = $cursor->modify('+1 day');
        }

        return $dates === [] ? [$start] : $dates;
    }

    /**
     * @param list<array<string, mixed>> $bookings
     */
    private static function clashes(
        array $bookings,
        string $roomCode,
        \DateTimeImmutable $day,
        int $fromMinute,
        int $toMinute,
        array $ignoreIds,
    ): bool {
        $date = $day->format('d.m.Y');
        foreach ($bookings as $booking) {
            if (in_array((int) $booking['id'], $ignoreIds, true) || $booking['status'] !== 'booked') {
                continue;
            }
            if ($booking['room']['code'] !== $roomCode || $booking['date'] !== $date) {
                continue;
            }
            $start = self::minutes((string) $booking['timeFrom']);
            $end = self::minutes((string) $booking['timeTo']);
            if ($fromMinute < $end && $toMinute > $start) {
                return true;
            }
        }

        return false;
    }

    private static function pastMoment(\DateTimeImmutable $day, int $fromMinute, \DateTimeImmutable $now): bool
    {
        $today = $now->setTime(0, 0);
        if ($day < $today) {
            return true;
        }
        if ($day > $today) {
            return false;
        }

        return $fromMinute < self::minutes($now->format('H:i'));
    }

    /**
     * @param array{roomIds: array<string, int>} $catalog
     * @param array<string, mixed> $room
     * @param array{id: int, name: string} $organizer
     * @param list<array{id: int, name: string}> $people
     * @param list<\DateTimeImmutable> $dates
     * @return list<array{id: int, date: \DateTimeImmutable}>
     */
    private static function store(
        array $catalog,
        int $originId,
        array $room,
        array $organizer,
        array $people,
        array $dates,
        string $timeFrom,
        string $timeTo,
        string $title,
        string $description,
        string $repeat,
        \DateTimeImmutable $repeatFrom,
        \DateTimeImmutable $repeatUntil,
        int $sourceId,
    ): array {
        $roomIds = $catalog['roomIds'];
        if ($originId > 0) {
            $id = self::write(
                $originId,
                $roomIds,
                $room,
                $organizer,
                $people,
                $dates[0],
                $timeFrom,
                $timeTo,
                $title,
                $description,
                $repeat,
                $repeatFrom,
                null,
                0,
                $sourceId,
            );

            return [['id' => $id, 'date' => $dates[0]]];
        }

        $written = [];
        $seriesRoot = 0;
        $until = $repeat === 'none' ? null : $repeatUntil;
        foreach ($dates as $date) {
            $id = self::write(
                0,
                $roomIds,
                $room,
                $organizer,
                $people,
                $date,
                $timeFrom,
                $timeTo,
                $title,
                $description,
                $repeat,
                $repeatFrom,
                $until,
                $seriesRoot,
                $sourceId,
            );
            if ($seriesRoot === 0) {
                $seriesRoot = $id;
            }
            $written[] = ['id' => $id, 'date' => $date];
        }

        return $written;
    }

    /**
     * @param array<string, int> $roomIds
     * @param array<string, mixed> $room
     * @param array{id: int, name: string} $organizer
     * @param list<array{id: int, name: string}> $people
     */
    private static function write(
        int $id,
        array $roomIds,
        array $room,
        array $organizer,
        array $people,
        \DateTimeImmutable $day,
        string $timeFrom,
        string $timeTo,
        string $title,
        string $description,
        string $repeat,
        \DateTimeImmutable $repeatFrom,
        ?\DateTimeImmutable $repeatUntil,
        int $seriesRoot,
        int $sourceId,
    ): int {
        $class = self::dataClass('BELVEB_BOOKINGS_IBLOCK_ID');
        $roomId = $roomIds[$room['code']] ?? 0;
        if ($class === null || $roomId < 1) {
            throw new RuntimeException('Booking iblock is not installed');
        }

        if ($id > 0) {
            $object = $class::getByPrimary($id, [
                'select' => [
                    'ID', 'NAME', 'DETAIL_TEXT', 'DETAIL_TEXT_TYPE',
                    'ROOM', 'ORGANIZER', 'PARTICIPANTS', 'DATE_FROM', 'DATE_TO',
                    'STATUS', 'REPEAT', 'REPEAT_FROM', 'REPEAT_UNTIL', 'SOURCE',
                ],
            ])->fetchObject();
            if ($object === null) {
                throw new RuntimeException('Booking was not found');
            }
        } else {
            $object = $class::createObject();
            $object->set('ACTIVE', 'Y');
        }

        $object->set('NAME', $title);
        $object->set('DETAIL_TEXT', $description);
        $object->set('DETAIL_TEXT_TYPE', 'text');
        $object->set('ROOM', $roomId);
        $object->set('ORGANIZER', (string) $organizer['id']);
        $object->set('DATE_FROM', self::bitrixDateTime($day, $timeFrom));
        $object->set('DATE_TO', self::bitrixDateTime($day, $timeTo));
        $object->set('STATUS', self::enumId('STATUS', 'booked'));
        self::fillParticipants($object, $people, $organizer['id']);
        if ($id < 1) {
            $object->set('REPEAT', self::enumId('REPEAT', $repeat));
            self::fillSeries($object, $repeat, $repeatFrom, $repeatUntil, $seriesRoot, $sourceId);
        }

        $save = static fn (): \Bitrix\Main\ORM\Data\Result => $object->save();
        $result = $id > 0
            ? BookingIblockEvents::withoutNotifications($save)
            : $save();
        if (!$result->isSuccess()) {
            throw new RuntimeException(implode(', ', $result->getErrorMessages()));
        }

        return (int) $object->getId();
    }

    /**
     * @param list<array{id: int, name: string}> $people
     */
    private static function fillParticipants(object $object, array $people, int $organizerId): void
    {
        if ($object->getId() > 0) {
            $object->fill('PARTICIPANTS');
            $object->removeAll('PARTICIPANTS');
        }
        foreach ($people as $person) {
            if ($person['id'] < 1 || $person['id'] === $organizerId) {
                continue;
            }
            $object->addTo('PARTICIPANTS', (string) $person['id']);
        }
    }

    private static function fillSeries(
        object $object,
        string $repeat,
        \DateTimeImmutable $repeatFrom,
        ?\DateTimeImmutable $repeatUntil,
        int $seriesRoot,
        int $sourceId,
    ): void {
        if ($sourceId > 0) {
            $object->set('SOURCE', $sourceId);
        }
        if ($repeat === 'none') {
            return;
        }

        $object->set('REPEAT_FROM', self::bitrixDate($repeatFrom));
        if ($repeatUntil instanceof \DateTimeImmutable) {
            $object->set('REPEAT_UNTIL', self::bitrixDate($repeatUntil));
        }
        if ($seriesRoot > 0) {
            $object->set('SERIES', $seriesRoot);
        }
    }

    private static function markCancelled(int $id, int $viewerId): void
    {
        $class = self::dataClass('BELVEB_BOOKINGS_IBLOCK_ID');
        if ($class === null) {
            throw new RuntimeException('Booking iblock is not installed');
        }

        $object = $class::getByPrimary($id, [
            'select' => ['ID', 'STATUS', 'CANCELLED_AT', 'CANCELLED_BY'],
        ])->fetchObject();
        if ($object === null) {
            throw new RuntimeException('Booking was not found');
        }

        $object->set('STATUS', self::enumId('STATUS', 'cancelled'));
        $object->set('CANCELLED_AT', (new DateTime())->toString());
        $object->set('CANCELLED_BY', (string) $viewerId);
        $result = BookingIblockEvents::withoutNotifications(static fn (): \Bitrix\Main\ORM\Data\Result => $object->save());
        if (!$result->isSuccess()) {
            throw new RuntimeException(implode(', ', $result->getErrorMessages()));
        }
    }

    public static function iblockReady(): bool
    {
        return self::dataClass('BELVEB_BOOKINGS_IBLOCK_ID') !== null;
    }

    /**
     * Normalized row for {@see BookingIblockEvents} and booking notifications.
     *
     * @return array<string, mixed>|null
     */
    public static function notificationSnapshot(int $id): ?array
    {
        if ($id < 1 || !self::iblockReady()) {
            return null;
        }

        $catalog = self::catalog();
        $found = self::bookings($catalog['roomsById'], ['ids' => [$id]], $catalog['roomIds']);
        $booking = self::bookingById($found, $id);
        if ($booking === null) {
            return null;
        }

        $participantIds = [];
        foreach ($booking['participants'] as $person) {
            $participantIds[] = (int) $person['id'];
        }

        try {
            $date = self::day((string) $booking['date'])->format('Y-m-d');
        } catch (\InvalidArgumentException) {
            return null;
        }

        return [
            'id' => (int) $booking['id'],
            'title' => (string) $booking['title'],
            'description' => (string) $booking['description'],
            'date' => $date,
            'timeFrom' => (string) $booking['timeFrom'],
            'timeTo' => (string) $booking['timeTo'],
            'roomId' => (int) ($catalog['roomIds'][$booking['room']['code']] ?? 0),
            'roomName' => (string) $booking['room']['title'],
            'organizerId' => (int) $booking['organizer']['id'],
            'participantIds' => $participantIds,
            'peopleTotal' => count($booking['participants']),
            'status' => (string) $booking['status'],
        ];
    }

    /**
     * Marks up to $limit past "booked" rows as completed. Uses the same end/past rule as {@see past()}.
     */
    public static function completePastBookings(int $limit): int
    {
        if ($limit < 1 || !self::iblockReady()) {
            return 0;
        }

        $class = self::dataClass('BELVEB_BOOKINGS_IBLOCK_ID');
        if ($class === null) {
            return 0;
        }

        $bookedId = self::enumId('STATUS', 'booked');
        $enums = self::enums();
        $now = new \DateTimeImmutable('now');
        $clock = ['date' => $now->format('d.m.Y'), 'time' => $now->format('H:i')];
        $completed = 0;
        $lastId = 0;
        $fetchSize = min(500, $limit);

        while ($completed < $limit) {
            $collection = $class::getList([
                'filter' => [
                    '=ACTIVE' => 'Y',
                    '=STATUS.VALUE' => $bookedId,
                    '>ID' => $lastId,
                ],
                'select' => ['ID', 'DATE_FROM', 'DATE_TO', 'STATUS'],
                'order' => ['ID' => 'ASC'],
                'limit' => $fetchSize,
            ])->fetchCollection();
            $batch = [];
            $scanned = 0;
            foreach ($collection as $element) {
                $scanned++;
                $id = (int) $element->getId();
                $lastId = $id;
                $from = self::splitDateTime(self::scalar($element, 'DATE_FROM'));
                $to = self::splitDateTime(self::scalar($element, 'DATE_TO'));
                if ($from === null || $to === null) {
                    continue;
                }
                $row = ['date' => $from[0], 'timeTo' => $to[1]];
                if (!self::past($row, $clock)) {
                    continue;
                }
                $batch[] = $id;
            }
            if ($scanned === 0) {
                break;
            }
            if ($batch !== []) {
                try {
                    $completed += self::markCompletedBatch($batch, $bookedId, $enums, $limit - $completed);
                } catch (\Throwable $exception) {
                    AddMessage2Log($exception->getMessage(), 'belveb.booking');
                }
            }
            if ($scanned < $fetchSize) {
                break;
            }
        }

        return $completed;
    }

    /**
     * @param list<int> $ids
     * @param array{xml: array<int, string>, id: array<string, array<string, int>>} $enums
     */
    private static function markCompletedBatch(array $ids, int $bookedId, array $enums, int $limit): int
    {
        if ($limit < 1 || $ids === []) {
            return 0;
        }

        $class = self::dataClass('BELVEB_BOOKINGS_IBLOCK_ID');
        if ($class === null) {
            return 0;
        }

        $completedId = self::enumId('STATUS', 'completed');

        return BookingIblockEvents::withoutNotifications(static function () use ($class, $ids, $bookedId, $enums, $completedId, $limit): int {
            $done = 0;
            foreach ($ids as $id) {
                if ($done >= $limit) {
                    break;
                }
                try {
                    $object = $class::getByPrimary($id, ['select' => ['ID', 'STATUS']])->fetchObject();
                    if ($object === null) {
                        continue;
                    }
                    $statusId = (int) self::scalar($object, 'STATUS');
                    if (($enums['xml'][$statusId] ?? '') !== 'booked') {
                        continue;
                    }
                    if ($statusId !== $bookedId) {
                        continue;
                    }
                    $object->set('STATUS', $completedId);
                    $result = $object->save();
                    if ($result->isSuccess()) {
                        $done++;
                    }
                } catch (\Throwable $exception) {
                    AddMessage2Log($exception->getMessage(), 'belveb.booking');
                }
            }

            return $done;
        });
    }

    /**
     * @return array{rooms: list<array<string, mixed>>, roomIds: array<string, int>, roomsById: array<int, array<string, mixed>>, types: list<array{xmlId: string, name: string}>}
     */
    private static function catalog(): array
    {
        $amenities = self::amenities();
        $types = self::types();
        $rooms = [];
        $roomIds = [];
        $roomsById = [];
        $class = self::dataClass('BELVEB_BOOKING_ROOMS_IBLOCK_ID');
        if ($class !== null) {
            $collection = $class::getList([
                'filter' => ['=ACTIVE' => 'Y'],
                'select' => [
                    'ID', 'NAME', 'CODE', 'SORT', 'PREVIEW_PICTURE',
                    'LABEL', 'FLOOR', 'CAPACITY', 'TYPE', 'AMENITIES', 'WORK_FROM', 'WORK_TO', 'SLOT_STEP',
                ],
                'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
            ])->fetchCollection();
            foreach ($collection as $element) {
                $room = self::roomFrom($element, $amenities);
                if ($room === null) {
                    continue;
                }
                $rooms[] = $room;
                $roomIds[$room['code']] = (int) $element->getId();
                $roomsById[(int) $element->getId()] = $room;
            }
        }

        return [
            'rooms' => $rooms,
            'roomIds' => $roomIds,
            'roomsById' => $roomsById,
            'types' => $types,
        ];
    }

    /**
     * Bookings where the current user is organizer or participant, start day in [$from, $to).
     * Cancelled rows are omitted.
     *
     * @return list<array{date: string, title: string}>
     */
    public static function mineBetween(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        if ($to <= $from || self::viewer()['id'] < 1) {
            return [];
        }

        $rows = [];
        foreach (self::load([
            'mine' => true,
            'from' => $from->setTime(0, 0),
            'to' => $to->setTime(0, 0),
        ])['bookings'] as $booking) {
            if (!in_array($booking['status'] ?? '', ['booked', 'completed'], true)) {
                continue;
            }
            $title = trim((string) ($booking['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            try {
                $date = self::day((string) $booking['date'])->format('Y-m-d');
            } catch (\InvalidArgumentException) {
                continue;
            }
            $rows[] = ['date' => $date, 'title' => $title];
        }

        return $rows;
    }

    /**
     * @param array{mine?: bool, room?: string, date?: \DateTimeImmutable, from?: \DateTimeImmutable, to?: \DateTimeImmutable, ids?: list<int>, series?: int} $scope
     * @return array{rooms: list<array<string, mixed>>, roomIds: array<string, int>, roomsById: array<int, array<string, mixed>>, bookings: list<array<string, mixed>>, types: list<array{xmlId: string, name: string}>}
     */
    private static function load(array $scope = []): array
    {
        $catalog = self::catalog();
        $roomsById = $catalog['roomsById'];
        if (!empty($scope['room'])) {
            $roomId = $catalog['roomIds'][$scope['room']] ?? 0;
            $roomsById = ($roomId > 0 && isset($catalog['roomsById'][$roomId]))
                ? [$roomId => $catalog['roomsById'][$roomId]]
                : [];
        }
        if ($roomsById === [] && (!empty($scope['room']) || !empty($scope['ids']))) {
            $bookings = [];
        } elseif (!empty($scope['mine'])) {
            $rooms = $roomsById === [] ? $catalog['roomsById'] : $roomsById;
            $bookings = self::dedupeBookingsById(array_merge(
                self::bookings($rooms, $scope + ['statuses' => ['booked']], $catalog['roomIds']),
                self::bookings(
                    $rooms,
                    $scope + ['statuses' => ['completed', 'cancelled'], 'order' => 'DESC'],
                    $catalog['roomIds'],
                ),
            ));
        } else {
            $bookings = self::bookings($roomsById === [] ? $catalog['roomsById'] : $roomsById, $scope, $catalog['roomIds']);
        }

        return $catalog + ['bookings' => $bookings];
    }

    /**
     * @param list<array<string, mixed>> $bookings
     * @return list<array<string, mixed>>
     */
    private static function dedupeBookingsById(array $bookings): array
    {
        $seen = [];
        $unique = [];
        foreach ($bookings as $booking) {
            $id = (int) ($booking['id'] ?? 0);
            if ($id > 0 && isset($seen[$id])) {
                continue;
            }
            if ($id > 0) {
                $seen[$id] = true;
            }
            $unique[] = $booking;
        }

        return $unique;
    }

    /**
     * @param array{mine?: bool, room?: string, date?: \DateTimeImmutable, from?: \DateTimeImmutable, to?: \DateTimeImmutable, ids?: list<int>, series?: int} $scope
     * @param array<string, int> $roomIds
     * @return array<string, mixed>
     */
    private static function bookingFilter(array $scope, array $roomIds): array
    {
        $filter = ['=ACTIVE' => 'Y'];
        if (!empty($scope['ids'])) {
            $ids = [];
            foreach ($scope['ids'] as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
            $filter['@ID'] = $ids === [] ? [0] : $ids;

            return $filter;
        }
        if (!empty($scope['mine'])) {
            $userId = (string) self::viewer()['id'];
            $filter[] = [
                'LOGIC' => 'OR',
                ['=ORGANIZER.VALUE' => $userId],
                ['=PARTICIPANTS.VALUE' => $userId],
            ];
        }
        if (!empty($scope['series'])) {
            $root = (int) $scope['series'];
            $filter[] = [
                'LOGIC' => 'OR',
                ['=ID' => $root],
                ['=SERIES.VALUE' => $root],
            ];
        }
        if (!empty($scope['room']) && isset($roomIds[$scope['room']])) {
            $filter['=ROOM.VALUE'] = $roomIds[$scope['room']];
        }
        if (!empty($scope['statuses']) && is_array($scope['statuses'])) {
            $statusIds = [];
            foreach ($scope['statuses'] as $status) {
                $enumId = self::enumId('STATUS', (string) $status);
                if ($enumId > 0) {
                    $statusIds[] = $enumId;
                }
            }
            if ($statusIds !== []) {
                $filter[count($statusIds) === 1 ? '=STATUS.VALUE' : '@STATUS.VALUE'] = count($statusIds) === 1
                    ? $statusIds[0]
                    : $statusIds;
            }
        }

        return $filter;
    }

    /**
     * @param array<string, mixed> $row
     * @param array{mine?: bool, room?: string, date?: \DateTimeImmutable, from?: \DateTimeImmutable, to?: \DateTimeImmutable, ids?: list<int>, series?: int} $scope
     */
    private static function onDates(array $row, array $scope): bool
    {
        $from = $scope['from'] ?? $scope['date'] ?? null;
        $to = $scope['to'] ?? null;
        if ($to === null && isset($scope['date']) && $scope['date'] instanceof \DateTimeImmutable) {
            $to = $scope['date']->modify('+1 day');
        }
        if (!($from instanceof \DateTimeImmutable) && !($to instanceof \DateTimeImmutable)) {
            return true;
        }
        $day = self::day($row['date']);
        if ($from instanceof \DateTimeImmutable && $day < $from->setTime(0, 0)) {
            return false;
        }
        if ($to instanceof \DateTimeImmutable && $day >= $to->setTime(0, 0)) {
            return false;
        }

        return true;
    }

    /**
     * @param array<string, array{name: string, icon: string, width: string, height: string}> $amenities
     * @return array<string, mixed>|null
     */
    private static function roomFrom(object $element, array $amenities): ?array
    {
        $code = trim((string) $element->getCode());
        $capacity = (int) self::scalar($element, 'CAPACITY');
        $floor = (int) self::scalar($element, 'FLOOR');
        if ($code === '' || $capacity < 1 || $floor < 1) {
            return null;
        }

        $tags = [];
        foreach (self::scalars($element, 'AMENITIES') as $xmlId) {
            if (isset($amenities[$xmlId])) {
                $tags[] = $amenities[$xmlId];
            }
        }
        $picture = (int) $element->getPreviewPicture();
        $file = $picture > 0 ? \CFile::GetFileArray($picture) : false;
        $step = (int) self::scalar($element, 'SLOT_STEP');
        $workFrom = self::hhmm(self::scalar($element, 'WORK_FROM'), self::GRID_FROM);
        $workTo = self::hhmm(self::scalar($element, 'WORK_TO'), self::GRID_TO);
        if (self::minutes($workTo) <= self::minutes($workFrom)) {
            $workFrom = self::GRID_FROM;
            $workTo = self::GRID_TO;
        }

        return [
            'code' => $code,
            'label' => self::scalar($element, 'LABEL'),
            'title' => (string) $element->getName(),
            'image' => is_array($file) ? (string) ($file['SRC'] ?? '') : '',
            'imageWidth' => is_array($file) ? (int) ($file['WIDTH'] ?? 0) : 0,
            'imageHeight' => is_array($file) ? (int) ($file['HEIGHT'] ?? 0) : 0,
            'capacity' => $capacity,
            'capacityLabel' => (string) Loc::getMessage('BELVEB_BOOKING_CAPACITY', ['#COUNT#' => (string) $capacity]),
            'floor' => $floor,
            'floorLabel' => (string) Loc::getMessage('BELVEB_BOOKING_FLOOR_LABEL', ['#FLOOR#' => (string) $floor]),
            'type' => self::scalar($element, 'TYPE'),
            'amenities' => $tags,
            'detailUrl' => '/booking/' . $code . '/',
            'grid' => [
                'workFrom' => $workFrom,
                'workTo' => $workTo,
                'stepMinutes' => $step > 0 ? $step : self::GRID_STEP,
            ],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $roomsById
     * @param array{mine?: bool, room?: string, date?: \DateTimeImmutable, from?: \DateTimeImmutable, to?: \DateTimeImmutable, ids?: list<int>, series?: int} $scope
     * @param array<string, int> $roomIds
     * @return list<array<string, mixed>>
     */
    private static function bookings(array $roomsById, array $scope, array $roomIds): array
    {
        $class = self::dataClass('BELVEB_BOOKINGS_IBLOCK_ID');
        if ($class === null || $roomsById === []) {
            return [];
        }

        $enums = self::enums();
        $order = !empty($scope['order']) && strtoupper((string) $scope['order']) === 'DESC'
            ? ['ID' => 'DESC']
            : ['ID' => 'ASC'];
        $collection = $class::getList([
            'filter' => self::bookingFilter($scope, $roomIds),
            'select' => [
                'ID', 'NAME', 'DETAIL_TEXT',
                'ROOM', 'ORGANIZER', 'PARTICIPANTS', 'DATE_FROM', 'DATE_TO',
                'STATUS', 'REPEAT', 'REPEAT_FROM', 'SOURCE', 'SERIES',
            ],
            'order' => $order,
        ])->fetchCollection();

        $userIds = [];
        $elements = [];
        foreach ($collection as $element) {
            $elements[] = $element;
            $userIds[] = (int) self::scalar($element, 'ORGANIZER');
            foreach (self::scalars($element, 'PARTICIPANTS') as $participantId) {
                $userIds[] = (int) $participantId;
            }
        }
        $users = self::users($userIds);

        $bookings = [];
        foreach ($elements as $element) {
            $row = self::bookingFrom($element, $roomsById, $users, $enums);
            if ($row !== null && self::onDates($row, $scope)) {
                $bookings[] = $row;
            }
        }

        return $bookings;
    }

    /**
     * @param array<int, array<string, mixed>> $roomsById
     * @param array<int, array{id: int, name: string}> $users
     * @param array{xml: array<int, string>} $enums
     * @return array<string, mixed>|null
     */
    private static function bookingFrom(object $element, array $roomsById, array $users, array $enums): ?array
    {
        $room = $roomsById[(int) self::scalar($element, 'ROOM')] ?? null;
        $from = self::splitDateTime(self::scalar($element, 'DATE_FROM'));
        $to = self::splitDateTime(self::scalar($element, 'DATE_TO'));
        $status = $enums['xml'][(int) self::scalar($element, 'STATUS')] ?? '';
        $repeat = $enums['xml'][(int) self::scalar($element, 'REPEAT')] ?? 'none';
        $title = trim((string) $element->getName());
        $organizerId = (int) self::scalar($element, 'ORGANIZER');
        $organizer = $users[$organizerId] ?? null;
        if ($organizer === null && $organizerId > 0) {
            $unknown = (string) Loc::getMessage('BELVEB_BOOKING_UNKNOWN_USER');
            $organizer = [
                'id' => $organizerId,
                'name' => $unknown,
                'avatar' => Avatar::unnamed($organizerId, $unknown, 36),
            ];
        }
        if ($room === null || $from === null || $to === null || $title === '' || $organizer === null) {
            return null;
        }
        if (!in_array($status, ['booked', 'completed', 'cancelled'], true)) {
            return null;
        }
        if (!in_array($repeat, ['none', 'daily', 'weekly', 'monthly'], true)) {
            $repeat = 'none';
        }
        try {
            self::day($from[0]);
            self::clock($from[1]);
            self::clock($to[1]);
        } catch (\InvalidArgumentException) {
            return null;
        }

        $people = [$organizer];
        foreach (self::scalars($element, 'PARTICIPANTS') as $participantId) {
            $participantId = (int) $participantId;
            $person = $users[$participantId] ?? null;
            if ($person === null && $participantId > 0 && $participantId !== $organizer['id']) {
                $unknown = (string) Loc::getMessage('BELVEB_BOOKING_UNKNOWN_USER');
                $person = [
                    'id' => $participantId,
                    'name' => $unknown,
                    'avatar' => Avatar::unnamed($participantId, $unknown, 36),
                ];
            }
            if ($person !== null && $person['id'] !== $organizer['id']) {
                $people[] = $person;
            }
        }
        $repeatFrom = self::splitDateTime(self::scalar($element, 'REPEAT_FROM'));

        return [
            'id' => (int) $element->getId(),
            'room' => $room,
            'status' => $status,
            'participants' => $people,
            'timeFrom' => $from[1],
            'timeTo' => $to[1],
            'date' => $from[0],
            'organizer' => $organizer,
            'title' => $title,
            'description' => trim((string) $element->getDetailText()),
            'repeatRule' => $repeat,
            'repeatFrom' => $repeatFrom[0] ?? $from[0],
            'sourceId' => (int) self::scalar($element, 'SOURCE'),
            'seriesId' => (int) self::scalar($element, 'SERIES'),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array{id: int, name: string} $viewer
     * @return array<string, mixed>
     */
    private static function present(array $row, array $viewer, \DateTimeImmutable $now): array
    {
        $manage = self::canManage($viewer['id']);
        $owns = (int) $row['organizer']['id'] === $viewer['id'];
        $involved = self::involved($row, $viewer, $manage);
        $people = $involved ? $row['participants'] : [];
        $description = $involved ? $row['description'] : '';
        $repeatRule = $involved ? (string) $row['repeatRule'] : 'none';
        $repeatFrom = $involved ? (string) $row['repeatFrom'] : (string) $row['date'];
        $clock = ['date' => $now->format('d.m.Y'), 'time' => $now->format('H:i')];

        return [
            'id' => $row['id'],
            'room' => $row['room'],
            'status' => $row['status'],
            'participantsCount' => $involved ? count($row['participants']) : 0,
            'participantsLabel' => $involved ? self::countLabel(count($row['participants'])) : '',
            'timeLabel' => $row['timeFrom'] . ' – ' . $row['timeTo'],
            'timeFrom' => $row['timeFrom'],
            'timeTo' => $row['timeTo'],
            'date' => $row['date'],
            'dateLabel' => $row['date'],
            'organizer' => $row['organizer'],
            'title' => $row['title'],
            'description' => $description,
            'repeatLabel' => self::repeatLabel($repeatRule, $repeatFrom),
            'repeat' => [
                'rule' => $repeatRule,
                'from' => $repeatFrom,
                'label' => self::repeatLabel($repeatRule, $repeatFrom),
            ],
            'participants' => $people,
            'canCancel' => $row['status'] === 'booked' && ($owns || $manage) && !self::past($row, $clock),
            'sourceId' => $row['sourceId'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $bookings
     * @param array{id: int, name: string} $viewer
     * @return list<array{id: int, name: string}>
     */
    private static function people(array $bookings, array $viewer): array
    {
        $rows = [];
        if ($viewer['id'] > 0) {
            $rows[$viewer['id']] = $viewer;
        }
        foreach ($bookings as $booking) {
            $rows[(int) $booking['organizer']['id']] = $booking['organizer'];
            foreach ($booking['participants'] as $person) {
                $rows[(int) $person['id']] = $person;
            }
        }

        return array_values($rows);
    }

    /**
     * @return array{id: int, name: string}
     */
    private static function viewer(): array
    {
        $id = (int) CurrentUser::get()->getId();
        if ($id < 1) {
            return ['id' => 0, 'name' => ''];
        }
        if (self::staff(['=ID' => $id]) === [] && !self::canManage($id)) {
            return ['id' => 0, 'name' => ''];
        }

        return self::users([$id])[$id] ?? ['id' => 0, 'name' => ''];
    }

    /**
     * @param array<string, mixed> $row
     * @param array{id: int, name: string} $viewer
     */
    private static function involved(array $row, array $viewer, bool $manage): bool
    {
        if ($manage || (int) $row['organizer']['id'] === $viewer['id']) {
            return true;
        }
        foreach ($row['participants'] as $person) {
            if ((int) $person['id'] === $viewer['id']) {
                return true;
            }
        }

        return false;
    }

    private static function canManage(int $userId): bool
    {
        if ($userId < 1 || !defined('BELVEB_BOOKINGS_IBLOCK_ID') || !Loader::includeModule('iblock')) {
            return false;
        }
        $iblockId = (int) BELVEB_BOOKINGS_IBLOCK_ID;
        if ($iblockId < 1) {
            return false;
        }

        $permission = (string) \CIBlock::GetPermission($iblockId);

        return $permission === 'W' || $permission === 'X';
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{id: int, name: string}>
     */
    private static function users(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $rows = UserTable::getList([
            'filter' => ['@ID' => $ids],
            'select' => Avatar::select(),
        ])->fetchAll();
        $views = [];
        foreach (Avatar::viewMany($rows, 36) as $view) {
            $views[$view['id']] = $view;
        }
        $users = [];
        foreach ($rows as $row) {
            $id = (int) $row['ID'];
            $name = self::personName($row);
            $users[$id] = [
                'id' => $id,
                'name' => $name,
                'avatar' => $views[$id] ?? Avatar::unnamed($id, $name, 36),
            ];
        }

        return $users;
    }

    /**
     * Active employees and bosses, at most 100, surname then given name.
     * A typed query uses the same FIND filter as the user admin list.
     *
     * @return list<array{id: int, name: string}>
     */
    public static function searchPeople(string $query): array
    {
        if (self::viewer()['id'] < 1) {
            return [];
        }

        return Search::find($query);
    }

    /**
     * @param array<int|string, mixed> $extra
     * @return array<int, array{id: int, name: string}>
     */
    private static function staff(array $extra = [], int $limit = 0): array
    {
        $filter = [
            '=ACTIVE' => 'Y',
            '@GROUPS.GROUP.STRING_ID' => self::STAFF_GROUPS,
        ];
        foreach ($extra as $key => $value) {
            if (is_int($key)) {
                $filter[] = $value;
            } else {
                $filter[$key] = $value;
            }
        }

        $query = [
            'filter' => $filter,
            'select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN'],
            'order' => ['LAST_NAME' => 'ASC', 'NAME' => 'ASC'],
            'data_doubling' => false,
        ];
        if ($limit > 0) {
            $query['limit'] = $limit;
        }

        $people = [];
        foreach (UserTable::getList($query)->fetchAll() as $row) {
            $id = (int) $row['ID'];
            $people[$id] = ['id' => $id, 'name' => self::personName($row)];
        }

        return $people;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function personName(array $row): string
    {
        $name = trim((string) ($row['LAST_NAME'] ?? '') . ' ' . (string) ($row['NAME'] ?? ''));
        if ($name === '') {
            return (string) ($row['LOGIN'] ?? '');
        }

        return $name;
    }

    /**
     * @return array<string, array{name: string, icon: string, width: string, height: string}>
     */
    private static function amenities(): array
    {
        $rows = AmenityTable::getList([
            'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
            'select' => ['UF_XML_ID', 'UF_NAME', 'UF_ICON'],
        ]);
        $amenities = [];
        while ($row = $rows->fetch()) {
            $xmlId = (string) $row['UF_XML_ID'];
            $fileId = (int) ($row['UF_ICON'] ?? 0);
            $path = $fileId > 0 ? (string) \CFile::GetPath($fileId) : '';
            $known = self::ICONS[$xmlId] ?? null;
            if ($path === '' && $known !== null) {
                $amenities[$xmlId] = [
                    'name' => (string) $row['UF_NAME'],
                    'icon' => self::IMAGE_BASE . '/' . $known[0],
                    'width' => $known[1],
                    'height' => $known[2],
                ];
                continue;
            }
            $amenities[$xmlId] = [
                'name' => (string) $row['UF_NAME'],
                'icon' => $path,
                'width' => '20',
                'height' => '20',
            ];
        }

        return $amenities;
    }

    /**
     * @return list<array{xmlId: string, name: string}>
     */
    private static function types(): array
    {
        $rows = RoomTypeTable::getList([
            'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
            'select' => ['UF_XML_ID', 'UF_NAME'],
        ]);
        $types = [];
        while ($row = $rows->fetch()) {
            $types[] = [
                'xmlId' => (string) $row['UF_XML_ID'],
                'name' => (string) $row['UF_NAME'],
            ];
        }

        return $types;
    }

    /**
     * @param list<array<string, mixed>> $rooms
     * @return list<int>
     */
    private static function floors(array $rooms): array
    {
        $floors = [];
        foreach ($rooms as $room) {
            $floor = (int) $room['floor'];
            if ($floor > 0) {
                $floors[$floor] = $floor;
            }
        }
        $floors = array_values($floors);
        sort($floors);

        return $floors;
    }

    /**
     * @return list<string>
     */
    private static function dates(\DateTimeImmutable $today, int $count): array
    {
        $dates = [];
        for ($offset = 0; $offset < $count; $offset++) {
            $dates[] = $today->modify('+' . $offset . ' day')->format('d.m.Y');
        }

        return $dates;
    }

    /**
     * @return array{workFrom: string, workTo: string, stepMinutes: int}
     */
    private static function grid(): array
    {
        return [
            'workFrom' => self::GRID_FROM,
            'workTo' => self::GRID_TO,
            'stepMinutes' => self::GRID_STEP,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function assets(): array
    {
        $base = self::IMAGE_BASE;

        return [
            'calendar' => $base . '/icon-calendar.svg',
            'time' => $base . '/icon-time.svg',
            'people' => $base . '/icon-people.svg',
            'person' => $base . '/icon-person.svg',
            'building' => $base . '/icon-building.svg',
            'search' => $base . '/icon-search.svg',
            'chevron' => $base . '/icon-chevron.svg',
            'chevronSm' => $base . '/icon-chevron-sm.svg',
        ];
    }

    private static function countLabel(int $count): string
    {
        $mod10 = $count % 10;
        $mod100 = $count % 100;
        if ($mod10 === 1 && $mod100 !== 11) {
            $word = (string) Loc::getMessage('BELVEB_BOOKING_PEOPLE_ONE');
        } elseif ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            $word = (string) Loc::getMessage('BELVEB_BOOKING_PEOPLE_FEW');
        } else {
            $word = (string) Loc::getMessage('BELVEB_BOOKING_PEOPLE_MANY');
        }

        return $count . ' ' . $word;
    }

    private static function repeatLabel(string $rule, string $date): string
    {
        $replace = ['#DATE#' => $date];

        return match ($rule) {
            'daily' => (string) Loc::getMessage('BELVEB_BOOKING_REPEAT_DAILY_FROM', $replace),
            'weekly' => (string) Loc::getMessage('BELVEB_BOOKING_REPEAT_WEEKLY_FROM', $replace),
            'monthly' => (string) Loc::getMessage('BELVEB_BOOKING_REPEAT_MONTHLY_FROM', $replace),
            default => (string) Loc::getMessage('BELVEB_BOOKING_REPEAT_NONE'),
        };
    }

    /**
     * @return array{xml: array<int, string>, id: array<string, array<string, int>>}
     */
    private static function enums(): array
    {
        $iblockId = defined('BELVEB_BOOKINGS_IBLOCK_ID') ? (int) BELVEB_BOOKINGS_IBLOCK_ID : 0;
        $xml = [];
        $id = [];
        if ($iblockId < 1) {
            return ['xml' => $xml, 'id' => $id];
        }

        $rows = PropertyEnumerationTable::getList([
            'select' => ['ID', 'XML_ID', 'CODE' => 'PROPERTY.CODE'],
            'filter' => ['=PROPERTY.IBLOCK_ID' => $iblockId],
        ])->fetchAll();
        foreach ($rows as $row) {
            $enumId = (int) $row['ID'];
            $xmlId = (string) $row['XML_ID'];
            $code = (string) $row['CODE'];
            $xml[$enumId] = $xmlId;
            $id[$code][$xmlId] = $enumId;
        }

        return ['xml' => $xml, 'id' => $id];
    }

    private static function enumId(string $property, string $xmlId): int
    {
        $id = self::enums()['id'][$property][$xmlId] ?? 0;
        if ($id < 1) {
            throw new RuntimeException($property . ' ' . $xmlId . ' is not installed');
        }

        return $id;
    }

    /**
     * @return class-string|null
     */
    private static function dataClass(string $constant): ?string
    {
        if (!defined($constant) || (int) constant($constant) < 1 || !Loader::includeModule('iblock')) {
            return null;
        }

        $class = Iblock::wakeUp((int) constant($constant))->getEntityDataClass();

        return is_string($class) && $class !== '' ? $class : null;
    }

    private static function bitrixDateTime(\DateTimeImmutable $day, string $time): string
    {
        $php = \DateTime::createFromImmutable($day->setTime(...array_map('intval', explode(':', $time))));

        return DateTime::createFromPhp($php)->toString();
    }

    private static function bitrixDate(\DateTimeImmutable $day): string
    {
        return Date::createFromPhp(\DateTime::createFromImmutable($day))->toString();
    }

    private static function day(string $value): \DateTimeImmutable
    {
        $parsed = \DateTimeImmutable::createFromFormat('!d.m.Y', $value)
            ?: \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        $failed = !$parsed instanceof \DateTimeImmutable
            || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0));
        if ($failed) {
            throw new \InvalidArgumentException('date');
        }

        return $parsed;
    }

    private static function clock(string $value): void
    {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value)) {
            throw new \InvalidArgumentException('time');
        }
    }

    private static function hhmm(string $value, string $fallback): string
    {
        if (preg_match('/^(\d{2}:\d{2})/', trim($value), $match) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $match[1])) {
            return $match[1];
        }

        return $fallback;
    }

    private static function minutes(string $value): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $value));

        return $hour * 60 + $minute;
    }

    private static function moment(string $date, string $time): \DateTimeImmutable
    {
        return self::day($date)->setTime(...array_map('intval', explode(':', $time)));
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private static function splitDateTime(string $value): ?array
    {
        $value = trim($value);
        if (preg_match('/^(\d{2}\.\d{2}\.\d{4})(?:\s+(\d{2}:\d{2}))?/', $value, $match)) {
            return [$match[1], $match[2] ?? '00:00'];
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:[T\s](\d{2}:\d{2}))?/', $value, $match)) {
            $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $match[1]);

            return $day instanceof \DateTimeImmutable ? [$day->format('d.m.Y'), $match[2] ?? '00:00'] : null;
        }

        return null;
    }

    private static function scalar(object $element, string $field): string
    {
        $value = self::plain($element->get($field));
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d.m.Y H:i');
        }
        if ($value instanceof DateTime || $value instanceof Date) {
            return $value->format('d.m.Y H:i');
        }
        if ($value === null) {
            return '';
        }

        return trim((string) $value);
    }

    /**
     * Property rows are ValueStorage objects. getValue() lives on EntityObject::__call, so method_exists misses it.
     *
     * @return list<string>
     */
    private static function scalars(object $element, string $field): array
    {
        $value = $element->get($field);
        if ($value === null) {
            return [];
        }
        if (!is_iterable($value)) {
            $one = self::scalar($element, $field);

            return $one === '' ? [] : [$one];
        }

        $rows = [];
        foreach ($value as $item) {
            $inner = self::plain($item);
            if ($inner === null) {
                continue;
            }
            $text = trim((string) $inner);
            if ($text !== '') {
                $rows[] = $text;
            }
        }

        return $rows;
    }

    private static function plain(mixed $value): mixed
    {
        if ($value instanceof ValueStorage) {
            return $value->getValue();
        }
        if (is_object($value) && method_exists($value, 'getValue')) {
            return $value->getValue();
        }
        if (is_object($value)
            && !($value instanceof \DateTimeInterface)
            && !($value instanceof DateTime)
            && !($value instanceof Date)) {
            return $value->getValue();
        }

        return $value;
    }
}
