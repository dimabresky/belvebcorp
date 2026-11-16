<?php

namespace Belveb;

use Belveb\User\Avatar;

/**
 * Assigns an avatar color when a user is created, including an AD/LDAP import.
 */
final class UserEvents
{
    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterUserAdd(array $fields): void
    {
        $id = (int) ($fields['ID'] ?? 0);
        if ($id < 1 || empty($fields['RESULT'])) {
            return;
        }

        $stored = trim((string) ($fields['UF_AVATAR_COLOR'] ?? ''));
        if (isset(Avatar::PALETTE[$stored])) {
            return;
        }

        Avatar::colorCode($id, $stored);
    }
}
