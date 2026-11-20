<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Awards\Access;
use Belveb\Awards\AwardReader;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Engine\Response\BFile;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ObjectNotFoundException;

Loc::loadMessages(__FILE__);

class AwardsMyComponent extends CBitrixComponent implements Controllerable, Errorable
{
    public const PAGE_URL = '/profile/awards/';

    public const AWARDS_URL = '/employers/awards/';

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
        $arParams['AWARDS_URL'] = self::safePath((string) ($arParams['AWARDS_URL'] ?? ''), self::AWARDS_URL);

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
            'scan' => [
                'prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_GET]),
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
     * @return list<string>
     */
    protected function listKeysSignedParameters(): array
    {
        return ['PAGE_URL', 'AWARDS_URL'];
    }

    /**
     * @return array{year: int, years: list<int>, items: list<array>, status: string}|null
     */
    public function listAction(int $year = 0): ?array
    {
        $userId = (int) CurrentUser::get()->getId();
        if ($userId < 1) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_AWARDS_LOAD_ERROR'),
                'awards_failed'
            ));

            return null;
        }
        try {
            $state = $this->payload($userId, $year);

            return [
                'year' => $state['year'],
                'years' => $state['years'],
                'items' => $state['items'],
                'status' => $state['status'],
            ];
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.awards');
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_AWARDS_LOAD_ERROR'),
                'awards_failed'
            ));

            return null;
        }
    }

    public function scanAction(int $id): ?BFile
    {
        $userId = (int) CurrentUser::get()->getId();
        $fileId = AwardReader::ownScan($userId, $id);
        if ($fileId === null && Access::canManage()) {
            $fileId = AwardReader::anyScan($id);
        }
        if ($fileId === null) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_AWARDS_SCAN_NOT_FOUND'),
                'awards_scan_not_found'
            ));

            return null;
        }
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_AWARDS_SCAN_NOT_FOUND'),
                'awards_scan_not_found'
            ));

            return null;
        }
        $ext = strtolower((string) GetFileExtension((string) ($file['FILE_NAME'] ?? $file['ORIGINAL_NAME'] ?? '')));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true)) {
            $ext = 'bin';
        }
        try {
            $response = BFile::createByFileId($fileId, 'award-' . $id . '.' . $ext);
        } catch (ObjectNotFoundException) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_AWARDS_SCAN_NOT_FOUND'),
                'awards_scan_not_found'
            ));

            return null;
        }
        $response->showInline(false);
        $response->setCacheTime(0);

        return $response;
    }

    public function executeComponent(): void
    {
        $userId = (int) CurrentUser::get()->getId();
        if ($userId < 1) {
            return;
        }
        try {
            $year = (int) ($this->request['year'] ?? 0);
            $this->arResult['STATE'] = $this->payload($userId, $year);
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.awards');
            $this->arResult['STATE'] = [
                'years' => [],
                'year' => 0,
                'items' => [],
                'awardsUrl' => (string) $this->arParams['AWARDS_URL'],
                'status' => 'error',
            ];
        }
        $this->includeComponentTemplate();
    }

    /**
     * @return array{years: list<int>, year: int, items: list<array>, awardsUrl: string, status: string}
     */
    private function payload(int $userId, int $year): array
    {
        $years = AwardReader::ownYears($userId);
        if ($years === []) {
            return [
                'years' => [],
                'year' => 0,
                'items' => [],
                'awardsUrl' => (string) $this->arParams['AWARDS_URL'],
                'status' => 'empty',
            ];
        }
        if (!in_array($year, $years, true)) {
            $year = $years[0];
        }
        $items = AwardReader::ownList($userId, $year);

        return [
            'years' => $years,
            'year' => $year,
            'items' => $items,
            'awardsUrl' => (string) $this->arParams['AWARDS_URL'],
            'status' => 'ready',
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
