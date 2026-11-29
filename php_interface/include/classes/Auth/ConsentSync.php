<?php

namespace Belveb\Auth;

use Bitrix\Main\UserConsent\Consent;
use Bitrix\Main\UserConsent\Internals\ConsentTable;

/**
 * Records and revokes Bitrix user consents for the portal gate and agreements.
 */
final class ConsentSync
{
    /**
     * @param list<int|string> $chosenIds
     */
    public static function apply(int $userId, bool $gate, array $chosenIds, string $url, bool $revokeMissing): bool
    {
        if ($userId < 1) {
            return false;
        }
        $active = Consents::ids();
        $chosen = Consents::chosen($active, $chosenIds);
        if ($chosen === null) {
            return false;
        }
        $chosenSet = array_fill_keys($chosen, true);
        if (!self::keepGate($userId, $gate)) {
            return false;
        }
        foreach ($active as $agreementId) {
            $on = isset($chosenSet[$agreementId]);
            $was = self::isAccepted($userId, $agreementId);
            if ($on) {
                if (!$was) {
                    $saved = Consent::addByContext($agreementId, null, null, [
                        'USER_ID' => $userId,
                        'URL' => $url,
                    ]);
                    if ($saved === null) {
                        return false;
                    }
                }
                continue;
            }
            if ($was && $revokeMissing) {
                if (!self::reject($userId, $agreementId, $url)) {
                    return false;
                }
            }
        }

        return true;
    }

    public static function gateOn(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }
        $value = (string) \CUserOptions::GetOption('belveb.auth', 'gate', 'N', $userId);

        return $value === 'Y';
    }

    /**
     * @return list<int>
     */
    public static function acceptedIds(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }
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
    }

  /**
   * @return array{gate: bool, ids: list<int>}
   */
    public static function state(int $userId): array
    {
        return [
            'gate' => self::gateOn($userId),
            'ids' => self::acceptedIds($userId),
        ];
    }

    public static function isAccepted(int $userId, int $agreementId): bool
    {
        if ($userId < 1 || $agreementId < 1) {
            return false;
        }

        $row = ConsentTable::getList([
            'filter' => [
                '=USER_ID' => $userId,
                '=AGREEMENT_ID' => $agreementId,
            ],
            'select' => ['ID', 'IS_ACCEPTED'],
            'order' => ['ID' => 'DESC'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return false;
        }

        return self::acceptedFlag($row['IS_ACCEPTED'] ?? null);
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

        $latest = [];
        $list = ConsentTable::getList([
            'filter' => [
                '@USER_ID' => $userIds,
                '@AGREEMENT_ID' => $agreementIds,
            ],
            'select' => ['ID', 'USER_ID', 'AGREEMENT_ID', 'IS_ACCEPTED'],
            'order' => ['ID' => 'DESC'],
        ]);
        while ($row = $list->fetch()) {
            if (!is_array($row)) {
                continue;
            }
            $userId = (int) ($row['USER_ID'] ?? 0);
            $agreementId = (int) ($row['AGREEMENT_ID'] ?? 0);
            if ($userId < 1 || $agreementId < 1 || isset($latest[$userId][$agreementId])) {
                continue;
            }
            $latest[$userId][$agreementId] = self::acceptedFlag($row['IS_ACCEPTED'] ?? null);
        }
        foreach ($latest as $userId => $items) {
            foreach ($items as $agreementId => $accepted) {
                if (isset($matrix[$userId][$agreementId])) {
                    $matrix[$userId][$agreementId] = $accepted;
                }
            }
        }

        return $matrix;
    }

    /**
     * @param list<int> $userIds
     * @return array<int, bool>
     */
    public static function gateBatch(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        $gates = [];
        foreach ($userIds as $userId) {
            $gates[$userId] = false;
        }
        if ($userIds === []) {
            return $gates;
        }

        global $DB;
        if (!is_object($DB)) {
            foreach ($userIds as $userId) {
                $gates[$userId] = self::gateOn($userId);
            }

            return $gates;
        }

        $ids = implode(',', $userIds);
        $sql = "
            SELECT USER_ID, VALUE
            FROM b_user_option
            WHERE CATEGORY = 'belveb.auth' AND NAME = 'gate' AND USER_ID IN ({$ids})
        ";
        $result = $DB->Query($sql);
        while ($row = $result->Fetch()) {
            $userId = (int) ($row['USER_ID'] ?? 0);
            if ($userId > 0) {
                $gates[$userId] = (string) ($row['VALUE'] ?? '') === 'Y';
            }
        }

        return $gates;
    }

    private static function reject(int $userId, int $agreementId, string $url): bool
    {
        $request = \Bitrix\Main\Context::getCurrent()->getRequest();
        $result = ConsentTable::add([
            'AGREEMENT_ID' => $agreementId,
            'USER_ID' => $userId,
            'IP' => $request->getRemoteAddress(),
            'URL' => mb_substr($url, 0, 4000),
            'IS_ACCEPTED' => 'N',
        ]);

        return $result->isSuccess();
    }

    private static function keepGate(int $userId, bool $gate): bool
    {
        return \CUserOptions::SetOption('belveb.auth', 'gate', $gate ? 'Y' : 'N', false, $userId) === true;
    }

    private static function acceptedFlag(mixed $value): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }
        $text = is_string($value) ? strtoupper(trim($value)) : '';

        return in_array($text, ['Y', 'YES'], true);
    }
}