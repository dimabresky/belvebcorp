<?php

namespace Belveb;

/**
 * The standard preview picture field rejects SVG. A valid SVG from that field
 * is stored in the ICON property instead, and the preview field is left unchanged.
 */
final class ResourcesIconEvents
{
    /** @var array<int, int> */
    private static array $pending = [];

    /**
     * @param array<string, mixed> $fields
     */
    public static function onStartAdd(array &$fields): void
    {
        self::capture($fields, 0);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onStartUpdate(array &$fields): void
    {
        self::capture($fields, (int) ($fields['ID'] ?? 0));
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterAdd(array &$fields): void
    {
        self::store((int) ($fields['ID'] ?? 0), (int) ($fields['IBLOCK_ID'] ?? 0), 0);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterUpdate(array &$fields): void
    {
        $id = (int) ($fields['ID'] ?? 0);
        self::store($id, (int) ($fields['IBLOCK_ID'] ?? 0), $id);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function capture(array &$fields, int $key): void
    {
        $picture = $fields['PREVIEW_PICTURE'] ?? null;
        if (!is_array($picture) || !self::isResources((int) ($fields['IBLOCK_ID'] ?? 0))) {
            return;
        }
        $name = (string) ($picture['name'] ?? '');
        if (strtolower((string) pathinfo($name, PATHINFO_EXTENSION)) !== 'svg') {
            return;
        }
        $tmp = (string) ($picture['tmp_name'] ?? '');
        if ($tmp === '' || (!is_uploaded_file($tmp) && !is_file($tmp)) || !self::svgAllowed($tmp)) {
            return;
        }
        $picture['MODULE_ID'] = 'iblock';
        $picture['type'] = 'image/svg+xml';
        $fileId = (int) \CFile::SaveFile($picture, 'iblock');
        unset($fields['PREVIEW_PICTURE']);
        if ($fileId > 0) {
            self::$pending[$key] = $fileId;
        }
    }

    private static function store(int $elementId, int $iblockId, int $key): void
    {
        $fileId = self::$pending[$key] ?? 0;
        unset(self::$pending[$key]);
        if ($elementId <= 0 || $iblockId <= 0 || $fileId <= 0) {
            return;
        }
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, ['ICON' => $fileId]);
    }

    private static function isResources(int $iblockId): bool
    {
        if ($iblockId <= 0 || !\Bitrix\Main\Loader::includeModule('iblock')) {
            return false;
        }
        $row = \CIBlock::GetList([], [
            'ID' => $iblockId,
            'CODE' => 'belveb_resources',
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($row);
    }

    private static function svgAllowed(string $path): bool
    {
        $size = filesize($path);
        if ($size === false || $size <= 0 || $size > 512000) {
            return false;
        }
        $body = file_get_contents($path);
        if (!is_string($body) || stripos($body, '<svg') === false) {
            return false;
        }

        return preg_match('/<script|javascript:|on[a-z]+\s*=|<foreignObject|<iframe/i', $body) !== 1;
    }
}
