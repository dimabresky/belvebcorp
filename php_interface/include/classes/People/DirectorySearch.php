<?php

namespace Belveb\People;

use Bitrix\Main\UserUtils;

/**
 * UserTable filter for the phone directory search (names, email, phones, department, position).
 */
final class DirectorySearch
{
    /** Minimum length for directory search query (employers directory component). */
    public const MIN_QUERY_LENGTH = 3;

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
        $query = self::stripLikeWildcards(trim($query));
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
     * SQL LIKE pattern that matches digits in order with arbitrary formatting between them.
     */
    public static function digitsLikePattern(string $digits): ?string
    {
        $digits = self::digits($digits);
        if (strlen($digits) < self::MIN_QUERY_LENGTH) {
            return null;
        }

        return '%' . implode('%', str_split($digits)) . '%';
    }

    public static function stripLikeWildcards(string $value): string
    {
        return str_replace(['%', '_'], '', $value);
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
        if ($digits === '') {
            return array_values(array_unique(array_filter($needles, static fn (string $value): bool => $value !== '')));
        }

        if ($digits !== $query) {
            $needles[] = $digits;
        }

        $pattern = self::digitsLikePattern($digits);
        if ($pattern !== null) {
            $needles[] = $pattern;
        }

        return array_values(array_unique(array_filter($needles, static fn (string $value): bool => $value !== '')));
    }
}