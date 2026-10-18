<?php

namespace Belveb\Booking\Service;

use Belveb\Booking\Domain\AcceptedDraft;
use Belveb\Booking\Domain\Booking;
use Belveb\Booking\Domain\BookingDraft;
use Belveb\Booking\Domain\CalendarDate;
use Belveb\Booking\Domain\EveryDayCalendar;
use Belveb\Booking\Domain\MinuteOfDay;
use Belveb\Booking\Domain\NearestFree;
use Belveb\Booking\Domain\NoBooking;
use Belveb\Booking\Domain\ParticipantList;
use Belveb\Booking\Domain\Person;
use Belveb\Booking\Domain\RejectedDraft;
use Belveb\Booking\Domain\RoomFilter;
use Belveb\Booking\Domain\SeriesRule;
use Belveb\Booking\Domain\TimeRange;
use Belveb\Booking\IblockCatalog;
use Belveb\Booking\View\PageState;
use Belveb\Booking\View\ScreenData;
use Bitrix\Main\Localization\Loc;
use InvalidArgumentException;
use RuntimeException;

/**
 * Runs domain checks and stores the accepted draft in the iblock catalog.
 */
final class BookingDesk
{
    public function __construct(private IblockCatalog $catalog)
    {
    }

    public static function open(): self
    {
        return new self(ScreenData::open()->catalog());
    }

