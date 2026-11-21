<?php

namespace Belveb\Awards;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);
Loc::loadMessages(__DIR__ . '/AwardService.php');

final class AdminView
{
    public static function statusName(string $status): string
    {
        $text = Loc::getMessage('BELVEB_AWARDS_STATUS_' . strtoupper($status));

        return is_string($text) && $text !== '' ? $text : $status;
    }

    public static function errorText(AwardsException $exception): string
    {
        $replace = [];
        foreach ($exception->context as $key => $value) {
            $replace['#' . $key . '#'] = (string) $value;
        }
        if ($exception->error === 'transition') {
            $replace['#STATUS#'] = self::statusName((string) ($exception->context['STATUS'] ?? ''));
        }
        $text = Loc::getMessage('BELVEB_AWARDS_ERR_' . strtoupper($exception->error), $replace);
        if (!is_string($text) || $text === '') {
            $text = Loc::getMessage('BELVEB_AWARDS_ERR_GENERIC');
        }

        return is_string($text) ? $text : $exception->error;
    }

    public static function formatDate(mixed $value): string
    {
        if ($value instanceof Date) {
            return $value->format('d.m.Y');
        }

        return (string) Loc::getMessage('BELVEB_AWARDS_DASH');
    }

    public static function formatDateTime(mixed $value): string
    {
        if ($value instanceof DateTime) {
            return $value->format('d.m.Y H:i');
        }

        return (string) Loc::getMessage('BELVEB_AWARDS_DASH');
    }
}
