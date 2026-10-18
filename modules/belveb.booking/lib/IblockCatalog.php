<?php

namespace Belveb\Booking;

use Belveb\Booking\Domain\Amenity;
use Belveb\Booking\Domain\Booking;
use Belveb\Booking\Domain\CalendarDate;
use Belveb\Booking\Domain\Clock;
use Belveb\Booking\Domain\Grid;
use Belveb\Booking\Domain\MinuteOfDay;
use Belveb\Booking\Domain\Nobody;
use Belveb\Booking\Domain\ParticipantList;
use Belveb\Booking\Domain\Person;
use Belveb\Booking\Domain\Room;
use Belveb\Booking\Domain\RoomFilter;
use Belveb\Booking\Domain\SeriesRule;
use Belveb\Booking\Domain\SystemClock;
use Belveb\Booking\Domain\Timeline;
use Belveb\Booking\Domain\TimeRange;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Iblock\Iblock;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\ORM\ValueStorage;
use Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Event;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;
use RuntimeException;

/**
 * Rooms, bookings and employees stored in the module iblocks.
 *
 * shortcut: loads every booking element, page the query when the iblock is large.
 */
final class IblockCatalog
{
    private const MODULE = 'belveb.booking';

    /** @var array<string, array{0: string, 1: string, 2: string}> */
    private const ICONS = [
        'wifi' => ['icon-wifi.svg', '18.6667', '13.6669'],
        'vcs' => ['icon-video.svg', '17.125', '10.875'],
        'projector' => ['icon-projector.svg', '21.5', '16.5'],
        'screen' => ['icon-screen.svg', '20', '20'],
        'usb_c' => ['icon-usb.svg', '22', '10'],
    ];

    private Clock $clock;

    private bool $loaded = false;

    /** @var list<Room> */
    private array $rooms = [];

    /** @var array<string, int> */
    private array $roomIds = [];

    /** @var array<int, Room> */
    private array $roomsById = [];

    /** @var list<Booking> */
    private array $bookings = [];

    /** @var array<int, Person> */
    private array $users = [];

    /** @var array<string, Amenity> */
    private array $amenities = [];

    /** @var list<array{xmlId: string, name: string}> */
    private array $types = [];

    /** @var array<string, array<string, int>> */
    private array $enumIds = [];

    /** @var array<int, string> */
    private array $enumXml = [];

    public function __construct(private string $imageBase)
    {
        $this->clock = new SystemClock();
    }

    public function clock(): Clock
    {
        return $this->clock;
    }

    public function imageBase(): string
    {
        return $this->imageBase;
    }

    public function viewer(): Person
    {
        $id = (int) CurrentUser::get()->getId();
        if ($id < 1) {
            return new Nobody();
        }

        try {
            return $this->person($id);
        } catch (\InvalidArgumentException) {
            return new Nobody();
        }
    }

    /**
     * @return array{id: int, name: string, canManage: bool}
     */
    public function viewerCard(): array
    {
        $card = $this->viewer()->view();
        $card['canManage'] = $this->canManage();

        return $card;
    }

    public function canManage(): bool
    {
        if (!$this->viewer()->known()) {
            return false;
        }

        $iblockId = $this->iblockId('bookings');
        if ($iblockId < 1 || !Loader::includeModule('iblock')) {
            return false;
        }

        $permission = (string) \CIBlock::GetPermission($iblockId);

        return $permission === 'W' || $permission === 'X';
    }

    /**
     * @return array{horizonDays: int, minDuration: int, maxDuration: int, cancelBefore: int}
     */
    public function rules(): array
    {
        return [
            'horizonDays' => $this->positiveInt('horizon_days', 90),
            'minDuration' => $this->positiveInt('min_duration', 30),
            'maxDuration' => $this->positiveInt('max_duration', 480),
            'cancelBefore' => max(0, $this->optionInt('cancel_before', 0)),
        ];
    }

    public function horizonDays(): int
    {
        return $this->rules()['horizonDays'];
    }

    public function minDuration(): int
    {
        return $this->rules()['minDuration'];
    }

    public function maxDuration(): int
    {
        return $this->rules()['maxDuration'];
    }

    public function cancelBefore(): int
    {
        return $this->rules()['cancelBefore'];
    }

