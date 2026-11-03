<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\Domain\CalendarDate;
use Belveb\Booking\Domain\MinuteOfDay;
use Belveb\Booking\Domain\RoomFilter;
use Belveb\Booking\Domain\TimeRange;
use Belveb\Booking\IblockCatalog;
use Belveb\Booking\View\ScreenData;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

class BelvebBookingRoomsComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    private ?IblockCatalog $catalog = null;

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
     * Rooms that match the filter, each marked available.
     *
     * @return array{rooms: list<array<string, mixed>>}|null
     */
    public function listAction(
        string $date = '',
        string $timeFrom = '',
        string $timeTo = '',
        int $participants = 0,
        string $floor = '',
        string $type = '',
    ): ?array {
        if (!Loader::includeModule('belveb.booking')) {
            $this->errors->setError(new Error($this->phrase('BELVEB_BOOKING_MODULE_MISSING'), 'ACCESS_DENIED'));

            return null;
        }

        try {
            $filter = $this->filter($date, $timeFrom, $timeTo, $participants, $floor, $type);
        } catch (InvalidArgumentException) {
            $this->errors->setError(new Error($this->phrase('BELVEB_BOOKING_INVALID_VALUE'), 'ACCESS_DENIED'));

            return null;
        }

        return ['rooms' => $this->roomRows($filter)];
    }

    public function executeComponent(): void
    {
        try {
            if (!Loader::includeModule('belveb.booking')) {
                Loc::loadMessages(__FILE__);
                ShowError((string) Loc::getMessage('BELVEB_BOOKING_MODULE_MISSING'));

                return;
            }

            $catalog = $this->catalog();
            $this->arResult = [
                'page' => 'rooms',
                'urls' => [
                    'rooms' => '/booking/',
                    'my' => '/booking/my/',
                ],
                'assets' => $this->assets(),
                'filter' => $catalog->defaultFilter()->view(),
                'filterOptions' => [
                    'floors' => $catalog->floors(),
                    'types' => $catalog->typeOptions(),
                    'dates' => $this->dateChoices($catalog),
                    'participants' => [1, 2, 4, 6, 8, 10],
                    'durations' => [30, 60, 90, 120],
                ],
                'rooms' => $this->roomRows(null),
                'grid' => $catalog->defaultGrid(),
                'clock' => [
                    'date' => $catalog->clock()->date()->text(),
                    'time' => $catalog->clock()->time()->text(),
                ],
                'signedParameters' => $this->getSignedParameters(),
            ];
            $this->includeComponentTemplate();
        } catch (Throwable $ex) {
            ShowError($ex->getMessage());
        }
    }

    private function filter(
        string $date,
        string $timeFrom,
        string $timeTo,
        int $participants,
        string $floor,
        string $type,
    ): RoomFilter {
        $defaults = $this->catalog()->defaultFilter();
        $day = $date !== '' ? new CalendarDate($date) : $defaults->date();
        $from = $timeFrom !== '' ? new MinuteOfDay($timeFrom) : $defaults->range()->start();
        $to = $timeTo !== '' ? new MinuteOfDay($timeTo) : $defaults->range()->end();
        $count = $participants > 0 ? $participants : $defaults->participants();

        return new RoomFilter($day, new TimeRange($from, $to), $count, $floor, $type);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function roomRows(?RoomFilter $filter): array
    {
        $catalog = $this->catalog();
        $rooms = [];
        foreach ($catalog->rooms() as $room) {
            if ($filter instanceof RoomFilter && !$filter->matches($room, $catalog->timeline($room, $filter->date()))) {
                continue;
            }
            $view = $room->view();
            if ($filter instanceof RoomFilter) {
                $view['IS_AVAILABLE'] = true;
            }
            $rooms[] = $view;
        }

        return $rooms;
    }

    /**
     * @return list<string>
     */
    private function dateChoices(IblockCatalog $catalog): array
    {
        $dates = [];
        $start = $catalog->clock()->date();
        for ($offset = 0; $offset < 7; $offset++) {
            $dates[] = $start->plusDays($offset)->text();
        }

        return $dates;
    }

    /**
     * @return array<string, string>
     */
    private function assets(): array
    {
        $base = rtrim($this->getPath(), '/') . '/templates/.default/images';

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

    private function catalog(): IblockCatalog
    {
        if (!$this->catalog instanceof IblockCatalog) {
            $this->catalog = ScreenData::open()->catalog();
        }

        return $this->catalog;
    }

    private function phrase(string $code): string
    {
        Loc::loadMessages(__FILE__);

        return (string) Loc::getMessage($code);
    }
}
