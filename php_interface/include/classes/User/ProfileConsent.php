<?php

namespace Belveb\User;

use Belveb\Auth\ConsentSync;
use Belveb\Auth\Consents;

/**
 * Profile fields gated by visibility agreements (photo, mobile, birthday).
 */
final class ProfileConsent
{
    public static function hasRole(int $userId, string $role): bool
    {
        if ($userId < 1) {
            return false;
        }
        $agreementId = VisibilityAgreements::map()[$role] ?? 0;
        if ($agreementId < 1) {
            return false;
        }

        return ConsentSync::isAccepted($userId, $agreementId);
    }

    /**
     * @param list<int|string>|null $postedAgreementIds null when consents were not posted
     */
    public static function allowsRoleEdit(int $userId, string $role, ?array $postedAgreementIds): bool
    {
        $agreementId = VisibilityAgreements::map()[$role] ?? 0;
        if ($agreementId < 1) {
            return false;
        }
        if ($postedAgreementIds === null) {
            return self::hasRole($userId, $role);
        }
        $chosen = Consents::chosen(Consents::ids(), $postedAgreementIds);
        if ($chosen === null) {
            return false;
        }

        return in_array($agreementId, $chosen, true);
    }

    /**
     * Roles that are accepted now but will be revoked by the posted consent choice.
     *
     * @param list<int|string> $chosenIds
     * @return list<string>
     */
    public static function rolesRevokedByChoice(int $userId, array $chosenIds): array
    {
        if ($userId < 1) {
            return [];
        }
        $chosen = Consents::chosen(Consents::ids(), $chosenIds);
        if ($chosen === null) {
            return [];
        }
        $chosenSet = array_fill_keys($chosen, true);
        $revoked = [];
        foreach (VisibilityAgreements::map() as $role => $agreementId) {
            if (ConsentSync::isAccepted($userId, $agreementId) && !isset($chosenSet[$agreementId])) {
                $revoked[] = $role;
            }
        }

        return $revoked;
    }

    /**
     * Roles that should be purged for a posted consent choice when the user row still holds data.
     * Unlike {@see rolesRevokedByChoice}, does not require the agreement to still be accepted (retry-safe).
     *
     * @param list<int|string> $chosenIds
     * @param array<string, mixed> $userRow
     * @return list<string>
     */
    public static function rolesNeedingPurgeForPostedChoice(array $chosenIds, array $userRow): array
    {
        $chosen = Consents::chosen(Consents::ids(), $chosenIds);
        if ($chosen === null) {
            return [];
        }
        $chosenSet = array_fill_keys($chosen, true);
        $roles = [];
        foreach (VisibilityAgreements::map() as $role => $agreementId) {
            if (isset($chosenSet[$agreementId])) {
                continue;
            }
            if (self::purgeFieldsForRoles([$role], $userRow) !== []) {
                $roles[] = $role;
            }
        }

        return $roles;
    }

    /**
     * Fields cleared synchronously on consent withdraw (profile photo and personal mobiles).
     *
     * @param list<string> $roles
     * @param array<string, mixed> $userRow
     * @return array<string, mixed>
     */
    public static function immediateWithdrawalFieldsForRoles(array $roles, array $userRow): array
    {
        $fields = [];
        foreach ($roles as $role) {
            if ($role === VisibilityAgreements::ROLE_PHOTO) {
                $fields = array_merge($fields, self::purgePhoto($userRow));
            } elseif ($role === VisibilityAgreements::ROLE_PHONE) {
                $fields = array_merge($fields, self::purgeMobile($userRow));
            } elseif ($role === VisibilityAgreements::ROLE_BIRTHDAY) {
                $fields = array_merge($fields, self::purgeBirthday($userRow));
            }
        }

        return $fields;
    }

    /**
     * @deprecated Use {@see immediateWithdrawalFieldsForRoles} for consent withdraw; clears mobile/birthday too.
     *
     * @param list<string> $roles
     * @param array<string, mixed> $userRow
     * @return array<string, mixed>
     */
    public static function purgeFieldsForRoles(array $roles, array $userRow): array
    {
        $fields = [];
        foreach ($roles as $role) {
            $fields = array_merge($fields, self::purgeFieldsForRole($role, $userRow));
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $userRow
     * @return array<string, mixed>
     */
    private static function purgeFieldsForRole(string $role, array $userRow): array
    {
        return match ($role) {
            VisibilityAgreements::ROLE_PHOTO => self::purgePhoto($userRow),
            VisibilityAgreements::ROLE_PHONE => self::purgeMobile($userRow),
            VisibilityAgreements::ROLE_BIRTHDAY => self::purgeBirthday($userRow),
            default => [],
        };
    }

    /**
     * @param array<string, mixed> $userRow
     * @return array<string, mixed>
     */
    private static function purgePhoto(array $userRow): array
    {
        $oldPhoto = (int) ($userRow['PERSONAL_PHOTO'] ?? 0);
        if ($oldPhoto < 1) {
            return [];
        }

        return [
            'PERSONAL_PHOTO' => [
                'del' => 'Y',
                'old_file' => $oldPhoto,
                'MODULE_ID' => 'main',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $userRow
     * @return array<string, mixed>
     */
    private static function purgeBirthday(array $userRow): array
    {
        if (trim((string) ($userRow['PERSONAL_BIRTHDAY'] ?? '')) === '') {
            return [];
        }

        return ['PERSONAL_BIRTHDAY' => ''];
    }

    private static function purgeMobile(array $userRow): array
    {
        $fields = [];
        if (trim((string) ($userRow['PERSONAL_MOBILE'] ?? '')) !== '') {
            $fields['PERSONAL_MOBILE'] = '';
        }
        if (trim((string) ($userRow['PERSONAL_PHONE'] ?? '')) !== '') {
            $fields['PERSONAL_PHONE'] = '';
        }
        if (MobPhones::storageReady() && MobPhones::list($userRow[MobPhones::FIELD] ?? null) !== []) {
            $fields[MobPhones::FIELD] = ProfileMobPhones::bitrixFieldValue([]);
        }

        return $fields;
    }

    public static function mobileChanged(
        string $newMobile,
        string $storedMobile,
        bool $mobPhonesPosted,
        array $storedMobPhones,
        ?array $parsedMobPhones,
    ): bool {
        if (trim($newMobile) !== trim($storedMobile)) {
            return true;
        }
        if (!$mobPhonesPosted) {
            return false;
        }
        if ($parsedMobPhones === null) {
            return false;
        }

        $before = ProfileMobPhones::bitrixFieldValue(MobPhones::sanitize($storedMobPhones));
        $after = ProfileMobPhones::bitrixFieldValue(MobPhones::sanitize($parsedMobPhones));

        return $before !== $after;
    }

    public static function workExtrasChanged(
        string $newWork,
        string $storedWork,
        bool $workPhonesPosted,
        array $storedWorkPhones,
        ?array $parsedWorkPhones,
    ): bool {
        if (trim($newWork) !== trim($storedWork)) {
            return true;
        }
        if (!$workPhonesPosted) {
            return false;
        }
        if ($parsedWorkPhones === null) {
            return false;
        }

        $before = ProfileWorkPhones::bitrixFieldValue(WorkPhones::sanitize($storedWorkPhones));
        $after = ProfileWorkPhones::bitrixFieldValue(WorkPhones::sanitize($parsedWorkPhones));

        return $before !== $after;
    }
}