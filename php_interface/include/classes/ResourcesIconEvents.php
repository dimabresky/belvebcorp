<?php

namespace Belveb;

use Bitrix\Main\Localization\Loc;

/**
 * The standard preview picture field rejects SVG. A valid SVG from that field
 * is stored in the ICON property instead, and the preview field is left unchanged.
 */
final class ResourcesIconEvents
{
    private const SVG_NS = 'http://www.w3.org/2000/svg';

    private const XLINK_NS = 'http://www.w3.org/1999/xlink';

    private const XMLNS_NS = 'http://www.w3.org/2000/xmlns/';

    private const XML_NS = 'http://www.w3.org/XML/1998/namespace';

    /** @var array<string, true> */
    private const ELEMENTS = [
        'svg' => true,
        'g' => true,
        'path' => true,
        'rect' => true,
        'circle' => true,
        'ellipse' => true,
        'line' => true,
        'polyline' => true,
        'polygon' => true,
        'defs' => true,
        'clipPath' => true,
        'linearGradient' => true,
        'radialGradient' => true,
        'stop' => true,
        'title' => true,
        'desc' => true,
        'mask' => true,
        'symbol' => true,
        'metadata' => true,
    ];

    /** @var array<string, true> */
    private const ATTRIBUTES = [
        'id' => true,
        'class' => true,
        'version' => true,
        'style' => true,
        'fill' => true,
        'fill-rule' => true,
        'fill-opacity' => true,
        'stroke' => true,
        'stroke-width' => true,
        'stroke-linecap' => true,
        'stroke-linejoin' => true,
        'stroke-miterlimit' => true,
        'stroke-dasharray' => true,
        'stroke-dashoffset' => true,
        'stroke-opacity' => true,
        'opacity' => true,
        'd' => true,
        'points' => true,
        'viewBox' => true,
        'x' => true,
        'y' => true,
        'x1' => true,
        'y1' => true,
        'x2' => true,
        'y2' => true,
        'cx' => true,
        'cy' => true,
        'r' => true,
        'rx' => true,
        'ry' => true,
        'width' => true,
        'height' => true,
        'transform' => true,
        'clip-rule' => true,
        'clip-path' => true,
        'mask' => true,
        'offset' => true,
        'stop-color' => true,
        'stop-opacity' => true,
        'gradientUnits' => true,
        'gradientTransform' => true,
        'spreadMethod' => true,
        'preserveAspectRatio' => true,
    ];

    /** @var array<string, true> */
    private const BLOCKED = [
        'script' => true,
        'style' => true,
        'foreignobject' => true,
        'iframe' => true,
        'handler' => true,
        'a' => true,
        'image' => true,
        'use' => true,
        'animate' => true,
        'animatetransform' => true,
        'animatemotion' => true,
        'animatecolor' => true,
        'set' => true,
        'object' => true,
        'embed' => true,
        'audio' => true,
        'video' => true,
        'canvas' => true,
        'form' => true,
        'input' => true,
        'button' => true,
        'textarea' => true,
        'select' => true,
        'link' => true,
        'meta' => true,
        'frame' => true,
        'frameset' => true,
        'applet' => true,
    ];

    /** @var array<int, int> */
    private static array $pending = [];

    private static bool $rejected = false;

