<?php

namespace Belveb\Booking;

use Bitrix\Iblock\Iblock;
use Bitrix\Iblock\ORM\ValueStorage;
use Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Active meeting rooms for the list page.
 *
 * shortcut: loads every booked row of the matched rooms, add a date filter when the table is large.
 */
final class RoomListService
{
    private const GRID_FROM = '08:00';

    private const GRID_TO = '20:00';

    private const GRID_STEP = 10;

    /**
     * @return array{
     *     rooms: list<array<string, mixed>>,
     *     filter: array<string, int|string>,
     *     filterOptions: array<string, mixed>,
     *     grid: array{workFrom: string, workTo: string, stepMinutes: int},
     *     clock: array{date: string, time: string}
     * }
     */
    public static function collect(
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
        self::check($date, $timeFrom, $timeTo);

        $now = new \DateTimeImmutable('now');
        $rooms = self::rooms();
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
                $rooms = array_values(array_filter(
                    $rooms,
                    static fn (array $room): bool => $fromMinute >= $room['workFrom'] && $toMinute <= $room['workTo'],
                ));
                $busy = self::busyRoomIds(array_column($rooms, 'id'), $start, self::moment($date, $timeTo));
                $rooms = array_values(array_filter(
                    $rooms,
                    static fn (array $room): bool => !isset($busy[$room['id']]),
                ));
            }
        }

        $cards = [];
        foreach ($rooms as $room) {
            unset($room['id'], $room['workFrom'], $room['workTo']);
            $cards[] = $room;
        }

        return [
            'rooms' => $cards,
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
                'types' => self::types(),
                'dates' => self::dates($now),
                'participants' => [1, 2, 4, 6, 8, 10],
                'durations' => [30, 60, 90, 120],
            ],
            'grid' => [
                'workFrom' => self::GRID_FROM,
                'workTo' => self::GRID_TO,
                'stepMinutes' => self::GRID_STEP,
            ],
            'clock' => [
                'date' => $now->format('d.m.Y'),
                'time' => $now->format('H:i'),
            ],
        ];
    }

    private static function check(string $date, string $timeFrom, string $timeTo): void
    {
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
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rooms(): array
    {
        $class = self::dataClass('BELVEB_BOOKING_ROOMS_IBLOCK_ID');
        $amenities = self::amenities();
        $collection = $class::getList([
            'filter' => ['=ACTIVE' => 'Y'],
            'select' => ['ID', 'NAME', 'CODE', 'SORT', 'PREVIEW_PICTURE', 'LABEL', 'FLOOR', 'CAPACITY', 'TYPE', 'AMENITIES', 'WORK_FROM', 'WORK_TO'],
            'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
        ])->fetchCollection();

        $rooms = [];
        foreach ($collection as $element) {
            $code = trim((string) $element->getCode());
            $capacity = (int) self::scalar($element, 'CAPACITY');
            $floor = (int) self::scalar($element, 'FLOOR');
            if ($code === '' || $capacity < 1 || $floor < 1) {
                continue;
            }
            $picture = (int) $element->getPreviewPicture();
            $workFrom = self::minutes(self::hhmm(self::scalar($element, 'WORK_FROM'), self::GRID_FROM));
            $workTo = self::minutes(self::hhmm(self::scalar($element, 'WORK_TO'), self::GRID_TO));
            if ($workTo <= $workFrom) {
                $workFrom = self::minutes(self::GRID_FROM);
                $workTo = self::minutes(self::GRID_TO);
            }
            $tags = [];
            foreach (self::scalars($element, 'AMENITIES') as $xmlId) {
                if (isset($amenities[$xmlId])) {
                    $tags[] = $amenities[$xmlId];
                }
            }
            $rooms[] = [
                'id' => (int) $element->getId(),
                'code' => $code,
                'label' => self::scalar($element, 'LABEL'),
                'title' => (string) $element->getName(),
                'image' => $picture > 0 ? (string) \CFile::GetPath($picture) : '',
                'capacity' => $capacity,
                'capacityLabel' => (string) Loc::getMessage('BELVEB_BOOKING_CAPACITY', ['#COUNT#' => (string) $capacity]),
                'floor' => $floor,
                'floorLabel' => (string) Loc::getMessage('BELVEB_BOOKING_FLOOR_LABEL', ['#FLOOR#' => (string) $floor]),
                'workFrom' => $workFrom,
                'workTo' => $workTo,
                'type' => self::scalar($element, 'TYPE'),
                'amenities' => $tags,
                'detailUrl' => '/booking/' . $code . '/',
            ];
        }

        return $rooms;
    }

    /**
     * @param list<int> $roomIds
     * @return array<int, true>
     */
    private static function busyRoomIds(array $roomIds, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        $roomIds = array_values(array_filter($roomIds, static fn (int $id): bool => $id > 0));
        if ($roomIds === []) {
            return [];
        }

        $class = self::dataClass('BELVEB_BOOKINGS_IBLOCK_ID');
        $statusId = self::bookedStatusId();
        $collection = $class::getList([
            'filter' => [
                '=ACTIVE' => 'Y',
                '=STATUS.VALUE' => $statusId,
                '=ROOM.VALUE' => $roomIds,
            ],
            'select' => ['ID', 'ROOM', 'DATE_FROM', 'DATE_TO'],
        ])->fetchCollection();

        $busy = [];
        foreach ($collection as $element) {
            $from = self::instant(self::scalar($element, 'DATE_FROM'));
            $to = self::instant(self::scalar($element, 'DATE_TO'));
            $roomId = (int) self::scalar($element, 'ROOM');
            if ($from === null || $to === null || $roomId < 1) {
                continue;
            }
            if ($from < $end && $to > $start) {
                $busy[$roomId] = true;
            }
        }

        return $busy;
    }

    private static function bookedStatusId(): int
    {
        $iblockId = (int) constant('BELVEB_BOOKINGS_IBLOCK_ID');
        $row = PropertyEnumerationTable::getList([
            'filter' => [
                '=PROPERTY.IBLOCK_ID' => $iblockId,
                '=PROPERTY.CODE' => 'STATUS',
                '=XML_ID' => 'booked',
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        $id = is_array($row) ? (int) $row['ID'] : 0;
        if ($id < 1) {
            throw new RuntimeException((string) Loc::getMessage('BELVEB_BOOKING_ROOMS_UNAVAILABLE'));
        }

        return $id;
    }

    /**
     * @return array<string, array{name: string, icon: string}>
     */
    private static function amenities(): array
    {
        $rows = AmenityTable::getList([
            'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
            'select' => ['UF_XML_ID', 'UF_NAME', 'UF_ICON'],
        ]);
        $amenities = [];
        while ($row = $rows->fetch()) {
            $fileId = (int) ($row['UF_ICON'] ?? 0);
            $amenities[(string) $row['UF_XML_ID']] = [
                'name' => (string) $row['UF_NAME'],
                'icon' => $fileId > 0 ? (string) \CFile::GetPath($fileId) : '',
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
    private static function dates(\DateTimeImmutable $today): array
    {
        $dates = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $dates[] = $today->modify('+' . $offset . ' day')->format('d.m.Y');
        }

        return $dates;
    }

    /**
     * @return class-string
     */
    private static function dataClass(string $constant): string
    {
        if (!defined($constant) || (int) constant($constant) < 1 || !Loader::includeModule('iblock')) {
            throw new RuntimeException((string) Loc::getMessage('BELVEB_BOOKING_ROOMS_UNAVAILABLE'));
        }

        $class = Iblock::wakeUp((int) constant($constant))->getEntityDataClass();
        if (!is_string($class) || $class === '') {
            throw new RuntimeException((string) Loc::getMessage('BELVEB_BOOKING_ROOMS_UNAVAILABLE'));
        }

        return $class;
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

    private static function instant(string $value): ?\DateTimeImmutable
    {
        $value = trim($value);
        foreach (['d.m.Y H:i:s', 'd.m.Y H:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i'] as $format) {
            $parsed = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            $failed = !$parsed instanceof \DateTimeImmutable
                || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0));
            if (!$failed) {
                return $parsed;
            }
        }

        return null;
    }

    private static function scalar(object $element, string $field): string
    {
        $value = self::plain($element->get($field));
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d.m.Y H:i:s');
        }
        if ($value instanceof DateTime || $value instanceof Date) {
            return $value->format('d.m.Y H:i:s');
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
