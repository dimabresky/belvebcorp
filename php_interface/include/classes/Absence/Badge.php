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
    /** @var array<string, string> */
    private const ICON = [
        'vacation' => 'vacation',
        'sick' => 'sick',
        'trip' => 'trip',
        'training' => 'training',
        'other' => 'other',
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
     * @return array<int, array{type: string, label: string, icon: string}>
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
        if (!self::active($row)) {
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
        if ($source === 'hr' || $source === 'up') {
            return true;
        }

        return $source === 'self' && $type === 'sick';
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
     * Same rules as {@see fromRow()}, using AbsenceService list cards (newest first).
     *
     * @param list<array<string, mixed>> $items
     * @return array{type: string, label: string, icon: string}|null
     */
    public static function fromServiceCards(array $items, ?Date $today = null): ?array
    {
        $today ??= Period::today();
        foreach ($items as $item) {
            if (!is_array($item) || ($item['status'] ?? '') !== 'now') {
                continue;
            }
            $type = (string) ($item['type'] ?? '');
            if ($type === '') {
                $type = 'other';
            }
            $source = (string) ($item['source'] ?? '');
            if (!self::visibleSource($source, $type)) {
                continue;
            }
            $end = null;
            if (!($item['open'] ?? false)) {
                $end = Period::fromMixed($item['end'] ?? null);
            }
            $custom = trim((string) ($item['typeTitle'] ?? ''));

            return [
                'type' => $type,
                'label' => self::label($type, $end, $custom),
                'icon' => self::ICON[$type] ?? self::ICON['other'],
            ];
        }

        return null;
    }

    /**
     * @return array{type: string, label: string, icon: string}|null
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
            'icon' => self::ICON[$type] ?? self::ICON['other'],
        ];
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
    private static function active(array $row): bool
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