    public function pages(): PageState
    {
        return new PageState($this->catalog);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRooms(RoomFilter $filter): array
    {
        $rooms = [];
        foreach ($this->catalog->rooms() as $room) {
            $timeline = $this->catalog->timeline($room, $filter->date());
            if (!$filter->matches($room, $timeline)) {
                continue;
            }
            $view = $room->view();
            $view['IS_AVAILABLE'] = true;
            $rooms[] = $view;
        }

        return $rooms;
    }

    public function filter(
        string $date,
        string $timeFrom,
        string $timeTo,
        int $participants,
        string $floor,
        string $type,
    ): RoomFilter {
        $defaults = $this->catalog->defaultFilter();
        $day = $date !== '' ? new CalendarDate($date) : $defaults->date();
        $from = $timeFrom !== '' ? new MinuteOfDay($timeFrom) : $defaults->range()->start();
        $to = $timeTo !== '' ? new MinuteOfDay($timeTo) : $defaults->range()->end();
        $count = $participants > 0 ? $participants : $defaults->participants();

        return new RoomFilter($day, new TimeRange($from, $to), $count, $floor, $type);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function room(string $code): ?array
    {
        if (!$this->catalog->hasRoom($code)) {
            return null;
        }

        return $this->catalog->room($code)->view();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function timeline(string $code, string $date, int $ignoreId = 0): ?array
    {
        if (!$this->catalog->hasRoom($code)) {
            return null;
        }

        $room = $this->catalog->room($code);
        $day = $date !== '' ? new CalendarDate($date) : $this->catalog->clock()->date();

        return $this->catalog->timeline($room, $day, $ignoreId)->view();
    }

    /**
     * @return array{found: bool, timeFrom?: string, timeTo?: string, timeLabel?: string}
     */
    public function nearestFree(string $code, string $date, int $duration, int $ignoreId = 0): ?array
    {
        if (!$this->catalog->hasRoom($code)) {
            return null;
        }

        $room = $this->catalog->room($code);
        $day = $date !== '' ? new CalendarDate($date) : $this->catalog->clock()->date();
        $offer = $this->catalog->timeline($room, $day, $ignoreId)->nearestFree($duration);
        if (!$offer instanceof NearestFree) {
            return ['found' => false];
        }

        return [
            'found' => true,
            'timeFrom' => $offer->range()->start()->text(),
            'timeTo' => $offer->range()->end()->text(),
            'timeLabel' => $offer->range()->label(),
        ];
    }

    /**
     * @param list<int|string> $participantIds
     */
    public function confirm(
        string $roomCode,
        string $date,
        string $timeFrom,
        string $timeTo,
        string $title,
        string $description,
        array $participantIds,
        string $repeat,
        int $originId = 0,
    ): AcceptedDraft|RejectedDraft {
        if (!$this->catalog->viewer()->known()) {
            return new RejectedDraft('ACCESS_DENIED', $this->text('BELVEB_BOOKING_AUTH_REQUIRED'));
        }
        if (!$this->catalog->hasRoom($roomCode)) {
            return new RejectedDraft('ACCESS_DENIED', $this->text('BELVEB_BOOKING_ROOM_NOT_FOUND'));
        }

        $room = $this->catalog->room($roomCode);
        $day = new CalendarDate($date);
        $lastDay = $this->catalog->clock()->date()->plusDays($this->catalog->horizonDays());
        if ($day->compare($lastDay) > 0) {
            return new RejectedDraft('HORIZON', $this->text('BELVEB_BOOKING_HORIZON', [
                '#DAYS#' => (string) $this->catalog->horizonDays(),
            ]));
        }
        $range = new TimeRange(new MinuteOfDay($timeFrom), new MinuteOfDay($timeTo));
        $length = $range->durationMinutes();
        if ($length < $this->catalog->minDuration()) {
            return new RejectedDraft('DURATION_SHORT', $this->text('BELVEB_BOOKING_DURATION_SHORT', [
                '#MIN#' => (string) $this->catalog->minDuration(),
            ]));
        }
        if ($length > $this->catalog->maxDuration()) {
            return new RejectedDraft('DURATION_LONG', $this->text('BELVEB_BOOKING_DURATION_LONG', [
                '#MAX#' => (string) $this->catalog->maxDuration(),
            ]));
        }

        $origin = $this->booking($originId);
        if ($originId > 0 && !$origin instanceof Booking) {
            return new RejectedDraft('ACCESS_DENIED', $this->text('BELVEB_BOOKING_NOT_FOUND'));
        }
        if ($origin instanceof Booking && !$this->mayEdit($origin)) {
            return new RejectedDraft('ACCESS_DENIED', $this->text('BELVEB_BOOKING_EDIT_DENIED'));
        }
        $ignoreId = $origin instanceof Booking ? $origin->id() : 0;
        $people = [];
        foreach ($participantIds as $participantId) {
            $person = $this->person((int) $participantId);
            if (!$person instanceof Person) {
                return new RejectedDraft('ACCESS_DENIED', $this->text('BELVEB_BOOKING_PARTICIPANT_NOT_FOUND'));
            }
            $people[] = $person;
        }
        if ($people === []) {
            $people[] = $this->catalog->viewer();
        }

        $organizer = $origin instanceof Booking ? $origin->organizer() : $this->catalog->viewer();
        $draft = new BookingDraft(
            $room,
            $organizer,
            $day,
            $range,
            $title,
            $description,
            new ParticipantList($people),
            new SeriesRule($repeat !== '' ? $repeat : 'none', $day, $this->catalog->horizonDays()),
            $this->catalog->timeline($room, $day, $ignoreId),
            $this->catalog->clock(),
            $origin ?? new NoBooking(),
        );
        $result = $draft->confirm();
        if (!$result instanceof AcceptedDraft) {
            return $result;
        }

        try {
            $saved = $this->store($result->booking(), $origin instanceof Booking);
        } catch (RuntimeException) {
            return new RejectedDraft('ACCESS_DENIED', $this->text('BELVEB_BOOKING_SAVE_FAILED'));
        }
        if ($saved instanceof RejectedDraft) {
            return $saved;
        }

        return new AcceptedDraft($saved);
    }

    public function mayEdit(Booking $booking): bool
    {
        $viewer = $this->catalog->viewer();

        return $this->catalog->canManage() || $booking->organizer()->same($viewer);
    }

    public function mayCancel(Booking $booking): bool
    {
        return $booking->canCancel(
            $this->catalog->viewer(),
            $this->catalog->canManage(),
            $this->catalog->clock(),
            $this->catalog->cancelBefore(),
        );
    }

    public function cancel(Booking $booking): void
    {
        $this->catalog->cancel($booking);
    }

    public function booking(int $id): ?Booking
    {
        if ($id < 1) {
            return null;
        }

        foreach ($this->catalog->bookings() as $booking) {
            if ($booking->id() === $id) {
                return $booking;
            }
        }

        return null;
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function searchPeople(string $query): array
    {
        return $this->catalog->searchUsers($query);
    }

    public function catalog(): IblockCatalog
    {
        return $this->catalog;
    }

    private function store(Booking $booking, bool $updating): Booking|RejectedDraft
    {
        if ($updating) {
            return $this->catalog->update($booking);
        }
        if ($booking->series()->rule() === 'none') {
            return $this->catalog->insert($booking);
        }

        $dates = $booking->series()->occurrences(new EveryDayCalendar());
        if ($dates === []) {
            throw new RuntimeException('Series has no dates');
        }
        foreach ($dates as $date) {
            if ($date->compare($booking->date()) === 0) {
                continue;
            }
            $conflict = $this->catalog->timeline($booking->room(), $date)->conflict($booking->range());
            if ($conflict instanceof RejectedDraft) {
                return $conflict;
            }
        }

        $until = $dates[array_key_last($dates)];
        $root = 0;
        $first = $booking;
        foreach ($dates as $date) {
            $copy = new Booking(
                1,
                $booking->room(),
                $booking->organizer(),
                $date,
                $booking->range(),
                $booking->title(),
                $booking->description(),
                $booking->participants(),
                'booked',
                $booking->series(),
                $booking->sourceId(),
            );
            $saved = $this->catalog->insert($copy, $root, $until);
            if ($root === 0) {
                $root = $saved->id();
                $first = $saved;
            }
        }

        return $first;
    }

    private function person(int $id): ?Person
    {
        try {
            return $this->catalog->person($id);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * @param array<string, string> $replace
     */
    private function text(string $code, array $replace = []): string
    {
        Loc::loadMessages(__FILE__);

        return (string) Loc::getMessage($code, $replace);
    }
}
