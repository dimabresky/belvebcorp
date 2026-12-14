<?php

namespace Belveb\Auth;

use Bitrix\Main\UserConsent\Consent;
use Bitrix\Main\UserConsent\Internals\ConsentTable;

/**
 * Records and revokes Bitrix user consents for the three visibility agreements.
 *
 * ConsentTable has no IS_ACCEPTED: a consent row means the user once accepted. Revocation is
 * stored in CUserOptions belveb.auth / revoked (comma-separated agreement ids).
 */
final class ConsentSync
{
    private const CATEGORY = 'belveb.auth';

    private const REVOKED_NAME = 'revoked';

    /**
     * @param list<int|string> $chosenIds
     */
    public static function apply(int $userId, array $chosenIds, string $url, bool $revokeMissing): bool
    {
        if ($userId < 1) {
            return false;
        }
        try {
            $active = Consents::ids();
            $chosen = Consents::chosen($active, $chosenIds);
            if ($chosen === null) {
                AddMessage2Log('consent apply: rejected agreement id(s)', 'belveb.consent');

                return false;
            }
            $chosenSet = array_fill_keys($chosen, true);
            $revoked = self::revokedIds($userId);
            foreach ($active as $agreementId) {
                $on = isset($chosenSet[$agreementId]);
                if ($on) {
                    $revoked = array_values(array_filter(
                        $revoked,
                        static fn (int $id): bool => $id !== $agreementId
                    ));
                    if (!self::hasConsentRow($userId, $agreementId)) {
                        $saved = Consent::addByContext($agreementId, null, null, [
                            'USER_ID' => $userId,
                            'URL' => $url,
                        ]);
                        if ($saved === null) {
                            AddMessage2Log('consent apply: addByContext failed for agreement ' . $agreementId, 'belveb.consent');

                            return false;
                        }
                    }
                    continue;
                }
                if ($revokeMissing && self::isAccepted($userId, $agreementId)) {
                    if (!in_array($agreementId, $revoked, true)) {
                        $revoked[] = $agreementId;
                    }
                }
            }

            return self::saveRevoked($userId, $revoked);
        } catch (\Throwable $exception) {
            self::log($exception);

            return false;
        }
    }

