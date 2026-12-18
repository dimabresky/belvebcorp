<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\BookingService;
use Bitrix\Main\Application;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class BookingRoomsComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        return [
            'list' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\HttpMethod([
                        ActionFilter\HttpMethod::METHOD_GET,
                        ActionFilter\HttpMethod::METHOD_POST,
                    ]),
                    new ActionFilter\Csrf(),
                ],
            ],
        ];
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
        if (!BookingService::allowed()) {
            return ['rooms' => []];
        }

        try {
            $page = BookingService::roomList($date, $timeFrom, $timeTo, $participants, $floor, $type);
        } catch (InvalidArgumentException) {
            $this->errors->setError(new Error((string) Loc::getMessage('BELVEB_BOOKING_INVALID_VALUE'), 'INVALID_VALUE'));

            return null;
        } catch (Throwable $ex) {
            $this->errors->setError(new Error($this->unavailable($ex)));

            return null;
        }

        return ['rooms' => $page['rooms']];
    }

    public function executeComponent(): void
    {
        if (!BookingService::allowed()) {
            return;
        }

        try {
            $page = BookingService::roomList(
                (string) $this->request['date'],
                (string) $this->request['timeFrom'],
                (string) $this->request['timeTo'],
                $this->participants(),
                (string) $this->request['floor'],
                (string) $this->request['type'],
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
            ShowError((string) Loc::getMessage('BELVEB_BOOKING_INVALID_VALUE'));
        } catch (Throwable $ex) {
            ShowError($this->unavailable($ex));
        }
    }

    /**
     * Logs the real failure and returns the text that is safe to show.
     */
    private function unavailable(Throwable $ex): string
    {
        Application::getInstance()->getExceptionHandler()->writeToLog($ex);

        return (string) Loc::getMessage('BELVEB_BOOKING_ROOMS_UNAVAILABLE');
    }

    private function participants(): int
    {
        $value = $this->request['participants'];
        if ($value === null || $value === '') {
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
}
