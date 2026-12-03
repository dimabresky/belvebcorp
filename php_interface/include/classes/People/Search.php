<?php

namespace Belveb\People;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\UserTable;

/**
 * Active employees and bosses. An empty query returns the first 100 by surname.
 */
final class Search
{
    private const LIMIT = 100;

    /** @var list<string> */
    private const GROUPS = ['employer', 'boss'];

    /**
     * @return list<array{id: int, name: string}>
     */
    public static function find(string $query): array
    {
        if ((int) CurrentUser::get()->getId() < 1) {
            return [];
        }

        $query = DirectorySearch::normalize($query);
        if (mb_strlen($query) > self::LIMIT) {
            $query = mb_substr($query, 0, self::LIMIT);
        }
        $extra = [];
        if ($query !== '') {
            $search = DirectorySearch::filter($query);
            if ($search === null) {
                return [];
            }
            $extra[] = $search;
        }

        return array_values(self::staff($extra, self::LIMIT, $query));
    }

    public static function isStaff(int $id): bool
    {
        if ($id < 1) {
            return false;
        }

        return self::staff(['=ID' => $id], 1, '') !== [];
    }

    /**
     * @param array<int|string, mixed> $extra
     * @return array<int, array{id: int, name: string}>
     */
    private static function staff(array $extra = [], int $limit = 0, string $searchQuery = ''): array
    {
        $filter = [
            '=ACTIVE' => 'Y',
            '@GROUPS.GROUP.STRING_ID' => self::GROUPS,
        ];
        foreach ($extra as $key => $value) {
            if (is_int($key)) {
                $filter[] = $value;
            } else {
                $filter[$key] = $value;
            }
        }

        $query = [
            'filter' => $filter,
            'select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN'],
            'order' => ['LAST_NAME' => 'ASC', 'NAME' => 'ASC'],
            'data_doubling' => false,
        ];
        if ($limit > 0) {
            $query['limit'] = $limit;
        }
        if ($searchQuery !== '') {
            DirectorySearch::applyUserListRuntime($query, $searchQuery);
        }

        $people = [];
        foreach (UserTable::getList($query)->fetchAll() as $row) {
            $id = (int) $row['ID'];
            $people[$id] = ['id' => $id, 'name' => self::personName($row)];
        }

        return $people;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function personName(array $row): string
    {
        $name = trim((string) ($row['LAST_NAME'] ?? '') . ' ' . (string) ($row['NAME'] ?? ''));
        if ($name === '') {
            return (string) ($row['LOGIN'] ?? '');
        }

        return $name;
    }
}
