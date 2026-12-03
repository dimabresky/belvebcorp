<?php

namespace Belveb\People;

use Bitrix\Main\UserUtils;

/**
 * UserTable filter for the phone directory search (names, email, phones, department, position).
 */
final class DirectorySearch
{
    /** @var list<string> */
    private const PHONE_FIELDS = ['WORK_PHONE', 'PERSONAL_MOBILE', 'PERSONAL_PHONE', 'UF_INNER_PHONE'];

    /**
     * Bitrix filter fragment merged with {@see Employees::baseFilter()}, or null when nothing to match.
     *
     * @return array<int|string, mixed>|null
     */
    public static function filter(string $query): ?array
    {
        $query = self::normalize($query);
        if ($query === '') {
            return null;
        }

        $branches = [];
        self::appendBranch($branches, UserUtils::getAdminSearchFilter(['FIND' => $query]));
        self::appendBranch($branches, UserUtils::getUserSearchFilter(['FIND' => $query]));
        self::appendBranch($branches, self::workDepartmentBranch($query));
        self::appendBranch($branches, self::phoneBranch($query));

        if ($branches === []) {
            return null;
        }
        if (count($branches) === 1) {
            return $branches[0];
        }

        return array_merge(['LOGIC' => 'OR'], $branches);
    }

    public static function normalize(string $query): string
    {
        $query = str_replace(['%', '_'], '', trim($query));
        if ($query === '') {
            return '';
        }
        if (mb_strlen($query) > 100) {
            $query = mb_substr($query, 0, 100);
        }

        return $query;
    }

    public static function digits(string $query): string
    {
        return preg_replace('/\D+/', '', $query) ?? '';
    }

    /**
     * @return array<int|string, mixed>
     */
    public static function phoneBranch(string $query): array
    {
        $query = self::normalize($query);
        if ($query === '') {
            return [];
        }

        $or = ['LOGIC' => 'OR'];
        foreach (self::phoneNeedles($query) as $needle) {
            if ($needle === '') {
                continue;
            }
            foreach (self::PHONE_FIELDS as $field) {
                $or[] = ['%=' . $field => $needle];
            }
        }

        return count($or) > 1 ? $or : [];
    }

    /**
     * @return array<int|string, mixed>
     */
    public static function workDepartmentBranch(string $query): array
    {
        $query = self::normalize($query);
        if ($query === '') {
            return [];
        }

        return ['%=WORK_DEPARTMENT' => $query];
    }

    /**
     * @param list<array<int|string, mixed>> $branches
     * @param array<int|string, mixed> $filter
     */
    private static function appendBranch(array &$branches, array $filter): void
    {
        if ($filter === []) {
            return;
        }
        if (array_is_list($filter) && count($filter) === 1 && is_array($filter[0])) {
            $branches[] = $filter[0];

            return;
        }
        $branches[] = $filter;
    }

    /**
     * @return list<string>
     */
    private static function phoneNeedles(string $query): array
    {
        $needles = [$query];
        $digits = self::digits($query);
        if ($digits !== '' && $digits !== $query) {
            $needles[] = $digits;
        }

        return array_values(array_unique(array_filter($needles, static fn (string $value): bool => $value !== '')));
    }
}