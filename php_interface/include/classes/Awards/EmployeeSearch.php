<?php

namespace Belveb\Awards;

use Belveb\People\Employees;
use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

final class EmployeeSearch
{
    /**
     * @return list<array{id: int, name: string, position: string, department: string, tabNumber: string}>
     */
    public static function find(string $query, int $limit = 20): array
    {
        $query = str_replace(['%', '_'], '', trim($query));
        $length = mb_strlen($query);
        if ($length < 2) {
            return [];
        }
        if ($length > 100) {
            $query = mb_substr($query, 0, 100);
        }
        $limit = max(1, min(20, $limit));

        $select = ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'WORK_POSITION', 'WORK_DEPARTMENT'];
        $tab = Employee::tabNumberField();
        if ($tab !== null) {
            $select[] = $tab;
        }
        $list = UserTable::query()
            ->setSelect($select)
            ->setFilter(self::employedFilter())
            ->setOrder(['LAST_NAME' => 'ASC', 'NAME' => 'ASC'])
            ->setLimit($limit);
        if (preg_match('/^\d+$/', $query) === 1) {
            $names = Query::filter()
                ->logic('or')
                ->whereLike('LAST_NAME', $query . '%')
                ->whereLike('NAME', $query . '%')
                ->whereLike('SECOND_NAME', $query . '%');
            if ($tab !== null) {
                $list->where(Query::filter()->logic('or')->where($tab, $query)->where($names));
            } else {
                $list->where($names);
            }
        } else {
            $words = preg_split('/\s+/u', $query) ?: [];
            foreach ($words as $word) {
                if ($word === '') {
                    continue;
                }
                $list->where(
                    Query::filter()
                        ->logic('or')
                        ->whereLike('LAST_NAME', '%' . $word . '%')
                        ->whereLike('NAME', '%' . $word . '%')
                        ->whereLike('SECOND_NAME', '%' . $word . '%')
                );
            }
        }

        $items = [];
        foreach ($list->fetchAll() as $row) {
            $name = self::name($row);
            $items[] = [
                'id' => (int) $row['ID'],
                'name' => $name !== '' ? $name : (string) ($row['LOGIN'] ?? ''),
                'position' => trim((string) ($row['WORK_POSITION'] ?? '')),
                'department' => trim((string) ($row['WORK_DEPARTMENT'] ?? '')),
                'tabNumber' => $tab === null ? '' : trim((string) ($row[$tab] ?? '')),
            ];
        }

        return $items;
    }

    /**
     * Active employees who are still at work. Search words stay with the caller.
     *
     * @return array<int|string, mixed>
     */
    public static function employedFilter(): array
    {
        $filter = Employees::baseFilter();
        $field = Employee::dismissField();
        if ($field === null) {
            return $filter;
        }
        $filter[] = [
            'LOGIC' => 'OR',
            $field => false,
            '>=' . $field => new Date(),
        ];

        return $filter;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function name(array $row): string
    {
        $parts = array_filter([
            trim((string) ($row['LAST_NAME'] ?? '')),
            trim((string) ($row['NAME'] ?? '')),
            trim((string) ($row['SECOND_NAME'] ?? '')),
        ], static fn (string $part): bool => $part !== '');

        return trim(implode(' ', $parts));
    }
}
