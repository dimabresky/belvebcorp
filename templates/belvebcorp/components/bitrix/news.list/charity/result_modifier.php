<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

/** @var array $arResult */

Loc::loadMessages(__FILE__);

if (!function_exists('belvebCharityDaysLeft')) {
    function belvebCharityDaysLeft(string $activeTo): ?int
    {
        $date = substr(trim($activeTo), 0, 10);
        $end = DateTimeImmutable::createFromFormat('!d.m.Y', $date);
        $errors = DateTimeImmutable::getLastErrors() ?: ['warning_count' => 0, 'error_count' => 0];
        if (!$end instanceof DateTimeImmutable || $errors['warning_count'] > 0 || $errors['error_count'] > 0) {
            return null;
        }

        $today = new DateTimeImmutable('today');
        $days = (int) $today->diff($end)->format('%r%a');
        if ($days < 0) {
            return null;
        }

        return $days;
    }
}

if (!function_exists('belvebCharityCountdown')) {
    function belvebCharityCountdown(?int $days): string
    {
        if ($days === null) {
            return '';
        }
        if ($days === 0) {
            return (string) GetMessage('BELVEB_CHARITY_COUNTDOWN_TODAY');
        }

        $mod100 = $days % 100;
        $mod10 = $days % 10;
        if ($mod100 >= 11 && $mod100 <= 14) {
            $phrase = 'BELVEB_CHARITY_COUNTDOWN_MANY';
        } elseif ($mod10 === 1) {
            $phrase = 'BELVEB_CHARITY_COUNTDOWN_ONE';
        } elseif ($mod10 >= 2 && $mod10 <= 4) {
            $phrase = 'BELVEB_CHARITY_COUNTDOWN_FEW';
        } else {
            $phrase = 'BELVEB_CHARITY_COUNTDOWN_MANY';
        }

        return (string) GetMessage($phrase, ['#DAYS#' => $days]);
    }
}

if (!function_exists('belvebCharityDate')) {
    function belvebCharityDate(string $value): string
    {
        if (preg_match('/^(\d{2}\.\d{2}\.\d{4})/', trim($value), $match) !== 1) {
            return '';
        }

        return $match[1];
    }
}

if (!function_exists('belvebCharityFileSize')) {
    function belvebCharityFileSize(int $bytes): string
    {
        if ($bytes <= 0) {
            return '';
        }
        if ($bytes >= 1048576) {
            $mega = $bytes / 1048576;
            $formatted = number_format($mega, $mega >= 10 ? 0 : 1, ',', '');

            return (string) GetMessage('BELVEB_CHARITY_SIZE_MB', ['#SIZE#' => $formatted]);
        }

        return (string) GetMessage('BELVEB_CHARITY_SIZE_KB', [
            '#SIZE#' => (string) max(1, (int) round($bytes / 1024)),
        ]);
    }
}

if (!function_exists('belvebCharityFile')) {
    /**
     * @param array<string, mixed> $property
     * @return array{SRC: string, SIZE: string}
     */
    function belvebCharityFile(array $property): array
    {
        $empty = ['SRC' => '', 'SIZE' => ''];
        $value = $property['VALUE'] ?? null;
        $id = is_array($value) ? (int) ($value['ID'] ?? 0) : (int) $value;
        if ($id <= 0) {
            return $empty;
        }

        $file = CFile::GetFileArray($id);
        if (!is_array($file)) {
            return $empty;
        }

        $src = (string) ($file['SRC'] ?? '');
        if ($src === '' || str_contains($src, '..') || !str_starts_with($src, '/')) {
            return $empty;
        }

        return [
            'SRC' => $src,
            'SIZE' => belvebCharityFileSize((int) ($file['FILE_SIZE'] ?? 0)),
        ];
    }
}

if (!function_exists('belvebCharityLink')) {
    function belvebCharityLink(string $value): string
    {
        $value = trim($value);
        if (preg_match('#^https?://#i', $value) !== 1) {
            return '';
        }

        return $value;
    }
}

foreach ($arResult['ITEMS'] as $index => $item) {
    $activeTo = (string) ($item['ACTIVE_TO'] ?? '');
    $days = belvebCharityDaysLeft($activeTo);
    $status = (string) ($item['PROPERTIES']['STATUS']['VALUE_XML_ID'] ?? '');
    if ($status !== 'active' && $status !== 'closed') {
        $status = 'closed';
    }
    $info = $item['PROPERTIES']['INFO_LINK']['VALUE'] ?? '';

    $arResult['ITEMS'][$index]['CHARITY_DAYS_LEFT'] = $days;
    $arResult['ITEMS'][$index]['CHARITY_COUNTDOWN'] = belvebCharityCountdown($days);
    $arResult['ITEMS'][$index]['CHARITY_STATUS'] = $status;
    $arResult['ITEMS'][$index]['CHARITY_FROM'] = belvebCharityDate((string) ($item['ACTIVE_FROM'] ?? ''));
    $arResult['ITEMS'][$index]['CHARITY_TO'] = belvebCharityDate($activeTo);
    $arResult['ITEMS'][$index]['CHARITY_APPEAL'] = belvebCharityFile(is_array($item['PROPERTIES']['APPEAL'] ?? null) ? $item['PROPERTIES']['APPEAL'] : []);
    $arResult['ITEMS'][$index]['CHARITY_LEAFLET'] = belvebCharityFile(is_array($item['PROPERTIES']['LEAFLET'] ?? null) ? $item['PROPERTIES']['LEAFLET'] : []);
    $arResult['ITEMS'][$index]['CHARITY_INFO'] = belvebCharityLink(is_string($info) ? $info : '');
}
