<?php

namespace Belveb\Profile;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

/**
 * Cover themes in the profile banner picker.
 * Reads from HL BelvebProfileCoverTheme, falls back to presets() when unavailable.
 */
final class CoverThemes
{
    /**
     * Reference themes for seeding and fallback.
     * @return list<array{code: string, name: string, css: string, sort: int}>
     */
    public static function presets(): array
    {
        return [
            ['code' => 'dark', 'name' => 'Тёмный', 'css' => 'linear-gradient(262deg, #bd8df6 0%, #915fdd 29.8%, #7256d8 49.4%, #5b3ecd 73%, #251a7c 100%)', 'sort' => 100],
            ['code' => 'light', 'name' => 'Светлый', 'css' => 'linear-gradient(261deg, #e9c8fc 30.5%, #d3d0fc 61%, #bdbefc 100%)', 'sort' => 200],
            ['code' => 'abstract', 'name' => 'Абстракция', 'css' => 'linear-gradient(261deg, #ecbaf2 0%, #efc1f6 30.5%, #c3a5f7 61%, #9990fb 100%)', 'sort' => 300],
        ];
    }

    /**
     * Picture seeds for installer (Variant A).
     * @return list<array{code: string, name: string, file: string, sort: int}>
     */
    public static function pictureSeeds(): array
    {
        return [
            ['code' => 'dark-gradient', 'name' => 'Тёмный градиент', 'file' => 'cover-dark-gradient.webp', 'sort' => 400],
            ['code' => 'nebula', 'name' => 'Туманность', 'file' => 'cover-nebula.webp', 'sort' => 500],
        ];
    }

    /**
     * Active themes for display (from HL or fallback).
     * @return list<array{code: string, name: string, type: string, css: string, image: string, fileId: int}>
     */
    public static function active(): array
    {
        if (!self::hlAvailable()) {
            self::warn('', 'HL unavailable, using fallback');
            return self::fallbackActive();
        }

        $cache = Cache::createInstance();
        $cacheId = 'active';
        $cacheDir = 'belveb/profile_cover_theme';
        $cacheTtl = 3600;

        if ($cache->initCache($cacheTtl, $cacheId, $cacheDir)) {
            return $cache->getVars();
        }

        $cache->startDataCache();
        $taggedCache = Application::getInstance()->getTaggedCache();
        $taggedCache->startTagCache($cacheDir);
        $taggedCache->registerTag('belveb_profile_cover_theme');

        try {
            $rows = CoverThemeTable::getList([
                'filter' => ['=UF_ACTIVE' => 1],
                'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
            ])->fetchAll();

            $items = [];
            foreach ($rows as $row) {
                $item = self::row($row);
                if ($item !== null) {
                    $items[] = $item;
                }
            }

            if ($items === []) {
                self::warn('', 'no active themes in HL, using fallback');
                $items = self::fallbackActive();
            }

            $taggedCache->endTagCache();
            $cache->endDataCache($items);

            return $items;
        } catch (\Exception $e) {
            $taggedCache->abortTagCache();
            $cache->abortDataCache();
            self::warn('', 'HL read failed: ' . $e->getMessage());

            return self::fallbackActive();
        }
    }

    /**
     * Find theme by code (checks all themes regardless of UF_ACTIVE).
     * @return array{code: string, name: string, type: string, css: string, image: string, fileId: int}|null
     */
    public static function byCode(string $code): ?array
    {
        if ($code === '' || $code === 'custom') {
            return null;
        }

        if (!self::hlAvailable()) {
            return self::fallbackByCode($code);
        }

        $all = self::all();
        return $all[$code] ?? self::fallbackByCode($code);
    }

