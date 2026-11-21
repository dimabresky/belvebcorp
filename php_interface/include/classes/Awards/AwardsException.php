<?php

namespace Belveb\Awards;

/**
 * A refused awards operation. The code is one of the service checks, or user, file, generic.
 */
final class AwardsException extends \RuntimeException
{
    /**
     * @param array<string, scalar|null> $context
     */
    public function __construct(
        public readonly string $error,
        string $message = '',
        public readonly array $context = [],
    ) {
        parent::__construct($message !== '' ? $message : $error);
    }
}
