<?php

namespace Belveb\User;

use Bitrix\Main\Application;

/**
 * Additional personal numbers stored in UF_MOB_PHONE.
 */
final class MobPhones
{
    private const UTM_TABLE = 'b_utm_user';

    private const BATCH_CHUNK_SIZE = 200;

    /** @var null|callable(list<int>): array<int, list<string>> */
    private static $batchResolverForTests = null;
    public const FIELD = 'UF_MOB_PHONE';

    public const MAX_COUNT = 5;

    /**
     * @param mixed $value Raw Bitrix user field value
     * @return list<string>
     */
    public static function list(mixed $value): array
    {
        if (is_array($value)) {
            return self::sanitize($value);
        }
        if (is_string($value) && trim($value) !== '') {
            return self::sanitize([$value]);
        }

        return [];
    }

    /**
     * Trims values, drops empties, removes duplicates (first occurrence wins).
     *
     * @param list<mixed> $phones
     * @return list<string>
     */
    public static function sanitize(array $phones): array
    {
        $seen = [];
        $out = [];
        foreach ($phones as $phone) {
            if (!is_string($phone) && !is_int($phone) && !is_float($phone)) {
                continue;
            }
            $text = trim((string) $phone);
            if ($text === '') {
                continue;
            }
            $key = self::digitKey($text);
            if ($key !== '') {
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
            } elseif (isset($seen['@' . $text])) {
                continue;
            } else {
                $seen['@' . $text] = true;
            }
            $out[] = $text;
        }

        return $out;
    }

    /**
     * Nine national digits for a Belarus number (+375…), or empty when not recognized.
     */
    public static function digitKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';
        if (str_starts_with($digits, '375')) {
            $digits = substr($digits, 3);
        }
        if (strlen($digits) !== 9) {
            return '';
        }

        return $digits;
    }

    public static function sameNumber(string $left, string $right): bool
    {
        $leftKey = self::digitKey($left);
        $rightKey = self::digitKey($right);
        if ($leftKey !== '' && $rightKey !== '' && $leftKey === $rightKey) {
            return true;
        }

        return trim($left) === trim($right);
    }

    public static function storageReady(): bool
    {
        return self::fieldId() > 0;
    }

    public static function fieldId(): int
    {
        static $fieldId = null;
        if (is_int($fieldId)) {
            return $fieldId;
        }
        $fieldId = 0;
        if (!class_exists(\CUserTypeEntity::class)) {
            return 0;
        }
        $row = \CUserTypeEntity::GetList([], ['ENTITY_ID' => 'USER', 'FIELD_NAME' => self::FIELD])->Fetch();
        if (is_array($row)) {
            $fieldId = (int) ($row['ID'] ?? 0);
        }

        return $fieldId;
    }

    /**
     * @param null|callable(list<int>): array<int, list<string>> $resolver Unit-test stub (no DB).
     */
    public static function setBatchResolverForTests(?callable $resolver): void
    {
        self::$batchResolverForTests = $resolver;
    }

    /**
     * Single-user read; prefers one batched b_utm_user query.
     *
     * @return list<string>
     */
    public static function valuesForUser(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }
        $map = self::valuesForUsers([$userId]);

        return $map[$userId] ?? [];
    }

    /**
     * Batch load UF_MOB_PHONE rows from b_utm_user (one or few SQL queries).
     *
     * @param list<int> $userIds
     * @return array<int, list<string>>
     */
    public static function valuesForUsers(array $userIds): array
    {
        $ids = self::uniquePositiveIds($userIds);
        if ($ids === []) {
            return [];
        }
        if (self::$batchResolverForTests !== null) {
            $map = (self::$batchResolverForTests)($ids);

            return is_array($map) ? self::normalizeBatchMap($map) : [];
        }
        if (!self::storageReady()) {
            return [];
        }

        return self::queryValuesForUsers($ids);
    }

    /**
     * @param list<int> $userIds
     * @return array<int, list<string>>
     */
    private static function queryValuesForUsers(array $userIds): array
    {
        $fieldId = self::fieldId();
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
        $idColumn = $helper->quote('ID');

        $map = [];
        foreach (array_chunk($userIds, self::BATCH_CHUNK_SIZE) as $chunk) {
            $in = implode(',', array_map('intval', $chunk));
            if ($in === '') {
                continue;
            }
            $sql = 'SELECT utm.' . $valueIdColumn . ', utm.' . $valueColumn
                . ' FROM ' . $table . ' utm'
                . ' WHERE utm.' . $fieldColumn . ' = ' . $fieldId
                . ' AND utm.' . $valueIdColumn . ' IN (' . $in . ')'
                . ' ORDER BY utm.' . $valueIdColumn . ' ASC, utm.' . $idColumn . ' ASC';

            try {
                $result = $connection->query($sql);
                while ($row = $result->fetch()) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $userId = (int) ($row['VALUE_ID'] ?? 0);
                    if ($userId < 1) {
                        continue;
                    }
                    $text = trim((string) ($row['VALUE'] ?? ''));
                    if ($text === '') {
                        continue;
                    }
                    $map[$userId][] = $text;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        foreach ($map as $userId => $phones) {
            $map[$userId] = self::sanitize($phones);
        }

        return $map;
    }

    /**
     * @param array<int|string, mixed> $map
     * @return array<int, list<string>>
     */
    private static function normalizeBatchMap(array $map): array
    {
        $out = [];
        foreach ($map as $userId => $phones) {
            $id = (int) $userId;
            if ($id < 1) {
                continue;
            }
            $out[$id] = self::list($phones);
        }

        return $out;
    }

    /**
     * @param list<int> $ids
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

    /**
     * @param list<string> $phones
     * @return list<string>
     */
    public static function cap(array $phones, int $max = self::MAX_COUNT): array
    {
        if ($max < 1) {
            return [];
        }

        return array_slice(self::sanitize($phones), 0, $max);
    }
}