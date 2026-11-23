<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Departments\Access;
use Belveb\Departments\Catalog;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class DepartmentsHomeComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private const TILE_LIMIT = 8;

    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        if (!is_array($arParams)) {
            $arParams = [];
        }
        $list = trim((string) ($arParams['LIST_URL'] ?? ''));
        if (preg_match('#^/departments/?(?:\?[^#]*)?$#', $list) !== 1) {
            $list = '/departments/';
        }
        $arParams['LIST_URL'] = $list;

        return $arParams;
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
     * @return list<string>
     */
    protected function listKeysSignedParameters(): array
    {
        return ['LIST_URL'];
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
     * Tiles for a signed-in user, at most eight. 401 from the auth filter and `forbidden` are the lock state.
     *
     * @return array{items: list<array{id: int, name: string, url: string, count: string}>}|null
     */
    public function listAction(): ?array
    {
        if (!Access::canView()) {
            $this->errors->setError(new Error($this->phrase('BELVEB_DEPARTMENTS_HOME_DENIED'), 'forbidden'));

            return null;
        }

        try {
            if (Catalog::iblockId() === null) {
                $this->errors->setError(new Error($this->phrase('BELVEB_DEPARTMENTS_HOME_ERROR_TITLE'), 'load'));

                return null;
            }

            $items = [];
            foreach (Catalog::list('', '') as $card) {
                $url = $this->safeUrl((string) ($card['url'] ?? ''));
                if ($url === '') {
                    continue;
                }
                $items[] = [
                    'id' => (int) $card['id'],
                    'name' => (string) $card['name'],
                    'url' => $url,
                    'count' => self::staffLabel((int) $card['employeeCount']),
                ];
            }

            return ['items' => array_slice($items, 0, self::TILE_LIMIT)];
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.departments.home');
            $this->errors->setError(new Error($this->phrase('BELVEB_DEPARTMENTS_HOME_ERROR_TITLE'), 'load'));

            return null;
        }
    }

    public function executeComponent(): void
    {
        $back = (string) $this->request->getRequestUri();
        if ($back === '' || str_contains($back, '://') || str_starts_with($back, '//')) {
            $back = '/';
        }

        $this->arResult = [
            'GUEST' => !Access::canView(),
            'LIST_URL' => (string) $this->arParams['LIST_URL'],
            'AUTH_URL' => '/auth/?backurl=' . rawurlencode($back),
            'COMPONENT' => $this->getName(),
            'SIGNED' => $this->getSignedParameters(),
        ];
        $this->includeComponentTemplate();
    }

    /**
     * 0 сотрудников, 1 сотрудник, 2–4 сотрудника, 5+ and 11–14 сотрудников.
     */
    public static function staffLabel(int $count): string
    {
        if ($count < 0) {
            $count = 0;
        }
        $mod100 = $count % 100;
        $mod10 = $count % 10;
        $form = 5;
        if ($mod100 < 11 || $mod100 > 14) {
            if ($mod10 === 1) {
                $form = 1;
            } elseif ($mod10 >= 2 && $mod10 <= 4) {
                $form = 2;
            }
        }
        Loc::loadMessages(__FILE__);
        $phrase = Loc::getMessage('BELVEB_DEPARTMENTS_HOME_STAFF_' . $form);

        return str_replace('#N#', (string) $count, is_string($phrase) ? $phrase : '');
    }

    private function phrase(string $key): string
    {
        $message = Loc::getMessage($key);

        return is_string($message) ? $message : '';
    }

    private function safeUrl(string $url): string
    {
        if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains($url, '..') || str_contains($url, '://')) {
            return '';
        }

        return $url;
    }
}
