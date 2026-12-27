<?php

namespace Belveb\User;

final class ConsentWithdrawalOutcome
{
    public function __construct(
        public readonly bool $consentRevoked,
        public readonly bool $photoFileRemoved = false,
        public readonly bool $photoDeletionQueued = false,
        public readonly bool $dataDeletionQueued = false,
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->consentRevoked;
    }
}