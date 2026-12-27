<?php

namespace Belveb\User;

/**
 * Extension point: run ordered deletion for consents queued in {@see ConsentWithdrawalLog}.
 * Retries field purges queued when synchronous {@see ConsentWithdrawalService} user updates fail on withdraw.
 */
final class ConsentDeletionAgent
{
    public static function run(): string
    {
        // TODO: iterate users with belveb.auth / deletion_pending and apply retention rules.
        return __METHOD__ . '();';
    }
}