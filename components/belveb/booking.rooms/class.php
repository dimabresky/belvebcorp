<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\RoomListService;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class BelvebBookingRoomsComponent extends CBitrixComponent implements Controllerable, Errorable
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
     * Rooms that match the date, time and participant count.
     * Floor and type stay on the page and do not change this list.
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
        try {
            $page = RoomListService::collect($date, $timeFrom, $timeTo, $participants, $floor, $type);
        } catch (InvalidArgumentException) {
            $this->errors->setError(new Error($this->phrase('BELVEB_BOOKING_INVALID_VALUE'), 'INVALID_VALUE'));

            return null;
        } catch (Throwable $ex) {
            $this->errors->setError(new Error($ex->getMessage()));

            return null;
        }

        return ['rooms' => $page['rooms']];
    }

    public function executeComponent(): void
    {
        try {
            $page = RoomListService::collect(
                $this->query('date'),
                $this->query('timeFrom'),
                $this->query('timeTo'),
                $this->participants(),
                $this->query('floor'),
                $this->query('type'),
            );
            $page['page'] = 'rooms';
            $page['urls'] = [
                'rooms' => '/booking/',
                'my' => '/booking/my/',
            ];
            $page['signedParameters'] = $this->getSignedParameters();
            $this->arResult = $page;
            $this->includeComponentTemplate();
        } catch (InvalidArgumentException) {
            ShowError($this->phrase('BELVEB_BOOKING_INVALID_VALUE'));
        } catch (Throwable $ex) {
            ShowError($ex->getMessage());
        }
    }

    private function query(string $name): string
    {
        $value = $_GET[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    private function participants(): int
    {
        $value = $_GET['participants'] ?? '';
        if ($value === '' || $value === null) {
            return 0;
        }
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (is_string($value) && preg_match('/^[1-9]\d*$/', $value)) {
            return (int) $value;
        }

        throw new InvalidArgumentException('participants');
    }

    private function phrase(string $code): string
    {
        return (string) Loc::getMessage($code);
    }
}
