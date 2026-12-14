<?php

namespace Belveb\User;

/**
 * Extension point: run ordered deletion for consents queued in {@see ConsentWithdrawalLog}.
 * Photo files are removed on withdraw when possible; phone/birthday HR fields stay until this agent applies policy.
 */
final class ConsentDeletionAgent
{
    public static function run(): string
    {
        // TODO: iterate users with belveb.auth / deletion_pending and apply retention rules.
        return __METHOD__ . '();';
    }
}