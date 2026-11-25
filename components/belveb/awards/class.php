<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Awards\AwardCard;
use Belveb\Awards\AwardReader;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class AwardsComponent extends CBitrixComponent implements Controllerable, Errorable
{
    public const PAGE_URL = '/employers/awards/';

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
        $arParams['PAGE_URL'] = self::safePath((string) ($arParams['PAGE_URL'] ?? ''), self::PAGE_URL);
        $arParams['SET_TITLE'] = ($arParams['SET_TITLE'] ?? 'Y') === 'N' ? 'N' : 'Y';

        return $arParams;
    }

    public function configureActions(): array
    {
        return [
            'list' => [
                'prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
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
        return ['PAGE_URL'];
    }

    /**
     * @return array{tab: string, banner: array, items: list<array>, total: int, page: int, pages: int, status: string, year: int, department: string, years: list<int>, departments: list<string>}|null
     */
    public function listAction(string $tab = '', int $page = 1, int $year = 0, string $department = ''): ?array
    {
        try {
            return $this->payload($tab, $page, false, $year, $department);
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.awards');
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_AWARDS_LOAD_ERROR'),
                'awards_failed'
            ));

            return null;
        }
    }

    public function executeComponent(): void
    {
        if (($this->arParams['SET_TITLE'] ?? 'Y') === 'Y') {
            global $APPLICATION;
            $APPLICATION->SetTitle((string) Loc::getMessage('BELVEB_AWARDS_PAGE_TITLE'));
        }

        $tab = (string) ($this->request['tab'] ?? '');
        $page = (int) ($this->request['page'] ?? 1);
        $year = (int) ($this->request['year'] ?? 0);
        $department = (string) ($this->request['department'] ?? '');
        try {
            $this->arResult['STATE'] = $this->payload($tab, $page, true, $year, $department);
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.awards');
            $this->arResult['STATE'] = $this->errorState();
        }
        $this->arResult['PAGE_SIZE'] = AwardReader::PAGE_SIZE;
        $this->arResult['PAGE_URL'] = (string) $this->arParams['PAGE_URL'];
        $this->includeComponentTemplate();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $tab, int $page, bool $withTabs, int $year = 0, string $department = ''): array
    {
        $pageUrl = (string) $this->arParams['PAGE_URL'];
        $tabs = [];
        foreach (AwardReader::tabs() as $row) {
            $tabs[] = AwardCard::tab($row, $pageUrl);
        }
        $category = AwardReader::resolveTab($tab);
        if ($category === null) {
            $empty = [
                'tab' => '',
                'banner' => ['title' => '', 'tizer' => '', 'textHtml' => '', 'image' => ''],
                'items' => [],
                'total' => 0,
                'page' => 1,
                'pages' => 1,
                'status' => 'noCategories',
                'year' => 0,
                'department' => '',
                'years' => [],
                'departments' => [],
            ];
            if ($withTabs) {
                $empty['tabs'] = $tabs;
            }

            return $empty;
        }
        $result = AwardReader::publicPage((int) $category['id'], max(1, $page), AwardReader::PAGE_SIZE, $year, $department);
        $data = [
            'tab' => (string) ($category['code'] ?? ''),
            'banner' => AwardCard::banner($category),
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'status' => $result['items'] === [] ? 'empty' : 'ready',
            'year' => $result['year'],
            'department' => $result['department'],
            'years' => $result['years'],
            'departments' => $result['departments'],
        ];
        if ($withTabs) {
            $data['tabs'] = $tabs;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function errorState(): array
    {
        $tabs = [];
        try {
            foreach (AwardReader::tabs() as $row) {
                $tabs[] = AwardCard::tab($row, (string) $this->arParams['PAGE_URL']);
            }
        } catch (\Throwable) {
            $tabs = [];
        }

        return [
            'tabs' => $tabs,
            'tab' => (string) ($tabs[0]['code'] ?? ''),
            'banner' => ['title' => '', 'tizer' => '', 'textHtml' => '', 'image' => ''],
            'items' => [],
            'total' => 0,
            'page' => 1,
            'pages' => 1,
            'status' => 'error',
            'year' => 0,
            'department' => '',
            'years' => [],
            'departments' => [],
        ];
    }

    private static function safePath(string $url, string $fallback): string
    {
        $url = trim($url);
        if ($url === '' || $url[0] !== '/' || str_starts_with($url, '//')) {
            return $fallback;
        }

        return $url;
    }
}
