<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\News\Access;
use Belveb\News\Views;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\NewsIblockInstaller;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\Loader;
use Bitrix\Main\UserTable;

class BelvebNewsHome extends CBitrixComponent
{
    private const CARD_LIMIT = 2;

    private const POPULAR_LIMIT = 3;

    private const SECTION_LIMIT = 3;

    private const POPULAR_POOL = 20;

    public function executeComponent(): void
    {
        $back = (string) $this->request->getRequestUri();
        if ($back === '' || str_contains($back, '://') || str_starts_with($back, '//')) {
            $back = '/';
        }

        $guest = !Access::canView();
        $empty = [
            'GUEST' => $guest,
            'AUTH_URL' => '/auth/?backurl=' . rawurlencode($back),
            'LIST_URL' => '/news/',
            'SECTIONS' => [],
            'GROUPS' => [],
            'POPULAR' => [],
            'EMPTY' => true,
        ];
        if ($guest) {
            $this->arResult = $empty;
            $this->includeComponentTemplate();

            return;
        }

        $this->arResult = $empty;
        if (!Loader::includeModule('iblock')) {
            $this->includeComponentTemplate();

            return;
        }

        $iblockId = $this->iblockId();
        if ($iblockId <= 0) {
            $this->includeComponentTemplate();

            return;
        }

        $sections = $this->sections($iblockId);
        $authors = [];
        $groups = ['' => $this->cards($iblockId, 0, $authors)];
        foreach ($sections as $section) {
            $groups[$section['CODE']] = $this->cards($iblockId, $section['ID'], $authors);
        }
        $popular = $this->popular($iblockId, $authors);
        $this->fillSections($iblockId, $groups);
        $this->fillAuthors($authors, $groups, $popular);

        $this->arResult = [
            'GUEST' => false,
            'AUTH_URL' => '/auth/?backurl=' . rawurlencode($back),
            'LIST_URL' => '/news/',
            'SECTIONS' => $sections,
            'GROUPS' => $groups,
            'POPULAR' => $popular,
            'EMPTY' => $groups[''] === [] && $popular === [],
        ];
        $this->includeComponentTemplate();
    }