    /**
     * @param array<string, mixed> $fields
     */
    public static function onStartAdd(array &$fields): void
    {
        self::$rejected = false;
        self::scrubIcon($fields);
        self::capture($fields, 0);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onStartUpdate(array &$fields): void
    {
        self::$rejected = false;
        self::scrubIcon($fields);
        self::capture($fields, (int) ($fields['ID'] ?? 0));
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeAdd(array &$fields): bool
    {
        return self::guard();
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUpdate(array &$fields): bool
    {
        return self::guard();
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
        if ($tmp === '' || (!is_uploaded_file($tmp) && !is_file($tmp))) {
            return;
        }
        if (!self::svgAllowed($tmp)) {
            self::$rejected = true;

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
            if ($extension === 'svg' && $tmp !== '' && is_file($tmp) && !self::svgAllowed($tmp)) {
                self::$rejected = true;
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

    private static function guard(): bool
    {
        if (!self::$rejected) {
            return true;
        }
        self::$rejected = false;
        Loc::loadMessages(__FILE__);
        self::stop((string) Loc::getMessage('BELVEB_RESOURCES_ICON_REJECTED'));

        return false;
    }

    private static function stop(string $message): void
    {
        global $APPLICATION;
        if (is_object($APPLICATION)) {
            $APPLICATION->ThrowException($message !== '' ? $message : 'BELVEB_RESOURCES_ICON_REJECTED');
        }
    }

    private static function svgAllowed(string $path): bool
    {
        $size = filesize($path);
        if ($size === false || $size <= 0 || $size > 512000) {
            return false;
        }
        $body = file_get_contents($path);
        if (!is_string($body) || $body === '' || preg_match('/<!(?!-)/', $body) === 1) {
            return false;
        }
        $errors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->resolveExternals = false;
        $dom->substituteEntities = false;
        $loaded = $dom->loadXML($body, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);
        if ($loaded !== true || $dom->doctype !== null) {
            return false;
        }
        $root = $dom->documentElement;
        if (!$root instanceof \DOMElement || $root->localName !== 'svg' || $root->namespaceURI !== self::SVG_NS) {
            return false;
        }
        foreach ($dom->childNodes as $child) {
            if ($child instanceof \DOMElement || $child instanceof \DOMComment) {
                continue;
            }
            if ($child instanceof \DOMProcessingInstruction && $child->target === 'xml') {
                continue;
            }
            if (!$child instanceof \DOMText || trim($child->textContent) !== '') {
                return false;
            }
        }

        return self::nodeAllowed($root, true, false);
    }

    private static function nodeAllowed(\DOMNode $node, bool $root, bool $inMetadata): bool
    {
        if ($node instanceof \DOMCdataSection || $node instanceof \DOMEntityReference || $node instanceof \DOMProcessingInstruction || $node instanceof \DOMDocumentType) {
            return false;
        }
        if ($node instanceof \DOMText || $node instanceof \DOMComment) {
            return true;
        }
        if (!$node instanceof \DOMElement || isset(self::BLOCKED[strtolower($node->localName)])) {
            return false;
        }
        $metadata = $inMetadata || $node->localName === 'metadata';
        if (!$inMetadata) {
            if ($node->namespaceURI !== self::SVG_NS || !isset(self::ELEMENTS[$node->localName])) {
                return false;
            }
            if (!$root && $node->localName === 'svg') {
                return false;
            }
        } elseif (strtolower($node->localName) === 'svg') {
            return false;
        }
        if ($node->attributes !== null) {
            foreach ($node->attributes as $attr) {
                if (!$attr instanceof \DOMAttr || !self::attributeAllowed($attr, $inMetadata)) {
                    return false;
                }
            }
        }
        foreach ($node->childNodes as $child) {
            if (!self::nodeAllowed($child, false, $metadata)) {
                return false;
            }
        }

        return true;
    }

    private static function attributeAllowed(\DOMAttr $attr, bool $inMetadata): bool
    {
        $name = $attr->localName;
        $ns = $attr->namespaceURI;
        if ($inMetadata) {
            if (preg_match('/^on/i', $name) === 1 && strcasecmp($name, 'orientation') !== 0) {
                return false;
            }
            if ($ns === self::XLINK_NS || $name === 'href') {
                return $name === 'href' && self::fragment($attr->value);
            }

            return self::valueAllowed($name, $attr->value);
        }
        if ($ns === self::XMLNS_NS || $name === 'xmlns') {
            if ($name === 'xmlns') {
                return $attr->value === self::SVG_NS;
            }
            if ($name === 'xlink') {
                return $attr->value === self::XLINK_NS;
            }

            return false;
        }
        if ($ns === self::XLINK_NS) {
            return $name === 'href' && self::fragment($attr->value);
        }
        if ($ns === self::XML_NS) {
            return $name === 'space' && ($attr->value === 'preserve' || $attr->value === 'default');
        }
        if (is_string($ns) && $ns !== '') {
            return false;
        }
        if (!isset(self::ATTRIBUTES[$name]) && preg_match('/^data-[A-Za-z_][\w:.-]*$/', $name) !== 1) {
            return false;
        }

        return self::valueAllowed($name, $attr->value);
    }

    private static function valueAllowed(string $name, string $value): bool
    {
        if ($name === 'href') {
            return self::fragment($value);
        }
        $compact = preg_replace('/[\x00-\x20]+/', '', $value) ?? $value;
        if (preg_match('/javascript:|data:|vbscript:/i', $compact) === 1) {
            return false;
        }
        if (strcasecmp($name, 'style') === 0 && preg_match('/expression\s*\(|@import|-moz-binding|behavior\s*:/i', $compact) === 1) {
            return false;
        }

        return preg_match('/url\s*\(/i', $compact) !== 1 || preg_match('/url\((?!#)/i', $compact) !== 1;
    }

    private static function fragment(string $value): bool
    {
        return preg_match('/^#[A-Za-z_][\w:.-]*$/', $value) === 1;
    }
}
