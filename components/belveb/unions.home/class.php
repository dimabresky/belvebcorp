<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\AssociationsIblockInstaller;
use Belveb\Departments\Access;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

class BelvebUnionsHome extends CBitrixComponent
{
    private const CODE_LIMIT = 5;

    public function onPrepareComponentParams($params): array
    {
        if (!is_array($params)) {
            $params = [];
        }
        $list = $this->localUrl((string) ($params['LIST_URL'] ?? ''));
        $params['LIST_URL'] = $list !== '' ? $list : '/about/obedineniya/';

        return $params;
    }

    public function executeComponent(): void
    {
        $back = (string) $this->request->getRequestUri();
        if ($back === '' || str_contains($back, '://') || str_starts_with($back, '//')) {
            $back = '/';
        }

        $guest = !Access::canView();
        $this->arResult = [
            'GUEST' => $guest,
            'LIST_URL' => (string) $this->arParams['LIST_URL'],
            'AUTH_URL' => '/auth/?backurl=' . rawurlencode($back),
            'ITEMS' => [],
        ];
        if ($guest || !Loader::includeModule('iblock')) {
            $this->includeComponentTemplate();

            return;
        }

        $iblockId = $this->iblockId();
        $codes = $this->codes();
        if ($iblockId <= 0 || $codes === []) {
            $this->includeComponentTemplate();

            return;
        }

        $found = [];
        $rows = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                '=CODE' => $codes,
                'CHECK_PERMISSIONS' => 'Y',
            ],
            false,
            ['nTopCount' => self::CODE_LIMIT],
            ['ID', 'NAME', 'CODE', 'DETAIL_PAGE_URL', 'PROPERTY_SHORT_NAME', 'PROPERTY_BADGE_BG', 'PROPERTY_ICON']
        );
        while ($row = $rows->GetNext()) {
            $code = strtolower((string) ($row['CODE'] ?? ''));
            if ($code === '' || isset($found[$code])) {
                continue;
            }
            $found[$code] = $this->item($row);
        }

        $items = [];
        foreach ($codes as $code) {
            if (isset($found[$code])) {
                $items[] = $found[$code];
            }
        }

        $this->arResult['ITEMS'] = $items;
        $this->includeComponentTemplate();
    }

    private function iblockId(): int
    {
        $row = IblockTable::getList([
            'filter' => [
                '=CODE' => AssociationsIblockInstaller::IBLOCK_CODE,
                '=IBLOCK_TYPE_ID' => AssociationsIblockInstaller::TYPE_ID,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    /**
     * @return list<string>
     */
    private function codes(): array
    {
        $codes = [];
        for ($index = 1; $index <= self::CODE_LIMIT; $index++) {
            $code = strtolower(trim((string) ($this->arParams['CODE_' . $index] ?? '')));
            if (preg_match('/^[a-z0-9-]+$/', $code) !== 1 || in_array($code, $codes, true)) {
                continue;
            }
            $codes[] = $code;
        }

        return $codes;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{NAME: string, SHORT: string, URL: string, ICON: string, BG: string}
     */
    private function item(array $row): array
    {
        $name = trim(strip_tags((string) ($row['~NAME'] ?? '')));
        $short = trim(strip_tags((string) ($row['~PROPERTY_SHORT_NAME_VALUE'] ?? $row['PROPERTY_SHORT_NAME_VALUE'] ?? '')));
        if ($short === '') {
            $short = $name;
        }
        $url = $this->localUrl((string) ($row['~DETAIL_PAGE_URL'] ?? ''));
        $bg = strtoupper(trim((string) ($row['~PROPERTY_BADGE_BG_VALUE'] ?? $row['PROPERTY_BADGE_BG_VALUE'] ?? '')));
        if (preg_match('/^#[0-9A-F]{6}$/', $bg) !== 1) {
            $bg = '#EEF2FF';
        }

        return [
            'NAME' => $name,
            'SHORT' => $short,
            'URL' => $url,
            'ICON' => $this->icon($row['PROPERTY_ICON_VALUE'] ?? 0),
            'BG' => $bg,
        ];
    }

    private function icon(mixed $value): string
    {
        $id = (int) $value;
        if ($id <= 0) {
            return '';
        }
        $file = \CFile::GetFileArray($id);
        $src = is_array($file) ? (string) ($file['SRC'] ?? '') : '';
        if ($src === '' || str_contains($src, '..') || !str_starts_with($src, '/upload/')) {
            return '';
        }

        return $src;
    }

    private function localUrl(string $url): string
    {
        $url = trim($url);
        if (
            $url === ''
            || !str_starts_with($url, '/')
            || str_contains($url, '..')
            || str_contains($url, '\\')
            || str_contains($url, '://')
            || str_contains($url, '//')
        ) {
            return '';
        }

        return $url;
    }
}
