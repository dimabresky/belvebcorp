<?php

namespace Belveb\User;

use Belveb\Auth\ConsentSync;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserConsent\Consent;
use Bitrix\Main\UserConsent\Internals\AgreementTable;
use Bitrix\Main\UserConsent\Internals\ConsentTable;
use RuntimeException;

Loc::loadLanguageFile(__FILE__, 'ru');

/**
 * Active Bitrix agreements for colleague visibility codes. Repeat runs install new codes,
 * migrate legacy phone consents, and deactivate retired agreements.
 */
final class VisibilityConsentsInstaller
{
    /**
     * @return array{created: list<string>, migrated: int, deactivated: list<string>}
     */
    public function install(): array
    {
        try {
            $created = [];
            foreach ($this->definitions() as $definition) {
                if ($this->ensure($definition)) {
                    $created[] = $definition['CODE'];
                }
            }
            $migrated = $this->migrateLegacyPhoneConsents();
            $deactivated = $this->deactivateLegacyAgreements(ColleagueVisibility::LEGACY_PHONE_CODES);

            return [
                'created' => $created,
                'migrated' => $migrated,
                'deactivated' => $deactivated,
            ];
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }

            throw $exception;
        }
    }

    /**
     * @param array{CODE: string, LABEL: string} $definition
     */
    private function ensure(array $definition): bool
    {
        $code = (string) $definition['CODE'];
        $existing = AgreementTable::getList([
            'filter' => ['=CODE' => $code],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (is_array($existing)) {
            return false;
        }

        $result = AgreementTable::add([
            'CODE' => $code,
            'NAME' => $code,
            'ACTIVE' => 'Y',
            'TYPE' => 'C',
            'AGREEMENT_TEXT' => $this->phrase('BELVEB_CONSENT_' . $code),
            'LABEL_TEXT' => $definition['LABEL'],
            'USE_URL' => 'N',
            'URL' => '',
            'IS_AGREEMENT_TEXT_HTML' => 'N',
        ]);
        if (!$result->isSuccess()) {
            throw new RuntimeException($code . ': ' . implode('; ', $result->getErrorMessages()));
        }

        return true;
    }

    /**
     * @param list<string> $codes
     * @return list<string>
     */
    private function deactivateLegacyAgreements(array $codes): array
    {
        $done = [];
        foreach ($codes as $code) {
            $row = AgreementTable::getList([
                'filter' => ['=CODE' => $code],
                'select' => ['ID', 'ACTIVE'],
                'limit' => 1,
            ])->fetch();
            if (!is_array($row)) {
                continue;
            }
            if ((string) ($row['ACTIVE'] ?? '') === 'N') {
                continue;
            }
            $id = (int) ($row['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $update = AgreementTable::update($id, ['ACTIVE' => 'N']);
            if ($update->isSuccess()) {
                $done[] = $code;
            }
        }

        return $done;
    }

    private function migrateLegacyPhoneConsents(): int
    {
        $newId = $this->agreementId(ColleagueVisibility::CODE_PHONE);
        if ($newId < 1) {
            return 0;
        }
        $legacyIds = [];
        foreach (ColleagueVisibility::LEGACY_PHONE_CODES as $code) {
            $legacyId = $this->agreementId($code);
            if ($legacyId > 0) {
                $legacyIds[] = $legacyId;
            }
        }
        if ($legacyIds === []) {
            return 0;
        }

        $userIds = [];
        try {
            $list = ConsentTable::getList([
                'filter' => ['@AGREEMENT_ID' => $legacyIds],
                'select' => ['USER_ID'],
            ]);
            while ($row = $list->fetch()) {
                if (!is_array($row)) {
                    continue;
                }
                $userId = (int) ($row['USER_ID'] ?? 0);
                if ($userId > 0) {
                    $userIds[$userId] = $userId;
                }
            }
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }

            return 0;
        }

        $count = 0;
        foreach (array_values($userIds) as $userId) {
            if ($this->migrateUserPhone($userId, $newId, $legacyIds)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param list<int> $legacyIds
     */
    private function migrateUserPhone(int $userId, int $newId, array $legacyIds): bool
    {
        if ($userId < 1 || $newId < 1) {
            return false;
        }
        try {
            $accepted = false;
            foreach ($legacyIds as $legacyId) {
                if (ConsentSync::isAccepted($userId, $legacyId)) {
                    $accepted = true;
                    break;
                }
            }
            if (!$accepted) {
                $this->dropLegacyFromRevoked($userId, $legacyIds);

                return false;
            }
            if (!ConsentSync::isAccepted($userId, $newId)) {
                Consent::addByContext($newId, null, null, [
                    'USER_ID' => $userId,
                    'URL' => '/local/tools/install_visibility_consents.php',
                ]);
            }
            $this->dropLegacyFromRevoked($userId, array_merge($legacyIds, [$newId]));

            return true;
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }

            return false;
        }
    }

    /**
     * @param list<int> $agreementIds
     */
    private function dropLegacyFromRevoked(int $userId, array $agreementIds): void
    {
        $raw = (string) \CUserOptions::GetOption('belveb.auth', 'revoked', '', false, $userId);
        if ($raw === '') {
            return;
        }
        $drop = array_fill_keys(array_map('intval', $agreementIds), true);
        $kept = [];
        foreach (explode(',', $raw) as $part) {
            $id = (int) trim($part);
            if ($id > 0 && !isset($drop[$id])) {
                $kept[$id] = $id;
            }
        }
        sort($kept);
        $value = $kept === [] ? '' : implode(',', $kept);
        \CUserOptions::SetOption('belveb.auth', 'revoked', $value, false, $userId);
    }

    private function agreementId(string $code): int
    {
        $row = AgreementTable::getList([
            'filter' => ['=CODE' => $code],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return 0;
        }

        return (int) ($row['ID'] ?? 0);
    }

    /**
     * @return list<array{CODE: string, LABEL: string}>
     */
    private function definitions(): array
    {
        return [
            [
                'CODE' => ColleagueVisibility::CODE_AVATAR,
                'LABEL' => $this->phrase('BELVEB_CONSENT_SHOW_AVATAR'),
            ],
            [
                'CODE' => ColleagueVisibility::CODE_PHONE,
                'LABEL' => $this->phrase('BELVEB_CONSENT_SHOW_PHONE'),
            ],
            [
                'CODE' => ColleagueVisibility::CODE_BIRTHDAY,
                'LABEL' => $this->phrase('BELVEB_CONSENT_SHOW_BIRTHDAY'),
            ],
        ];
    }

    private function phrase(string $code): string
    {
        $message = Loc::getMessage($code, null, 'ru');
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }
}