    private function iblockId(): int
    {
        $row = IblockTable::getList([
            'filter' => [
                '=CODE' => NewsIblockInstaller::IBLOCK_CODE,
                '=IBLOCK_TYPE_ID' => NewsIblockInstaller::TYPE_ID,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    /**
     * @return list<array{ID: int, CODE: string, NAME: string, SORT: int}>
     */
    private function sections(int $iblockId): array
    {
        $picked = $this->pickedSections();
        if ($picked === []) {
            return [];
        }

        $found = [];
        $rows = SectionTable::getList([
            'filter' => ['=IBLOCK_ID' => $iblockId, '=ACTIVE' => 'Y', '@CODE' => array_keys($picked)],
            'select' => ['ID', 'NAME', 'CODE'],
        ]);
        while ($row = $rows->fetch()) {
            $code = (string) ($row['CODE'] ?? '');
            if (!isset($picked[$code])) {
                continue;
            }
            $found[] = [
                'ID' => (int) $row['ID'],
                'CODE' => $code,
                'NAME' => (string) ($row['NAME'] ?? ''),
                'SORT' => $picked[$code],
            ];
        }
        usort($found, static function (array $left, array $right): int {
            return $left['SORT'] <=> $right['SORT'] ?: strcmp($left['NAME'], $right['NAME']);
        });

        return array_slice($found, 0, self::SECTION_LIMIT);
    }

    /**
     * @return array<string, int>
     */
    private function pickedSections(): array
    {
        $picked = [];
        for ($index = 1; $index <= self::SECTION_LIMIT; $index++) {
            $code = strtolower(trim((string) ($this->arParams['SECTION_' . $index] ?? '')));
            if (preg_match('/^[a-z0-9-]+$/', $code) !== 1 || isset($picked[$code])) {
                continue;
            }
            $sort = trim((string) ($this->arParams['SECTION_' . $index . '_SORT'] ?? ''));
            $picked[$code] = $sort === '' ? 500 : (int) $sort;
        }

        return $picked;
    }

    /**
     * @param array<int, array{NAME: string, PHOTO: string}> $authors
     * @return list<array<string, mixed>>
     */
    private function cards(int $iblockId, int $sectionId, array &$authors): array
    {
        $filter = [
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'Y',
        ];
        if ($sectionId > 0) {
            $filter['SECTION_ID'] = $sectionId;
        }

        $rows = \CIBlockElement::GetList(
            ['ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
            $filter,
            false,
            ['nTopCount' => self::CARD_LIMIT],
            ['ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'SHOW_COUNTER', 'IBLOCK_SECTION_ID', 'DATE_ACTIVE_FROM', 'PROPERTY_AUTHOR']
        );
        $cards = [];
        while ($row = $rows->GetNext()) {
            $cards[] = $this->card($row, $authors);
        }

        return $cards;
    }

    /**
     * @param array<int, array{NAME: string, PHOTO: string}> $authors
     * @return list<array<string, mixed>>
     */
    private function popular(int $iblockId, array &$authors): array
    {
        $ids = Views::popularIds(self::POPULAR_POOL);
        if ($ids === []) {
            return [];
        }

        $found = [];
        $rows = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                'ID' => $ids,
                'ACTIVE' => 'Y',
                'ACTIVE_DATE' => 'Y',
                'CHECK_PERMISSIONS' => 'Y',
            ],
            false,
            false,
            ['ID', 'NAME', 'DETAIL_PAGE_URL', 'SHOW_COUNTER', 'DATE_ACTIVE_FROM', 'PROPERTY_AUTHOR']
        );
        while ($row = $rows->GetNext()) {
            $found[(int) $row['ID']] = $this->card($row, $authors);
        }

        $cards = [];
        foreach ($ids as $id) {
            if (!isset($found[$id])) {
                continue;
            }
            $cards[] = $found[$id];
            if (count($cards) >= self::POPULAR_LIMIT) {
                break;
            }
        }

        return $cards;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array{NAME: string, PHOTO: string}> $authors
     * @return array<string, mixed>
     */
    private function card(array $row, array &$authors): array
    {
        $authorId = (int) ($row['PROPERTY_AUTHOR_VALUE'] ?? 0);
        if ($authorId > 0) {
            $authors[$authorId] = ['NAME' => '', 'PHOTO' => ''];
        }
        $stamp = MakeTimeStamp((string) ($row['DATE_ACTIVE_FROM'] ?? ''));
        $url = (string) ($row['~DETAIL_PAGE_URL'] ?? '');
        if (!str_starts_with($url, '/news/') || str_contains($url, '..')) {
            $url = '';
        }

        return [
            'NAME' => (string) ($row['~NAME'] ?? ''),
            'URL' => $url,
            'DATE' => $stamp > 0 ? ConvertTimeStamp($stamp, 'SHORT') : '',
            'VIEWS' => max(0, (int) ($row['SHOW_COUNTER'] ?? 0)),
            'PICTURE' => $this->picture($row['PREVIEW_PICTURE'] ?? 0),
            'SECTION_ID' => (int) ($row['IBLOCK_SECTION_ID'] ?? 0),
            'AUTHOR_ID' => $authorId,
        ];
    }

    private function picture(mixed $value): string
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

    /**
     * @param array<string, list<array<string, mixed>>> $groups
     */
    private function fillSections(int $iblockId, array &$groups): void
    {
        $ids = [];
        foreach ($groups as $cards) {
            foreach ($cards as $card) {
                $id = (int) $card['SECTION_ID'];
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }
        $names = [];
        if ($ids !== []) {
            $rows = SectionTable::getList([
                'filter' => ['=IBLOCK_ID' => $iblockId, '=ACTIVE' => 'Y', '@ID' => array_values($ids)],
                'select' => ['ID', 'NAME'],
            ]);
            while ($row = $rows->fetch()) {
                $names[(int) $row['ID']] = (string) ($row['NAME'] ?? '');
            }
        }
        foreach ($groups as $code => $cards) {
            foreach ($cards as $index => $card) {
                $groups[$code][$index]['SECTION'] = $names[(int) $card['SECTION_ID']] ?? '';
            }
        }
    }

    /**
     * @param array<int, array{NAME: string, PHOTO: string}> $authors
     * @param array<string, list<array<string, mixed>>> $groups
     * @param list<array<string, mixed>> $popular
     */
    private function fillAuthors(array &$authors, array &$groups, array &$popular): void
    {
        if ($authors !== []) {
            $userRows = [];
            $list = UserTable::getList([
                'filter' => ['=ID' => array_keys($authors), '=ACTIVE' => 'Y'],
                'select' => Avatar::select(),
            ]);
            while ($row = $list->fetch()) {
                if (is_array($row)) {
                    $userRows[] = $row;
                }
            }
            $visibility = ColleagueVisibility::viewer();
            $viewsById = [];
            foreach (Avatar::viewMany($userRows, 48, $visibility) as $view) {
                $viewsById[(int) ($view['id'] ?? 0)] = $view;
            }
            foreach ($userRows as $row) {
                $id = (int) ($row['ID'] ?? 0);
                if ($id < 1) {
                    continue;
                }
                $name = trim((string) $row['NAME'] . ' ' . (string) $row['LAST_NAME']);
                $view = $viewsById[$id] ?? null;
                $photo = is_array($view) ? (string) ($view['photo'] ?? '') : '';
                $authors[$id] = ['NAME' => $name, 'PHOTO' => $photo];
            }
        }

        $apply = static function (array $card) use ($authors): array {
            $author = $authors[$card['AUTHOR_ID']] ?? ['NAME' => '', 'PHOTO' => ''];
            $card['AUTHOR'] = $author['NAME'];
            $card['PHOTO'] = $author['PHOTO'];

            return $card;
        };
        foreach ($groups as $code => $cards) {
            $groups[$code] = array_map($apply, $cards);
        }
        $popular = array_map($apply, $popular);
    }
}
