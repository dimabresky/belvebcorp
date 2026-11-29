<?php

namespace Belveb\Birthday;

use Belveb\People\Employees;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

/**
 * Employees whose celebration falls inside a date range.
 * The birth year stays in this class.
 */
final class Birthdays
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function between(Date $from, Date $to): array
    {
        if (Calendar::compare($from, $to) > 0) {
            return [];
        }

        $years = [];
        $cursor = Calendar::copy($from);
        while (Calendar::compare($cursor, $to) <= 0) {
            $years[$cursor->format('m-d')] = (int) $cursor->format('Y');
            $cursor = Calendar::shift($cursor, 1);
        }
        if ($years === []) {
            return [];
        }

        $filter = Employees::baseFilter();
        $filter['@BDAY_MD'] = array_keys($years);
        $list = UserTable::getList([
            'filter' => $filter,
            'select' => array_values(array_unique(array_merge(
                ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'WORK_POSITION', 'WORK_DEPARTMENT', 'PERSONAL_BIRTHDAY'],
                Avatar::select()
            ))),
            'runtime' => [
                new ExpressionField('BDAY_MD', "DATE_FORMAT(%s, '%%m-%%d')", ['PERSONAL_BIRTHDAY']),
            ],
            'data_doubling' => false,
        ]);

        $rows = [];
        while ($row = $list->fetch()) {
            $birthday = $row['PERSONAL_BIRTHDAY'] ?? null;
            if (!$birthday instanceof Date) {
                continue;
            }
            $key = $birthday->format('m-d');
            if (!isset($years[$key])) {
                continue;
            }
            $occurrence = Calendar::occurrence($birthday, $years[$key]);
            if ($occurrence === null) {
                continue;
            }
            $row['CELEBRATED'] = $occurrence;
            $rows[] = $row;
        }

        usort($rows, static function (array $left, array $right): int {
            $byDate = Calendar::compare($left['CELEBRATED'], $right['CELEBRATED']);
            if ($byDate !== 0) {
                return $byDate;
            }
            $byName = strcmp((string) ($left['LAST_NAME'] ?? ''), (string) ($right['LAST_NAME'] ?? ''));
            if ($byName !== 0) {
                return $byName;
            }
            $byFirst = strcmp((string) ($left['NAME'] ?? ''), (string) ($right['NAME'] ?? ''));
            if ($byFirst !== 0) {
                return $byFirst;
            }

            return ((int) ($left['ID'] ?? 0)) <=> ((int) ($right['ID'] ?? 0));
        });

        return $rows;
    }

    /**
     * Today's celebrations without $viewerId. 29 February in a common year is already skipped.
     *
     * @return list<array<string, mixed>>
     */
    public static function todayFor(int $viewerId, Date $today): array
    {
        $rows = self::between($today, $today);
        if ($viewerId > 0) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => (int) ($row['ID'] ?? 0) !== $viewerId
            ));
        }

        return self::visibleTo($rows, ColleagueVisibility::viewer($viewerId));
    }

    /**
     * Nearest celebrations from $from, the current user removed before the limit.
     *
     * @return list<array<string, mixed>>
     */
    public static function upcoming(Date $from, int $limit, int $excludeId = 0, int $horizonDays = 366): array
    {
        if ($limit < 1 || $horizonDays < 1) {
            return [];
        }

        $rows = self::between($from, Calendar::shift($from, $horizonDays - 1));
        if ($excludeId > 0) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => (int) ($row['ID'] ?? 0) !== $excludeId
            ));
        }

        $rows = self::visibleTo($rows, ColleagueVisibility::viewer($excludeId > 0 ? $excludeId : null));

        return array_slice(self::ordered($rows), 0, $limit);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function visibleTo(array $rows, ?ColleagueVisibility $visibility = null): array
    {
        if ($rows === []) {
            return [];
        }
        $visibility ??= ColleagueVisibility::viewer();
        $ids = [];
        foreach ($rows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        $visibility->preload($ids);

        return array_values(array_filter(
            $rows,
            static fn (array $row): bool => $visibility->canSeeBirthday((int) ($row['ID'] ?? 0))
        ));
    }

    /**
     * Date, then surname, name and patronymic. Does not change Birthdays::between().
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function ordered(array $rows): array
    {
        usort($rows, [self::class, 'byCelebration']);

        return $rows;
    }

    /**
     * @param array<string, mixed> $left
     * @param array<string, mixed> $right
     */
    private static function byCelebration(array $left, array $right): int
    {
        $byDate = Calendar::compare($left['CELEBRATED'], $right['CELEBRATED']);
        if ($byDate !== 0) {
            return $byDate;
        }

        $collator = self::collator();
        $byName = $collator instanceof \Collator
            ? (int) $collator->compare(self::sortName($left), self::sortName($right))
            : strcmp(self::fold($left), self::fold($right));
        if ($byName !== 0) {
            return $byName;
        }

        return ((int) ($left['ID'] ?? 0)) <=> ((int) ($right['ID'] ?? 0));
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function sortName(array $row): string
    {
        return trim(implode(' ', [
            (string) ($row['LAST_NAME'] ?? ''),
            (string) ($row['NAME'] ?? ''),
            (string) ($row['SECOND_NAME'] ?? ''),
        ]));
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fold(array $row): string
    {
        $name = mb_strtolower(self::sortName($row));

        return strtr($name, ['ё' => 'е', 'Ё' => 'е']);
    }

    private static function collator(): ?\Collator
    {
        static $collator = false;
        if ($collator === false) {
            $collator = class_exists(\Collator::class) ? new \Collator('ru_RU') : null;
            if ($collator instanceof \Collator) {
                $collator->setStrength(\Collator::PRIMARY);
            }
        }

        return $collator instanceof \Collator ? $collator : null;
    }
}