    /**
     * @return list<int>
     */
    public static function acceptedIds(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }
        try {
            $active = Consents::ids();
            if ($active === []) {
                return [];
            }
            $accepted = [];
            foreach ($active as $agreementId) {
                if (self::isAccepted($userId, $agreementId)) {
                    $accepted[] = $agreementId;
                }
            }

            return $accepted;
        } catch (\Throwable $exception) {
            self::log($exception);

            return [];
        }
    }

    /**
     * @return array{ids: list<int>}
     */
    public static function state(int $userId): array
    {
        return [
            'ids' => self::acceptedIds($userId),
        ];
    }

    /**
     * Agreement ids explicitly revoked by the user (still may have ConsentTable history).
     *
     * @return list<int>
     */
    public static function revokedAgreementIds(int $userId): array
    {
        return self::revokedIds($userId);
    }

    public static function isAccepted(int $userId, int $agreementId): bool
    {
        if ($userId < 1 || $agreementId < 1) {
            return false;
        }
        try {
            if (in_array($agreementId, self::revokedIds($userId), true)) {
                return false;
            }

            return self::hasConsentRow($userId, $agreementId);
        } catch (\Throwable $exception) {
            self::log($exception);

            return false;
        }
    }

    /**
     * @param list<int> $userIds
     * @param list<int> $agreementIds
     * @return array<int, array<int, bool>>
     */
    public static function acceptedBatch(array $userIds, array $agreementIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        $agreementIds = array_values(array_unique(array_filter(array_map('intval', $agreementIds), static fn (int $id): bool => $id > 0)));
        $matrix = [];
        foreach ($userIds as $userId) {
            $matrix[$userId] = [];
            foreach ($agreementIds as $agreementId) {
                $matrix[$userId][$agreementId] = false;
            }
        }
        if ($userIds === [] || $agreementIds === []) {
            return $matrix;
        }

        try {
            $revokedByUser = self::revokedBatch($userIds);
            $hasRow = [];
            $list = ConsentTable::getList([
                'filter' => [
                    '@USER_ID' => $userIds,
                    '@AGREEMENT_ID' => $agreementIds,
                ],
                'select' => ['ID', 'USER_ID', 'AGREEMENT_ID'],
            ]);
            while ($row = $list->fetch()) {
                if (!is_array($row)) {
                    continue;
                }
                $userId = (int) ($row['USER_ID'] ?? 0);
                $agreementId = (int) ($row['AGREEMENT_ID'] ?? 0);
                if ($userId < 1 || $agreementId < 1) {
                    continue;
                }
                $hasRow[$userId][$agreementId] = true;
            }
            foreach ($userIds as $userId) {
                $revoked = $revokedByUser[$userId] ?? [];
                foreach ($agreementIds as $agreementId) {
                    $matrix[$userId][$agreementId] = ($hasRow[$userId][$agreementId] ?? false)
                        && !in_array($agreementId, $revoked, true);
                }
            }
        } catch (\Throwable $exception) {
            self::log($exception);
        }

        return $matrix;
    }

    /**
     * @return list<int>
     */
    private static function revokedIds(int $userId): array
    {
        $raw = (string) \CUserOptions::GetOption(self::CATEGORY, self::REVOKED_NAME, '', false, $userId);

        return self::parseRevoked($raw);
    }

    /**
     * @param list<int> $userIds
     * @return array<int, list<int>>
     */
    private static function revokedBatch(array $userIds): array
    {
        $map = [];
        foreach ($userIds as $userId) {
            $map[$userId] = [];
        }
        global $DB;
        if (!is_object($DB)) {
            foreach ($userIds as $userId) {
                $map[$userId] = self::revokedIds($userId);
            }

            return $map;
        }

        $ids = implode(',', $userIds);
        $sql = "
            SELECT USER_ID, VALUE
            FROM b_user_option
            WHERE CATEGORY = '" . $DB->ForSql(self::CATEGORY) . "'
              AND NAME = '" . $DB->ForSql(self::REVOKED_NAME) . "'
              AND USER_ID IN ({$ids})
        ";
        $result = $DB->Query($sql);
        while ($row = $result->Fetch()) {
            $userId = (int) ($row['USER_ID'] ?? 0);
            if ($userId > 0) {
                $map[$userId] = self::parseRevoked((string) ($row['VALUE'] ?? ''));
            }
        }

        return $map;
    }

    /**
     * @param list<int> $ids
     */
    private static function saveRevoked(int $userId, array $ids): bool
    {
        $value = self::formatRevoked($ids);

        \CUserOptions::SetOption(self::CATEGORY, self::REVOKED_NAME, $value, false, $userId);

        return true;
    }

    /**
     * @return list<int>
     */
    private static function parseRevoked(string $raw): array
    {
        if ($raw === '') {
            return [];
        }
        $out = [];
        foreach (explode(',', $raw) as $part) {
            $id = (int) trim($part);
            if ($id > 0) {
                $out[$id] = $id;
            }
        }

        return array_values($out);
    }

    /**
     * @param list<int> $ids
     */
    private static function formatRevoked(array $ids): string
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        sort($ids);

        return $ids === [] ? '' : implode(',', $ids);
    }

    private static function hasConsentRow(int $userId, int $agreementId): bool
    {
        $byContext = Consent::getByContext($agreementId, null, null, ['USER_ID' => $userId]);
        if (is_array($byContext)) {
            return true;
        }

        $row = ConsentTable::getList([
            'filter' => [
                '=USER_ID' => $userId,
                '=AGREEMENT_ID' => $agreementId,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    private static function log(\Throwable $exception): void
    {
        $message = $exception->getMessage();
        if ($message !== '') {
            AddMessage2Log($message, 'belveb.consent');
        }
    }
}