    /**
     * @return array{workFrom: string, workTo: string, stepMinutes: int}
     */
    public function defaultGrid(): array
    {
        return [
            'workFrom' => $this->optionTime('work_from', '08:00'),
            'workTo' => $this->optionTime('work_to', '20:00'),
            'stepMinutes' => $this->positiveInt('slot_step', 10),
        ];
    }

    /**
     * @return list<Person>
     */
    public function people(): array
    {
        $this->load();
        $rows = [];
        $viewer = $this->viewer();
        if ($viewer->known()) {
            $rows[$viewer->id()] = $viewer;
        }
        foreach ($this->bookings as $booking) {
            $rows[$booking->organizer()->id()] = $booking->organizer();
            foreach ($booking->participants()->view() as $person) {
                $found = $this->users[(int) $person['id']] ?? null;
                if ($found instanceof Person) {
                    $rows[$found->id()] = $found;
                }
            }
        }

        return array_values($rows);
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function searchUsers(string $query): array
    {
        $needle = trim($query);
        if ($needle === '' || !Loader::includeModule('main')) {
            return [];
        }

        $rows = UserTable::getList([
            'filter' => [
                '=ACTIVE' => 'Y',
                [
                    'LOGIC' => 'OR',
                    ['%NAME' => $needle],
                    ['%LAST_NAME' => $needle],
                    ['%LOGIN' => $needle],
                ],
            ],
            'select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN'],
            'order' => ['LAST_NAME' => 'ASC', 'NAME' => 'ASC'],
            'limit' => 20,
        ])->fetchAll();

        $people = [];
        foreach ($rows as $row) {
            $people[] = $this->personFromRow($row)->view();
        }

        return $people;
    }

    /**
     * @return list<Room>
     */
    public function rooms(): array
    {
        $this->load();

        return $this->rooms;
    }

    /**
     * @return list<int>
     */
    public function floors(): array
    {
        $floors = [];
        foreach ($this->rooms() as $room) {
            $floors[$room->floor()] = $room->floor();
        }
        $floors = array_values($floors);
        sort($floors);

        return $floors;
    }

    /**
     * @return list<array{xmlId: string, name: string}>
     */
    public function typeOptions(): array
    {
        $this->load();

        return $this->types;
    }

    /**
     * @return list<Booking>
     */
    public function bookings(): array
    {
        $this->load();

        return $this->bookings;
    }

    public function room(string $code): Room
    {
        foreach ($this->rooms() as $room) {
            if ($room->code() === $code) {
                return $room;
            }
        }

        throw new \InvalidArgumentException('Unknown room');
    }

    public function hasRoom(string $code): bool
    {
        foreach ($this->rooms() as $room) {
            if ($room->code() === $code) {
                return true;
            }
        }

        return false;
    }

    public function defaultFilter(): RoomFilter
    {
        return new RoomFilter(
            $this->clock->date(),
            new TimeRange(new MinuteOfDay('09:00'), new MinuteOfDay('11:00')),
            1,
            '',
            '',
        );
    }

    public function timeline(Room $room, CalendarDate $day, int $ignoreId = 0): Timeline
    {
        $rows = [];
        foreach ($this->bookings() as $booking) {
            if ($booking->room()->code() === $room->code()) {
                $rows[] = $booking;
            }
        }

        return new Timeline($room->grid(), $rows, $this->viewer(), $day, $this->clock, $ignoreId);
    }

    /**
     * @return array<string, mixed>
     */
    public function present(Booking $booking): array
    {
        return $booking->view($this->viewer(), $this->clock, $this->canManage(), $this->cancelBefore());
    }

