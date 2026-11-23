<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Absence\Board;
use Belveb\Absence\Period;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class AbsentManagersComponent extends CBitrixComponent implements Controllerable, Errorable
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
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                    new Authentication(),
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
     * @return array<string, mixed>|null
     */
    public function listAction(string $period = '', string $date = '', string $q = ''): ?array
    {
        try {
            $payload = Board::list([
                'period' => $period,
                'date' => $date,
                'q' => $q,
            ]);
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.absent.managers');
            $this->fail();

            return null;
        }
        if (($payload['ready'] ?? false) !== true) {
            AddMessage2Log('board not ready', 'belveb.absent.managers');
            $this->fail();

            return null;
        }

        return $payload;
    }

    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $this->arResult['FILTER'] = $this->filter();
        $this->includeComponentTemplate();
    }

    /**
     * @return array{period: string, date: string, q: string}
     */
    private function filter(): array
    {
        $rawQuery = $this->request['q'] ?? '';
        $date = Period::fromMixed($this->request['date'] ?? null) ?? Period::today();
        $q = is_scalar($rawQuery) ? trim((string) $rawQuery) : '';
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        return [
            'period' => (string) ($this->request['period'] ?? '') === 'week' ? 'week' : 'today',
            'date' => Period::iso($date),
            'q' => $q,
        ];
    }

    private function fail(): void
    {
        $this->errors->setError(new Error(
            (string) Loc::getMessage('BELVEB_ABSENT_LOAD_ERROR'),
            'load'
        ));
    }
}
