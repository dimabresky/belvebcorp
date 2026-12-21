<?php

namespace Belveb\People;

use Belveb\User\ColleagueVisibility;
use Belveb\User\MobPhones;
use Belveb\User\MobPhonesDisplay;
use Belveb\User\WorkPhones;
use Belveb\User\WorkPhonesDisplay;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

/**
 * Employees shown in the directory and on the birthday page.
 */
final class Employees
{
    /** Max rows for header search suggest (see {@see \Belveb\Site\GlobalSearch}). */
    public const DIRECTORY_SUGGEST_LIMIT = 6;

    /**
     * Active colleagues with a name. Search criteria stay with the caller.
     *
     * @return array<int|string, mixed>
     */
    public static function baseFilter(): array
    {
        return [
            '=ACTIVE' => 'Y',
            '@GROUPS.GROUP.STRING_ID' => ['employer', 'boss'],
            [
                'LOGIC' => 'OR',
                '!=NAME' => '',
                '!=LAST_NAME' => '',
            ],
        ];
    }

    /**
     * Directory list filter: base employee set, optional {@see DirectorySearch} branch.
     * Empty query — all directory employees. Non-empty with no match — null.
     *
     * @return array<int|string, mixed>|null
     */
    public static function listFilter(string $query): ?array
    {
        $resolved = DirectorySearch::resolveQuery($query);
        if ($resolved === null) {
            return null;
        }

        $filter = self::baseFilter();
        if ($resolved === '') {
            return $filter;
        }

        $search = DirectorySearch::filter($resolved);
        if ($search === null) {
            return null;
        }
        $filter[] = $search;

        return $filter;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function displayName(array $row): string
    {
        $parts = [];
        foreach (['LAST_NAME', 'NAME', 'SECOND_NAME'] as $key) {
            $part = trim((string) ($row[$key] ?? ''));
            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return implode(' ', $parts);
    }

    /**
     * Same selection as the phone directory for a non-empty query (≥ {@see DirectorySearch::MIN_QUERY_LENGTH}).
     *
     * @return list<array{id: int, name: string, position: string}>
     */
    public static function findByDirectoryQuery(string $query, int $limit = self::DIRECTORY_SUGGEST_LIMIT): array
    {
        $resolved = DirectorySearch::resolveQuery($query);
        if ($resolved === null || $resolved === '' || mb_strlen($resolved) < DirectorySearch::MIN_QUERY_LENGTH) {
            return [];
        }

        $limit = max(1, min(self::DIRECTORY_SUGGEST_LIMIT, $limit));
        $filter = self::listFilter($query);
        if ($filter === null) {
            return [];
        }

        $phoneLike = DirectorySearch::isPhoneLikeQuery($resolved);
        $select = ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'WORK_POSITION'];
        if ($phoneLike) {
            $select = WorkPhonesDisplay::appendSelect(MobPhonesDisplay::appendSelect(array_values(array_unique(array_merge(
                $select,
                ['EMAIL', 'LOGIN', 'WORK_DEPARTMENT', 'WORK_PHONE', 'PERSONAL_MOBILE', 'PERSONAL_PHONE', 'UF_INNER_PHONE']
            )))));
        }
        $fetchLimit = $phoneLike ? min(100, max($limit * 15, 50)) : $limit;
        $listQuery = [
            'filter' => $filter,
            'select' => $select,
            'order' => [
                'LAST_NAME' => 'ASC',
                'NAME' => 'ASC',
                'SECOND_NAME' => 'ASC',
                'ID' => 'ASC',
            ],
            'limit' => $fetchLimit,
            'data_doubling' => false,
        ];
        DirectorySearch::applyUserListRuntime($listQuery, $resolved);

        $users = [];
        $list = UserTable::getList($listQuery);
        while ($user = $list->fetch()) {
            if (is_array($user)) {
                $users[] = $user;
            }
        }
        $rows = [];
        foreach (self::filterDirectoryResults($users, $query) as $user) {
            $id = (int) ($user['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $name = self::displayName($user);
            if ($name === '') {
                continue;
            }
            $rows[] = [
                'id' => $id,
                'name' => $name,
                'position' => trim((string) ($user['WORK_POSITION'] ?? '')),
            ];
            if (count($rows) >= $limit) {
                break;
            }
        }

        return $rows;
    }

    /**
     * Drops hits that match only via mobile phones hidden from colleagues.
     *
     * @param list<array<string, mixed>> $users
     * @return list<array<string, mixed>>
     */
    public static function filterDirectoryResults(array $users, string $query): array
    {
        if ($users === [] || !DirectorySearch::isPhoneLikeQuery($query)) {
            return $users;
        }
        $visibility = ColleagueVisibility::viewer();
        $visibility->preload(array_map(
            static fn (array $user): int => (int) ($user['ID'] ?? 0),
            $users
        ));
        $mobIds = [];
        foreach ($users as $user) {
            $id = (int) ($user['ID'] ?? 0);
            if ($id > 0) {
                $mobIds[] = $id;
            }
        }
        DirectorySearch::setMobPhonesBatch(MobPhones::valuesForUsers($mobIds));
        DirectorySearch::setWorkPhonesBatch(WorkPhones::valuesForUsers($mobIds));
        try {
            $kept = [];
            foreach ($users as $user) {
                if (self::keepDirectoryUser($user, $query, $visibility)) {
                    $kept[] = $user;
                }
            }

            return $kept;
        } finally {
            DirectorySearch::setMobPhonesBatch(null);
            DirectorySearch::setWorkPhonesBatch(null);
        }
    }

    /**
     * @param array<string, mixed> $user
     */
    private static function keepDirectoryUser(array $user, string $query, ColleagueVisibility $visibility): bool
    {
        $id = (int) ($user['ID'] ?? 0);
        if ($id < 1) {
            return false;
        }
        if ($visibility->canSeeMobile($id)) {
            return true;
        }
        if (DirectorySearch::matchesVisibleDirectory($user, $query)) {
            return true;
        }
        if ($visibility->canSeeWorkPhone($id)) {
            if (DirectorySearch::matchesWorkPhoneFields($user, $query)) {
                return true;
            }
        } elseif (DirectorySearch::matchesWorkPhoneFields($user, $query)) {
            return false;
        }
        if (DirectorySearch::matchesMobilePhoneFields($user, $query)) {
            return false;
        }

        return true;
    }

    /**
     * Active employees whose UF_START_DATE falls in [$from, $to], inclusive.
     */
    public static function countStartedBetween(Date $from, Date $to): int
    {
        $entity = UserTable::getEntity();
        if (!$entity->hasField('UF_START_DATE')) {
            throw new \RuntimeException('User field UF_START_DATE is missing');
        }

        $fromValue = $from;
        $toValue = $to;
        if ($entity->getField('UF_START_DATE') instanceof DatetimeField) {
            $fromValue = new DateTime($from->format('Y-m-d') . ' 00:00:00', 'Y-m-d H:i:s');
            $toValue = new DateTime($to->format('Y-m-d') . ' 23:59:59', 'Y-m-d H:i:s');
        }

        $count = 0;
        $list = UserTable::getList([
            'filter' => array_merge(self::baseFilter(), [
                '>=UF_START_DATE' => $fromValue,
                '<=UF_START_DATE' => $toValue,
            ]),
            'select' => ['ID'],
            'data_doubling' => false,
        ]);
        while ($list->fetch()) {
            $count++;
        }

        return $count;
    }
}