    public function person(int $id): Person
    {
        if (isset($this->users[$id])) {
            return $this->users[$id];
        }

        $row = UserTable::getList([
            'filter' => ['=ID' => $id],
            'select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            throw new \InvalidArgumentException('Unknown person');
        }

        $person = $this->personFromRow($row);
        $this->users[$person->id()] = $person;

        return $person;
    }

    public function insert(Booking $booking, int $seriesRoot = 0, ?CalendarDate $repeatUntil = null): Booking
    {
        $id = $this->write(0, $booking, $seriesRoot, $repeatUntil);
        $saved = $this->copy($booking, $id);
        $this->notify('OnBookingAdd', $saved);
        $this->loaded = false;

        return $saved;
    }

    public function update(Booking $booking): Booking
    {
        $this->write($booking->id(), $booking, 0, null);
        $this->notify('OnBookingUpdate', $booking);
        $this->loaded = false;

        return $booking;
    }

    public function cancel(Booking $booking): void
    {
        $class = $this->dataClass('bookings');
        $iblockId = $this->iblockId('bookings');
        if ($class === null || $iblockId < 1) {
            throw new RuntimeException('Booking iblock is not installed');
        }

        $object = $class::getByPrimary($booking->id(), [
            'select' => ['ID', 'STATUS', 'CANCELLED_AT', 'CANCELLED_BY'],
        ])->fetchObject();
        if ($object === null) {
            throw new RuntimeException('Booking was not found');
        }

        $object->set('STATUS', $this->enumId('bookings', 'STATUS', 'cancelled'));
        $object->set('CANCELLED_AT', (new DateTime())->toString());
        $object->set('CANCELLED_BY', (string) $this->viewer()->id());
        $result = $object->save();
        if (!$result->isSuccess()) {
            throw new RuntimeException(implode(', ', $result->getErrorMessages()));
        }

        $this->notify('OnBookingCancel', $booking, 'cancelled');
        $this->loaded = false;
    }

    private function notify(string $name, Booking $booking, string $status = ''): void
    {
        (new Event(self::MODULE, $name, [
            'id' => $booking->id(),
            'roomCode' => $booking->room()->code(),
            'organizerId' => $booking->organizer()->id(),
            'date' => $booking->date()->text(),
            'timeFrom' => $booking->range()->start()->text(),
            'timeTo' => $booking->range()->end()->text(),
            'status' => $status !== '' ? $status : $booking->status(),
        ]))->send();
    }

    private function write(int $id, Booking $booking, int $seriesRoot, ?CalendarDate $repeatUntil): int
    {
        $class = $this->dataClass('bookings');
        if ($class === null) {
            throw new RuntimeException('Booking iblock is not installed');
        }

        $roomId = $this->roomIds[$booking->room()->code()] ?? 0;
        if ($roomId < 1) {
            throw new RuntimeException('Room was not found');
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

        $object->set('NAME', $booking->title());
        $object->set('DETAIL_TEXT', $booking->description());
        $object->set('DETAIL_TEXT_TYPE', 'text');
        $object->set('ROOM', $roomId);
        $object->set('ORGANIZER', (string) $booking->organizer()->id());
        $object->set('DATE_FROM', $this->dateTime($booking->date(), $booking->range()->start()));
        $object->set('DATE_TO', $this->dateTime($booking->date(), $booking->range()->end()));
        $object->set('STATUS', $this->enumId('bookings', 'STATUS', $booking->status()));
        $object->set('REPEAT', $this->enumId('bookings', 'REPEAT', $booking->series()->rule()));
        $this->fillParticipants($object, $booking);
        $this->fillSeries($object, $booking, $seriesRoot, $repeatUntil, $id === 0);

        $result = $object->save();
        if (!$result->isSuccess()) {
            throw new RuntimeException(implode(', ', $result->getErrorMessages()));
        }

        return (int) $object->getId();
    }

    private function fillParticipants(object $object, Booking $booking): void
    {
        if ($object->getId() > 0) {
            $object->fill('PARTICIPANTS');
            $object->removeAll('PARTICIPANTS');
        }
        foreach ($booking->participants()->view() as $person) {
            $participantId = (int) $person['id'];
            if ($participantId < 1 || $participantId === $booking->organizer()->id()) {
                continue;
            }
            $object->addTo('PARTICIPANTS', (string) $participantId);
        }
    }

    private function fillSeries(
        object $object,
        Booking $booking,
        int $seriesRoot,
        ?CalendarDate $repeatUntil,
        bool $creating,
    ): void {
        if ($booking->sourceId() > 0) {
            $object->set('SOURCE', $booking->sourceId());
        }

        $rule = $booking->series()->rule();
        if ($rule === 'none') {
            if (!$creating) {
                $this->clearValue($object, 'REPEAT_FROM');
                $this->clearValue($object, 'REPEAT_UNTIL');
                $this->clearValue($object, 'SERIES');
            }

            return;
        }

        $object->set('REPEAT_FROM', $this->date($booking->series()->from()));
        if ($repeatUntil instanceof CalendarDate) {
            $object->set('REPEAT_UNTIL', $this->date($repeatUntil));
        }
        if ($creating && $seriesRoot > 0) {
            $object->set('SERIES', $seriesRoot);
        }
    }

    private function clearValue(object $object, string $field): void
    {
        $current = $object->get($field);
        if (is_object($current) && method_exists($current, 'setValue')) {
            $current->setValue(false);

            return;
        }

        $object->set($field, false);
    }

    private function copy(Booking $booking, int $id): Booking
    {
        return new Booking(
            $id,
            $booking->room(),
            $booking->organizer(),
            $booking->date(),
            $booking->range(),
            $booking->title(),
            $booking->description(),
            $booking->participants(),
            $booking->status(),
            $booking->series(),
            $booking->sourceId(),
        );
    }

    private function load(): void
    {
        if ($this->loaded) {
            return;
        }
        $this->loaded = true;
        $this->rooms = [];
        $this->roomIds = [];
        $this->roomsById = [];
        $this->bookings = [];
        $this->amenities = [];
        $this->types = [];

        if (!Loader::includeModule('iblock')) {
            return;
        }

        $this->loadDictionaries();
        $this->loadRooms();
        $this->loadBookings();
    }

    private function loadDictionaries(): void
    {
        if (!Loader::includeModule('highloadblock')) {
            return;
        }

        foreach ($this->hlRows('BelvebBookingRoomType') as $row) {
            $this->types[] = [
                'xmlId' => (string) $row['UF_XML_ID'],
                'name' => (string) $row['UF_NAME'],
            ];
        }
        foreach ($this->hlRows('BelvebBookingAmenity') as $row) {
            $xmlId = (string) $row['UF_XML_ID'];
            $this->amenities[$xmlId] = $this->amenity($xmlId, (string) $row['UF_NAME'], (int) ($row['UF_ICON'] ?? 0));
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function hlRows(string $name): array
    {
        $block = HighloadBlockTable::getList([
            'filter' => ['=NAME' => $name],
            'limit' => 1,
        ])->fetch();
        if (!is_array($block)) {
            return [];
        }

        $class = HighloadBlockTable::compileEntity($block)->getDataClass();

        return $class::getList([
            'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
        ])->fetchAll();
    }

    private function amenity(string $xmlId, string $name, int $fileId): Amenity
    {
        $known = self::ICONS[$xmlId] ?? null;
        $path = $fileId > 0 ? (string) \CFile::GetPath($fileId) : '';
        if ($path === '' && $known !== null) {
            return new Amenity($name, $this->imageBase . '/' . $known[0], $known[1], $known[2]);
        }

        return new Amenity($name, $path, '20', '20');
    }

    private function loadRooms(): void
    {
        $class = $this->dataClass('bookingRooms');
        if ($class === null) {
            return;
        }

        $collection = $class::getList([
            'filter' => ['=ACTIVE' => 'Y'],
            'select' => [
                'ID', 'NAME', 'CODE', 'SORT', 'PREVIEW_PICTURE',
                'LABEL', 'FLOOR', 'CAPACITY', 'TYPE', 'AMENITIES', 'WORK_FROM', 'WORK_TO', 'SLOT_STEP',
            ],
            'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
        ])->fetchCollection();

        $grid = $this->grid($this->defaultGrid())
            ?? new Grid(new MinuteOfDay('08:00'), new MinuteOfDay('20:00'), 10);
        foreach ($collection as $element) {
            $code = trim((string) $element->getCode());
            $capacity = (int) $this->scalar($element, 'CAPACITY');
            $floor = (int) $this->scalar($element, 'FLOOR');
            if ($code === '' || $capacity < 1 || $floor < 1) {
                continue;
            }

            $amenities = [];
            foreach ($this->scalars($element, 'AMENITIES') as $xmlId) {
                if (isset($this->amenities[$xmlId])) {
                    $amenities[] = $this->amenities[$xmlId];
                }
            }
            $picture = (int) $element->getPreviewPicture();
            $room = new Room(
                $code,
                $this->scalar($element, 'LABEL'),
                (string) $element->getName(),
                $picture > 0 ? (string) \CFile::GetPath($picture) : '',
                $capacity,
                $floor,
                $this->scalar($element, 'TYPE'),
                $amenities,
                $this->roomGrid($element, $grid),
                '/booking/' . $code . '/',
            );
            $this->rooms[] = $room;
            $this->roomIds[$code] = (int) $element->getId();
            $this->roomsById[(int) $element->getId()] = $room;
        }
    }

    private function loadBookings(): void
    {
        $class = $this->dataClass('bookings');
        if ($class === null) {
            return;
        }

        $this->enums('bookings');
        $collection = $class::getList([
            'select' => [
                'ID', 'NAME', 'DETAIL_TEXT',
                'ROOM', 'ORGANIZER', 'PARTICIPANTS', 'DATE_FROM', 'DATE_TO',
                'STATUS', 'REPEAT', 'REPEAT_FROM', 'SOURCE',
            ],
            'order' => ['ID' => 'ASC'],
        ])->fetchCollection();

        $userIds = [];
        foreach ($collection as $element) {
            $userIds[] = (int) $this->scalar($element, 'ORGANIZER');
            foreach ($this->scalars($element, 'PARTICIPANTS') as $participantId) {
                $userIds[] = (int) $participantId;
            }
        }
        $this->rememberUsers($userIds);

        foreach ($collection as $element) {
            $booking = $this->bookingFrom($element);
            if ($booking instanceof Booking) {
                $this->bookings[] = $booking;
            }
        }
    }

    private function bookingFrom(object $element): ?Booking
    {
        $room = $this->roomsById[(int) $this->scalar($element, 'ROOM')] ?? null;
        if (!$room instanceof Room) {
            return null;
        }

        $from = $this->splitDateTime($this->scalar($element, 'DATE_FROM'));
        $to = $this->splitDateTime($this->scalar($element, 'DATE_TO'));
        $status = $this->enumXml[(int) $this->scalar($element, 'STATUS')] ?? '';
        $repeat = $this->enumXml[(int) $this->scalar($element, 'REPEAT')] ?? 'none';
        $title = trim((string) $element->getName());
        if ($from === null || $to === null || $title === '' || !in_array($status, ['booked', 'completed', 'cancelled'], true)) {
            return null;
        }

        $organizer = $this->users[(int) $this->scalar($element, 'ORGANIZER')] ?? new Nobody();
        if (!$organizer->known()) {
            return null;
        }

        $people = [$organizer];
        foreach ($this->scalars($element, 'PARTICIPANTS') as $participantId) {
            $person = $this->users[(int) $participantId] ?? null;
            if ($person instanceof Person && !$person->same($organizer)) {
                $people[] = $person;
            }
        }

        $repeatFrom = $this->splitDateTime($this->scalar($element, 'REPEAT_FROM'));
        $seriesDay = $repeatFrom !== null ? new CalendarDate($repeatFrom[0]) : new CalendarDate($from[0]);
        if (!in_array($repeat, ['none', 'daily', 'weekly', 'monthly'], true)) {
            $repeat = 'none';
        }

        try {
            return new Booking(
                (int) $element->getId(),
                $room,
                $organizer,
                new CalendarDate($from[0]),
                new TimeRange(new MinuteOfDay($from[1]), new MinuteOfDay($to[1])),
                $title,
                trim((string) $element->getDetailText()),
                new ParticipantList($people),
                $status,
                new SeriesRule($repeat, $seriesDay, $this->horizonDays()),
                (int) $this->scalar($element, 'SOURCE'),
            );
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /**
     * @param list<int> $ids
     */
    private function rememberUsers(array $ids): void
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        $missing = array_values(array_filter($ids, fn (int $id): bool => !isset($this->users[$id])));
        if ($missing === []) {
            return;
        }

        $rows = UserTable::getList([
            'filter' => ['@ID' => $missing],
            'select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN'],
        ])->fetchAll();
        foreach ($rows as $row) {
            $person = $this->personFromRow($row);
            $this->users[$person->id()] = $person;
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function personFromRow(array $row): Person
    {
        $name = trim((string) ($row['LAST_NAME'] ?? '') . ' ' . (string) ($row['NAME'] ?? ''));
        if ($name === '') {
            $name = (string) ($row['LOGIN'] ?? '');
        }

        return new Person((int) $row['ID'], $name);
    }

    private function roomGrid(object $element, Grid $fallback): Grid
    {
        $from = $this->scalar($element, 'WORK_FROM');
        $to = $this->scalar($element, 'WORK_TO');
        $step = (int) $this->scalar($element, 'SLOT_STEP');
        $defaults = $this->defaultGrid();

        return $this->grid([
            'workFrom' => $this->clockTime($from, $defaults['workFrom']),
            'workTo' => $this->clockTime($to, $defaults['workTo']),
            'stepMinutes' => $step > 0 ? $step : $defaults['stepMinutes'],
        ]) ?? $fallback;
    }

    /**
     * @param array{workFrom: string, workTo: string, stepMinutes: int} $grid
     */
    private function grid(array $grid): ?Grid
    {
        try {
            return new Grid(new MinuteOfDay($grid['workFrom']), new MinuteOfDay($grid['workTo']), $grid['stepMinutes']);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function dateTime(CalendarDate $date, MinuteOfDay $time): string
    {
        $php = new \DateTimeImmutable($date->iso() . ' ' . $time->text());

        return DateTime::createFromPhp($php)->toString();
    }

    private function date(CalendarDate $date): string
    {
        $php = new \DateTimeImmutable($date->iso());

        return Date::createFromPhp($php)->toString();
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function splitDateTime(string $value): ?array
    {
        $value = trim($value);
        if (preg_match('/^(\d{2}\.\d{2}\.\d{4})(?:\s+(\d{2}:\d{2}))?/', $value, $match)) {
            return [$match[1], $match[2] ?? '00:00'];
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:[T\s](\d{2}:\d{2}))?/', $value, $match)) {
            return [$match[1], $match[2] ?? '00:00'];
        }

        return null;
    }

    private function scalar(object $element, string $field): string
    {
        $value = $this->plain($element->get($field));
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
     */
    private function plain(mixed $value): mixed
    {
        if ($value instanceof ValueStorage || (is_object($value) && method_exists($value, 'getValue'))) {
            return $value->getValue();
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    private function scalars(object $element, string $field): array
    {
        $value = $element->get($field);
        if ($value === null) {
            return [];
        }
        if (is_iterable($value)) {
            $rows = [];
            foreach ($value as $item) {
                $inner = $this->plain($item);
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

        $one = $this->scalar($element, $field);

        return $one === '' ? [] : [$one];
    }

    private function enumId(string $apiCode, string $property, string $xmlId): int
    {
        $this->enums($apiCode);
        $id = $this->enumIds[$property][$xmlId] ?? 0;
        if ($id < 1) {
            throw new RuntimeException($property . ' ' . $xmlId . ' is not installed');
        }

        return $id;
    }

    private function enums(string $apiCode): void
    {
        if ($this->enumIds !== [] || $this->enumXml !== []) {
            return;
        }

        $iblockId = $this->iblockId($apiCode);
        if ($iblockId < 1) {
            return;
        }

        $rows = PropertyEnumerationTable::getList([
            'select' => ['ID', 'XML_ID', 'CODE' => 'PROPERTY.CODE'],
            'filter' => ['=PROPERTY.IBLOCK_ID' => $iblockId],
        ])->fetchAll();
        foreach ($rows as $row) {
            $id = (int) $row['ID'];
            $xmlId = (string) $row['XML_ID'];
            $code = (string) $row['CODE'];
            $this->enumIds[$code][$xmlId] = $id;
            $this->enumXml[$id] = $xmlId;
        }
    }

    /**
     * @return class-string|null
     */
    private function dataClass(string $apiCode): ?string
    {
        $iblockId = $this->iblockId($apiCode);
        if ($iblockId < 1) {
            return null;
        }

        $class = Iblock::wakeUp($iblockId)->getEntityDataClass();

        return is_string($class) && $class !== '' ? $class : null;
    }

    private function iblockId(string $apiCode): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }

        $row = IblockTable::getList([
            'filter' => ['=API_CODE' => $apiCode],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    private function optionTime(string $name, string $fallback): string
    {
        return $this->clockTime((string) Option::get(self::MODULE, $name, $fallback), $fallback);
    }

    private function clockTime(string $value, string $fallback): string
    {
        $value = trim($value);
        if (preg_match('/^\d{2}:\d{2}/', $value, $match)) {
            try {
                return (new MinuteOfDay(substr($match[0], 0, 5)))->text();
            } catch (\InvalidArgumentException) {
                return $fallback;
            }
        }

        return $fallback;
    }

    private function positiveInt(string $name, int $fallback): int
    {
        $value = $this->optionInt($name, $fallback);

        return $value > 0 ? $value : $fallback;
    }

    private function optionInt(string $name, int $fallback): int
    {
        $value = Option::get(self::MODULE, $name, (string) $fallback);

        return is_numeric($value) ? (int) $value : $fallback;
    }
}
