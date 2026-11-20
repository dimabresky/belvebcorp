<?php

namespace Belveb\Canteen;

use Belveb\CanteenIblockInstaller;

/**
 * Fills meal fields only when a menu file is added or replaced.
 * A save that keeps the same file leaves the editor's changes in place.
 */
final class MenuEvents
{
    private static bool $busy = false;

    /** @var array<int, int> */
    private static array $fileBefore = [];

    public static function apply(int $id, int $iblockId): void
    {
        self::fill(['ID' => $id, 'IBLOCK_ID' => $iblockId]);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterAdd(array &$fields): void
    {
        self::fill($fields);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUpdate(array &$fields): void
    {
        if (self::$busy) {
            return;
        }
        $id = (int) ($fields['ID'] ?? 0);
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        if ($id < 1 || $iblockId < 1 || $iblockId !== CanteenIblockInstaller::id()) {
            return;
        }
        self::$fileBefore[$id] = self::fileId($iblockId, $id);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterUpdate(array &$fields): void
    {
        $id = (int) ($fields['ID'] ?? 0);
        if (!array_key_exists($id, self::$fileBefore)) {
            return;
        }
        $before = self::$fileBefore[$id];
        unset(self::$fileBefore[$id]);
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        $after = self::fileId($iblockId, $id);
        if ($after < 1 || $after === $before) {
            return;
        }
        self::fill($fields);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function fill(array $fields): void
    {
        if (self::$busy) {
            return;
        }
        $id = (int) ($fields['ID'] ?? 0);
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        if ($id < 1 || $iblockId < 1 || $iblockId !== CanteenIblockInstaller::id()) {
            return;
        }

        $file = self::file($iblockId, $id);
        $error = '';
        $parsed = null;
        if (is_string($file)) {
            try {
                $parsed = MenuParser::parse($file);
            } catch (\RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        } elseif ($file === false) {
            $error = 'Загрузите файл шаблона в формате xlsx';
        }

        $values = ['PARSE_ERROR' => mb_substr($error, 0, 2000)];
        if (is_array($parsed)) {
            foreach (['breakfast' => 'BREAKFAST', 'lunch' => 'LUNCH', 'allday' => 'ALLDAY'] as $meal => $code) {
                $values[$code . '_FROM'] = $parsed['times'][$meal]['from'] ?? '';
                $values[$code . '_TO'] = $parsed['times'][$meal]['to'] ?? '';
                $rows = $parsed['dishes'][$meal] ?? [];
                $values[$code . '_DISHES'] = $rows === []
                    ? ['']
                    : array_map(static fn (array $dish): array => ['VALUE' => $dish], $rows);
            }
        }

        self::$busy = true;
        \CIBlockElement::SetPropertyValuesEx($id, $iblockId, $values);
        self::$busy = false;
    }

    private static function fileId(int $iblockId, int $id): int
    {
        $property = \CIBlockElement::GetProperty($iblockId, $id, [], ['CODE' => 'SOURCE'])->Fetch();

        return is_array($property) ? (int) ($property['VALUE'] ?? 0) : 0;
    }

    /**
     * @return string|false|null path, false when the file is the wrong type, null when there is no file
     */
    private static function file(int $iblockId, int $id): string|false|null
    {
        $fileId = self::fileId($iblockId, $id);
        if ($fileId < 1) {
            return null;
        }
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            return null;
        }
        $name = (string) ($file['ORIGINAL_NAME'] ?? $file['FILE_NAME'] ?? '');
        if (!preg_match('/\.xlsx$/i', $name)) {
            return false;
        }
        $relative = (string) ($file['SRC'] ?? '');
        if (!str_starts_with($relative, '/upload/')) {
            return null;
        }
        $path = rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') . $relative;
        $real = realpath($path);
        $upload = realpath(rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') . '/upload');
        if ($real === false || $upload === false || !str_starts_with($real, $upload . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $real;
    }
}
