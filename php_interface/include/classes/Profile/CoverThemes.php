<?php

namespace Belveb\Profile;

/**
 * Cover themes in the profile banner picker.
 * Plain CSS gradients stay in presets(). Pictures are files in the site template.
 */
final class CoverThemes
{
    /**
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
     * @return list<array{code: string, name: string, type: string, css: string, image: string, fileId: int}>
     */
    public static function active(): array
    {
        $items = [];
        foreach (self::presets() as $preset) {
            $css = $preset['css'];
            if (!self::cssOk($css)) {
                self::warn($preset['code'], 'css rejected');
                continue;
            }
            $items[] = [
                'code' => $preset['code'],
                'name' => $preset['name'],
                'type' => 'gradient',
                'css' => $css,
                'image' => '',
                'fileId' => 0,
            ];
        }

        foreach (self::pictures() as $picture) {
            $items[] = [
                'code' => $picture['code'],
                'name' => $picture['name'],
                'type' => 'image',
                'css' => '',
                'image' => self::pictureUrl($picture['file']),
                'fileId' => 0,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{code: string, name: string, file: string}>
     */
    private static function pictures(): array
    {
        return [
            ['code' => 'dark-gradient', 'name' => 'Тёмный градиент', 'file' => 'cover-dark-gradient.webp'],
            ['code' => 'nebula', 'name' => 'Туманность', 'file' => 'cover-nebula.webp'],
        ];
    }

    private static function pictureUrl(string $file): string
    {
        $path = defined('SITE_TEMPLATE_PATH') ? (string) SITE_TEMPLATE_PATH : '';

        return $path . '/images/profile/' . $file;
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

    private static function warn(string $code, string $reason): void
    {
        AddMessage2Log('cover theme ' . ($code !== '' ? $code : '?') . ': ' . $reason, 'belveb.profile.cover');
    }
}
