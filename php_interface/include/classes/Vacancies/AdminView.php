<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);
Loc::loadMessages(__DIR__ . '/ApplicationService.php');

final class AdminView
{
    public static function status(string $status): string
    {
        return self::phrase('BELVEB_VACANCIES_STATUS_' . strtoupper($status), $status);
    }

    public static function mail(string $status): string
    {
        return self::phrase('BELVEB_VACANCIES_MAIL_STATUS_' . strtoupper($status), $status);
    }

    public static function errorText(VacanciesException $exception): string
    {
        $text = $exception->getMessage();

        return $text !== '' ? $text : self::phrase('BELVEB_VACANCIES_ERR_GENERIC', $exception->error);
    }

    public static function formatDateTime(mixed $value): string
    {
        if ($value instanceof DateTime) {
            return $value->format('d.m.Y H:i');
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d.m.Y H:i');
        }

        return self::dash();
    }

    public static function dash(): string
    {
        return self::phrase('BELVEB_VACANCIES_DASH', '—');
    }

    private static function phrase(string $code, string $fallback): string
    {
        $text = Loc::getMessage($code);

        return is_string($text) && $text !== '' ? $text : $fallback;
    }
}
