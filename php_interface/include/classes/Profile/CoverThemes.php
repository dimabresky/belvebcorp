<?php

namespace Belveb\Profile;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Loader;

/**
 * Active cover themes for the profile popup.
 * A gradient that is not a plain CSS gradient is left out.
 */
final class CoverThemes
{
    private const CACHE_DIR = 'belveb/profile_cover_theme';

    private const CACHE_TAG = 'belveb_profile_cover_theme';

    /**
     * @var array<string, int>|null
     */
    private static ?array $types = null;

    public static function clearCache(): void
    {
        Application::getInstance()->getTaggedCache()->clearByTag(self::CACHE_TAG);
    }

    /**
     * @return list<array{code: string, name: string, type: string, css: string, image: string, fileId: int}>
     */
    public static function active(): array
    {
        $cache = Cache::createInstance();
        if ($cache->initCache(3600, 'active', self::CACHE_DIR)) {
            $vars = $cache->getVars();

            return is_array($vars) ? array_values(array_filter($vars, 'is_array')) : [];
        }
        if (!$cache->startDataCache()) {
            return self::load();
        }

        $tagged = Application::getInstance()->getTaggedCache();
        $tagged->startTagCache(self::CACHE_DIR);
        $items = self::load();
        $tagged->registerTag(self::CACHE_TAG);
        $tagged->endTagCache();
        $cache->endDataCache($items);

        return $items;
    }

    /**
     * @return array{code: string, name: string, type: string, css: string, image: string, fileId: int}|null
     */
    public static function find(string $code): ?array
    {
        foreach (self::active() as $theme) {
            if ($theme['code'] === $code) {
                return $theme;
            }
        }

        return null;
    }

    /**
     * @return list<array{code: string, name: string, type: string, css: string, image: string, fileId: int}>
     */
    private static function load(): array
    {
        if (!Loader::includeModule('highloadblock')) {
            return [];
        }

        try {
            $rows = CoverThemeTable::getList([
                'filter' => ['=UF_ACTIVE' => 1],
                'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
                'select' => ['ID', 'UF_NAME', 'UF_CODE', 'UF_TYPE', 'UF_CSS', 'UF_IMAGE'],
            ]);
        } catch (SqlQueryException $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.profile.cover');

            return [];
        }

        $items = [];
        while ($row = $rows->fetch()) {
            $item = self::row($row);
            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{code: string, name: string, type: string, css: string, image: string, fileId: int}|null
     */
    private static function row(array $row): ?array
    {
        $code = trim((string) ($row['UF_CODE'] ?? ''));
        $name = trim((string) ($row['UF_NAME'] ?? ''));
        if ($code === '' || $code === 'custom' || $name === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $code)) {
            self::warn($code, 'reserved or empty code');

            return null;
        }

        $type = self::typeXml((int) ($row['UF_TYPE'] ?? 0));
        if ($type === 'gradient') {
            $css = trim((string) ($row['UF_CSS'] ?? ''));
            if (!self::cssOk($css)) {
                self::warn($code, 'css rejected');

                return null;
            }

            return [
                'code' => $code,
                'name' => $name,
                'type' => 'gradient',
                'css' => $css,
                'image' => '',
                'fileId' => 0,
            ];
        }
        if ($type !== 'image') {
            self::warn($code, 'unknown type');

            return null;
        }

        $fileId = (int) ($row['UF_IMAGE'] ?? 0);
        $image = CoverService::resize($fileId, 640, 160);
        if ($image === '') {
            return null;
        }

        return [
            'code' => $code,
            'name' => $name,
            'type' => 'image',
            'css' => '',
            'image' => $image,
            'fileId' => $fileId,
        ];
    }

    public static function cssOk(string $css): bool
    {
        if ($css === '' || strlen($css) > 255) {
            return false;
        }
        if (preg_match('/url\s*\(|expression|[;{}<>\'"\\\\]/i', $css)) {
            return false;
        }

        return (bool) preg_match(
            '/^(linear-gradient|radial-gradient)\([0-9A-Za-z%#.,()\s-]+\)$/',
            $css
        );
    }

    private static function typeXml(int $id): string
    {
        $types = self::types();

        return $types[$id] ?? '';
    }

    /**
     * @return array<int, string>
     */
    private static function types(): array
    {
        if (is_array(self::$types)) {
            return self::$types;
        }

        self::$types = [];
        $block = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => CoverThemeTable::getTableName()],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        $blockId = is_array($block) ? (int) $block['ID'] : 0;
        if ($blockId < 1) {
            return self::$types;
        }

        $field = \CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'HLBLOCK_' . $blockId,
            'FIELD_NAME' => 'UF_TYPE',
        ])->Fetch();
        $fieldId = is_array($field) ? (int) $field['ID'] : 0;
        if ($fieldId < 1) {
            return self::$types;
        }

        $list = \CUserFieldEnum::GetList([], ['USER_FIELD_ID' => $fieldId]);
        while ($row = $list->Fetch()) {
            $enumId = (int) ($row['ID'] ?? 0);
            $xmlId = (string) ($row['XML_ID'] ?? '');
            if ($enumId > 0 && $xmlId !== '') {
                self::$types[$enumId] = $xmlId;
            }
        }

        return self::$types;
    }

    private static function warn(string $code, string $reason): void
    {
        AddMessage2Log('cover theme ' . ($code !== '' ? $code : '?') . ': ' . $reason, 'belveb.profile.cover');
    }
}
