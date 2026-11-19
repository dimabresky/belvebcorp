<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if (!function_exists('belvebAssociationRich')) {
    function belvebAssociationRich(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $hasTag = static function (string $html): bool {
            return preg_match('/<\/?[a-z][\w:-]*(?:\s[^>]*)?>/i', $html) === 1;
        };
        if (!$hasTag($value) && str_contains($value, '&lt;')) {
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($hasTag($decoded)) {
                $value = $decoded;
            }
        }
        if (!$hasTag($value)) {
            return '';
        }

        return \Belveb\RichText::clean($value);
    }
}

if (!function_exists('belvebAssociationText')) {
    function belvebAssociationText(array $item, string $code): string
    {
        $property = $item['PROPERTIES'][$code] ?? null;
        if (!is_array($property)) {
            return '';
        }
        $value = $property['~VALUE'] ?? $property['VALUE'] ?? '';
        if (!is_string($value)) {
            return '';
        }

        return trim($value);
    }
}

if (!function_exists('belvebAssociationFile')) {
    /**
     * @return array{src: string, width: int, height: int}
     */
    function belvebAssociationFile(array $item, string $code): array
    {
        $empty = ['src' => '', 'width' => 0, 'height' => 0];
        $property = $item['PROPERTIES'][$code] ?? null;
        if (!is_array($property)) {
            return $empty;
        }
        $id = (int) ($property['VALUE'] ?? 0);
        if ($id <= 0) {
            return $empty;
        }
        $file = \CFile::GetFileArray($id);
        if (!is_array($file)) {
            return $empty;
        }
        $src = (string) ($file['SRC'] ?? '');
        if (preg_match('#^/upload/[A-Za-z0-9_./-]+$#', $src) !== 1 || str_contains($src, '..')) {
            return $empty;
        }

        return [
            'src' => $src,
            'width' => max(0, (int) ($file['WIDTH'] ?? 0)),
            'height' => max(0, (int) ($file['HEIGHT'] ?? 0)),
        ];
    }
}

if (!function_exists('belvebAssociationDocument')) {
    function belvebAssociationDocument(array $item, string $code): string
    {
        $file = belvebAssociationFile($item, $code);
        $src = $file['src'];
        $extension = strtolower(pathinfo($src, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'doc', 'docx'], true)) {
            return '';
        }

        return $src;
    }
}

if (!function_exists('belvebAssociationHex')) {
    function belvebAssociationHex(string $value): string
    {
        $value = strtoupper(trim($value));
        if (preg_match('/^#[0-9A-F]{6}$/', $value) !== 1) {
            return '';
        }

        return $value;
    }
}

if (!function_exists('belvebAssociationBadgeText')) {
    function belvebAssociationBadgeText(string $background): string
    {
        $known = [
            '#EEF2FF' => '#6177F3',
            '#FFF1F2' => '#BE123C',
            '#ECFDF5' => '#047857',
            '#FFFBEB' => '#B45309',
            '#F0F9FF' => '#0369A1',
        ];
        if (isset($known[$background])) {
            return $known[$background];
        }

        $red = hexdec(substr($background, 1, 2)) / 255;
        $green = hexdec(substr($background, 3, 2)) / 255;
        $blue = hexdec(substr($background, 5, 2)) / 255;
        $max = max($red, $green, $blue);
        $min = min($red, $green, $blue);
        $lightness = ($max + $min) / 2;
        $delta = $max - $min;
        $hue = 0.0;
        $saturation = 0.0;
        if ($delta > 0.0) {
            $saturation = $lightness > 0.5 ? $delta / (2 - $max - $min) : $delta / ($max + $min);
            if ($max === $red) {
                $hue = (($green - $blue) / $delta) + ($green < $blue ? 6 : 0);
            } elseif ($max === $green) {
                $hue = (($blue - $red) / $delta) + 2;
            } else {
                $hue = (($red - $green) / $delta) + 4;
            }
            $hue /= 6;
        }
        if ($saturation < 0.45) {
            $saturation = 0.45;
        }
        $rgb = belvebAssociationHslToRgb($hue, $saturation, 0.32);

        return sprintf('#%02X%02X%02X', $rgb[0], $rgb[1], $rgb[2]);
    }
}

if (!function_exists('belvebAssociationHslToRgb')) {
    /**
     * @return array{0: int, 1: int, 2: int}
     */
    function belvebAssociationHslToRgb(float $hue, float $saturation, float $lightness): array
    {
        $channel = static function (float $p, float $q, float $t): float {
            if ($t < 0) {
                $t += 1;
            }
            if ($t > 1) {
                $t -= 1;
            }
            if ($t < 1 / 6) {
                return $p + ($q - $p) * 6 * $t;
            }
            if ($t < 0.5) {
                return $q;
            }
            if ($t < 2 / 3) {
                return $p + ($q - $p) * (2 / 3 - $t) * 6;
            }

            return $p;
        };

        if ($saturation <= 0.0) {
            $gray = (int) round($lightness * 255);

            return [$gray, $gray, $gray];
        }

        $q = $lightness < 0.5 ? $lightness * (1 + $saturation) : $lightness + $saturation - $lightness * $saturation;
        $p = 2 * $lightness - $q;

        return [
            (int) round($channel($p, $q, $hue + 1 / 3) * 255),
            (int) round($channel($p, $q, $hue) * 255),
            (int) round($channel($p, $q, $hue - 1 / 3) * 255),
        ];
    }
}

if (!function_exists('belvebAssociationInitials')) {
    function belvebAssociationInitials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($parts) || $parts === []) {
            return '';
        }
        $first = mb_substr($parts[0], 0, 1);
        if (count($parts) === 1) {
            return mb_strtoupper($first);
        }
        $last = mb_substr($parts[count($parts) - 1], 0, 1);

        return mb_strtoupper($first . $last);
    }
}

