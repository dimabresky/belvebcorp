<?php

namespace Belveb\People;

use Belveb\User\MobPhones;
use Bitrix\Main\Application;

/**
 * Digit search for formatted values in multiple UF_MOB_PHONE rows (b_utm_user).
 */
final class MobPhoneUtmSearch
{
    private const UTM_TABLE = 'b_utm_user';

    /** UTM digit search uses longer needles only (avoids huge partial matches). */
    private const UTM_MIN_NEEDLE_LENGTH = 6;

    private const MAX_USER_IDS = 2000;

    /** @var null|callable(list<string>): list<int> */
    private static $resolver = null;

    /**
     * @param null|callable(list<string>): list<int> $resolver Unit-test stub (no DB).
     */
    public static function setResolverForTests(?callable $resolver): void
    {
        self::$resolver = $resolver;
    }

    /**
     * @param list<string> $digitNeedles Contiguous digit fragments (≥ {@see DirectorySearch::MIN_QUERY_LENGTH}).
     *
     * @return list<int> User IDs (VALUE_ID for USER entity).
     */
    public static function userIdsByDigitNeedles(array $digitNeedles): array
    {
        $needles = self::utmSearchNeedles(self::normalizeNeedles($digitNeedles));
        if ($needles === []) {
            return [];
        }
        if (self::$resolver !== null) {
            $ids = (self::$resolver)($needles);
            if (!is_array($ids)) {
                return [];
            }

            return self::uniquePositiveIds($ids);
        }
        if (!MobPhones::storageReady()) {
            return [];
        }

        return self::queryUserIds($needles);
    }

    /**
     * @param list<string> $digitNeedles
     *
     * @return array<int|string, mixed> Bitrix filter fragment or empty.
     */
    public static function filterBranch(array $digitNeedles): array
    {
        $ids = self::userIdsByDigitNeedles($digitNeedles);
        if ($ids === []) {
            return [];
        }

        return ['@ID' => $ids];
    }

    /**
     * @param list<string> $digitNeedles
     *
     * @return list<int>
     */
    private static function queryUserIds(array $digitNeedles): array
    {
        $fieldId = MobPhones::fieldId();
        if ($fieldId < 1 || !class_exists(Application::class)) {
            return [];
        }

        try {
            $connection = Application::getConnection();
        } catch (\Throwable) {
            return [];
        }

        $helper = $connection->getSqlHelper();
        $table = $helper->quote(self::UTM_TABLE);
        $valueColumn = $helper->quote('VALUE');
        $fieldColumn = $helper->quote('FIELD_ID');
        $valueIdColumn = $helper->quote('VALUE_ID');
        $strippedValue = DirectorySearch::strippedColumnSql('utm.' . $valueColumn);

        $conditions = [];
        foreach ($digitNeedles as $needle) {
            $safe = $helper->forSql($needle);
            $conditions[] = $strippedValue . " LIKE '%" . $safe . "%'";
        }
        if ($conditions === []) {
            return [];
        }

        $userTable = $helper->quote('b_user');
        $userIdColumn = $helper->quote('ID');
        $activeColumn = $helper->quote('ACTIVE');

        $sql = 'SELECT DISTINCT ' . $valueIdColumn
            . ' FROM ' . $table . ' utm'
            . ' INNER JOIN ' . $userTable . ' u ON u.' . $userIdColumn . ' = utm.' . $valueIdColumn
            . ' AND u.' . $activeColumn . " = 'Y'"
            . ' WHERE utm.' . $fieldColumn . ' = ' . $fieldId
            . ' AND (' . implode(' OR ', $conditions) . ')'
            . ' ORDER BY utm.' . $valueIdColumn . ' ASC'
            . ' LIMIT ' . self::MAX_USER_IDS;

        $ids = [];
        try {
            $result = $connection->query($sql);
            while ($row = $result->fetch()) {
                if (!is_array($row)) {
                    continue;
                }
                $id = (int) ($row['VALUE_ID'] ?? 0);
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return self::uniquePositiveIds($ids);
    }

    /**
     * @param list<string> $digitNeedles
     *
     * @return list<string>
     */
    /**
     * @param list<string> $digitNeedles
     *
     * @return list<string>
     */
    public static function utmSearchNeedles(array $digitNeedles): array
    {
        $out = [];
        foreach ($digitNeedles as $needle) {
            if (strlen($needle) >= self::UTM_MIN_NEEDLE_LENGTH) {
                $out[] = $needle;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @param list<string> $digitNeedles
     *
     * @return list<string>
     */
    private static function normalizeNeedles(array $digitNeedles): array
    {
        $seen = [];
        $out = [];
        foreach ($digitNeedles as $needle) {
            if (!is_string($needle) && !is_int($needle)) {
                continue;
            }
            $digits = preg_replace('/\D+/', '', (string) $needle) ?? '';
            if (strlen($digits) < DirectorySearch::MIN_QUERY_LENGTH) {
                continue;
            }
            if (isset($seen[$digits])) {
                continue;
            }
            $seen[$digits] = true;
            $out[] = $digits;
        }

        return $out;
    }

    /**
     * @param list<int> $ids
     *
     * @return list<int>
     */
    private static function uniquePositiveIds(array $ids): array
    {
        $unique = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $unique[$id] = $id;
            }
        }

        return array_values($unique);
    }
}