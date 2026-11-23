<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Welcome\Access;
use Belveb\Welcome\Board;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class EmployersNewComponent extends CBitrixComponent implements Controllerable, Errorable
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
    public function listAction(
        string $period = '',
        string $departmentId = '0',
        string $city = '',
        string $tab = '',
        string $offset = '0',
    ): ?array {
        global $USER;

        $viewerId = is_object($USER) ? (int) $USER->GetID() : 0;
        if (!Access::canView($viewerId)) {
            $this->fail();

            return null;
        }

        try {
            return Board::forClient($viewerId, [
                'period' => $period,
                'departmentId' => (int) $departmentId,
                'city' => $this->city($city),
                'tab' => $tab,
                'offset' => max(0, (int) $offset),
            ]);
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.employers.new');
            $this->fail();

            return null;
        }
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
     * @return array{period: string, departmentId: int, city: string, tab: string}
     */
    private function filter(): array
    {
        $tab = (string) ($this->request['tab'] ?? '');
        if ($tab !== 'greeted' && $tab !== 'ungreeted') {
            $tab = 'all';
        }

        return [
            'period' => (string) ($this->request['period'] ?? '') === 'today' ? 'today' : 'week',
            'departmentId' => max(0, (int) ($this->request['department'] ?? 0)),
            'city' => $this->city((string) ($this->request['city'] ?? '')),
            'tab' => $tab,
        ];
    }

    private function city(string $value): string
    {
        $city = trim($value);
        if (mb_strlen($city) > 200) {
            return mb_substr($city, 0, 200);
        }

        return $city;
    }

    private function fail(): void
    {
        $this->errors->setError(new Error(
            (string) Loc::getMessage('BELVEB_NEW_LOAD_ERROR'),
            'load'
        ));
    }
}
