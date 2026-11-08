<?php

namespace Belveb\Booking;

use Bitrix\Iblock\Iblock;
use Bitrix\Iblock\ORM\ValueStorage;
use Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;
use Bitrix\Main\UserUtils;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Rooms and bookings for the room page and the my-bookings page.
 *
 * shortcut: loads every booking element, page the query when the iblock is large.
 */
final class BookingService
{
    public const IMAGE_BASE = '/local/components/belveb/booking.rooms/templates/.default/images';

    private const HORIZON_DAYS = 90;

    private const MIN_DURATION = 30;

    private const MAX_DURATION = 480;

    private const GRID_FROM = '08:00';

    private const GRID_TO = '20:00';

    private const GRID_STEP = 10;

    private const PEOPLE_LIMIT = 100;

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
    public static function screen(string $page): array
    {
        $now = new \DateTimeImmutable('now');
        $loaded = self::load();
        $viewer = self::viewer();
        $manage = self::canManage($viewer['id']);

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
            'bookings' => array_map(
                static fn (array $row): array => self::present($row, $viewer, $now),
                $loaded['bookings'],
            ),
            'people' => self::people($loaded['bookings'], $viewer),
            'user' => $viewer + ['canManage' => $manage],
            'rules' => [
                'horizonDays' => self::HORIZON_DAYS,
                'minDuration' => self::MIN_DURATION,
                'maxDuration' => self::MAX_DURATION,
                'cancelBefore' => 0,
            ],
            'clock' => [
                'date' => $now->format('d.m.Y'),
                'time' => $now->format('H:i'),
            ],
            'grid' => self::grid(),
        ];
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

