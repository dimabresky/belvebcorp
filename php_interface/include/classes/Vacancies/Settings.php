<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class Settings
{
    public const MODULE_ID = 'belveb.vacancies';

    public const SUBTITLE_MAX = 300;

    public const PUBLIC_URL = '/employers/career/';

    public static function subtitle(): string
    {
        $text = trim((string) Option::get(self::MODULE_ID, 'subtitle', ''));
        if ($text !== '') {
            return $text;
        }
        $default = Loc::getMessage('BELVEB_VACANCIES_SUBTITLE_DEFAULT');

        return is_string($default) ? $default : '';
    }

    public static function setSubtitle(string $text, int $actorId): void
    {
        if (!Access::canEditSettings($actorId)) {
            throw new VacanciesException('access_denied');
        }
        $text = trim(strip_tags($text));
        if (mb_strlen($text) > self::SUBTITLE_MAX) {
            throw new VacanciesException('subtitle_too_long');
        }
        Option::set(self::MODULE_ID, 'subtitle', $text);
        AdminLog::add('BELVEB_VACANCIES_SETTINGS', 0, ['userId' => $actorId]);
        if (class_exists(VacancyReader::class)) {
            VacancyReader::clearCache();
        }
    }

    public static function publicUrl(): string
    {
        return self::PUBLIC_URL;
    }
}
