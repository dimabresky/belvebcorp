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
        self::scrubIcon($fields);
        self::capture($fields, 0);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onStartUpdate(array &$fields): void
    {
        self::scrubIcon($fields);
        self::capture($fields, (int) ($fields['ID'] ?? 0));
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterAdd(array &$fields): void
    {
        self::store($fields, 0);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterUpdate(array &$fields): void
    {
        self::store($fields, (int) ($fields['ID'] ?? 0));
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

    /**
     * @param array<string, mixed> $fields
     */
    private static function store(array $fields, int $key): void
    {
        $fileId = self::$pending[$key] ?? 0;
        unset(self::$pending[$key]);
        if ($fileId <= 0) {
            return;
        }
        $elementId = (int) ($fields['ID'] ?? 0);
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        if (empty($fields['RESULT']) || $elementId <= 0 || $iblockId <= 0) {
            \CFile::Delete($fileId);

            return;
        }
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, ['ICON' => $fileId]);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function scrubIcon(array &$fields): void
    {
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        if (!isset($fields['PROPERTY_VALUES']) || !is_array($fields['PROPERTY_VALUES']) || !self::isResources($iblockId)) {
            return;
        }
        $propertyId = self::iconPropertyId($iblockId);
        foreach ($fields['PROPERTY_VALUES'] as $code => &$value) {
            if ($code !== 'ICON' && (int) $code !== $propertyId) {
                continue;
            }
            self::scrubSvg($value);
        }
        unset($value);
    }

    private static function scrubSvg(mixed &$node): void
    {
        if (!is_array($node)) {
            return;
        }
        if (isset($node['tmp_name'], $node['name']) && is_string($node['tmp_name'])) {
            $extension = strtolower((string) pathinfo((string) $node['name'], PATHINFO_EXTENSION));
            $tmp = (string) $node['tmp_name'];
            if ($extension === 'svg' && ($tmp === '' || !is_file($tmp) || !self::svgAllowed($tmp))) {
                $node = ['del' => 'Y'];
            }

            return;
        }
        foreach ($node as &$child) {
            if (is_array($child)) {
                self::scrubSvg($child);
            }
        }
        unset($child);
    }

    private static function iconPropertyId(int $iblockId): int
    {
        static $ids = [];
        if (array_key_exists($iblockId, $ids)) {
            return $ids[$iblockId];
        }
        $row = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'ICON',
        ])->Fetch();
        $ids[$iblockId] = is_array($row) ? (int) $row['ID'] : 0;

        return $ids[$iblockId];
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
        $decoded = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = preg_replace('/<!--.*?-->/s', '', $decoded) ?? $decoded;
        $compact = preg_replace('/[\x00-\x20]+/', '', $decoded) ?? $decoded;
        if (preg_match('/<script|<foreignObject|<iframe|<use[\s>]|<image[\s>]|<animate|<set[\s>]|<style|<a[\s>]|href\s*=\s*["\']?(?!#)|on[a-z]+\s*=/i', $decoded) === 1) {
            return false;
        }

        return preg_match('/javascript:|data:/i', $compact) !== 1;
    }
}
