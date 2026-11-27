<?php

namespace Belveb\Profile;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);

/**
 * Reads and stores one user's profile cover. It never writes another user's row.
 */
final class CoverService
{
    /**
     * @param array<string, mixed> $userRow
     * @return array{theme: string, kind: string, css: string, url: string, dim: int, isDefault: bool}
     */
    public static function read(array $userRow): array
    {
        $dim = self::dim($userRow['UF_COVER_DIM'] ?? null);
        $theme = trim((string) ($userRow['UF_COVER_THEME'] ?? ''));
        $fileId = (int) ($userRow['UF_COVER_FILE'] ?? 0);

        if ($theme === 'custom') {
            $url = self::resize($fileId, 1920, 640);
            if ($url === '') {
                return self::fallback($dim);
            }

            return self::payload('custom', 'file', '', $url, $dim, false);
        }

        if ($theme !== '') {
            $found = CoverThemes::byCode($theme);
            if ($found === null) {
                return self::fallback($dim);
            }
            if ($found['type'] === 'gradient') {
                return self::payload($theme, 'theme', $found['css'], '', $dim, false);
            }
            if ($found['image'] !== '') {
                return self::payload($theme, 'theme', '', $found['image'], $dim, false);
            }
            $url = self::resize($found['fileId'], 1920, 640);
            if ($url === '') {
                return self::fallback($dim);
            }

            return self::payload($theme, 'theme', '', $url, $dim, false);
        }

        return self::fallback($dim);
    }

    public static function storageReady(): bool
    {
        static $ready = null;
        if (is_bool($ready)) {
            return $ready;
        }

        $found = [];
        $list = \CUserTypeEntity::GetList([], ['ENTITY_ID' => 'USER']);
        while ($row = $list->Fetch()) {
            $found[(string) ($row['FIELD_NAME'] ?? '')] = true;
        }
        $ready = isset($found['UF_COVER_THEME'], $found['UF_COVER_FILE'], $found['UF_COVER_DIM']);

        return $ready;
    }

    /**
     * @param array<string, mixed>|null $upload
     * @return array{theme: string, kind: string, css: string, url: string, dim: int, isDefault: bool}
     */
    public static function save(int $userId, string $theme, int $dim, ?array $upload, bool $reset): array
    {
        if ($userId < 1 || !self::storageReady()) {
            throw new CoverException('cover', self::phrase('BELVEB_PROFILE_ERROR_COVER'));
        }
        if ($reset) {
            $theme = '';
            $dim = 40;
            $upload = null;
        }
        $theme = trim($theme);
        if ($dim < 0 || $dim > 80 || $dim % 5 !== 0) {
            throw new CoverException('dim', self::phrase('BELVEB_PROFILE_ERROR_COVER_DIM'));
        }

        $row = self::user($userId);
        $oldFile = (int) ($row['UF_COVER_FILE'] ?? 0);
        $fields = [
            'UF_COVER_DIM' => $dim,
            'UF_COVER_THEME' => $theme,
        ];

        if ($theme === '') {
            $fields['UF_COVER_FILE'] = self::removeFile($oldFile);
        } elseif ($theme === 'custom') {
            if (is_array($upload)) {
                $file = ImageUpload::prepare($upload, 800, 150, 8000, 8000);
                if ($oldFile > 0) {
                    $file['old_id'] = $oldFile;
                }
                $fields['UF_COVER_FILE'] = $file;
            } elseif (self::resize($oldFile, 1920, 640) === '') {
                if ($oldFile < 1) {
                    throw new CoverException('theme', self::phrase('BELVEB_PROFILE_ERROR_COVER_THEME'));
                }
                $fields['UF_COVER_THEME'] = '';
                $fields['UF_COVER_FILE'] = self::removeFile($oldFile);
            }
        } else {
            $currentTheme = trim((string) ($row['UF_COVER_THEME'] ?? ''));
            if ($theme === $currentTheme) {
                $found = CoverThemes::byCode($theme);
            } else {
                $found = CoverThemes::find($theme);
            }
            if ($found === null) {
                throw new CoverException('theme', self::phrase('BELVEB_PROFILE_ERROR_COVER_THEME'));
            }
            $fields['UF_COVER_FILE'] = self::removeFile($oldFile);
        }

        $fields = array_filter(
            $fields,
            static fn (mixed $value): bool => $value !== null
        );

        global $USER;
        if (!is_object($USER) || $USER->Update($userId, $fields) !== true) {
            throw new CoverException('cover', self::phrase('BELVEB_PROFILE_ERROR_COVER'));
        }

        return self::read(self::user($userId));
    }

    /**
     * @return list<array{code: string, name: string, type: string, css: string, image: string}>
     */
    public static function themesForClient(): array
    {
        $themes = [];
        foreach (CoverThemes::active() as $theme) {
            $themes[] = [
                'code' => $theme['code'],
                'name' => $theme['name'],
                'type' => $theme['type'],
                'css' => $theme['css'],
                'image' => $theme['image'],
            ];
        }

        return $themes;
    }

    /**
     * @return array{theme: string, kind: string, css: string, url: string, dim: int, isDefault: bool}
     */
    public static function fallback(int $dim = 40): array
    {
        return self::payload('', 'default', '', self::defaultUrl(), $dim, true);
    }

    public static function resize(int $id, int $width, int $height): string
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

    /**
     * @return array<string, mixed>|null
     */
    private static function removeFile(int $oldFile): ?array
    {
        if ($oldFile < 1) {
            return null;
        }

        return [
            'del' => 'Y',
            'old_id' => $oldFile,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function user(int $userId): array
    {
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => ['ID', 'UF_COVER_THEME', 'UF_COVER_FILE', 'UF_COVER_DIM'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            throw new CoverException('cover', self::phrase('BELVEB_PROFILE_ERROR_COVER'));
        }

        return $row;
    }

    private static function dim(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 40;
        }
        $dim = (int) $value;
        if ($dim < 0 || $dim > 80) {
            return 40;
        }

        return $dim;
    }

    private static function defaultUrl(): string
    {
        $path = defined('SITE_TEMPLATE_PATH') ? (string) SITE_TEMPLATE_PATH : '';

        return $path . '/images/profile/cover.png';
    }

    /**
     * @return array{theme: string, kind: string, css: string, url: string, dim: int, isDefault: bool}
     */
    private static function payload(string $theme, string $kind, string $css, string $url, int $dim, bool $isDefault): array
    {
        return [
            'theme' => $theme,
            'kind' => $kind,
            'css' => $css,
            'url' => $url,
            'dim' => $dim,
            'isDefault' => $isDefault,
        ];
    }

    private static function phrase(string $code): string
    {
        $message = Loc::getMessage($code);

        return is_string($message) && $message !== '' ? $message : $code;
    }
}