    /**
     * Find theme by code among active themes only (for validation on save).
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

    public static function clearCache(): void
    {
        $taggedCache = Application::getInstance()->getTaggedCache();
        $taggedCache->clearByTag('belveb_profile_cover_theme');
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

    /**
     * All themes (active and inactive) keyed by code, cached separately.
     * @return array<string, array{code: string, name: string, type: string, css: string, image: string, fileId: int}>
     */
    private static function all(): array
    {
        $cache = Cache::createInstance();
        $cacheId = 'all';
        $cacheDir = 'belveb/profile_cover_theme';
        $cacheTtl = 3600;

        if ($cache->initCache($cacheTtl, $cacheId, $cacheDir)) {
            return $cache->getVars();
        }

        $cache->startDataCache();
        $taggedCache = Application::getInstance()->getTaggedCache();
        $taggedCache->startTagCache($cacheDir);
        $taggedCache->registerTag('belveb_profile_cover_theme');

        try {
            $rows = CoverThemeTable::getList([
                'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
            ])->fetchAll();

            $map = [];
            foreach ($rows as $row) {
                $item = self::row($row);
                if ($item !== null) {
                    $map[$item['code']] = $item;
                }
            }

            $taggedCache->endTagCache();
            $cache->endDataCache($map);

            return $map;
        } catch (\Exception $e) {
            $taggedCache->abortTagCache();
            $cache->abortDataCache();
            self::warn('', 'all() failed: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array{code: string, name: string, type: string, css: string, image: string, fileId: int}|null
     */
    private static function row(array $row): ?array
    {
        $code = trim((string) ($row['UF_CODE'] ?? ''));
        $name = trim((string) ($row['UF_NAME'] ?? ''));

        if ($code === '' || $code === 'custom' || !preg_match('/^[A-Za-z0-9_-]+$/', $code)) {
            self::warn($code, 'invalid code');
            return null;
        }

        if ($name === '') {
            self::warn($code, 'empty name');
            return null;
        }

        $typeId = (int) ($row['UF_TYPE'] ?? 0);
        $type = self::resolveType($typeId);
        if ($type === '') {
            self::warn($code, 'unknown type');
            return null;
        }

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

        $fileId = (int) ($row['UF_IMAGE'] ?? 0);
        if ($fileId < 1) {
            self::warn($code, 'missing file');
            return null;
        }

        $image = self::resize($fileId, 640, 160);
        if ($image === '') {
            self::warn($code, 'resize failed');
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

    private static function resolveType(int $enumId): string
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            $list = \CUserFieldEnum::GetList([], ['USER_FIELD_NAME' => 'UF_TYPE']);
            while ($row = $list->Fetch()) {
                $map[(int) $row['ID']] = (string) $row['XML_ID'];
            }
        }

        $xmlId = $map[$enumId] ?? '';
        return $xmlId === 'gradient' || $xmlId === 'image' ? $xmlId : '';
    }

    private static function resize(int $id, int $width, int $height): string
    {
        if ($id < 1) {
            return '';
        }

        $resized = \CFile::ResizeImageGet(
            $id,
            ['width' => $width, 'height' => $height],
            BX_RESIZE_IMAGE_PROPORTIONAL
        );
        if (!is_array($resized)) {
            return '';
        }

        $src = (string) ($resized['src'] ?? '');
        if ($src === '' || str_contains($src, '..')) {
            return '';
        }

        return $src;
    }

    private static function hlAvailable(): bool
    {
        return Loader::includeModule('highloadblock');
    }

    /**
     * @return list<array{code: string, name: string, type: string, css: string, image: string, fileId: int}>
     */
    private static function fallbackActive(): array
    {
        $items = [];
        foreach (self::presets() as $preset) {
            $items[] = [
                'code' => $preset['code'],
                'name' => $preset['name'],
                'type' => 'gradient',
                'css' => $preset['css'],
                'image' => '',
                'fileId' => 0,
            ];
        }

        $path = defined('SITE_TEMPLATE_PATH') ? (string) SITE_TEMPLATE_PATH : '';
        foreach (self::pictureSeeds() as $seed) {
            $items[] = [
                'code' => $seed['code'],
                'name' => $seed['name'],
                'type' => 'image',
                'css' => '',
                'image' => $path . '/images/profile/' . $seed['file'],
                'fileId' => 0,
            ];
        }

        return $items;
    }

    /**
     * @return array{code: string, name: string, type: string, css: string, image: string, fileId: int}|null
     */
    private static function fallbackByCode(string $code): ?array
    {
        foreach (self::fallbackActive() as $theme) {
            if ($theme['code'] === $code) {
                return $theme;
            }
        }

        return null;
    }

    private static function warn(string $code, string $reason): void
    {
        AddMessage2Log('cover theme ' . ($code !== '' ? $code : '?') . ': ' . $reason, 'belveb.profile.cover');
    }
}
