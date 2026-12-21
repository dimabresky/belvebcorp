<?php

namespace Belveb\People;

use Belveb\User\MobPhonesDisplay;
use Belveb\User\WorkPhonesDisplay;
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

        $phoneLike = $query !== '' && DirectorySearch::isPhoneLikeQuery($query);
        $fetchLimit = $phoneLike
            ? min(500, max(self::LIMIT * 15, 50))
            : self::LIMIT;

        return array_values(self::staff($extra, self::LIMIT, $query, $phoneLike, $fetchLimit));
    }

    public static function isStaff(int $id): bool
    {
        if ($id < 1) {
            return false;
        }

        return self::staff(['=ID' => $id], 1, '', false, 1) !== [];
    }

    /**
     * @param array<int|string, mixed> $extra
     * @return array<int, array{id: int, name: string}>
     */
    private static function staff(
        array $extra = [],
        int $resultLimit = 0,
        string $searchQuery = '',
        bool $phoneLike = false,
        int $fetchLimit = 0,
    ): array {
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

        $select = ['ID', 'NAME', 'LAST_NAME', 'LOGIN'];
        if ($phoneLike) {
            $select = WorkPhonesDisplay::appendSelect(MobPhonesDisplay::appendSelect(array_values(array_unique(array_merge(
                $select,
                [
                    'SECOND_NAME',
                    'EMAIL',
                    'WORK_DEPARTMENT',
                    'WORK_POSITION',
                    'WORK_PHONE',
                    'PERSONAL_MOBILE',
                    'PERSONAL_PHONE',
                    'UF_INNER_PHONE',
                ]
            )))));
        }

        $query = [
            'filter' => $filter,
            'select' => $select,
            'order' => ['LAST_NAME' => 'ASC', 'NAME' => 'ASC'],
            'data_doubling' => false,
        ];
        $fetchLimit = $fetchLimit > 0 ? $fetchLimit : $resultLimit;
        if ($fetchLimit > 0) {
            $query['limit'] = $fetchLimit;
        }
        if ($searchQuery !== '') {
            DirectorySearch::applyUserListRuntime($query, $searchQuery);
        }

        $users = UserTable::getList($query)->fetchAll();
        if ($phoneLike && $searchQuery !== '') {
            $users = Employees::filterDirectoryResults($users, $searchQuery);
        }

        $people = [];
        foreach ($users as $row) {
            $id = (int) $row['ID'];
            $people[$id] = ['id' => $id, 'name' => self::personName($row)];
            if ($resultLimit > 0 && count($people) >= $resultLimit) {
                break;
            }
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
