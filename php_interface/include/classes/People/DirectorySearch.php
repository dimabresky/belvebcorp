<?php

namespace Belveb\People;

use Belveb\User\MobPhones;
use Belveb\User\WorkPhones;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\UserUtils;

/**
 * UserTable filter for the phone directory search (names, email, phones, department, position).
 */
final class DirectorySearch
{
    /** Minimum length for directory search query (employers directory component). */
    public const MIN_QUERY_LENGTH = 3;

    /** @var array<int, list<string>>|null Batch UF_MOB_PHONE values keyed by user ID. */
    private static ?array $mobPhonesBatch = null;

    /** @var array<int, list<string>>|null Batch UF_WORK_PHONE values keyed by user ID. */
    private static ?array $workPhonesBatch = null;

    private const PHONE_DIGITS_SUFFIX = '_DIGITS';

    /** Characters removed from stored phones before digit-only LIKE (outermost first in SQL). */
    public const PHONE_STRIP_CHARS = [' ', '(', ')', '-', '+'];

    /** @var list<string> */
    private const BASE_PHONE_FIELDS = ['WORK_PHONE', 'PERSONAL_MOBILE', 'PERSONAL_PHONE', 'UF_INNER_PHONE'];

    /** @var list<string> */
    public const WORK_PHONE_FIELDS = ['WORK_PHONE', 'UF_INNER_PHONE'];

    /** @var list<string> */
    public const MOBILE_PHONE_FIELDS = ['PERSONAL_MOBILE', 'PERSONAL_PHONE'];

    /**
     * Phone columns used in UserTable filters and digit runtime fields.
     *
     * @return list<string>
     */
    public static function phoneFields(): array
    {
        $fields = self::BASE_PHONE_FIELDS;
        if (MobPhones::storageReady()) {
            $fields[] = MobPhones::FIELD;
        }
        if (WorkPhones::storageReady()) {
            $fields[] = WorkPhones::FIELD;
        }

        return $fields;
    }

    /**
     * Scalar and multi-value mobile columns for post-filter matching.
     *
     * @return list<string>
     */
    public static function mobilePhoneFields(): array
    {
        $fields = self::MOBILE_PHONE_FIELDS;
        if (MobPhones::storageReady()) {
            $fields[] = MobPhones::FIELD;
        }

        return $fields;
    }

    /**
     * Scalar and multi-value work columns for post-filter matching.
     *
     * @return list<string>
     */
    public static function workPhoneFields(): array
    {
        $fields = self::WORK_PHONE_FIELDS;
        if (WorkPhones::storageReady()) {
            $fields[] = WorkPhones::FIELD;
        }

        return $fields;
    }

    /**
     * Bitrix filter fragment merged with {@see Employees::baseFilter()}, or null when nothing to match.
     *
     * @return array<int|string, mixed>|null
     */
    /**
     * Resolves a raw directory query: empty string — no search term; null — term is present but matches nothing (e.g. wildcards only).
     */
    public static function resolveQuery(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }
        $normalized = self::normalize($raw);
        if ($normalized === '') {
            return null;
        }

