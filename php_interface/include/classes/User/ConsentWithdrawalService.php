<?php

namespace Belveb\User;

use Belveb\Auth\ConsentSync;

final class ConsentWithdrawalService
{
    /**
     * Revoke one visibility role: mark in UserConsent options, hide data, purge portal-owned photo only.
     */
    public static function withdraw(int $userId, string $role, string $url): bool
    {
        if ($userId < 1 || !in_array($role, VisibilityAgreements::ROLES, true)) {
            return false;
        }
        $agreementId = (int) (VisibilityAgreements::map()[$role] ?? 0);
        if ($agreementId < 1 || !ConsentSync::isAccepted($userId, $agreementId)) {
            return false;
        }

        $accepted = ConsentSync::acceptedIds($userId);
        $chosen = array_values(array_filter(
            $accepted,
            static fn (int $id): bool => $id !== $agreementId
        ));
        if (!ConsentSync::apply($userId, $chosen, $url, true)) {
            return false;
        }

        ConsentWithdrawalLog::append($userId, $role, $agreementId);

        $row = self::userRow($userId);
        if ($row === null) {
            return true;
        }
        $fields = ProfileConsent::immediateWithdrawalFieldsForRoles([$role], $row);
        if ($fields === []) {
            return true;
        }
        global $USER;

        return is_object($USER) && $USER->Update($userId, $fields) === true;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function userRow(int $userId): ?array
    {
        $row = \CUser::GetByID($userId)->Fetch();

        return is_array($row) ? $row : null;
    }
}