<?php

namespace Belveb\User;

use Belveb\Auth\ConsentSync;

final class ConsentWithdrawalService
{
    /** @var callable(int, string, int, bool, ?bool, bool): void|null */
    private static $recorder = null;

    /** @var callable(int, array<int|string>, string): bool|null */
    private static $consentApplier = null;

    /** @var callable(int): ?array|null */
    private static $userRowLoader = null;

    /** @var callable(int, array<string, mixed>): bool|null */
    private static $userUpdater = null;

    /** @var callable(int, int): bool|null */
    private static $acceptanceChecker = null;

    /** @var callable(int): list<int>|null */
    private static $acceptedIdsLoader = null;

    /** @var callable(string): int|null */
    private static $agreementIdResolver = null;

    /** @var callable(int, string): void|null */
    private static $deletionEnqueuer = null;

    /** @var callable(int, string): void|null */
    private static $deletionCompleter = null;

    /** @var callable(string, string): void|null */
    private static $consentLogger = null;

    /**
     * Revoke one visibility role (consent sync + withdrawal side effects).
     */
    public static function revoke(int $userId, string $role, string $url): ConsentWithdrawalOutcome
    {
        $agreementId = self::agreementIdForRole($role);
        if ($userId < 1 || $agreementId < 1 || !self::isAccepted($userId, $agreementId)) {
            return new ConsentWithdrawalOutcome(false);
        }

        $chosen = self::chosenWithout($userId, $agreementId);
        if (!self::applyConsent($userId, $chosen, $url)) {
            return new ConsentWithdrawalOutcome(false);
        }

        return self::applyEffects($userId, $role, $agreementId);
    }

    /**
     * Side effects after consent was already removed (e.g. profile save or revokeConsent).
     *
     * @param list<string> $roles
     */
    public static function applyEffectsForRoles(int $userId, array $roles, array $userRow): void
    {
        if ($userId < 1 || $roles === []) {
            return;
        }
        $row = $userRow;
        foreach ($roles as $role) {
            if (!in_array($role, VisibilityAgreements::ROLES, true)) {
                continue;
            }
            $agreementId = self::agreementIdForRole($role);
            if ($agreementId < 1) {
                continue;
            }
            self::applyEffects($userId, $role, $agreementId, $row);
            $fresh = self::loadUserRow($userId);
            if ($fresh !== null) {
                $row = $fresh;
            }
        }
    }

    /**
     * @param array<string, mixed>|null $userRow
     */
    private static function applyEffects(
        int $userId,
        string $role,
        int $agreementId,
        ?array $userRow = null,
    ): ConsentWithdrawalOutcome {
        $row = $userRow ?? self::loadUserRow($userId) ?? [];
        $photoFileRemoved = false;
        $photoDeletionQueued = false;
        $dataDeletionQueued = false;

        if (in_array($role, [
            VisibilityAgreements::ROLE_PHOTO,
            VisibilityAgreements::ROLE_PHONE,
            VisibilityAgreements::ROLE_BIRTHDAY,
        ], true)) {
            $fields = ProfileConsent::immediateWithdrawalFieldsForRoles([$role], $row);
            if ($fields !== []) {
                if (self::updateUser($userId, $fields)) {
                    if ($role === VisibilityAgreements::ROLE_PHOTO) {
                        $photoFileRemoved = true;
                    }
                    self::clearPendingDeletion($userId, $role);
                } else {
                    if ($role === VisibilityAgreements::ROLE_PHOTO) {
                        $photoDeletionQueued = true;
                    } elseif (
                        $role === VisibilityAgreements::ROLE_PHONE
                        || $role === VisibilityAgreements::ROLE_BIRTHDAY
                    ) {
                        $dataDeletionQueued = true;
                    }
                    self::enqueueDeletion($userId, $role);
                    self::logConsent(
                        'consent withdrawal '
                        . $role
                        . ' purge failed, queued for retry user='
                        . $userId
                    );
                }
            }
        } else {
            self::enqueueDeletion($userId, $role);
        }

        self::record(
            $userId,
            $role,
            $agreementId,
            true,
            $role === VisibilityAgreements::ROLE_PHOTO ? $photoFileRemoved : null,
            $photoDeletionQueued
        );

        return new ConsentWithdrawalOutcome(
            true,
            $photoFileRemoved,
            $photoDeletionQueued,
            $dataDeletionQueued,
        );
    }

