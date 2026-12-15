<?php

namespace Belveb\Absence;

use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;

Loc::loadMessages(__FILE__);

/**
 * Current absence badge for profile and directory. Board lists skip self sick; here it is shown.
 */
final class Badge
{
    public const TYPE_SICK = 'sick';

    public const TYPE_VACATION = 'vacation';

    public const TYPE_TRIP = 'trip';

    public const TYPE_TRAINING = 'training';

    /** @var array<string, string> */
    private const ICON = [
        self::TYPE_SICK => self::TYPE_SICK,
        self::TYPE_VACATION => self::TYPE_VACATION,
        self::TYPE_TRIP => self::TYPE_TRIP,
        self::TYPE_TRAINING => self::TYPE_TRAINING,
    ];

    public static function forUser(int $userId): ?array
    {
        if ($userId < 1) {
            return null;
        }
        $map = self::forUsers([$userId]);

        return $map[$userId] ?? null;
    }

    /**
     * @param list<int> $userIds
     * @return array<int, array{type: string, label: string, icon: string|null}>
     */
    public static function forUsers(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        if ($userIds === []) {
            return [];
        }

        try {
            Enums::id('UF_TYPE', 'sick');
        } catch (AbsenceException) {
            return [];
        }

        $today = Period::today();
        try {
            $rows = AbsenceTable::getList([
                'filter' => [
                    '@UF_USER_ID' => $userIds,
                    '<=UF_DATE_FROM' => $today,
                    [
                        'LOGIC' => 'OR',
                        ['>=UF_DATE_TO' => $today],
                        ['=UF_DATE_TO' => null],
                    ],
                ],
                'order' => ['UF_DATE_FROM' => 'DESC', 'ID' => 'DESC'],
            ])->fetchAll();
        } catch (SqlQueryException) {
            return [];
        }

        $badges = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $userId = (int) ($row['UF_USER_ID'] ?? 0);
            if ($userId < 1 || isset($badges[$userId])) {
                continue;
            }
            if (!self::visible($row, $today)) {
                continue;
            }
            $badge = self::fromRow($row, $today);
            if ($badge !== null) {
                $badges[$userId] = $badge;
            }
        }

        return $badges;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function visible(array $row, ?Date $today = null): bool
    {
        if (!self::rowIsActive($row)) {
            return false;
        }
        $from = Period::fromMixed($row['UF_DATE_FROM'] ?? null);
        if ($from === null) {
            return false;
        }
        $to = Period::fromMixed($row['UF_DATE_TO'] ?? null);
        $today ??= Period::today();
        if (!self::covers($from, $to, $today)) {
            return false;
        }

        $source = Enums::xml((int) ($row['UF_SOURCE'] ?? 0));
        $type = Enums::xml((int) ($row['UF_TYPE'] ?? 0));

        return self::visibleSource($source, $type);
    }

    public static function visibleSource(string $source, string $type): bool
    {
        return SelfPolicy::showsInBadge($type, $source);
    }

    public static function covers(Date $from, ?Date $to, Date $today): bool
    {
        if ($from->getTimestamp() > $today->getTimestamp()) {
            return false;
        }
        if ($to !== null && $to->getTimestamp() < $today->getTimestamp()) {
            return false;
        }

        return true;
    }

    /**
     * @return array{type: string, label: string, icon: string|null}|null
     */
    public static function fromRow(array $row, ?Date $today = null): ?array
    {
        $today ??= Period::today();
        if (!self::visible($row, $today)) {
            return null;
        }
        $type = Enums::xml((int) ($row['UF_TYPE'] ?? 0));
        if ($type === '') {
            $type = 'other';
        }
        $to = Period::fromMixed($row['UF_DATE_TO'] ?? null);
        $custom = trim((string) ($row['UF_TYPE_TITLE'] ?? ''));

        return [
            'type' => $type,
            'label' => self::label($type, $to, $custom),
            'icon' => self::iconKey($type),
        ];
    }

    public static function iconKey(string $type): ?string
    {
        if ($type === '') {
            return null;
        }

        return self::ICON[$type] ?? null;
    }

    public static function label(string $type, ?Date $end, string $customTitle = ''): string
    {
        if ($type === 'sick') {
            return self::phrase('BELVEB_ABSENCE_BADGE_LABEL_SICK');
        }
        if ($type === 'other' && $customTitle !== '') {
            return $customTitle;
        }
        if ($end !== null) {
            $date = $end->format('d.m.Y');

            return match ($type) {
                'vacation' => self::phrase('BELVEB_ABSENCE_BADGE_LABEL_VACATION_UNTIL', ['#DATE#' => $date]),
                'trip' => self::phrase('BELVEB_ABSENCE_BADGE_LABEL_TRIP_UNTIL', ['#DATE#' => $date]),
                'training' => self::phrase('BELVEB_ABSENCE_BADGE_LABEL_TRAINING_UNTIL', ['#DATE#' => $date]),
                default => self::phrase('BELVEB_ABSENCE_BADGE_LABEL_OTHER'),
            };
        }

        return match ($type) {
            'vacation' => self::phrase('BELVEB_ABSENCE_BADGE_LABEL_VACATION'),
            'trip' => self::phrase('BELVEB_ABSENCE_BADGE_LABEL_TRIP'),
            'training' => self::phrase('BELVEB_ABSENCE_BADGE_LABEL_TRAINING'),
            default => self::phrase('BELVEB_ABSENCE_BADGE_LABEL_OTHER'),
        };
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function rowIsActive(array $row): bool
    {
        if (!array_key_exists('UF_ACTIVE', $row) || $row['UF_ACTIVE'] === null || $row['UF_ACTIVE'] === '') {
            return true;
        }

        return (int) $row['UF_ACTIVE'] !== 0;
    }

    /**
     * @param array<string, string> $replace
     */
    private static function phrase(string $code, array $replace = []): string
    {
        $message = Loc::getMessage($code, $replace);

        return is_string($message) && $message !== '' ? $message : $code;
    }
}