        return $normalized;
    }

    public static function filter(string $query): ?array
    {
        $query = self::normalize($query);
        if ($query === '') {
            return null;
        }

        $branches = [];
        if (class_exists(UserUtils::class)) {
            self::appendBranch($branches, UserUtils::getAdminSearchFilter(['FIND' => $query]));
            self::appendBranch($branches, UserUtils::getUserSearchFilter(['FIND' => $query]));
        }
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

    /**
     * Registers ORM runtime fields for digit-only phone filters on {@see UserTable::getList}.
     *
     * @param array<string, mixed> $listQuery
     */
    public static function applyUserListRuntime(array &$listQuery, string $query): void
    {
        if (!self::needsPhoneDigitRuntime($query)) {
            return;
        }
        $listQuery['runtime'] = array_merge(
            $listQuery['runtime'] ?? [],
            self::phoneDigitRuntimeFields()
        );
    }

    public static function needsPhoneDigitRuntime(string $query): bool
    {
        return strlen(self::digits(self::normalize($query))) >= self::MIN_QUERY_LENGTH;
    }

    /**
     * @return list<ExpressionField>
     */
    public static function phoneDigitRuntimeFields(): array
    {
        $fields = [];
        foreach (self::scalarPhoneFields() as $source) {
            $fields[] = new ExpressionField(
                self::phoneDigitsFieldName($source),
                self::phoneDigitsExpressionSql(),
                [$source]
            );
        }

        return $fields;
    }

    /**
     * Scalar UserTable phone columns (excludes multiple UF_MOB_PHONE).
     *
     * @return list<string>
     */
    public static function scalarPhoneFields(): array
    {
        return self::BASE_PHONE_FIELDS;
    }

    public static function phoneDigitsFieldName(string $sourceField): string
    {
        return $sourceField . self::PHONE_DIGITS_SUFFIX;
    }

    public static function phoneDigitsExpressionSql(): string
    {
        return self::strippedColumnSql('%s');
    }

    public static function strippedColumnSql(string $columnSql): string
    {
        $sql = $columnSql;
        foreach (self::PHONE_STRIP_CHARS as $char) {
            $sql = "REPLACE($sql, '" . str_replace("'", "''", $char) . "', '')";
        }

        return $sql;
    }

    /**
     * Digit fragments for DB phone matching (full digits plus stripped country prefixes).
     *
     * @return list<string>
     */
    public static function digitLikeNeedles(string $query): array
    {
        $digits = self::digits(self::normalize($query));
        if ($digits === '') {
            return [];
        }

        $candidates = [$digits];
        if (str_starts_with($digits, '375') && strlen($digits) > 3) {
            $candidates[] = substr($digits, 3);
        }
        if (str_starts_with($digits, '80') && strlen($digits) > 2) {
            $candidates[] = substr($digits, 2);
        }

        $needles = [];
        foreach ($candidates as $candidate) {
            if (strlen($candidate) >= self::MIN_QUERY_LENGTH) {
                $needles[$candidate] = $candidate;
            }
        }

        return array_values($needles);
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

    public static function isPhoneLikeQuery(string $query): bool
    {
        return strlen(self::digits(self::normalize($query))) >= self::MIN_QUERY_LENGTH;
    }

    /**
     * @param array<int, list<string>>|null $byUserId
     */
    public static function setMobPhonesBatch(?array $byUserId): void
    {
        self::$mobPhonesBatch = $byUserId;
    }

    /**
     * @param array<int, list<string>>|null $byUserId
     */
    public static function setWorkPhonesBatch(?array $byUserId): void
    {
        self::$workPhonesBatch = $byUserId;
    }

    /**
     * @param array<string, mixed> $user
     * @param list<string> $fields
     */
    public static function matchesPhoneFields(array $user, string $query, array $fields): bool
    {
        $needle = self::normalize($query);
        if ($needle === '') {
            return false;
        }
        $digitNeedles = self::digitLikeNeedles($query);
        if ($digitNeedles === []) {
            $digits = self::digits($needle);
            if ($digits !== '' && strlen($digits) >= self::MIN_QUERY_LENGTH) {
                $digitNeedles = [$digits];
            }
        }
        foreach ($fields as $field) {
            foreach (self::phoneFieldValues($user, $field) as $value) {
                if ($value === '') {
                    continue;
                }
                if (mb_stripos($value, $needle) !== false) {
                    return true;
                }
                if ($digitNeedles === []) {
                    continue;
                }
                $fieldDigits = self::digits(self::stripPhoneFormatting($value));
                if ($fieldDigits === '') {
                    continue;
                }
                foreach ($digitNeedles as $digitNeedle) {
                    if (str_contains($fieldDigits, $digitNeedle)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function matchesMobilePhoneFields(array $user, string $query): bool
    {
        return self::matchesPhoneFields($user, $query, self::mobilePhoneFields());
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function matchesWorkPhoneFields(array $user, string $query): bool
    {
        return self::matchesPhoneFields($user, $query, self::workPhoneFields());
    }

    /**
     * @param array<string, mixed> $user
     * @return list<string>
     */
    private static function phoneFieldValues(array $user, string $field): array
    {
        if ($field === MobPhones::FIELD) {
            $userId = (int) ($user['ID'] ?? 0);
            if ($userId > 0 && self::$mobPhonesBatch !== null) {
                return self::$mobPhonesBatch[$userId] ?? [];
            }

            return MobPhones::list($user[$field] ?? null);
        }
        if ($field === WorkPhones::FIELD) {
            $userId = (int) ($user['ID'] ?? 0);
            if ($userId > 0 && self::$workPhonesBatch !== null) {
                return self::$workPhonesBatch[$userId] ?? [];
            }

            return WorkPhones::list($user[$field] ?? null);
        }
        $value = $user[$field] ?? '';
        if (is_array($value)) {
            $value = reset($value);
        }

        return [trim((string) $value)];
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function matchesNonPhoneDirectory(array $user, string $query): bool
    {
        $needle = self::normalize($query);
        if ($needle === '') {
            return false;
        }
        $name = Employees::displayName($user);
        if ($name !== '' && mb_stripos($name, $needle) !== false) {
            return true;
        }
        foreach (['EMAIL', 'WORK_DEPARTMENT', 'WORK_POSITION', 'LOGIN'] as $field) {
            $value = trim((string) ($user[$field] ?? ''));
            if ($value !== '' && mb_stripos($value, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Visible directory fields (name, email, department, position, login, user id).
     *
     * @param array<string, mixed> $user
     */
    public static function matchesVisibleDirectory(array $user, string $query): bool
    {
        $needle = self::normalize($query);
        if ($needle === '') {
            return false;
        }
        $id = (int) ($user['ID'] ?? 0);
        if ($id > 0 && preg_match('/^\d+$/', $needle) === 1 && (int) $needle === $id) {
            return true;
        }
        if (self::matchesNonPhoneDirectory($user, $query)) {
            return true;
        }
        $tokens = preg_split('/\s+/u', $needle, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($tokens) || count($tokens) < 2) {
            return false;
        }
        if (self::isSpacedDigitFragmentQuery($tokens)) {
            return false;
        }
        foreach ($tokens as $token) {
            if (!self::matchesNonPhoneDirectory($user, $token)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Spaced numeric tokens (e.g. "29 999") must not pass multi-field visible matching
     * when each fragment happens to appear in unrelated visible columns.
     *
     * @param list<string> $tokens
     */
    private static function isSpacedDigitFragmentQuery(array $tokens): bool
    {
        if (count($tokens) < 2) {
            return false;
        }
        foreach ($tokens as $token) {
            if (preg_match('/^\d+$/', $token) !== 1) {
                return false;
            }
        }

        return true;
    }

    public static function stripPhoneFormatting(string $value): string
    {
        return str_replace(self::PHONE_STRIP_CHARS, '', $value);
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
        $or[] = self::rawPhoneOr($query);

        $needles = self::digitLikeNeedles($query);
        if ($needles !== []) {
            $digitBranch = self::digitPhoneOr($needles);
            if ($digitBranch !== []) {
                $or[] = $digitBranch;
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
     * @return array<int|string, mixed>
     */
    private static function rawPhoneOr(string $needle): array
    {
        $or = ['LOGIC' => 'OR'];
        foreach (self::phoneFields() as $field) {
            $or[] = ['%=' . $field => $needle];
        }

        return $or;
    }

    /**
     * @return array<int|string, mixed>
     */
    /**
     * @param list<string> $digitNeedles
     *
     * @return array<int|string, mixed>
     */
    private static function digitPhoneOr(array $digitNeedles): array
    {
        $or = ['LOGIC' => 'OR'];
        foreach (self::scalarPhoneFields() as $field) {
            foreach ($digitNeedles as $digits) {
                $or[] = ['%=' . self::phoneDigitsFieldName($field) => '%' . $digits . '%'];
            }
        }
        $utmNeedles = MobPhoneUtmSearch::utmSearchNeedles($digitNeedles);
        $utmMobBranch = MobPhoneUtmSearch::filterBranch($utmNeedles);
        if ($utmMobBranch !== []) {
            $or[] = $utmMobBranch;
        }
        $utmWorkBranch = WorkPhoneUtmSearch::filterBranch($utmNeedles);
        if ($utmWorkBranch !== []) {
            $or[] = $utmWorkBranch;
        }

        return count($or) > 1 ? $or : [];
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
}