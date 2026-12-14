<?php

namespace Belveb\User;

/**
 * Journal of visibility consent withdrawals (date + role); deletion queue for agents.
 */
final class ConsentWithdrawalLog
{
    private const CATEGORY = 'belveb.auth';

    private const JOURNAL_NAME = 'withdrawal_journal';

    private const PENDING_NAME = 'deletion_pending';

    public static function record(
        int $userId,
        string $role,
        int $agreementId,
        bool $consentRevoked,
        ?bool $photoFileRemoved = null,
        bool $photoDeletionQueued = false,
    ): void {
        if ($userId < 1 || $role === '' || $agreementId < 1 || !$consentRevoked) {
            return;
        }

        $entry = [
            'role' => $role,
            'agreementId' => $agreementId,
            'at' => (new \Bitrix\Main\Type\DateTime())->format(\DateTimeInterface::ATOM),
            'consentRevoked' => true,
        ];
        if ($photoFileRemoved !== null) {
            $entry['photoFileRemoved'] = $photoFileRemoved;
        }
        if ($photoDeletionQueued) {
            $entry['photoDeletionQueued'] = true;
        }

        $entries = self::journal($userId);
        $entries[] = $entry;
        \CUserOptions::SetOption(
            self::CATEGORY,
            self::JOURNAL_NAME,
            (string) json_encode($entries, JSON_UNESCAPED_UNICODE),
            false,
            $userId
        );
        AddMessage2Log(
            'consent withdrawal user=' . $userId . ' role=' . $role . ' agreement=' . $agreementId,
            'belveb.consent'
        );
    }

    /** @deprecated Use {@see record} */
    public static function append(int $userId, string $role, int $agreementId): void
    {
        self::record($userId, $role, $agreementId, true);
        self::enqueueDeletion($userId, $role);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function journal(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }
        $raw = (string) \CUserOptions::GetOption(self::CATEGORY, self::JOURNAL_NAME, '', false, $userId);
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function enqueueDeletion(int $userId, string $role): void
    {
        if ($userId < 1 || $role === '') {
            return;
        }
        $pending = self::pendingRoles($userId);
        if (!in_array($role, $pending, true)) {
            $pending[] = $role;
        }
        \CUserOptions::SetOption(
            self::CATEGORY,
            self::PENDING_NAME,
            implode(',', $pending),
            false,
            $userId
        );
    }

    /**
     * @return list<string>
     */
    public static function pendingRoles(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }
        $raw = (string) \CUserOptions::GetOption(self::CATEGORY, self::PENDING_NAME, '', false, $userId);

        return self::parseList($raw);
    }

    public static function clearPendingRole(int $userId, string $role): void
    {
        $pending = array_values(array_filter(
            self::pendingRoles($userId),
            static fn (string $item): bool => $item !== $role
        ));
        \CUserOptions::SetOption(
            self::CATEGORY,
            self::PENDING_NAME,
            $pending === [] ? '' : implode(',', $pending),
            false,
            $userId
        );
    }

    /**
     * @return list<string>
     */
    private static function parseList(string $raw): array
    {
        if ($raw === '') {
            return [];
        }
        $out = [];
        foreach (explode(',', $raw) as $part) {
            $role = trim($part);
            if ($role !== '') {
                $out[$role] = $role;
            }
        }

        return array_values($out);
    }
}