if (!function_exists('belvebAssociationMail')) {
    function belvebAssociationMail(string $value): string
    {
        $value = trim($value);
        if (preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $value) !== 1) {
            return '';
        }

        return $value;
    }
}

if (!function_exists('belvebAssociationUrl')) {
    function belvebAssociationUrl(string $value): string
    {
        $value = trim($value);
        if ($value === '' || str_contains($value, '..') || str_contains($value, '\\')) {
            return '';
        }
        if (preg_match('#^https://[A-Za-z0-9._~:/?#\[\]@!$&\'()*+,;=%-]{1,500}$#', $value) === 1) {
            return $value;
        }
        if (str_starts_with($value, '/') && !str_contains($value, '//') && preg_match('#^/[\p{L}\p{N}._~/%+-]*$#u', $value) === 1) {
            return $value;
        }

        return '';
    }
}

if (!function_exists('belvebAssociationPhone')) {
    /**
     * @return array{label: string, tel: string}
     */
    function belvebAssociationPhone(string $value): array
    {
        $label = trim($value);
        if (preg_match('/^\+?[0-9 ()-]{5,30}$/', $label) !== 1) {
            return ['label' => '', 'tel' => ''];
        }
        $tel = preg_replace('/[^0-9+]/', '', $label);
        if (!is_string($tel) || preg_match('/^\+?[0-9]{5,20}$/', $tel) !== 1) {
            return ['label' => '', 'tel' => ''];
        }

        return ['label' => $label, 'tel' => $tel];
    }
}

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
foreach ($items as $index => $item) {
    if (!is_array($item)) {
        continue;
    }
    $code = (string) ($item['CODE'] ?? '');
    $detail = '';
    if (preg_match('/^[a-z0-9-]{1,100}$/', $code) === 1) {
        $detail = '/resources/obedineniya/' . $code . '/';
    }
    $background = belvebAssociationHex(belvebAssociationText($item, 'BADGE_BG'));
    if ($background === '') {
        $background = '#EEF2FF';
    }
    $phone = belvebAssociationPhone(belvebAssociationText($item, 'CHAIR_PHONE'));
    $deputyPhone = belvebAssociationPhone(belvebAssociationText($item, 'DEPUTY_PHONE'));
    $preview = trim((string) ($item['~PREVIEW_TEXT'] ?? ''));
    $previewHtml = belvebAssociationRich($preview);
    if ($previewHtml === '' && strtolower((string) ($item['PREVIEW_TEXT_TYPE'] ?? '')) === 'html') {
        $preview = html_entity_decode($preview, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    $detailText = trim((string) ($item['~DETAIL_TEXT'] ?? ''));
    $detailHtml = belvebAssociationRich($detailText);
    if ($detailHtml === '' && strtolower((string) ($item['DETAIL_TEXT_TYPE'] ?? '')) === 'html') {
        $detailText = html_entity_decode($detailText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    $arResult['ITEMS'][$index]['ASSOCIATION'] = [
        'NAME' => trim((string) ($item['~NAME'] ?? $item['NAME'] ?? '')),
        'PREVIEW' => $preview,
        'PREVIEW_HTML' => $previewHtml,
        'DETAIL' => $detailText,
        'DETAIL_HTML' => $detailHtml,
        'SHORT_NAME' => belvebAssociationText($item, 'SHORT_NAME'),
        'BADGE_BG' => $background,
        'BADGE_TEXT' => belvebAssociationBadgeText($background),
        'ICON' => belvebAssociationFile($item, 'ICON'),
        'CHAIR_PHOTO' => belvebAssociationFile($item, 'CHAIR_PHOTO'),
        'CHAIR_NAME' => belvebAssociationText($item, 'CHAIR_NAME'),
        'CHAIR_INITIALS' => belvebAssociationInitials(belvebAssociationText($item, 'CHAIR_NAME')),
        'CHAIR_POSITION' => belvebAssociationText($item, 'CHAIR_POSITION'),
        'CHAIR_PHONE' => $phone['label'],
        'CHAIR_TEL' => $phone['tel'],
        'CHAIR_EMAIL' => belvebAssociationMail(belvebAssociationText($item, 'CHAIR_EMAIL')),
        'CHAIR_ABOUT' => belvebAssociationText($item, 'CHAIR_ABOUT'),
        'JOIN_FILE' => belvebAssociationDocument($item, 'JOIN_FILE'),
        'DEPUTY_PHOTO' => belvebAssociationFile($item, 'DEPUTY_PHOTO'),
        'DEPUTY_NAME' => belvebAssociationText($item, 'DEPUTY_NAME'),
        'DEPUTY_INITIALS' => belvebAssociationInitials(belvebAssociationText($item, 'DEPUTY_NAME')),
        'DEPUTY_POSITION' => belvebAssociationText($item, 'DEPUTY_POSITION'),
        'DEPUTY_PHONE' => $deputyPhone['label'],
        'DEPUTY_TEL' => $deputyPhone['tel'],
        'DEPUTY_EMAIL' => belvebAssociationMail(belvebAssociationText($item, 'DEPUTY_EMAIL')),
        'JOIN_TEXT' => belvebAssociationText($item, 'JOIN_TEXT'),
        'EMAIL' => belvebAssociationMail(belvebAssociationText($item, 'APPLY_EMAIL')),
        'APPLY_URL' => belvebAssociationUrl(belvebAssociationText($item, 'APPLY_URL')),
        'DETAIL_URL' => $detail,
    ];
}
