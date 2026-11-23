<?php

namespace Belveb\Absence;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);

final class AdminView
{
    public static function errorText(AbsenceException $exception): string
    {
        $text = $exception->getMessage();

        return $text !== '' ? $text : (string) Loc::getMessage('BELVEB_ABSENCE_ADM_ERR');
    }

    public static function typeName(string $label, string $title): string
    {
        $title = trim($title);
        if ($title === '') {
            return $label;
        }

        return $label . ' (' . $title . ')';
    }

    public static function sourceName(string $xml): string
    {
        $text = Loc::getMessage('BELVEB_ABSENCE_ADM_SOURCE_' . strtoupper($xml));

        return is_string($text) && $text !== '' ? $text : $xml;
    }

    public static function period(mixed $from, mixed $to): string
    {
        $start = Period::fromMixed($from);
        if ($start === null) {
            return '';
        }
        $end = Period::fromMixed($to);
        if ($end === null) {
            return (string) Loc::getMessage('BELVEB_ABSENCE_ADM_PERIOD_OPEN', [
                '#FROM#' => $start->format('d.m.Y'),
            ]);
        }

        return $start->format('d.m.Y') . ' – ' . $end->format('d.m.Y');
    }

    public static function moment(mixed $value): string
    {
        if ($value instanceof DateTime) {
            return $value->format('d.m.Y H:i');
        }
        if ($value instanceof Date) {
            return $value->format('d.m.Y');
        }

        return '';
    }

    public static function yesNo(bool $yes): string
    {
        return (string) Loc::getMessage($yes ? 'BELVEB_ABSENCE_ADM_YES' : 'BELVEB_ABSENCE_ADM_NO');
    }
}