    /**
     * @param list<int> $chosen
     */
    private static function applyConsent(int $userId, array $chosen, string $url): bool
    {
        if (self::$consentApplier !== null) {
            return (self::$consentApplier)($userId, $chosen, $url);
        }

        return ConsentSync::apply($userId, $chosen, $url, true);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function updateUser(int $userId, array $fields): bool
    {
        if (self::$userUpdater !== null) {
            return (self::$userUpdater)($userId, $fields);
        }
        global $USER;

        return is_object($USER) && $USER->Update($userId, $fields) === true;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function loadUserRow(int $userId): ?array
    {
        if (self::$userRowLoader !== null) {
            return (self::$userRowLoader)($userId);
        }
        $row = \CUser::GetByID($userId)->Fetch();

        return is_array($row) ? $row : null;
    }

  /**
   * @return list<int>
   */
    private static function chosenWithout(int $userId, int $agreementId): array
    {
        $accepted = self::$acceptedIdsLoader !== null
            ? (self::$acceptedIdsLoader)($userId)
            : ConsentSync::acceptedIds($userId);

        return array_values(array_filter(
            $accepted,
            static fn (int $id): bool => $id !== $agreementId
        ));
    }

    private static function isAccepted(int $userId, int $agreementId): bool
    {
        if (self::$acceptanceChecker !== null) {
            return (self::$acceptanceChecker)($userId, $agreementId);
        }

        return ConsentSync::isAccepted($userId, $agreementId);
    }

    private static function agreementIdForRole(string $role): int
    {
        if (!in_array($role, VisibilityAgreements::ROLES, true)) {
            return 0;
        }
        if (self::$agreementIdResolver !== null) {
            return (int) (self::$agreementIdResolver)($role);
        }

        return (int) (VisibilityAgreements::map()[$role] ?? 0);
    }

    private static function enqueueDeletion(int $userId, string $role): void
    {
        if (self::$deletionEnqueuer !== null) {
            (self::$deletionEnqueuer)($userId, $role);

            return;
        }
        ConsentWithdrawalLog::enqueueDeletion($userId, $role);
    }

    private static function clearPendingDeletion(int $userId, string $role): void
    {
        if (self::$deletionCompleter !== null) {
            (self::$deletionCompleter)($userId, $role);

            return;
        }
        ConsentWithdrawalLog::clearPendingRole($userId, $role);
    }

    private static function logConsent(string $message): void
    {
        if (self::$consentLogger !== null) {
            (self::$consentLogger)($message, 'belveb.consent');

            return;
        }
        AddMessage2Log($message, 'belveb.consent');
    }

    private static function record(
        int $userId,
        string $role,
        int $agreementId,
        bool $consentRevoked,
        ?bool $photoFileRemoved,
        bool $photoDeletionQueued,
    ): void {
        if (self::$recorder !== null) {
            (self::$recorder)($userId, $role, $agreementId, $consentRevoked, $photoFileRemoved, $photoDeletionQueued);

            return;
        }
        ConsentWithdrawalLog::record($userId, $role, $agreementId, $consentRevoked, $photoFileRemoved, $photoDeletionQueued);
    }

    public static function resetGatewaysForTests(): void
    {
        self::$recorder = null;
        self::$consentApplier = null;
        self::$userRowLoader = null;
        self::$userUpdater = null;
        self::$acceptanceChecker = null;
        self::$acceptedIdsLoader = null;
        self::$agreementIdResolver = null;
        self::$deletionEnqueuer = null;
        self::$deletionCompleter = null;
        self::$consentLogger = null;
    }

    /**
     * @param callable(int, string, int, bool, ?bool, bool): void|null $recorder
     * @param callable(int, array<int|string>, string): bool|null $consentApplier
     * @param callable(int): ?array|null $userRowLoader
     * @param callable(int, array<string, mixed>): bool|null $userUpdater
     * @param callable(int, int): bool|null $acceptanceChecker
     * @param callable(int): list<int>|null $acceptedIdsLoader
     * @param callable(string): int|null $agreementIdResolver
     */
    public static function setGatewaysForTests(
        ?callable $recorder,
        ?callable $consentApplier,
        ?callable $userRowLoader,
        ?callable $userUpdater,
        ?callable $acceptanceChecker = null,
        ?callable $acceptedIdsLoader = null,
        ?callable $agreementIdResolver = null,
    ): void {
        self::$recorder = $recorder;
        self::$consentApplier = $consentApplier;
        self::$userRowLoader = $userRowLoader;
        self::$userUpdater = $userUpdater;
        self::$acceptanceChecker = $acceptanceChecker;
        self::$acceptedIdsLoader = $acceptedIdsLoader;
        self::$agreementIdResolver = $agreementIdResolver;
        self::$deletionEnqueuer = static function (): void {
        };
        self::$deletionCompleter = static function (): void {
        };
        self::$consentLogger = static function (): void {
        };
    }
}