        $loaded = self::load();
        $room = self::roomByCode($loaded['rooms'], $roomCode);
        if ($room === null) {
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

        $origin = $originId > 0 ? self::bookingById($loaded['bookings'], $originId) : null;
        if ($originId > 0 && $origin === null) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_NOT_FOUND');
        }
        $manage = self::canManage($viewer['id']);
        if ($origin !== null && !$manage && (int) $origin['organizer']['id'] !== $viewer['id']) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_EDIT_DENIED');
        }

        $people = self::participants($participantIds, $viewer);
        if ($people === null) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_PARTICIPANT_NOT_FOUND');
        }
        $title = trim($title);
        if ($title === '') {
            return self::reject('TITLE_REQUIRED', 'BELVEB_BOOKING_TITLE_REQUIRED');
        }
        if (count($people) > (int) $room['capacity']) {
            return self::reject('CAPACITY_EXCEEDED', 'BELVEB_BOOKING_CAPACITY_EXCEEDED');
        }

        $workFrom = self::minutes($room['grid']['workFrom']);
        $workTo = self::minutes($room['grid']['workTo']);
        if ($fromMinute < $workFrom || $toMinute > $workTo) {
            return self::reject('TIME_BUSY', 'BELVEB_BOOKING_TIME_BUSY');
        }

        $dates = $repeat === 'none' ? [$day] : self::seriesDates($day, $repeat, $lastDay);
        $root = $origin === null ? 0 : ((int) ($origin['seriesId'] ?? 0) > 0 ? (int) $origin['seriesId'] : (int) $origin['id']);
        $ignoreIds = self::seriesIds($loaded['bookings'], $room['code'], $root, (int) ($origin['id'] ?? 0));
        foreach ($dates as $seriesDay) {
            if (self::pastMoment($seriesDay, $fromMinute, $now)) {
                return self::reject('PAST_TIME', 'BELVEB_BOOKING_PAST_TIME');
            }
            if (self::clashes($loaded['bookings'], $room['code'], $seriesDay, $fromMinute, $toMinute, $ignoreIds)) {
                return self::reject('TIME_BUSY', 'BELVEB_BOOKING_TIME_BUSY');
            }
        }

        $organizer = $origin['organizer'] ?? $viewer;
        $sourceId = (int) ($origin['sourceId'] ?? 0);
        $until = $dates[array_key_last($dates)];
        try {
            $saved = self::store(
                $loaded,
                $origin['id'] ?? 0,
                $root,
                $room,
                $organizer,
                $people,
                $dates,
                $timeFrom,
                $timeTo,
                $title,
                trim($description),
                $repeat,
                $day,
                $until,
                $sourceId,
            );
        } catch (RuntimeException) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_SAVE_FAILED');
        }

        $bookings = [];
        foreach ($saved as $item) {
            $bookings[] = self::present([
                'id' => $item['id'],
                'room' => $room,
                'status' => 'booked',
                'participants' => $people,
                'timeFrom' => $timeFrom,
                'timeTo' => $timeTo,
                'date' => $item['date']->format('d.m.Y'),
                'organizer' => $organizer,
                'title' => $title,
                'description' => trim($description),
                'repeatRule' => $repeat,
                'repeatFrom' => $day->format('d.m.Y'),
                'sourceId' => $sourceId,
            ], $viewer, $now);
        }

        return [
            'message' => (string) Loc::getMessage('BELVEB_BOOKING_BOOKED', [
                '#FROM#' => $timeFrom,
                '#TO#' => $timeTo,
            ]),
            'booking' => $bookings[0],
            'bookings' => $bookings,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function cancel(int $id): array
    {
        $viewer = self::viewer();
        $loaded = self::load();
        $booking = self::bookingById($loaded['bookings'], $id);
        $now = new \DateTimeImmutable('now');
        if (
            $booking === null
            || $booking['status'] !== 'booked'
            || (int) $booking['organizer']['id'] !== $viewer['id']
            || self::past($booking, ['date' => $now->format('d.m.Y'), 'time' => $now->format('H:i')])
        ) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_CANCEL_DENIED');
        }

        try {
            self::markCancelled($id, $viewer['id']);
        } catch (RuntimeException) {
            return self::reject('ACCESS_DENIED', 'BELVEB_BOOKING_SAVE_FAILED');
        }

        return ['id' => $id, 'status' => 'cancelled'];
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
     * @param array{id: int, name: string} $viewer
     * @return list<array{id: int, name: string}>|null
     */
    private static function participants(array $ids, array $viewer): ?array
    {
        $wanted = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $wanted[$id] = $id;
            }
        }
        if ($wanted === []) {
            return [$viewer];
        }

        $known = self::users(array_values($wanted));
        $people = [];
        foreach ($wanted as $id) {
            if (!isset($known[$id])) {
                return null;
            }
            $people[] = $known[$id];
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
     * Ids of the booking being edited and the other days of its series.
     *
     * @param list<array<string, mixed>> $bookings
     * @return list<int>
     */
    private static function seriesIds(array $bookings, string $roomCode, int $root, int $originId): array
    {
        $ids = $originId > 0 ? [$originId] : [];
        if ($root < 1) {
            return $ids;
        }
        foreach ($bookings as $booking) {
            if ($booking['room']['code'] !== $roomCode) {
                continue;
            }
            if ((int) $booking['id'] === $root || (int) ($booking['seriesId'] ?? 0) === $root) {
                $ids[] = (int) $booking['id'];
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param array{rooms: list<array<string, mixed>>, roomIds: array<string, int>, bookings: list<array<string, mixed>>, types: list<array{xmlId: string, name: string}>} $loaded
     * @param array<string, mixed> $room
     * @param array{id: int, name: string} $organizer
     * @param list<array{id: int, name: string}> $people
     * @param list<\DateTimeImmutable> $dates
     * @return list<array{id: int, date: \DateTimeImmutable}>
     */
    private static function store(
        array $loaded,
        int $originId,
        int $root,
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
        $roomIds = $loaded['roomIds'];
        $until = $repeat === 'none' ? null : $repeatUntil;
        if ($originId > 0) {
            $written = [];
            $seriesRoot = $root > 0 ? $root : $originId;
            foreach ($dates as $date) {
                $siblingId = $date->format('d.m.Y') === $repeatFrom->format('d.m.Y')
                    ? $originId
                    : self::siblingId($loaded['bookings'], $room['code'], $seriesRoot, $date);
                $id = self::write(
                    $siblingId,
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
                    $siblingId > 0 ? 0 : $seriesRoot,
                    $sourceId,
                );
                $written[] = ['id' => $id, 'date' => $date];
            }

            return $written;
        }

        $written = [];
        $seriesRoot = 0;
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
     * @param list<array<string, mixed>> $bookings
     */
    private static function siblingId(array $bookings, string $roomCode, int $root, \DateTimeImmutable $day): int
    {
        $date = $day->format('d.m.Y');
        foreach ($bookings as $booking) {
            if ($booking['status'] !== 'booked' || $booking['room']['code'] !== $roomCode || $booking['date'] !== $date) {
                continue;
            }
            if ((int) $booking['id'] === $root || (int) ($booking['seriesId'] ?? 0) === $root) {
                return (int) $booking['id'];
            }
        }

        return 0;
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
        $object->set('REPEAT', self::enumId('REPEAT', $repeat));
        self::fillParticipants($object, $people, $organizer['id']);
        self::fillSeries($object, $repeat, $repeatFrom, $repeatUntil, $seriesRoot, $sourceId, $id === 0);

        $result = $object->save();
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
        bool $creating,
    ): void {
        if ($sourceId > 0) {
            $object->set('SOURCE', $sourceId);
        }
        if ($repeat === 'none') {
            if (!$creating) {
                self::clearValue($object, 'REPEAT_FROM');
                self::clearValue($object, 'REPEAT_UNTIL');
                self::clearValue($object, 'SERIES');
            }

            return;
        }

        $object->set('REPEAT_FROM', self::bitrixDate($repeatFrom));
        if ($repeatUntil instanceof \DateTimeImmutable) {
            $object->set('REPEAT_UNTIL', self::bitrixDate($repeatUntil));
        }
        if ($creating && $seriesRoot > 0) {
            $object->set('SERIES', $seriesRoot);
        }
    }

    private static function clearValue(object $object, string $field): void
    {
        $current = $object->get($field);
        if (is_object($current) && method_exists($current, 'setValue')) {
            $current->setValue(false);

            return;
        }

        $object->set($field, false);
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
        $result = $object->save();
        if (!$result->isSuccess()) {
            throw new RuntimeException(implode(', ', $result->getErrorMessages()));
        }
    }

    /**
     * @return array{rooms: list<array<string, mixed>>, roomIds: array<string, int>, bookings: list<array<string, mixed>>, types: list<array{xmlId: string, name: string}>}
     */
    private static function load(): array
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
            'bookings' => self::bookings($roomsById),
            'types' => $types,
        ];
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
            'image' => $picture > 0 ? (string) \CFile::GetPath($picture) : '',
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
     * @return list<array<string, mixed>>
     */
    private static function bookings(array $roomsById): array
    {
        $class = self::dataClass('BELVEB_BOOKINGS_IBLOCK_ID');
        if ($class === null || $roomsById === []) {
            return [];
        }

        $enums = self::enums();
        $collection = $class::getList([
            'filter' => ['=ACTIVE' => 'Y'],
            'select' => [
                'ID', 'NAME', 'DETAIL_TEXT',
                'ROOM', 'ORGANIZER', 'PARTICIPANTS', 'DATE_FROM', 'DATE_TO',
                'STATUS', 'REPEAT', 'REPEAT_FROM', 'SOURCE', 'SERIES',
            ],
            'order' => ['ID' => 'ASC'],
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
            if ($row !== null) {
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
        $organizer = $users[(int) self::scalar($element, 'ORGANIZER')] ?? null;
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
            $person = $users[(int) $participantId] ?? null;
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
        $people = $row['participants'];
        $clock = ['date' => $now->format('d.m.Y'), 'time' => $now->format('H:i')];
        $owns = (int) $row['organizer']['id'] === $viewer['id'];

        return [
            'id' => $row['id'],
            'room' => $row['room'],
            'status' => $row['status'],
            'participantsCount' => count($people),
            'participantsLabel' => self::countLabel(count($people)),
            'timeLabel' => $row['timeFrom'] . ' – ' . $row['timeTo'],
            'timeFrom' => $row['timeFrom'],
            'timeTo' => $row['timeTo'],
            'date' => $row['date'],
            'dateLabel' => $row['date'],
            'organizer' => $row['organizer'],
            'title' => $row['title'],
            'description' => $row['description'],
            'repeatLabel' => self::repeatLabel((string) $row['repeatRule'], (string) $row['repeatFrom']),
            'repeat' => [
                'rule' => $row['repeatRule'],
                'from' => $row['repeatFrom'],
                'label' => self::repeatLabel((string) $row['repeatRule'], (string) $row['repeatFrom']),
            ],
            'participants' => $people,
            'canCancel' => $row['status'] === 'booked' && $owns && !self::past($row, $clock),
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

        return self::users([$id])[$id] ?? ['id' => 0, 'name' => ''];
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
            'select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN'],
        ])->fetchAll();
        $users = [];
        foreach ($rows as $row) {
            $id = (int) $row['ID'];
            $users[$id] = ['id' => $id, 'name' => self::personName($row)];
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
        $query = mb_substr(trim($query), 0, self::PEOPLE_LIMIT);
        $filter = [
            '=ACTIVE' => 'Y',
            '@GROUPS.GROUP.STRING_ID' => self::STAFF_GROUPS,
        ];
        if ($query !== '') {
            $search = UserUtils::getAdminSearchFilter(['FIND' => $query]);
            if ($search === []) {
                return [];
            }
            $filter[] = $search;
        }

        $rows = UserTable::getList([
            'filter' => $filter,
            'select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN'],
            'order' => ['LAST_NAME' => 'ASC', 'NAME' => 'ASC'],
            'limit' => self::PEOPLE_LIMIT,
            'data_doubling' => false,
        ])->fetchAll();
        $people = [];
        foreach ($rows as $row) {
            $people[] = ['id' => (int) $row['ID'], 'name' => self::personName($row)];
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
        if ($value instanceof ValueStorage || (is_object($value) && method_exists($value, 'getValue'))) {
            return $value->getValue();
        }

        return $value;
    }
}
